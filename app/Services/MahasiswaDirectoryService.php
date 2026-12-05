<?php

namespace App\Services;

use LdapRecord\Container;

class MahasiswaDirectoryService
{
    public function findByNpm(array $npms): array
    {
        $npms = array_values(array_unique($npms));
        if ($npms === []) {
            return [];
        }

        $entries = Container::getConnection('default')
            ->query()
            ->whereIn('description', $npms)
            ->get();

        $students = [];
        foreach ($entries as $entry) {
            $npm = $this->firstValue($entry['description'] ?? null);
            if ($npm === null) {
                continue;
            }

            $name = $this->firstValue($entry['displayname'] ?? null)
                ?? $this->firstValue($entry['cn'] ?? null)
                ?? 'Nama Tidak Ditemukan';

            $students[$npm] = $name;
        }

        return $students;
    }

    private function firstValue(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
