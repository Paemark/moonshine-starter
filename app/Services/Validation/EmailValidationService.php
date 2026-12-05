<?php

declare(strict_types=1);

namespace App\Services\Validation;

class EmailValidationService
{
    /** @var array<string, bool> */
    private array $dnsCache = [];

    private const DISPOSABLE_DOMAINS = [
        'mailinator.com', 'guerrillamail.com', '10minutemail.com',
        'tempmail.com', 'throwawaymail.com', 'yopmail.com',
        'getnada.com', 'sharklasers.com', 'mailnesia.com', 'trashmail.com',
    ];

    private const ROLE_PREFIXES = [
        'info', 'sales', 'support', 'admin', 'contact', 'hello', 'office',
        'enquiries', 'inquiries', 'help', 'billing', 'hr', 'jobs', 'careers',
        'marketing', 'media', 'press',
    ];

    public function normalize(string $email): string
    {
        return strtolower(trim($email));
    }

    public function hasValidSyntax(string $email): bool
    {
        return filter_var($this->normalize($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    public function domainCanReceiveMail(string $email): bool
    {
        $email = $this->normalize($email);
        $pos = strrpos($email, '@');

        if ($pos === false) {
            return false;
        }

        $domain = substr($email, $pos + 1);

        if ($domain === '') {
            return false;
        }

        return $this->dnsCache[$domain] ??= (@checkdnsrr($domain, 'MX') || @checkdnsrr($domain, 'A'));
    }

    public function isDisposable(string $email): bool
    {
        $email = $this->normalize($email);
        $pos = strrpos($email, '@');

        if ($pos === false) {
            return false;
        }

        return in_array(substr($email, $pos + 1), self::DISPOSABLE_DOMAINS, true);
    }

    public function isRoleBased(string $email): bool
    {
        $local = explode('@', $this->normalize($email))[0];

        return in_array($local, self::ROLE_PREFIXES, true);
    }

    public function isValid(string $email): bool
    {
        return $this->hasValidSyntax($email)
            && ! $this->isDisposable($email)
            && $this->domainCanReceiveMail($email);
    }

    /**
     * @return array{email: string, valid: bool, disposable: bool, role_based: bool}
     */
    public function inspect(string $email): array
    {
        $email = $this->normalize($email);

        return [
            'email' => $email,
            'valid' => $this->isValid($email),
            'disposable' => $this->isDisposable($email),
            'role_based' => $this->isRoleBased($email),
        ];
    }

    /**
     * @param  list<string>  $emails
     * @return list<string>
     */
    public function filterValid(array $emails): array
    {
        return array_values(array_unique(array_filter(
            array_map($this->normalize(...), $emails),
            fn (string $email): bool => $this->isValid($email),
        )));
    }
}