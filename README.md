# symfony-remote-rne

Version: 3.0.0

The Répertoire national des élus as a symfony-remote: the elected officials the ministère de l'Intérieur publishes on data.gouv.fr — the mayors first —, downloaded and kept on disk

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

## Installation

```php
// config/bundles.php
Wexample\SymfonyRemote\WexampleSymfonyRemoteBundle::class => ['all' => true],
Wexample\SymfonyRemoteRne\WexampleSymfonyRemoteRneBundle::class => ['all' => true],
```

```yaml
# config/packages/wexample_symfony_remote_rne.yaml
wexample_symfony_remote_rne:
  user_agent: 'my-app/1.0'    # who downloads: name the app
```

The file is kept under `var/remote/rne`, out of the kernel's cache, which a deployment empties.

`symfony-remote-rne` reads the Répertoire national des élus, as the ministère de l'Intérieur publishes it on data.gouv.fr under Licence Ouverte 2.0: a file per office, made again a few times a year. The mayors' — some 35 000, one per commune — first.

`RneClient` is a `symfony-remote`, so `remote:status` says when the mayors' file was made. A download that fails is tried again as the remote's `options` say, then raised as php-remote's `RemoteException`, as is a file the package can no longer read — its columns changed. Run the calls through `RemoteGuard` where the app must go on without them.

The licence asks a reuse to credit the ministère de l'Intérieur, with the file's address and date.
