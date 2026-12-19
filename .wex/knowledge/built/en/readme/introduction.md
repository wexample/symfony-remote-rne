`symfony-remote-rne` reads the Répertoire national des élus, as the ministère de l'Intérieur publishes it on data.gouv.fr under Licence Ouverte 2.0: a file per office, made again a few times a year. The mayors' — some 35 000, one per commune — first.

`RneClient` is a `symfony-remote`, so `remote:status` says when the mayors' file was made. A download that fails is tried again as the remote's `options` say, then raised as php-remote's `RemoteException`, as is a file the package can no longer read — its columns changed. Run the calls through `RemoteGuard` where the app must go on without them.

The licence asks a reuse to credit the ministère de l'Intérieur, with the file's address and date.
