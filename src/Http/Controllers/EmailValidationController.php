<?php

declare(strict_types=1);

namespace Andmemasin\EmailsValidator\Http\Controllers;

use Andmemasin\EmailsValidator\EmailsValidatorServiceProvider;
use Andmemasin\EmailsValidator\Validation\EmailValidationException;
use Andmemasin\EmailsValidator\Validation\EmailValidationReport;
use Andmemasin\EmailsValidator\Validation\EmailValidationRequest;
use Andmemasin\EmailsValidator\Validation\EmailValidationResult;
use Andmemasin\EmailsValidator\Validation\EmailValidationService;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class EmailValidationController
{
    /** The `message` of every 422, as the other modules' APIs answer `{message, errors}`. */
    public const INVALID = 'The given data was invalid.';

    public function __construct(
        private readonly EmailValidationService $service,
        private readonly Repository $config,
    ) {
    }

    public function __invoke(Request $request): JsonResponse
    {
        // before any input is read: without its configured middleware the route would be unprotected
        EmailsValidatorServiceProvider::assertConfigured($this->config);
        try {
            $payload = $this->decodeJsonObject($request->getContent());
            $validationRequest = EmailValidationRequest::fromArray($payload);
            return new JsonResponse($this->success(
                $this->service->validate($validationRequest),
                $validationRequest->displayOnlyProblems,
            ));
        } catch (EmailValidationException $exception) {
            return new JsonResponse(['message' => self::INVALID, 'errors' => $exception->errors()], 422);
        }
    }

    /** @return array{data: list<array<string, bool|string>>, meta: array{total: int, failed: int, display_only_problems: bool}} */
    private function success(EmailValidationReport $report, bool $displayOnlyProblems): array
    {
        $results = $displayOnlyProblems ? $report->failing_results : $report->results;

        return [
            'data' => array_map($this->result(...), $results),
            'meta' => [
                'total' => $report->total,
                'failed' => $report->failed,
                'display_only_problems' => $displayOnlyProblems,
            ],
        ];
    }

    /** @return array<string, bool|string> */
    private function result(EmailValidationResult $result): array
    {
        return [
            'address' => $result->address,
            'needs_trimming' => $result->needs_trimming,
            'is_valid' => $result->is_valid,
            'is_valid_rfc' => $result->is_valid_rfc,
            'is_no_rfc_warnings' => $result->is_no_rfc_warnings,
            'is_valid_dns' => $result->is_valid_dns,
            'is_valid_spoof_check' => $result->is_valid_spoof_check,
        ];
    }

    /** @return array<string, mixed> */
    private function decodeJsonObject(string $body): array
    {
        try {
            $decoded = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $decoded = null;
        }

        if (!$decoded instanceof \stdClass) {
            throw new EmailValidationException([
                'request' => ['The request body must be a valid JSON object.'],
            ]);
        }

        return (array) $decoded;
    }
}
