<?php

declare(strict_types=1);

use Andmemasin\EmailsValidator\Http\Controllers\EmailValidationController;
use Andmemasin\EmailsValidator\Http\Middleware\CsrfMismatchAsBadRequest;
use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Route;

/** @var Repository $config */
$config = Container::getInstance()->make('config');

Route::post('api/v1/email-validations', EmailValidationController::class)
    ->middleware(array_merge(
        [CsrfMismatchAsBadRequest::class],
        (array) $config->get('emailsvalidator.middleware'),
        (array) $config->get('emailsvalidator.csrf_middleware'),
    ));
