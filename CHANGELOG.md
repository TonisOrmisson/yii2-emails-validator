# Changelog

## 3.1.0 - 2026-12-09

Restores the features of the 2.x Yii module that 3.0 left out.

- Artisan command `emailsvalidator:validate {email}` (was `yii emailsvalidator/validate`): every check on one address, green "Address X is valid" with exit code 0, red "Address X is not valid!" with exit code 1; an empty address or "0" throws `ErrorException('need an address here!')` as before. It calls the same `EmailValidationService` as the API.
- The page component as the old page: an "Input" card with a Show/hide button (the input is hidden after results and shown again after an error), a row number column, every space in an address highlighted, the DNS and spoof columns only when that check ran, the old labels and hints ("One e-mail address per line", "Checking DNS will increase processing time"), and after a check the two messages "There were {count} e-mail addresses that failed validation!" (only with failures) and "Checked {count} e-mails in {duration}!".
- The line "0" is left out of the page's results and counts, as the old page did; the API still returns it.
- `EmailsValidatorPlugin::make()->displayFlashMessages(false)` turns the two messages off (the old `displayFlashMessages`; on by default).
- Translations: every component text goes through `__()` in the Blade view; the package ships `lang/et.json` (loaded with `loadJsonTranslationsFrom`, a host's own `lang/et.json` wins).
- A missing or wrong CSRF token on `POST /api/v1/email-validations` answers 400 `{"message": "Unable to verify your data submission."}` as the 2.x API did, not Laravel's 419 (`Http\Middleware\CsrfMismatchAsBadRequest`, first in the route's middleware). Documented in the OpenAPI file.

## 3.0.1 - 2026-12-09

- An incomplete `config/emailsvalidator.php` (missing, empty or blank middleware, non-positive `max_input_kb`) no longer stops the app at boot: package discovery runs the provider in every app that installs the package. The API (before it reads any input) and the Filament page throw the same `InvalidArgumentException` instead (`EmailsValidatorServiceProvider::assertConfigured()`). A complete config works as before.

## 3.0.0 - 2026-12-09

Laravel-only major; see `UPGRADE.md`.

- Package renamed `andmemasin/yii2-emails-validator` to `andmemasin/emails-validator`; requires `illuminate/*` ^13.
- Namespace root `Andmemasin\EmailsValidator` with the standard Laravel package layout: `EmailsValidatorServiceProvider` (package discovery), `Http\Controllers\`, `Filament\`, `Validation\`, `routes/api.php`, `resources/views/`. The `laravel\` segment is gone.
- `EmailValidationApiResponder` folded into `EmailValidationController` (`EmailValidationController::INVALID`); the API answers as before.
- Removed: the Yii module, its page and POST form, models, asset bundle, Yii API path `/emailsvalidator/api/v1/email-validations`, the console command `yii emailsvalidator/validate`, and the Yii server in the OpenAPI file.
- Tests: PHPUnit with Orchestra Testbench instead of Codeception.

## 2.5.1 - 2026-12-07

- The Laravel bulk e-mail validation page (`/validate-emails`) shows its content in a Filament section (a card), as the other admin pages do, instead of directly on the page background.

## 2.5.0 - 2026-12-02

- `yiisoft/yii2` moved from `require` to `suggest` (and `require-dev`): the Laravel adapter (provider, API controller, Filament plugin and page) loads no Yii class, so a Laravel host installs no Yii package. A Yii host requires `yiisoft/yii2` in its own root (every Yii application does); nothing else changes. A test runs the adapter in a process where any Yii class load fails.
- README: the exact Laravel host steps (provider, `config/emailsvalidator.php`, plugin and its ability, `php artisan filament:assets`).

## 2.4.2 - 2026-12-02

- The Laravel bulk e-mail validation page shows breadcrumbs (Tools > Bulk e-mail validation), as the other admin pages do.

## 2.4.1 - 2026-11-25

- Composer dist archives leave out tests, docs and development tool and CI configuration (`.gitattributes` `export-ignore`); nothing the module needs at runtime changes.

## 2.4.0 - 2026-11-20

- API v1 (breaking): the request body names are snake_case as in every other v1 API: `text_input`, `check_dns`, `check_spoof`, `display_only_problems` (were `textInput`, `checkDNS`, `checkSpoof`, `displayOnlyProblems`); a 422 names the fields the same way (`errors.text_input`). `EmailValidationRequest::fromArray()` reads the new names, `EmailValidationService` reports `text_input`; the Yii form keeps its `textInput` field (`SiteController` maps the error). The `<emails-validator>` component sends the new names; OpenAPI updated.
- API v1: a 422 answers `{"message": "The given data was invalid.", "errors": {...}}`, the error shape of the other modules' APIs (was `{"errors"}` only; `errors` is unchanged), on Laravel and Yii (`EmailValidationApiResponder::INVALID`). The OpenAPI file lists the base paths as the other modules do (`servers`: `/api/v1` for Laravel, `/emailsvalidator/api/v1` for Yii; the path is `/email-validations`; URLs are unchanged) and names the operation `emailValidation.store` (was `validateEmailAddresses`).

## 2.3.0 - 2026-11-19

- The ability name is a stable public contract: new `Abilities::ACCESS` (`access::emailsValidator`), never renamed; a host maps its own roles to it through its RBAC or Gate. The Yii `accessPermissionName` default and `EmailsValidatorPlugin::ACCESS_PERMISSION` are this constant; nothing changes in what is checked.

## 2.2.0 - 2026-11-19

- Filament admin: new `laravel\filament\EmailsValidatorPlugin` (`$panel->plugin(EmailsValidatorPlugin::make())`; `filament/filament` is only suggested) with the page `Pages\ValidateEmails` (`/admin/validate-emails`, Tools > Validate e-mails, as the Yii sidebar), which mounts `<emails-validator>` through the `emailsvalidator::index` view on the Laravel e-mail validation API. The page asks the Yii `accessPermissionName` default `access::emailsValidator` (`EmailsValidatorPlugin::make($item)` for another item); the host should put the same item on the API (`emailsvalidator.middleware`, e.g. `can:access::emailsValidator`). `php artisan filament:assets` publishes the component and its CSS to `public/js/andmemasin/emailsvalidator/`.
- `<emails-validator>` draws its own textarea and button borders, which a host's CSS reset (Filament's Tailwind preflight) removed.
