# E-mails validator

A Laravel package for stateless bulk e-mail validation: an API and a Filament
page. It uses the Egulias RFC, RFC-warning, DNS and spoof checks and does not
write e-mail addresses, validation history or any other data to a database.

```bash
composer require andmemasin/emails-validator
```

Upgrading from `andmemasin/yii2-emails-validator` 2.x: see `UPGRADE.md`.

## API

```
POST /api/v1/email-validations
```

The endpoint accepts `text_input`, `check_dns`, `check_spoof` and
`display_only_problems`, and returns the documented `200` result, `400` for a missing or wrong CSRF token or `422`
field-error response. The OpenAPI 3.1 document is at
`resources/openapi/email-validation-v1.json`.

## Host set-up

The page needs `filament/filament` in the host. A host takes four steps:

1. The provider `Andmemasin\EmailsValidator\EmailsValidatorServiceProvider`
   is registered by Laravel package discovery (a host may also list it in
   `bootstrap/providers.php`). It registers the API route and the views.
2. Add `config/emailsvalidator.php`. Both middleware lists are required and
   must not be empty; the route takes them in this order. `max_input_kb` is
   optional (a positive integer, 128 when absent). Without a complete config
   the API and the page fail (`InvalidArgumentException`); the rest of the
   app boots and runs.

   ```php
   return [
       // who may call the API: the same ability as the page (step 3)
       'middleware' => ['web', 'auth', 'can:siteAdmin'],
       // the page sends Laravel's CSRF token, which the `web` group checks
       'csrf_middleware' => ['web'],
       'max_input_kb' => 128,
   ];
   ```

3. Add the plugin to the Filament panel with the ability that may open the
   page (a Laravel gate; the default is `access::emailsValidator`,
   `Abilities::ACCESS`):
   `$panel->plugin(\Andmemasin\EmailsValidator\Filament\EmailsValidatorPlugin::make('siteAdmin'))`.
   The host's gate decides who has the ability (`Gate::define()` or
   `Gate::before()`); use the same ability in `middleware`. The page appears
   as "Validate e-mails" in the "Tools" navigation group.
4. Publish the build-free component files (`resources/ui`) with
   `php artisan filament:assets`. A Filament host already runs it on every
   `composer install` and `update` (`@php artisan filament:upgrade` in
   `post-autoload-dump`). The files land in
   `public/js/andmemasin/emailsvalidator`.

The page passes `apiBase`, `csrfToken` and `assetBase` to the component
itself; the host sets nothing else. After a check the page shows "There were
{count} e-mail addresses that failed validation!" and "Checked {count} e-mails
in {duration}!"; `EmailsValidatorPlugin::make('siteAdmin')->displayFlashMessages(false)`
turns them off. The component texts are translated with `__()` (the package
ships `lang/et.json`; a host's own JSON catalog wins).

One address from the command line, with every check (exit code 0 when valid, 1
when not):

```bash
php artisan emailsvalidator:validate someone@example.com
``` A host without Filament can render the
`emailsvalidator::index` Blade view with non-empty values for those three and
serve `resources/ui` at `assetBase`.

The module is stateless and has no one-writer rule: **not applicable: this
module writes nothing**.

## Development

From the dev shell root, on its vendor:

```bash
docker compose exec -w /var/www/html/modules/andmemasin/emailsvalidator php php ../../../vendor/bin/phpunit --bootstrap ../../../vendor/autoload.php
docker compose exec php php vendor/bin/phpstan analyze -c modules/andmemasin/emailsvalidator/phpstan-dev.neon --memory-limit=2G
```
