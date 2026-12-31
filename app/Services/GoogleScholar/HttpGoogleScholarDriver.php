<?php

namespace App\Services\GoogleScholar;

use Illuminate\Support\Facades\Http;

class HttpGoogleScholarDriver implements GoogleScholarDriver
{
    public function fetchPublications(string $scholarId): array
    {
        $endpoint = (string) config('services.google_scholar.endpoint');
        if ($endpoint === '') {
            return [];
        }

        $response = Http::timeout(20)
            ->acceptJson()
            ->get($endpoint, array_filter([
                'id' => $scholarId,
                'api_key' => config('services.google_scholar.key'),
            ]));

        if (! $response->successful()) {
            throw new \RuntimeException('Google Scholar request failed: HTTP ' . $response->status());
        }

        $items = $response->json('publications', $response->json('items', [])) ?? [];

        return collect($items)->map(fn (array $item): array => [
            'external_id' => $item['external_id'] ?? $item['id'] ?? null,
            'title' => $item['title'] ?? '',
            'authors' => is_array($item['authors'] ?? null)
                ? implode(', ', $item['authors'])
                : ($item['authors'] ?? null),
            'venue' => $item['venue'] ?? $item['journal'] ?? null,
            'year' => $item['year'] ?? $item['publication_year'] ?? null,
            'doi' => $item['doi'] ?? null,
            'url' => $item['url'] ?? $item['link'] ?? null,
        ])->filter(fn (array $item): bool => trim((string) $item['title']) !== '')->values()->all();
    }
}
