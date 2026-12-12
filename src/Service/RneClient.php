<?php

namespace Wexample\SymfonyRemoteRne\Service;

use Generator;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\PhpRemote\Interface\RemoteInterface;
use Wexample\SymfonyRemoteRne\Class\Mayor;

/**
 * The Répertoire national des élus, as the ministère de l'Intérieur publishes
 * it on data.gouv.fr (Licence Ouverte 2.0): a file per office, made again a
 * few times a year. The mayors' — some 35 000, one per commune — first.
 *
 * A file is downloaded through data.gouv.fr's lasting address of the resource,
 * which sends on to its latest version, kept under the cache directory, and
 * read a line at a time. A download that fails, or a file the package can no
 * longer read, raises a RemoteException; the file already on disk stays as it
 * was.
 *
 * The licence asks a reuse to credit the ministère de l'Intérieur, with the
 * file's address and date.
 */
class RneClient implements RemoteInterface
{
    public const string KEY = 'rne';

    public const string DEFAULT_MAYORS_URL = 'https://www.data.gouv.fr/fr/datasets/r/2876a346-d50c-4911-934e-19ee07b0e503';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly RneMayorParser $parser,
        private readonly Filesystem $filesystem,
        private readonly string $cacheDir,
        private readonly string $userAgent,
        private readonly string $mayorsUrl = self::DEFAULT_MAYORS_URL,
        private readonly int $attempts = 3,
        private readonly int $retryDelay = 5,
    ) {
    }

    public function getKey(): string
    {
        return self::KEY;
    }

    public function getLabel(): string
    {
        return 'Répertoire national des élus (ministère de l\'Intérieur)';
    }

    public function checkStatus(): RemoteStatus
    {
        $headers = $this->httpClient->request('HEAD', $this->mayorsUrl, $this->options())->getHeaders();

        return RemoteStatus::up('Mayors made '.($headers['last-modified'][0] ?? 'at an unknown date').'.');
    }

    /**
     * @param bool $refresh download the file again, for its latest version
     *
     * @return Generator<int, Mayor> in the file's order: by department, then commune
     */
    public function getMayors(bool $refresh = false): Generator
    {
        $path = $this->cacheDir.'/mayors.csv';

        if ($refresh || ! is_file($path)) {
            $this->download($this->mayorsUrl, $path);
        }

        $file = fopen($path, 'r');

        try {
            $header = fgetcsv($file, separator: ';', escape: '');

            if (! is_array($header)) {
                throw new RemoteException(self::KEY, 'The mayors\' file is empty.');
            }

            $positions = $this->parser->readHeader($header);

            while (false !== ($line = fgetcsv($file, separator: ';', escape: ''))) {
                $mayor = $this->parser->parse($line, $positions);

                if (null !== $mayor) {
                    yield $mayor;
                }
            }
        } finally {
            fclose($file);
        }
    }

    /**
     * Streamed aside, then moved in place: a file there is a complete one.
     */
    private function download(
        string $url,
        string $path
    ): void {
        $partial = $path.'.part';
        $this->filesystem->mkdir($this->cacheDir);

        for ($attempt = 1; ; ++$attempt) {
            $file = fopen($partial, 'w');

            try {
                $response = $this->httpClient->request('GET', $url, $this->options() + ['timeout' => 120]);
                // An answer other than the file — an error, a page — raises here, not mid-stream.
                $response->getHeaders();

                foreach ($this->httpClient->stream($response) as $chunk) {
                    fwrite($file, $chunk->getContent());
                }

                fclose($file);
                $this->filesystem->rename($partial, $path, true);

                return;
            } catch (ExceptionInterface $exception) {
                fclose($file);
                $this->filesystem->remove($partial);

                if ($attempt >= $this->attempts) {
                    throw new RemoteException(self::KEY, sprintf('Unable to download "%s": %s', $url, $exception->getMessage()), $exception);
                }

                sleep($attempt * $this->retryDelay);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return ['headers' => ['User-Agent' => $this->userAgent], 'max_redirects' => 5];
    }
}
