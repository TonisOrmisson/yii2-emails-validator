<?php

declare(strict_types=1);

namespace Andmemasin\EmailsValidator\Console\Commands;

use Andmemasin\EmailsValidator\Validation\EmailValidationRequest;
use Andmemasin\EmailsValidator\Validation\EmailValidationService;
use ErrorException;
use Illuminate\Console\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;

/** One address with every check (RFC, RFC warnings, DNS, spoofing, spaces): exit code 0 when it is valid, 1 when not. */
final class ValidateCommand extends Command
{
    protected $signature = 'emailsvalidator:validate {email : the e-mail address to check}';

    protected $description = 'Validate one e-mail address';

    public function handle(EmailValidationService $service): int
    {
        $email = $this->argument('email');
        // as the old console command: "" and "0" are no address
        if (!is_string($email) || empty($email)) {
            throw new ErrorException('need an address here!');
        }
        $result = $service->validate(new EmailValidationRequest($email, true, true, false))->results[0]
            ?? throw new ErrorException('need an address here!');

        $shown = OutputFormatter::escape($email);
        if ($result->is_valid) {
            $this->line("<fg=green;options=bold>Address {$shown} is valid</>");
            return self::SUCCESS;
        }
        $this->line("<fg=red;options=bold>Address {$shown} is not valid!</>");
        return self::FAILURE;
    }
}
