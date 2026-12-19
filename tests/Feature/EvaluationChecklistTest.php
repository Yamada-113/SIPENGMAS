<?php

namespace Tests\Feature;

use App\Models\EvaluationChecklist;
use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluationChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_penanggung_jawab_can_save_evaluation(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems([
                    'kelengkapan_luaran' => 'tidak_sesuai',
                ]),
                'catatan' => 'Luaran masih perlu dilengkapi.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.checklist.1.nilai', 'tidak_sesuai')
            ->assertJsonPath('data.catatan', 'Luaran masih perlu dilengkapi.')
            ->assertJsonPath('data.evaluator.id', $penanggungJawab->id)
            ->assertJsonPath('data.ringkasan.sesuai', 4)
            ->assertJsonPath('data.ringkasan.tidak_sesuai', 1)
            ->assertJsonPath('data.ringkasan.terisi', 5)
            ->assertJsonPath('data.ringkasan.persentase', 80);

        $this->assertDatabaseHas('evaluation_checklists', [
            'proposal_id' => $proposal->id,
            'evaluator_id' => $penanggungJawab->id,
            'catatan' => 'Luaran masih perlu dilengkapi.',
        ]);

        $evaluation = $proposal->evaluationChecklists()->firstOrFail();
        $this->assertSame('tidak_sesuai', $evaluation->checklist_items['kelengkapan_luaran']);
        $this->assertSame('sesuai', $evaluation->checklist_items['kesesuaian_pelaksanaan']);
    }

    public function test_saving_again_updates_the_evaluation_instead_of_creating_duplicates(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems(),
                'catatan' => 'Catatan pertama.',
            ])
            ->assertOk();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems([
                    'manfaat_sasaran' => 'tidak_sesuai',
                ]),
                'catatan' => 'Catatan kedua.',
            ])
            ->assertOk();

        $this->assertDatabaseCount('evaluation_checklists', 1);

        $evaluation = $proposal->evaluationChecklists()->firstOrFail();
        $this->assertSame('tidak_sesuai', $evaluation->checklist_items['manfaat_sasaran']);
        $this->assertSame('Catatan kedua.', $evaluation->catatan);
    }

    public function test_catatan_is_optional(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems(),
            ])
            ->assertOk()
            ->assertJsonPath('data.catatan', null);
    }

    public function test_every_checklist_item_is_required(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();
        $items = $this->validItems();
        unset($items['kelengkapan_luaran']);

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $items,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('checklist_items.kelengkapan_luaran');

        $this->assertDatabaseCount('evaluation_checklists', 0);
    }

    public function test_invalid_checklist_value_is_rejected(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems([
                    'kelengkapan_luaran' => 'baik',
                ]),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('checklist_items.kelengkapan_luaran');

        $this->assertDatabaseCount('evaluation_checklists', 0);
    }

    public function test_unknown_checklist_item_is_rejected(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems([
                    'butir_tidak_dikenal' => 'sesuai',
                ]),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('checklist_items');

        $this->assertDatabaseCount('evaluation_checklists', 0);
    }

    public function test_checklist_must_be_an_array(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => 'sesuai',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('checklist_items');
    }

    public function test_catatan_cannot_exceed_5000_characters(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems(),
                'catatan' => str_repeat('a', 5001),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('catatan');
    }

    public function test_proposal_owner_cannot_submit_evaluation(): void
    {
        [, $proposal] = $this->createEvaluatedProposal();
        $owner = $proposal->user;

        $this->actingAs($owner)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems(),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('evaluation_checklists', 0);
    }

    public function test_penanggung_jawab_not_assigned_to_the_proposal_cannot_submit_evaluation(): void
    {
        [, $proposal] = $this->createEvaluatedProposal();
        $otherPenanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Lain');

        $this->actingAs($otherPenanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems(),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('evaluation_checklists', 0);
    }

    public function test_admin_cannot_submit_evaluation(): void
    {
        [, $proposal] = $this->createEvaluatedProposal();
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems(),
            ])
            ->assertForbidden();
    }

    public function test_guest_cannot_submit_evaluation(): void
    {
        [, $proposal] = $this->createEvaluatedProposal();

        $this->put(route('api.penanggung_jawab.evaluation.update', $proposal), [
            'checklist_items' => $this->validItems(),
        ])->assertRedirect(route('login'));
    }

    public function test_assigned_penanggung_jawab_can_view_evaluation_state(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->getJson(route('api.penanggung_jawab.evaluation.show', $proposal))
            ->assertOk()
            ->assertJsonPath('proposal.judul', 'Kegiatan Evaluasi')
            ->assertJsonPath('evaluator.id', $penanggungJawab->id)
            ->assertJsonPath('catatan', null)
            ->assertJsonCount(5, 'checklist')
            ->assertJsonPath('checklist.0.key', 'kesesuaian_pelaksanaan')
            ->assertJsonPath('checklist.0.nilai', null)
            ->assertJsonPath('ringkasan.terisi', 0)
            ->assertJsonPath('ringkasan.persentase', 0);

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems(),
                'catatan' => 'Sudah sesuai.',
            ])
            ->assertOk();

        $this->actingAs($penanggungJawab)
            ->getJson(route('api.penanggung_jawab.evaluation.show', $proposal))
            ->assertOk()
            ->assertJsonPath('checklist.0.nilai', 'sesuai')
            ->assertJsonPath('catatan', 'Sudah sesuai.')
            ->assertJsonPath('ringkasan.terisi', 5)
            ->assertJsonPath('ringkasan.persentase', 100);
    }

    public function test_penanggung_jawab_not_assigned_to_the_proposal_cannot_view_evaluation(): void
    {
        [, $proposal] = $this->createEvaluatedProposal();
        $otherPenanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Lain');

        $this->actingAs($otherPenanggungJawab)
            ->getJson(route('api.penanggung_jawab.evaluation.show', $proposal))
            ->assertForbidden();
    }

    public function test_new_penanggung_jawab_starts_with_an_empty_evaluation(): void
    {
        [$previousPenanggungJawab, $proposal] = $this->createEvaluatedProposal();

        EvaluationChecklist::create([
            'proposal_id' => $proposal->id,
            'evaluator_id' => $previousPenanggungJawab->id,
            'checklist_items' => $this->validItems(),
            'catatan' => 'Evaluasi PJ sebelumnya.',
        ]);

        $newPenanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Baru');
        $proposal->update(['penanggung_jawab_id' => $newPenanggungJawab->id]);

        $this->actingAs($newPenanggungJawab)
            ->getJson(route('api.penanggung_jawab.evaluation.show', $proposal))
            ->assertOk()
            ->assertJsonPath('evaluator.id', $newPenanggungJawab->id)
            ->assertJsonPath('checklist.0.nilai', null)
            ->assertJsonPath('catatan', null);

        $this->assertDatabaseCount('evaluation_checklists', 1);
    }

    public function test_percentage_is_zero_when_all_items_do_not_comply(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems([
                    'kesesuaian_pelaksanaan' => 'tidak_sesuai',
                    'kelengkapan_luaran' => 'tidak_sesuai',
                    'kesesuaian_anggaran' => 'tidak_sesuai',
                    'kelengkapan_dokumentasi' => 'tidak_sesuai',
                    'manfaat_sasaran' => 'tidak_sesuai',
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('data.ringkasan.sesuai', 0)
            ->assertJsonPath('data.ringkasan.tidak_sesuai', 5)
            ->assertJsonPath('data.ringkasan.persentase', 0);
    }

    public function test_percentage_is_recalculated_when_checklist_changes(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems([
                    'kelengkapan_luaran' => 'tidak_sesuai',
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('data.ringkasan.persentase', 80);

        $this->actingAs($penanggungJawab)
            ->getJson(route('api.penanggung_jawab.evaluation.show', $proposal))
            ->assertOk()
            ->assertJsonPath('ringkasan.persentase', 80);

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems(),
            ])
            ->assertOk()
            ->assertJsonPath('data.ringkasan.persentase', 100);

        $this->actingAs($penanggungJawab)
            ->getJson(route('api.penanggung_jawab.evaluation.show', $proposal))
            ->assertOk()
            ->assertJsonPath('ringkasan.persentase', 100);
    }

    public function test_percentage_ignores_evaluation_from_previous_penanggung_jawab(): void
    {
        [$previousPenanggungJawab, $proposal] = $this->createEvaluatedProposal();

        EvaluationChecklist::create([
            'proposal_id' => $proposal->id,
            'evaluator_id' => $previousPenanggungJawab->id,
            'checklist_items' => $this->validItems(),
            'catatan' => 'Evaluasi PJ sebelumnya.',
        ]);

        $newPenanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Baru');
        $proposal->update(['penanggung_jawab_id' => $newPenanggungJawab->id]);

        $this->actingAs($newPenanggungJawab)
            ->getJson(route('api.penanggung_jawab.evaluation.show', $proposal))
            ->assertOk()
            ->assertJsonPath('ringkasan.persentase', 0);

        $this->actingAs($newPenanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => $this->validItems([
                    'kelengkapan_luaran' => 'tidak_sesuai',
                    'kesesuaian_anggaran' => 'tidak_sesuai',
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('data.ringkasan.persentase', 60);
    }

    public function test_percentage_uses_configured_total_for_partial_saved_items(): void
    {
        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        EvaluationChecklist::create([
            'proposal_id' => $proposal->id,
            'evaluator_id' => $penanggungJawab->id,
            'checklist_items' => [
                'kesesuaian_pelaksanaan' => 'sesuai',
            ],
        ]);

        $this->actingAs($penanggungJawab)
            ->getJson(route('api.penanggung_jawab.evaluation.show', $proposal))
            ->assertOk()
            ->assertJsonPath('ringkasan.total', 5)
            ->assertJsonPath('ringkasan.terisi', 1)
            ->assertJsonPath('ringkasan.sesuai', 1)
            ->assertJsonPath('ringkasan.persentase', 20);
    }

    public function test_percentage_is_rounded_to_nearest_integer(): void
    {
        config(['sipengmas.evaluation_checklist_items' => [
            'butir_a' => 'Butir A',
            'butir_b' => 'Butir B',
            'butir_c' => 'Butir C',
        ]]);

        [$penanggungJawab, $proposal] = $this->createEvaluatedProposal();

        $this->actingAs($penanggungJawab)
            ->putJson(route('api.penanggung_jawab.evaluation.update', $proposal), [
                'checklist_items' => [
                    'butir_a' => 'sesuai',
                    'butir_b' => 'sesuai',
                    'butir_c' => 'tidak_sesuai',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.ringkasan.total', 3)
            ->assertJsonPath('data.ringkasan.persentase', 67);
    }

    private function createEvaluatedProposal(): array
    {
        $owner = $this->createUser('Dosen Pengusul', 'Dosen Pengusul');
        $penanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Kegiatan');

        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'penanggung_jawab_id' => $penanggungJawab->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => 'Pengabdian',
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
        ]);

        ProposalCoreIdentitas::create([
            'proposal_id' => $proposal->id,
            'judul' => 'Kegiatan Evaluasi',
            'abstrak' => 'Abstrak kegiatan.',
            'keyword' => 'kegiatan',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Umum',
        ]);

        return [$penanggungJawab, $proposal->fresh()];
    }

    private function validItems(array $overrides = []): array
    {
        $items = [];

        foreach (array_keys(config('sipengmas.evaluation_checklist_items')) as $key) {
            $items[$key] = 'sesuai';
        }

        return array_merge($items, $overrides);
    }

    private function createUser(string $role, string $name): User
    {
        return User::create([
            'name' => $name,
            'role' => $role,
        ]);
    }
}
