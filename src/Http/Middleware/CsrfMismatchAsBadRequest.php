<?php

declare(strict_types=1);

namespace Andmemasin\EmailsValidator\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpFoundation\Response;

/**
 * A missing or wrong CSRF token answers 400 "Unable to verify your data submission." as the API always did,
 * not Laravel's 419. The route runs it before the CSRF middleware, which the router renders into a response.
 */
final class CsrfMismatchAsBadRequest
{
    public const MESSAGE = 'Unable to verify your data submission.';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (($response->exception ?? null) instanceof TokenMismatchException) {
            return new JsonResponse(['message' => self::MESSAGE], 400);
        }
        return $response;
    }
}
