<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EvaluationChecklist;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluationChecklistController extends Controller
{
    /**
     * Daftar butir evaluasi yang dapat diisi penanggung jawab.
     */
    private function checklistItems(): array
    {
        return (array) config('sipengmas.evaluation_checklist_items', []);
    }

    public function show(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('submitEvaluation', $proposal), 403);

        $evaluation = $this->evaluationFor($proposal, $request->user());
        $proposal->loadMissing(['identitas', 'user']);

        return response()->json($this->payload($proposal, $evaluation, $request->user()));
    }

    public function update(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('submitEvaluation', $proposal), 403);

        $items = $this->checklistItems();
        $messages = [
            'checklist_items.required' => 'Checklist evaluasi wajib dilengkapi.',
            'checklist_items.array' => 'Format checklist evaluasi tidak valid.',
            'catatan.string' => 'Catatan evaluasi harus berupa teks.',
            'catatan.max' => 'Catatan evaluasi maksimal 5000 karakter.',
        ];

        foreach ($items as $key => $label) {
            $messages["checklist_items.$key.required"] = "Pilih hasil evaluasi untuk butir $label.";
            $messages["checklist_items.$key.in"] = "Hasil evaluasi untuk butir $label tidak valid.";
        }

        $validated = $request->validate([
            'checklist_items' => ['required', 'array:'.implode(',', array_keys($items))],
            'catatan' => ['nullable', 'string', 'max:5000'],
            ...collect(array_keys($items))
                ->mapWithKeys(fn (string $key): array => [
                    "checklist_items.$key" => ['required', 'in:sesuai,tidak_sesuai'],
                ])
                ->all(),
        ], $messages);

        $evaluation = DB::transaction(function () use ($proposal, $request, $validated): EvaluationChecklist {
            return EvaluationChecklist::query()->updateOrCreate(
                [
                    'proposal_id' => $proposal->id,
                    'evaluator_id' => $request->user()->id,
                ],
                [
                    'checklist_items' => $validated['checklist_items'],
                    'catatan' => $validated['catatan'] ?? null,
                ]
            );
        });

        $proposal->loadMissing(['identitas', 'user']);

        return response()->json([
            'success' => true,
            'message' => 'Evaluasi kegiatan berhasil disimpan.',
            'data' => $this->payload($proposal, $evaluation, $request->user()),
        ]);
    }

    private function evaluationFor(Proposal $proposal, User $evaluator): ?EvaluationChecklist
    {
        return $proposal->evaluationChecklists()
            ->where('evaluator_id', $evaluator->id)
            ->first();
    }

    private function payload(Proposal $proposal, ?EvaluationChecklist $evaluation, User $evaluator): array
    {
        $saved = $evaluation?->checklist_items ?? [];
        $checklist = collect($this->checklistItems())
            ->map(fn (string $label, string $key): array => [
                'key' => $key,
                'label' => $label,
                'nilai' => $saved[$key] ?? null,
            ])
            ->values();

        return [
            'proposal' => [
                'id' => $proposal->id,
                'judul' => $proposal->identitas?->judul,
                'pengusul' => $proposal->user?->name,
            ],
            'evaluator' => [
                'id' => $evaluator->id,
                'name' => $evaluator->name,
            ],
            'checklist' => $checklist->all(),
            'catatan' => $evaluation?->catatan,
            'ringkasan' => [
                'total' => $checklist->count(),
                'terisi' => $checklist->whereNotNull('nilai')->count(),
                'sesuai' => $checklist->where('nilai', 'sesuai')->count(),
                'tidak_sesuai' => $checklist->where('nilai', 'tidak_sesuai')->count(),
                'persentase' => $checklist->count() > 0
                    ? (int) round($checklist->where('nilai', 'sesuai')->count() / $checklist->count() * 100)
                    : 0,
            ],
            'dievaluasi_pada' => $evaluation?->updated_at,
        ];
    }
}
