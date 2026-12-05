<?php

declare(strict_types=1);

namespace App\Services\Scraping;

use App\Models\ScrapeRequest;
use App\Models\User;

class QuotaService
{
    public function planFor(User $user): string
    {
        if ($user->hasRole('admin')) {
            return 'unlimited';
        }

        return $user->plan ?? config('scraping.default_plan');
    }

    public function monthlyLimit(User $user): ?int
    {
        $limit = config('scraping.plans.'.$this->planFor($user).'.monthly_emails');

        return $limit === null ? null : (int) $limit;
    }

    public function consumedThisMonth(User $user): int
    {
        return (int) ScrapeRequest::query()
            ->where('user_id', $user->id)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('scraped_count');
    }

    public function remaining(User $user): ?int
    {
        $limit = $this->monthlyLimit($user);

        if ($limit === null) {
            return null;
        }

        return max(0, $limit - $this->consumedThisMonth($user));
    }

    public function canScrape(User $user, int $amount): bool
    {
        $remaining = $this->remaining($user);

        return $remaining === null || $amount <= $remaining;
    }
}