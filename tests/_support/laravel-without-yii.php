<?php

declare(strict_types=1);

/**
 * Run in its own PHP process by LaravelAdapterWithoutYiiTest: loads the Laravel adapter's classes and validates
 * e-mails through its controller while any Yii class load fails. Prints "OK" or the reason.
 */

use andmemasin\emailsvalidator\api\EmailValidationApiResponder;
use andmemasin\emailsvalidator\laravel\Http\EmailValidationController;
use andmemasin\emailsvalidator\validation\EmailValidationService;
use Illuminate\Http\Request;

require __DIR__ . '/vendor.php';

if (class_exists('Yii', false)) {
    echo 'Yii was loaded by the Composer autoload files, the check cannot run.';
    exit(1);
}
spl_autoload_register(static function (string $class): void {
    if ($class === 'Yii' || str_starts_with($class, 'yii\\')) {
        throw new LogicException('The Laravel adapter loaded the Yii class ' . $class);
    }
}, true, true);

try {
    $source = dirname(__DIR__, 2) . '/src/';
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source . 'laravel', FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        $path = $file->getPathname();
        // the route file is a script for a booted app; the Filament classes need the host's Filament
        if (!str_ends_with($path, '.php') || str_contains($path, '/routes/') || str_contains($path, '/views/')
            || (str_contains($path, '/filament/') && !class_exists(Filament\Pages\Page::class))) {
            continue;
        }
        $class = 'andmemasin\\emailsvalidator\\' . str_replace('/', '\\', substr($path, strlen($source), -4));
        if (!class_exists($class)) {
            throw new LogicException("$class did not load.");
        }
    }

    $controller = new EmailValidationController(new EmailValidationService(), new EmailValidationApiResponder());
    $request = Request::create('/api/v1/email-validations', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'],
        json_encode(['text_input' => "a@example.com\nnot-an-address", 'check_dns' => false, 'check_spoof' => false, 'display_only_problems' => false]));
    $response = $controller($request);
    if ($response->getStatusCode() !== 200) {
        throw new LogicException('The controller answered ' . $response->getStatusCode() . ': ' . $response->getContent());
    }
} catch (Throwable $exception) {
    echo $exception->getMessage();
    exit(1);
}
echo 'OK';
