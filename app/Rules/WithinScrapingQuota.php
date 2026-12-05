<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\User;
use App\Services\Scraping\QuotaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class WithinScrapingQuota implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        $quota = app(QuotaService::class);

        if (! $quota->canScrape($user, (int) $value)) {
            $remaining = $quota->remaining($user);

            $fail("You have {$remaining} emails left this month on your current plan. Reduce the target or upgrade your plan.");
        }
    }
}