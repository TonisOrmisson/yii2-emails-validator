<?php

declare(strict_types=1);

namespace Andmemasin\EmailsValidator\Filament\Pages;

use Andmemasin\EmailsValidator\EmailsValidatorServiceProvider;
use Andmemasin\EmailsValidator\Filament\EmailsValidatorPlugin;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/** The `<emails-validator>` component on the e-mail validation API. */
final class ValidateEmails extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAtSymbol;

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'validate-emails';

    protected string $view = 'emailsvalidator::filament.validate-emails';

    /** The page needs the API: an incomplete config fails here rather than in the component. */
    public function mount(): void
    {
        EmailsValidatorServiceProvider::assertConfigured(app('config'));
    }

    public static function canAccess(): bool
    {
        return Gate::allows(EmailsValidatorPlugin::get()->permission);
    }

    public static function getNavigationGroup(): string
    {
        return __(EmailsValidatorPlugin::NAVIGATION_GROUP);
    }

    public static function getNavigationLabel(): string
    {
        return __('Validate e-mails');
    }

    public function getTitle(): string
    {
        return __('Bulk e-mail validation');
    }

    /** The navigation group, then the page, as the admin's other pages show their place. */
    public function getBreadcrumbs(): array
    {
        return [static::getNavigationGroup(), $this->getTitle()];
    }

    /** @return array<string, bool|string> */
    protected function getViewData(): array
    {
        return [
            'displayFlashMessages' => EmailsValidatorPlugin::get()->shouldDisplayFlashMessages(),
            'apiBase' => '/api/v1/email-validations',
            'csrfToken' => (string) csrf_token(),
            'assetBase' => asset(EmailsValidatorPlugin::ASSET_BASE),
        ];
    }
}
