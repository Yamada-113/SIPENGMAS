<?php

namespace App\Services\GoogleScholar;

class FakeGoogleScholarDriver implements GoogleScholarDriver
{
    /** @var array<int, array<string, mixed>> */
    public static array $fixtures = [];

    public function fetchPublications(string $scholarId): array
    {
        return self::$fixtures[$scholarId] ?? [];
    }
}
