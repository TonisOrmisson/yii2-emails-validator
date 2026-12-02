<?php

declare(strict_types=1);

namespace andmemasin\emailsvalidator;

use Codeception\Test\Unit;

/** A Laravel host installs no Yii (`yiisoft/yii2` is only suggested): the adapter must load and answer without a Yii class. */
final class LaravelAdapterWithoutYiiTest extends Unit
{
    public function testTheLaravelAdapterLoadsNoYiiClass(): void
    {
        // a process of its own: this suite has loaded Yii already
        // PHP's own notices to stderr: stdout holds only the script's answer
        exec(escapeshellarg(PHP_BINARY) . ' -d display_errors=stderr -d display_startup_errors=0 '
            . escapeshellarg(dirname(__DIR__, 2) . '/_support/laravel-without-yii.php') . ' 2>/dev/null', $output, $code);
        self::assertSame('OK', trim(implode("\n", $output)));
        self::assertSame(0, $code);
    }
}
