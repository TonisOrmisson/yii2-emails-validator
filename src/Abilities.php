<?php

declare(strict_types=1);

namespace andmemasin\emailsvalidator;

/**
 * The ability name (a Laravel gate) the e-mails validator checks: a stable public contract, never renamed.
 * A host maps its own roles to it (`Gate::define()` or `Gate::before()`); `EmailsValidatorPlugin::make()` defaults to it.
 */
final class Abilities
{
    /** The Validate e-mails page and its API. */
    public const ACCESS = 'access::emailsValidator';
}
