<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Cache;

class WithinScrapeCooldown implements ValidationRule
{
    public static function keyFor(User $user): string
    {
        return "scrape_cooldown_{$user->id}";
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->hasRole('admin')) {
            return;
        }

        if (Cache::has(self::keyFor($user))) {
            $fail('Please wait a moment before starting another scrape.');
        }
    }
}