<?php

declare(strict_types=1);

namespace Andmemasin\EmailsValidator;

use Andmemasin\EmailsValidator\Console\Commands\ValidateCommand;
use Andmemasin\EmailsValidator\Validation\EmailValidationService;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

final class EmailsValidatorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EmailValidationService::class, function ($app): EmailValidationService {
            $max = $app['config']->get('emailsvalidator.max_input_kb', 128);
            if (!is_int($max) || $max <= 0) {
                throw new InvalidArgumentException('emailsvalidator.max_input_kb must be a positive integer.');
            }
            return new EmailValidationService($max * 1024);
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'emailsvalidator');
        $this->loadJsonTranslationsFrom(__DIR__ . '/../lang');
        if ($this->app->runningInConsole()) {
            $this->commands([ValidateCommand::class]);
        }
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
    }

    /**
     * Throws unless `config/emailsvalidator.php` is complete. The API and the page call it, not boot(): package discovery
     * runs this provider in every app that installs the package, and a missing config must not stop the whole app.
     */
    public static function assertConfigured(Repository $config): void
    {
        self::configuredMiddleware($config, 'emailsvalidator.middleware');
        self::configuredMiddleware($config, 'emailsvalidator.csrf_middleware');
        $max = $config->get('emailsvalidator.max_input_kb', 128);
        if (!is_int($max) || $max <= 0) {
            throw new InvalidArgumentException('emailsvalidator.max_input_kb must be a positive integer.');
        }
    }

    /** @return list<string> */
    private static function configuredMiddleware(Repository $config, string $key): array
    {
        $value = $config->get($key);
        if (is_string($value) && trim($value) !== '') {
            return [$value];
        }
        if (!is_array($value) || $value === []) {
            throw new InvalidArgumentException($key . ' must contain at least one middleware.');
        }
        foreach ($value as $middleware) {
            if (!is_string($middleware) || trim($middleware) === '') {
                throw new InvalidArgumentException($key . ' must contain non-empty middleware names.');
            }
        }
        return array_values($value);
    }
}
