## The mayors

```php
foreach ($rneClient->getMayors() as $mayor) {
    $mayor->communeCode;        // "01001", the INSEE code
    $mayor->communeName;
    $mayor->departmentCode;
    $mayor->getIdentity();      // "DUPRÉ-MARTIN|Camille|1970-01-15": the register gives no identifier
    $mayor->getDisplayName();   // "Camille Dupré-Martin"
    $mayor->getTitle();         // "Maire de L'Abergement-Clémenciat"
    $mayor->functionStart;      // since when
}
```

The file is downloaded once through data.gouv.fr's lasting address of the resource, which sends on to its latest version, and read a line at a time, by department then commune. `getMayors(true)` downloads it again. A line naming no one, or born on no date, is left out; a file missing a column the package reads means the format changed, and raises.

## Configuration

```yaml
wexample_symfony_remote_rne:
  user_agent: 'my-app/1.0'
  cache_dir: '%kernel.project_dir%/var/remote/rne'
  mayors_url: 'https://www.data.gouv.fr/fr/datasets/r/2876a346-d50c-4911-934e-19ee07b0e503'
  options: { timeout: 120, retries: 2, retry_delay: 5 }    # php-api ClientOptions, in seconds
```

`options` are the ones every remote of symfony-remote takes: `retries` extra attempts after a failure that may not last, `retry_delay` before the first, doubled at each further one. The status is asked once whatever they say.
