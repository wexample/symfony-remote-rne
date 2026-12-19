<?php

namespace Wexample\SymfonyRemoteRne\Service;

use Generator;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Class\AbstractHttpRemote;
use Wexample\SymfonyRemoteRne\Class\Mayor;

/**
 * The Répertoire national des élus, as the ministère de l'Intérieur publishes
 * it on data.gouv.fr (Licence Ouverte 2.0): a file per office, made again a
 * few times a year. The mayors' — some 35 000, one per commune — first.
 *
 * A file is downloaded through data.gouv.fr's lasting address of the resource,
 * which sends on to its latest version, kept under the cache directory, and
 * read a line at a time. A download that fails is tried again as the options
 * say; one that still does, or a file the package can no longer read, raises a
 * RemoteException, and the file already on disk stays as it was.
 *
 * The licence asks a reuse to credit the ministère de l'Intérieur, with the
 * file's address and date.
 */
class RneClient extends AbstractHttpRemote
{
    public const string KEY = 'rne';

    public const string DEFAULT_MAYORS_URL = 'https://www.data.gouv.fr/fr/datasets/r/2876a346-d50c-4911-934e-19ee07b0e503';

    /** The lasting address sends on to the file's latest version. */
    private const array REQUEST_OPTIONS = ['max_redirects' => 5];

    public function __construct(
        HttpClientInterface $httpClient,
        private readonly RneMayorParser $parser,
        private readonly string $cacheDir,
        string $userAgent,
        private readonly string $mayorsUrl = self::DEFAULT_MAYORS_URL,
        ClientOptions $options = new ClientOptions(timeout: 120, retries: 2, retryDelay: 5),
    ) {
        parent::__construct($httpClient, $options, ['User-Agent' => $userAgent]);
    }

    public function getKey(): string
    {
        return self::KEY;
    }

    public function getLabel(): string
    {
        return 'Répertoire national des élus (ministère de l\'Intérieur)';
    }

    protected function probe(): RemoteStatus
    {
        return $this->checkLastModified($this->mayorsUrl, 'Mayors made %s.', self::REQUEST_OPTIONS);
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
            $this->download($this->mayorsUrl, $path, self::REQUEST_OPTIONS);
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
}
