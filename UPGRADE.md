# Upgrade

## 3.0 to 3.1.0

Nothing to change. Run `php artisan filament:assets` (a Filament host does it on
`composer install` and `update`) so the new component files are published.
Optional: `EmailsValidatorPlugin::make('siteAdmin')->displayFlashMessages(false)`
hides the messages after a check, as `displayFlashMessages => false` did in 2.x.
A host that checked for 419 on a CSRF failure of the API now gets 400, as in 2.x.

## 2.x to 3.0.0

3.0.0 is a Laravel-only package. The Yii2 module is removed.

### Package name

The package is renamed: `andmemasin/yii2-emails-validator` is now
`andmemasin/emails-validator`. Change the host's `composer.json`:

```bash
composer remove andmemasin/yii2-emails-validator
composer require andmemasin/emails-validator:^3.0
```

### Namespaces

The namespace root is `Andmemasin\EmailsValidator` (was
`andmemasin\emailsvalidator`), and the `laravel\` segment is gone.

| 2.x | 3.0.0 |
|-----|-------|
| `andmemasin\emailsvalidator\Abilities` | `Andmemasin\EmailsValidator\Abilities` |
| `andmemasin\emailsvalidator\laravel\EmailValidationServiceProvider` | `Andmemasin\EmailsValidator\EmailsValidatorServiceProvider` |
| `andmemasin\emailsvalidator\laravel\Http\EmailValidationController` | `Andmemasin\EmailsValidator\Http\Controllers\EmailValidationController` |
| `andmemasin\emailsvalidator\laravel\filament\EmailsValidatorPlugin` | `Andmemasin\EmailsValidator\Filament\EmailsValidatorPlugin` |
| `andmemasin\emailsvalidator\laravel\filament\Pages\ValidateEmails` | `Andmemasin\EmailsValidator\Filament\Pages\ValidateEmails` |
| `andmemasin\emailsvalidator\validation\*` | `Andmemasin\EmailsValidator\Validation\*` |
| `andmemasin\emailsvalidator\api\EmailValidationApiResponder` | removed: folded into `EmailValidationController`; `INVALID` is `EmailValidationController::INVALID` |

Unchanged: the config keys (`emailsvalidator.middleware`,
`emailsvalidator.csrf_middleware`, `emailsvalidator.max_input_kb`), the route
`POST /api/v1/email-validations` and its payloads, the view namespace
`emailsvalidator::`, the Filament plugin id `emailsvalidator`, the page slug
`validate-emails`, the ability `access::emailsValidator` and the published
asset path `public/js/andmemasin/emailsvalidator`.

### Removed Yii features

- The Yii module (`Module`, its `Bootstrap`, `EmailValidatorAsset`), its page
  `/emailsvalidator` with the server-rendered POST form, the public models
  `EmailAddress` and `EmailsValidationForm`, and the Yii API path
  `POST /emailsvalidator/api/v1/email-validations` (the OpenAPI file lists only
  `/api/v1`).
- The Yii console command `yii emailsvalidator/validate <email>`. 3.1.0 brings
  it back as `php artisan emailsvalidator:validate <email>`.

### Data migrations

None: the module has no tables and stores no class names.

### Host checklist

1. Require `andmemasin/emails-validator:^3.0` instead of
   `andmemasin/yii2-emails-validator`.
2. `bootstrap/providers.php`: replace
   `andmemasin\emailsvalidator\laravel\EmailValidationServiceProvider::class`
   with `Andmemasin\EmailsValidator\EmailsValidatorServiceProvider::class`, or
   drop the line: package discovery registers the provider. Without
   `config/emailsvalidator.php` (README step 2) the API and the page fail;
   the rest of the app boots.
3. The Filament panel: import
   `Andmemasin\EmailsValidator\Filament\EmailsValidatorPlugin`.
4. Any other reference to the old namespace (tests, API doc module lists):
   use the table above.
5. `php artisan filament:assets` (a Filament host runs it on every
   `composer install` and `update`).
