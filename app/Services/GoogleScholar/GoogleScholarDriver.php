<?php

namespace App\Services\GoogleScholar;

interface GoogleScholarDriver
{
    /**
     * Mengembalikan daftar publikasi ternormalisasi:
     * external_id, title, authors, venue, year, doi, url.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchPublications(string $scholarId): array;
}
