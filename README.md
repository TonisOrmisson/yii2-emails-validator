# Yii2 e-mails validator

This package provides a stateless bulk e-mail validation module. It uses the
existing Egulias RFC, RFC-warning, DNS, and spoof checks and does not write
email addresses, validation history, or any other data to a database.

## Yii2

Register the module as `emailsvalidator` and configure its existing
`accessPermissionName`, `maxInputKB` (128 by default), and
`displayFlashMessages` settings. The legacy `/emailsvalidator` page, public
`EmailAddress` and `EmailsValidationForm` models, console command, defaults,
and direct POST rendering remain available. GET renders the accessible native
`<emails-validator>` component; POST remains the server-rendered compatibility
path.

The package Composer bootstrap automatically registers one protected POST
endpoint:

```
POST /emailsvalidator/api/v1/email-validations
```

Hosts that load the source directly, such as the dev app, must instead merge
`andmemasin\\emailsvalidator\\Module::apiRouteRules()` into their application
URL rules. This registers the same endpoint; do not register an additional
unprefixed Yii route.

The endpoint accepts `text_input`, `check_dns`, `check_spoof`, and
`display_only_problems`, and returns the documented `200` result or `422`
field-error response. The OpenAPI 3.1 document is at
`resources/openapi/email-validation-v1.json`.

## Optional Laravel adapter

The Laravel adapter loads no Yii class: `yiisoft/yii2` is only suggested, so a
Laravel host installs no Yii package. The page needs `laravel/framework` and
`filament/filament` in the host. A host takes four steps:

1. Register the provider in `bootstrap/providers.php`:
   `andmemasin\emailsvalidator\laravel\EmailValidationServiceProvider::class`.
   It registers the API route `POST /api/v1/email-validations` and the views.
2. Add `config/emailsvalidator.php`. Both middleware lists are required and
   must not be empty; the route takes them in this order. `max_input_kb` is
   optional (a positive integer, 128 when absent).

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
   page (a Laravel gate; the default is `access::emailsValidator`, the Yii
   module's `accessPermissionName`):
   `$panel->plugin(\andmemasin\emailsvalidator\laravel\filament\EmailsValidatorPlugin::make('siteAdmin'))`.
   The host's gate decides who has the ability (`Gate::define()` or
   `Gate::before()`); use the same ability in `middleware`. The page appears
   as "Validate e-mails" in the "Tools" navigation group.
4. Publish the build-free component files (`resources/ui`) with
   `php artisan filament:assets`. A Filament host already runs it on every
   `composer install` and `update` (`@php artisan filament:upgrade` in
   `post-autoload-dump`). The files land in
   `public/js/andmemasin/emailsvalidator`.

The page passes `apiBase`, `csrfToken` and `assetBase` to the component
itself; the host sets nothing else. A host without Filament can render the
`emailsvalidator::index` Blade view with non-empty values for those three and
serve `resources/ui` at `assetBase`.

The Laravel adapter keeps its existing protected `POST /api/v1/email-validations`
route. The module is stateless and has no one-writer rule: **not applicable:
this module writes nothing**.
