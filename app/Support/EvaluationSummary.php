<?php

namespace App\Support;

class EvaluationSummary
{
    /**
     * Daftar butir evaluasi beserta labelnya.
     */
    public static function items(): array
    {
        return (array) config('sipengmas.evaluation_checklist_items', []);
    }

    /**
     * Ringkasan checklist yang dipakai bersama oleh endpoint evaluasi dan
     * detail proposal. Butir terpenuhi dihitung dari nilai "sesuai".
     */
    public static function summarize(?array $saved): array
    {
        $saved ??= [];

        $total = 0;
        $terisi = 0;
        $sesuai = 0;
        $tidakSesuai = 0;

        foreach (array_keys(self::items()) as $key) {
            $total++;
            $value = $saved[$key] ?? null;

            if ($value === null) {
                continue;
            }

            $terisi++;

            if ($value === 'sesuai') {
                $sesuai++;
            } elseif ($value === 'tidak_sesuai') {
                $tidakSesuai++;
            }
        }

        return [
            'total' => $total,
            'terisi' => $terisi,
            'sesuai' => $sesuai,
            'tidak_sesuai' => $tidakSesuai,
            'persentase' => $total > 0 ? (int) round($sesuai / $total * 100) : 0,
        ];
    }
}
