<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DosenMediaLinkController extends Controller
{
    /**
     * Batas maksimal tautan publikasi per kegiatan.
     */
    private const MAX_LINKS = 5;

    public function update(Request $request, Proposal $proposal)
    {
        abort_unless($request->user()->can('manageMediaLinks', $proposal), 403);

        $this->normalizeLinksInput($request);

        $validated = $request->validate([
            'links' => ['required', 'array', 'min:1', 'max:' . self::MAX_LINKS],
            'links.*' => [
                'required',
                'string',
                'max:2048',
                'distinct',
                'url',
                $this->httpsUrlRule(),
            ],
        ], [
            'links.required' => 'Minimal satu tautan publikasi media massa wajib diisi.',
            'links.array' => 'Tautan publikasi media massa tidak valid.',
            'links.min' => 'Minimal satu tautan publikasi media massa wajib diisi.',
            'links.max' => 'Maksimal ' . self::MAX_LINKS . ' tautan publikasi media massa dapat disimpan.',
            'links.*.required' => 'Tautan publikasi media massa wajib diisi.',
            'links.*.string' => 'Tautan publikasi media massa tidak valid.',
            'links.*.max' => 'Setiap tautan publikasi maksimal 2048 karakter.',
            'links.*.distinct' => 'Tautan publikasi media massa tidak boleh duplikat.',
            'links.*.url' => 'Tautan publikasi media massa harus berupa URL https yang valid.',
        ]);

        $this->ensureProposalCanReceiveMediaLinks($proposal);

        DB::transaction(function () use ($proposal, $validated): void {
            $proposal->mediaLinks()->delete();

            foreach ($validated['links'] as $url) {
                $proposal->mediaLinks()->create(['url' => $url]);
            }
        });

        $links = $proposal->mediaLinks()->get();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'links' => $links->map(fn ($link) => [
                    'id' => $link->id,
                    'url' => $link->url,
                ])->all(),
            ]);
        }

        return back()->with('success', 'Tautan publikasi media massa berhasil disimpan.');
    }

    /**
     * Skema harus benar-benar https dan host tidak kosong.
     */
    private function httpsUrlRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
                return;
            }

            $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
            $host = (string) parse_url($value, PHP_URL_HOST);

            if ($scheme !== 'https' || $host === '') {
                $fail('Tautan publikasi media massa harus berupa URL https yang valid.');
            }
        };
    }

    /**
     * Media massa hanya untuk proposal Pengabdian yang sudah Didanai.
     *
     * Catatan: gate ini keputusan sprint dan dapat berubah setelah sprint review klien.
     */
    private function ensureProposalCanReceiveMediaLinks(Proposal $proposal): void
    {
        if ($proposal->kategori !== 'Pengabdian') {
            throw ValidationException::withMessages([
                'links' => 'Tautan publikasi media massa hanya dapat disimpan untuk proposal Pengabdian.',
            ]);
        }

        if ($proposal->status_keputusan !== 'Didanai') {
            throw ValidationException::withMessages([
                'links' => 'Tautan publikasi media massa hanya dapat disimpan untuk proposal yang sudah Didanai.',
            ]);
        }
    }

    /**
     * Rapikan spasi tepi dan huruf kapital pada skema/host agar cek duplikat konsisten.
     */
    private function normalizeLinksInput(Request $request): void
    {
        $links = $request->input('links');
        if (! is_array($links)) {
            return;
        }

        $request->merge([
            'links' => array_map(function (mixed $value): mixed {
                if (! is_string($value)) {
                    return $value;
                }

                $trimmed = trim($value);

                return preg_replace_callback(
                    '/^([a-z][a-z0-9+.-]*):\/\/([^\/?#]+)/i',
                    fn (array $matches): string => strtolower($matches[1]) . '://' . strtolower($matches[2]),
                    $trimmed
                ) ?? $trimmed;
            }, $links),
        ]);
    }
}
