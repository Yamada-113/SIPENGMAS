<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManuscriptOutputTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_save_multiple_manuscript_outputs_after_uploading_progress_report(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $manuscripts = [
            [
                'title' => 'Pengembangan Sistem Pendukung Keputusan Pengabdian',
                'status' => 'Draft',
            ],
            [
                'title' => 'Analisis Kebutuhan Pelatihan Digital Desa',
                'status' => 'Review',
            ],
        ];

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.manuscripts.update', $proposal), [
                'manuscripts' => $manuscripts,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('outputs', 2);
        $this->assertDatabaseHas('outputs', [
            'proposal_id' => $proposal->id,
            'type' => 'manuskrip',
            'title' => 'Pengembangan Sistem Pendukung Keputusan Pengabdian',
            'status' => 'Draft',
        ]);
    }

    public function test_manuscript_outputs_cannot_be_saved_before_progress_report_is_uploaded(): void
    {
        [$owner, $proposal] = $this->createProposal(); // tanpa laporan kemajuan

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.manuscripts.update', $proposal), [
                'manuscripts' => [
                    [
                        'title' => 'Judul Manuskrip',
                        'status' => 'Draft',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'manuscripts' => 'Luaran manuskrip hanya dapat dicatat setelah laporan kemajuan diunggah.',
            ]);

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_saving_manuscript_outputs_replaces_previous_set(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.manuscripts.update', $proposal), [
                'manuscripts' => [
                    [
                        'title' => 'Manuskrip Lama',
                        'status' => 'Draft',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.manuscripts.update', $proposal), [
                'manuscripts' => [
                    [
                        'title' => 'Manuskrip Baru',
                        'status' => 'Submitted',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('outputs', 1);
        $this->assertDatabaseHas('outputs', ['title' => 'Manuskrip Baru']);
        $this->assertDatabaseMissing('outputs', ['title' => 'Manuskrip Lama']);
    }

    public function test_manuscript_output_with_missing_title_or_status_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.manuscripts.update', $proposal), [
                'manuscripts' => [
                    [
                        'title' => '',
                        'status' => '',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'manuscripts.0.title',
                'manuscripts.0.status',
            ]);

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_more_than_five_manuscript_outputs_are_rejected(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $manuscripts = [];
        for ($i = 1; $i <= 6; $i++) {
            $manuscripts[] = [
                'title' => "Manuskrip {$i}",
                'status' => 'Draft',
            ];
        }

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.manuscripts.update', $proposal), [
                'manuscripts' => $manuscripts,
            ])
            ->assertSessionHasErrors([
                'manuscripts' => 'Maksimal 5 luaran manuskrip dapat disimpan.',
            ]);

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_manuscript_output_update_returns_json_for_api_callers(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->putJson(route('dosen.proposal.outputs.manuscripts.update', $proposal), [
                'manuscripts' => [
                    [
                        'title' => 'Manuskrip API',
                        'status' => 'Submitted',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('manuscripts.0.title', 'Manuskrip API');
    }

    public function test_non_owner_cannot_save_manuscript_outputs(): void
    {
        [, $proposal] = $this->createProposalWithProgressReport();
        $otherUser = User::create(['name' => 'Lain', 'role' => 'Dosen Pengusul']);

        $this->actingAs($otherUser)
            ->put(route('dosen.proposal.outputs.manuscripts.update', $proposal), [
                'manuscripts' => [
                    [
                        'title' => 'Manuskrip',
                        'status' => 'Draft',
                    ],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('outputs', 0);
    }

    private function createProposal(): array
    {
        $owner = User::create(['name' => 'Owner', 'role' => 'Dosen Pengusul']);
        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => 'Pengabdian',
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
        ]);

        return [$owner, $proposal];
    }

    private function createProposalWithProgressReport(): array
    {
        [$owner, $proposal] = $this->createProposal();

        $proposal->progressReports()->create([
            'uploaded_by' => $owner->id,
            'original_name' => 'laporan-kemajuan.pdf',
            'file_path' => 'progress-reports/1/laporan.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ]);

        return [$owner, $proposal];
    }
}
