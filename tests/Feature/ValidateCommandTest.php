<?php

declare(strict_types=1);

namespace Andmemasin\EmailsValidator\Tests\Feature;

use Andmemasin\EmailsValidator\Tests\TestCase;
use ErrorException;
use PHPUnit\Framework\Attributes\DataProvider;

final class ValidateCommandTest extends TestCase
{
    public function testAValidAddressIsReportedGreenWithExitCode0(): void
    {
        // the command always checks DNS, as the old one did: a valid address needs a domain with a mail server
        if (!checkdnsrr('gmail.com', 'MX')) {
            self::markTestSkipped('needs DNS');
        }
        $this->artisan('emailsvalidator:validate', ['email' => 'someone@gmail.com'])
            ->expectsOutput('Address someone@gmail.com is valid')
            ->assertExitCode(0);
    }

    public function testAnInvalidAddressIsReportedWithExitCode1(): void
    {
        $this->artisan('emailsvalidator:validate', ['email' => 'not-an-email'])
            ->expectsOutput('Address not-an-email is not valid!')
            ->assertExitCode(1);
    }

    public function testSpacesToTrimMakeTheAddressInvalid(): void
    {
        $this->artisan('emailsvalidator:validate', ['email' => ' someone@gmail.com'])
            ->expectsOutput('Address  someone@gmail.com is not valid!')
            ->assertExitCode(1);
    }

    /** @return array<string, array{string}> */
    public static function noAddress(): array
    {
        return ['empty' => [''], 'zero, empty() as the old command' => ['0']];
    }

    #[DataProvider('noAddress')]
    public function testNoAddressThrowsAsTheOldCommandDid(string $email): void
    {
        $this->expectException(ErrorException::class);
        $this->expectExceptionMessage('need an address here!');

        $this->artisan('emailsvalidator:validate', ['email' => $email])->run();
    }
}
