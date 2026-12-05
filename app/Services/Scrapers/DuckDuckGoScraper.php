<?php

declare(strict_types=1);

namespace App\Services\Scrapers;

use App\Contracts\ScraperInterface;
use App\Services\Validation\EmailValidationService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class DuckDuckGoScraper implements ScraperInterface
{
    public function __construct(
        protected ContentExtractor $extractor,
        protected EmailValidationService $validator,
    ) {}

    public function scrape(string $query, int $limit): array
    {
        $results = [];
        $processedUrls = [];

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ])->get('https://html.duckduckgo.com/html', [
                'q' => $query,
                'kl' => 'ke-en',
            ]);

            if (! $response->successful()) {
                throw new \Exception('Failed to fetch search results.');
            }

            $crawler = new Crawler($response->body());

            $links = $crawler->filter('a.result__url, a.result__snippet')->extract(['href']);

            foreach ($links as $link) {
                if (count($results) >= $limit) {
                    break;
                }

                $cleanUrl = $this->cleanDuckDuckGoUrl($link);

                if ($cleanUrl === null || in_array($cleanUrl, $processedUrls, true)) {
                    continue;
                }

                $processedUrls[] = $cleanUrl;

                // Be a good citizen: random delay to avoid IP bans
                usleep(random_int(1000000, 3000000));

                $extracted = $this->extractor->extract($cleanUrl);

                foreach ($extracted['emails'] ?? [] as $email) {
                    if (count($results) >= $limit) {
                        break;
                    }

                    if ($this->validator->isValid($email)) {
                        $results[] = [
                            'company_name' => $extracted['company_name'] ?? null,
                            'email' => $this->validator->normalize($email),
                            'phone' => $extracted['phones'][0] ?? null,
                            'source_url' => $cleanUrl,
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('Scraping failed: '.$e->getMessage());

            throw $e;
        }

        return $results;
    }

    private function cleanDuckDuckGoUrl(string $url): ?string
    {
        if (str_contains($url, '/l/?')) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $queryParams);

            if (isset($queryParams['uddg'])) {
                return urldecode((string) $queryParams['uddg']);
            }
        }

        return str_starts_with($url, 'http') ? $url : null;
    }
}