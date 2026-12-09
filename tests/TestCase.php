<?php

declare(strict_types=1);

namespace Andmemasin\EmailsValidator\Tests;

use Andmemasin\EmailsValidator\EmailsValidatorServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/** A Laravel app with the module's provider and the config a host writes (`config/emailsvalidator.php`). */
abstract class TestCase extends Orchestra
{
    /** @return list<class-string> */
    protected function getPackageProviders($app): array
    {
        return [EmailsValidatorServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        // the `web` group encrypts cookies
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
        $app['config']->set('emailsvalidator', [
            'middleware' => ['api'],
            'csrf_middleware' => ['web'],
            'max_input_kb' => 128,
        ]);
    }
}
