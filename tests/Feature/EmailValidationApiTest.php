<?php

declare(strict_types=1);

namespace Andmemasin\EmailsValidator\Tests\Feature;

use Andmemasin\EmailsValidator\EmailsValidatorServiceProvider;
use Andmemasin\EmailsValidator\Http\Controllers\EmailValidationController;
use Andmemasin\EmailsValidator\Http\Middleware\CsrfMismatchAsBadRequest;
use Andmemasin\EmailsValidator\Tests\TestCase;
use Andmemasin\EmailsValidator\Validation\EmailValidationService;
use Illuminate\Testing\TestResponse;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

final class EmailValidationApiTest extends TestCase
{
    private const URI = '/api/v1/email-validations';

    private const PAYLOAD = [
        'text_input' => "good@example.com\nnot-an-email",
        'check_dns' => false,
        'check_spoof' => false,
        'display_only_problems' => false,
    ];

    public function testProviderRegistersOnlyAPostRouteWithTheConfiguredMiddlewareInOrder(): void
    {
        $routes = array_values(array_filter(
            $this->app['router']->getRoutes()->getRoutes(),
            static fn ($route): bool => $route->uri() === 'api/v1/email-validations',
        ));

        self::assertCount(1, $routes);
        self::assertSame(['POST'], $routes[0]->methods());
        self::assertSame([CsrfMismatchAsBadRequest::class, 'api', 'web'], $routes[0]->middleware());
        self::assertSame(EmailValidationController::class, $routes[0]->getActionName());
    }

    public function testAMissingOrWrongCsrfTokenIs400AsTheOldApiAnswered(): void
    {
        // Laravel skips the CSRF check while unit tests run; outside them it checks it
        $this->app['env'] = 'production';

        foreach ([[], ['X-CSRF-TOKEN' => 'wrong']] as $headers) {
            $this->postJson(self::URI, self::PAYLOAD, $headers)
                ->assertStatus(400)
                ->assertExactJson(['message' => 'Unable to verify your data submission.']);
        }

        $this->withSession(['_token' => 'right'])
            ->postJson(self::URI, self::PAYLOAD, ['X-CSRF-TOKEN' => 'right'])
            ->assertOk();
    }

    public function testProviderBootsWithoutAnyConfig(): void
    {
        // package discovery boots the provider in every app that installs the package
        $this->app['config']->set('emailsvalidator', null);

        (new EmailsValidatorServiceProvider($this->app))->boot();

        $this->addToAssertionCount(1);
    }

    /** @return array<string, array{string, mixed}> */
    public static function incompleteConfig(): array
    {
        return [
            'no config file' => ['emailsvalidator', null],
            'missing middleware' => ['emailsvalidator.middleware', null],
            'empty csrf middleware' => ['emailsvalidator.csrf_middleware', []],
            'blank middleware name' => ['emailsvalidator.middleware', ['api', ' ']],
            'non-positive maximum' => ['emailsvalidator.max_input_kb', 0],
        ];
    }

    #[DataProvider('incompleteConfig')]
    public function testTheApiFailsBeforeValidatingWhenTheConfigIsIncomplete(string $key, mixed $value): void
    {
        $this->app['config']->set($key, $value);
        $this->app->forgetInstance(EmailValidationService::class);
        $this->withoutExceptionHandling();

        $this->expectException(InvalidArgumentException::class);
        $this->postJson(self::URI, self::PAYLOAD);
    }

    public function testProviderRejectsNonPositiveConfiguredMaximum(): void
    {
        $this->app['config']->set('emailsvalidator.max_input_kb', 0);
        $this->app->forgetInstance(EmailValidationService::class);

        $this->expectException(InvalidArgumentException::class);
        $this->app->make(EmailValidationService::class);
    }

    public function testTheConfiguredMaximumLimitsTheInput(): void
    {
        $this->app['config']->set('emailsvalidator.max_input_kb', 1);
        $this->app->forgetInstance(EmailValidationService::class);

        $this->postJson(self::URI, array_replace(self::PAYLOAD, ['text_input' => str_repeat('a', 1025)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('text_input');
    }

    public function testJsonBodyWinsOverConflictingQueryInput(): void
    {
        $payload = array_replace(self::PAYLOAD, ['text_input' => 'good@example.com']);

        $withoutQuery = $this->postJson(self::URI, $payload)->assertOk();
        $withQuery = $this->postJson(self::URI . '?text_input=not-an-email', $payload)->assertOk();

        self::assertSame($withoutQuery->json(), $withQuery->json());
    }

    public function testMalformedAndOverLimitInputAre422WithoutDetails(): void
    {
        $malformed = $this->postJson(self::URI, array_replace(self::PAYLOAD, ['text_input' => 123]))->assertStatus(422);
        self::assertSame(['text_input'], array_keys($malformed->json('errors')));
        self::assertStringNotContainsString('Exception', (string) $malformed->getContent());

        $this->postJson(self::URI, array_replace(self::PAYLOAD, ['text_input' => str_repeat('a', 128 * 1024 + 1)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('text_input');
    }

    public function testValidationErrorsHaveTheMessageAndFieldKeyedErrors(): void
    {
        $response = $this->postJson(self::URI, ['text_input' => '', 'check_dns' => false, 'check_spoof' => false, 'display_only_problems' => false]);

        $response->assertStatus(422)->assertExactJson([
            'message' => EmailValidationController::INVALID,
            'errors' => ['text_input' => ['The e-mail input is required.']],
        ]);
    }

    public function testMalformedRawJsonIsAGenericRequestError(): void
    {
        $this->rawPost('{"text_input":"good@example.com",')->assertStatus(422)->assertExactJson([
            'message' => 'The given data was invalid.',
            'errors' => ['request' => ['The request body must be a valid JSON object.']],
        ]);
    }

    public function testAJsonArrayBodyIsAGenericRequestError(): void
    {
        $this->rawPost('["good@example.com"]')->assertStatus(422)->assertExactJson([
            'message' => 'The given data was invalid.',
            'errors' => ['request' => ['The request body must be a valid JSON object.']],
        ]);
    }

    public function testResponseFilteringAndFieldsMatchTheJsonContract(): void
    {
        $all = $this->postJson(self::URI, self::PAYLOAD)->assertOk()->json();
        $problems = $this->postJson(self::URI, array_replace(self::PAYLOAD, ['display_only_problems' => true]))->assertOk()->json();

        self::assertSame(['data', 'meta'], array_keys($all));
        self::assertSame(['total' => 2, 'failed' => 1, 'display_only_problems' => false], $all['meta']);
        self::assertCount(2, $all['data']);
        self::assertSame(
            ['address', 'needs_trimming', 'is_valid', 'is_valid_rfc', 'is_no_rfc_warnings', 'is_valid_dns', 'is_valid_spoof_check'],
            array_keys($all['data'][0]),
        );
        self::assertSame(['total' => 2, 'failed' => 1, 'display_only_problems' => true], $problems['meta']);
        self::assertCount(1, $problems['data']);
        self::assertSame('not-an-email', $problems['data'][0]['address']);
        self::assertFalse($problems['data'][0]['is_valid']);
    }

    private function rawPost(string $body): TestResponse
    {
        return $this->call('POST', self::URI, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], $body);
    }
}
