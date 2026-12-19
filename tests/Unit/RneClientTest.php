<?php

namespace Wexample\SymfonyRemoteRne\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Tests\Traits\TestCase\RemoteTestCaseTrait;
use Wexample\SymfonyRemoteRne\DependencyInjection\WexampleSymfonyRemoteRneExtension;
use Wexample\SymfonyRemoteRne\Service\RneClient;
use Wexample\SymfonyRemoteRne\Service\RneMayorParser;

class RneClientTest extends TestCase
{
    use RemoteTestCaseTrait;

    private string $cacheDir;

    private int $requests = 0;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir().'/rne-tests-'.bin2hex(random_bytes(4));
        $this->requests = 0;
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->cacheDir);
    }

    private function client(MockResponse ...$responses): RneClient
    {
        $httpClient = new MockHttpClient(function () use (&$responses): MockResponse {
            ++$this->requests;

            return array_shift($responses) ?? new MockResponse('', ['http_code' => 500]);
        });

        return $this->build($httpClient);
    }

    private function build(HttpClientInterface $httpClient): RneClient
    {
        return new RneClient($httpClient, new RneMayorParser(), $this->cacheDir, 'test/1.0', 'https://example.org/mayors', new ClientOptions(retries: 1, retryDelay: 0));
    }

    public function testItFollowsTheNormOfTheRemotes(): void
    {
        $this->assertRemoteIsNamed($this->build(new MockHttpClient([])));
        $this->assertRemoteChecksOnce($this->build(...));
    }

    public function testEveryRequestSaysWhoAsks(): void
    {
        $agents = [];
        $client = $this->build(new MockHttpClient(function (string $method, string $url, array $options) use (&$agents): MockResponse {
            $agents[] = $options['normalized_headers']['user-agent'][0];

            return new MockResponse(file_get_contents(__DIR__.'/../Fixtures/mayors.csv'), ['response_headers' => ['Last-Modified' => 'Mon, 23 Nov 2026 08:00:00 GMT']]);
        }));

        $this->assertSame('Mayors made Mon, 23 Nov 2026 08:00:00 GMT.', $client->checkStatus()->message);
        iterator_to_array($client->getMayors());

        $this->assertSame(['User-Agent: test/1.0', 'User-Agent: test/1.0'], $agents);
    }

    public function testTheMayorsAreReadAndTheFileKept(): void
    {
        $client = $this->client(new MockResponse(file_get_contents(__DIR__.'/../Fixtures/mayors.csv')));
        $mayors = iterator_to_array($client->getMayors(), false);

        $this->assertCount(3, $mayors);
        $this->assertSame('01001', $mayors[0]->communeCode);
        $this->assertSame('DUPRÉ-MARTIN|Camille|1970-01-15', $mayors[0]->getIdentity());
        $this->assertSame('Camille Dupré-Martin', $mayors[0]->getDisplayName());
        $this->assertSame("Maire de L'Abergement-Clémenciat", $mayors[0]->getTitle());
        $this->assertSame('2026-03-23', $mayors[0]->functionStart?->format('Y-m-d'));
        $this->assertSame('Paul de La Roche', $mayors[1]->getDisplayName());
        $this->assertSame("Maire d'Ajaccio", $mayors[2]->getTitle());

        // Kept on disk: read again without a request.
        $this->assertCount(3, iterator_to_array($client->getMayors(), false));
        $this->assertSame(1, $this->requests);
    }

    public function testADownloadIsTriedAgain(): void
    {
        $client = $this->client(new MockResponse('', ['http_code' => 503]), new MockResponse(file_get_contents(__DIR__.'/../Fixtures/mayors.csv')));

        $this->assertCount(3, iterator_to_array($client->getMayors(), false));
        $this->assertSame(2, $this->requests);
    }

    public function testAColumnMissingIsAChangedFormat(): void
    {
        $client = $this->client(new MockResponse("Code de la commune;Libellé de la commune\n01001;Somewhere\n"));

        $this->expectException(RemoteException::class);
        iterator_to_array($client->getMayors());
    }

    public function testAFailedDownloadLeavesNoFile(): void
    {
        $client = $this->client(new MockResponse('', ['http_code' => 503]), new MockResponse('', ['http_code' => 503]));

        try {
            iterator_to_array($client->getMayors());
            $this->fail('A download that keeps failing raises.');
        } catch (RemoteException) {
            $this->assertFileDoesNotExist($this->cacheDir.'/mayors.csv');
        }
    }

    public function testTheExtensionBuildsItFromTheBundlesConfiguration(): void
    {
        $client = $this->buildRemoteService(new WexampleSymfonyRemoteRneExtension(), RneClient::class, ['user_agent' => 'app/2.0', 'options' => ['retries' => 4]]);

        $this->assertEquals(new ClientOptions(timeout: 120, retries: 4, retryDelay: 5), (new ReflectionProperty($client, 'options'))->getValue($client));
        $this->assertSame(['User-Agent' => 'app/2.0'], (new ReflectionProperty($client, 'headers'))->getValue($client));
    }
}
