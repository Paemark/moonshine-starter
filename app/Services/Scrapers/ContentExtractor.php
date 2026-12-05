<?php

declare(strict_types=1);

namespace App\Services\Scrapers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ContentExtractor
{
    /**
     * @return array<string, mixed>
     */
    public function extract(string $url): array
    {
        try {
            // Use a standard desktop user agent to avoid basic bot blocking
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            ])->timeout(10)->get($url);

            if (!$response->successful()) {
                return [];
            }

            $html = $response->body();
            
            // Extract Emails (Standard RFC 5322 simplified regex)
            preg_match_all('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $html, $emailMatches);
            $emails = array_unique($emailMatches[0]);

            // Extract Phone Numbers (Focus on Kenyan +254 and general formats)
            preg_match_all('/(?:\+?254|0)?[17]\d{8,9}|(?:\+\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/', $html, $phoneMatches);
            $phones = array_unique($phoneMatches[0]);

            // Attempt to guess company name from <title> or <h1>
            $companyName = null;
            if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $titleMatch)) {
                $companyName = strip_tags($titleMatch[1]);
                $companyName = preg_replace('/\s*[\|\-]\s*.*/', '', $companyName); // Clean up " - Home" etc.
            }

            return [
                'company_name' => Str::limit(trim($companyName ?? ''), 100),
                'emails' => $emails,
                'phones' => $phones,
            ];

        } catch (\Exception $e) {
            // Log error in production, fail silently for this URL to keep job running
            return [];
        }
    }
}