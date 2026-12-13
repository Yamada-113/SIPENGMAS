<?php

namespace App\Http\Controllers\WakilDekan3;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Models\VerificationChecklist;
use App\Services\NotificationFlowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdministrativeVerificationController extends Controller
{
    private const CHECKLIST_ITEMS = [
        'lembar_pengesahan' => 'Lembar pengesahan',
        'format_template' => 'Format template',
        'identitas_tim' => 'Identitas tim',
        'rab' => 'RAB',
        'lampiran' => 'Lampiran',
        'mitra_sasaran' => 'Mitra sasaran',
    ];

    public function page(Proposal $proposal): View
    {
        $this->ensureAwaitingVerification($proposal);

        $proposal->load([
            'identitas',
            'skemaRef',
            'user',
            'anggotaDosen',
            'anggotaMahasiswa',
            'verificationChecklist',
        ]);

        return view('shared.administrative_verification', [
            'proposal' => $proposal,
            'checklistItems' => self::CHECKLIST_ITEMS,
            'team' => collect([
                (object) [
                    'nama' => $proposal->user?->name ?? 'Pengusul',
                    'peran' => 'Ketua Pengusul',
                ],
            ])->merge($proposal->anggotaDosen)->merge($proposal->anggotaMahasiswa),
        ]);
    }

    public function show(Proposal $proposal): JsonResponse
    {
        $this->ensureAwaitingVerification($proposal);

        $proposal->load(['identitas', 'skemaRef', 'user', 'verificationChecklist']);
        $savedChecklist = $proposal->verificationChecklist?->checklist_items ?? [];
        $checklist = [];

        foreach (self::CHECKLIST_ITEMS as $key => $label) {
            $checklist[] = [
                'key' => $key,
                'label' => $label,
                'hasil' => $savedChecklist[$key] ?? null,
            ];
        }

        return response()->json([
            'proposal' => [
                'id' => $proposal->id,
                'judul' => $proposal->identitas?->judul,
                'skema' => $proposal->skemaRef?->nama,
                'tahun' => $proposal->tahun_pelaksanaan,
                'status' => 'Menunggu Verifikasi',
                'pengusul' => $proposal->user?->name,
            ],
            'checklist' => $checklist,
            'hasil' => $proposal->verificationChecklist?->hasil,
            'catatan_revisi' => $proposal->verificationChecklist?->catatan_revisi,
            'verified_by' => $proposal->verificationChecklist?->verified_by,
            'verified_at' => $proposal->verificationChecklist?->updated_at,
        ]);
    }

    public function store(Request $request, Proposal $proposal): JsonResponse
    {
        $messages = [
            'checklist_items.required' => 'Checklist pemeriksaan wajib dilengkapi.',
            'checklist_items.array' => 'Format checklist pemeriksaan tidak valid.',
            'hasil.required' => 'Pilih hasil pemeriksaan administrasi.',
            'hasil.in' => 'Hasil pemeriksaan tidak valid.',
            'catatan_revisi.required_if' => 'Catatan alasan revisi wajib diisi jika hasil Tidak Lulus (Revisi).',
            'catatan_revisi.string' => 'Catatan alasan revisi harus berupa teks.',
            'catatan_revisi.max' => 'Catatan alasan revisi maksimal 5000 karakter.',
        ];

        foreach (self::CHECKLIST_ITEMS as $key => $label) {
            $messages["checklist_items.$key.required"] = "Pilih hasil pemeriksaan untuk item $label.";
            $messages["checklist_items.$key.in"] = "Hasil pemeriksaan untuk item $label tidak valid.";
        }

        $validated = $request->validate([
            'checklist_items' => ['required', 'array:'.implode(',', array_keys(self::CHECKLIST_ITEMS))],
            'hasil' => ['required', 'in:lulus,revisi'],
            'catatan_revisi' => ['required_if:hasil,revisi', 'nullable', 'string', 'max:5000'],
            ...collect(array_keys(self::CHECKLIST_ITEMS))
                ->mapWithKeys(fn (string $key): array => ["checklist_items.$key" => ['required', 'in:sesuai,tidak_sesuai']])
                ->all(),
        ], $messages);

        if ($validated['hasil'] === 'lulus' && in_array('tidak_sesuai', $validated['checklist_items'], true)) {
            throw ValidationException::withMessages([
                'checklist_items' => 'Semua item checklist harus Sesuai untuk menetapkan hasil Lulus.',
            ]);
        }

        $previousHasil = $proposal->verificationChecklist?->hasil;

        $verification = DB::transaction(function () use ($request, $proposal, $validated): VerificationChecklist {
            $lockedProposal = Proposal::query()->lockForUpdate()->findOrFail($proposal->id);
            $this->ensureAwaitingVerification($lockedProposal);

            return VerificationChecklist::query()->updateOrCreate(
                ['proposal_id' => $lockedProposal->id],
                [
                    'checklist_items' => $validated['checklist_items'],
                    'hasil' => $validated['hasil'],
                    'catatan_revisi' => $validated['hasil'] === 'revisi' ? $validated['catatan_revisi'] : null,
                    'verified_by' => $request->user()->id,
                ]
            );
        });

        NotificationFlowService::administrationVerified($proposal, $verification->hasil, $previousHasil);

        return response()->json([
            'message' => 'Hasil pemeriksaan administrasi berhasil disimpan.',
            'data' => [
                'proposal_id' => $verification->proposal_id,
                'checklist_items' => $verification->checklist_items,
                'hasil' => $verification->hasil,
                'catatan_revisi' => $verification->catatan_revisi,
                'verified_by' => $verification->verified_by,
                'verified_at' => $verification->updated_at,
            ],
        ]);
    }

    private function ensureAwaitingVerification(Proposal $proposal): void
    {
        abort_unless((int) $proposal->status_progress === 1, 403, 'Proposal tidak sedang menunggu verifikasi administrasi.');
    }
}
