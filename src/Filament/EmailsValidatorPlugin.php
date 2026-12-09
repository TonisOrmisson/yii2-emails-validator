<?php

declare(strict_types=1);

namespace Andmemasin\EmailsValidator\Filament;

use Andmemasin\EmailsValidator\Abilities;
use Andmemasin\EmailsValidator\Filament\Pages\ValidateEmails;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Assets\Css;

/**
 * The e-mail validator page for a Laravel host's Filament panel: `$panel->plugin(EmailsValidatorPlugin::make())`.
 * Needs `filament/filament` in the host (only suggested here) and `EmailsValidatorServiceProvider` (API and view).
 */
final class EmailsValidatorPlugin implements Plugin
{
    /** The default ability of the page; the host's API middleware should ask the same one. */
    public const ACCESS_PERMISSION = Abilities::ACCESS;

    /** Where `php artisan filament:assets` publishes the `<emails-validator>` files, the view's assetBase. */
    public const ASSET_BASE = 'js/andmemasin/emailsvalidator';

    /** Navigation group of the page; the host translates it. */
    public const NAVIGATION_GROUP = 'Tools';

    /** Whether the page shows the "failed" and "checked in" messages after a check (the old module's displayFlashMessages). */
    private bool $flash_messages = true;

    private function __construct(public readonly string $permission)
    {
    }

    public function displayFlashMessages(bool $display = true): self
    {
        $this->flash_messages = $display;
        return $this;
    }

    public function shouldDisplayFlashMessages(): bool
    {
        return $this->flash_messages;
    }

    /** @param string $permission the ability (Laravel gate) that may open the page */
    public static function make(string $permission = self::ACCESS_PERMISSION): self
    {
        return new self($permission);
    }

    public static function get(): self
    {
        $plugin = Filament::getCurrentOrDefaultPanel()->getPlugin('emailsvalidator');
        assert($plugin instanceof self);
        return $plugin;
    }

    public function getId(): string
    {
        return 'emailsvalidator';
    }

    public function register(Panel $panel): void
    {
        $resources = dirname(__DIR__, 2) . '/resources/ui';
        // the component and its CSS side by side under one base (the view's assetBase);
        // Css assets only because they accept a public path, none is loaded by Filament itself
        $panel->assets(array_map(
            static fn (string $file): Css => Css::make($file, $resources . '/' . $file)
                ->relativePublicPath(self::ASSET_BASE . '/' . $file)
                ->loadedOnRequest(),
            ['emails-validator.js', 'emails-validator.css'],
        ), 'andmemasin/emailsvalidator');
        $panel->pages([ValidateEmails::class]);
    }

    public function boot(Panel $panel): void
    {
    }
}
