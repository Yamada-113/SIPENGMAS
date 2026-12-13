<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatentOutputTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_save_multiple_patent_outputs_after_uploading_progress_report(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $patents = [
            [
                'title' => 'Alat Deteksi Kualitas Air Otomatis Berbasis IoT',
                'registration_number' => 'IDP000123456',
                'status' => 'Granted',
            ],
            [
                'title' => 'Modifikasi Desain Hand-Washing Station Portable',
                'registration_number' => 'IDS000789012',
                'status' => 'Registered',
            ],
        ];

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.patents.update', $proposal), [
                'patents' => $patents,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('outputs', 2);
        $this->assertDatabaseHas('outputs', [
            'proposal_id' => $proposal->id,
            'type' => 'paten',
            'title' => 'Alat Deteksi Kualitas Air Otomatis Berbasis IoT',
            'journal_name' => 'IDP000123456',
            'status' => 'Granted',
        ]);
    }

    public function test_patent_outputs_cannot_be_saved_before_progress_report_is_uploaded(): void
    {
        [$owner, $proposal] = $this->createProposal(); // tanpa laporan kemajuan

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.patents.update', $proposal), [
                'patents' => [
                    [
                        'title' => 'Judul Paten',
                        'registration_number' => 'IDP000123456',
                        'status' => 'Pending',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'patents' => 'Luaran paten hanya dapat dicatat setelah laporan kemajuan diunggah.',
            ]);

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_saving_patent_outputs_replaces_previous_set(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.patents.update', $proposal), [
                'patents' => [
                    [
                        'title' => 'Paten Lama',
                        'registration_number' => 'IDP000111111',
                        'status' => 'Pending',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.patents.update', $proposal), [
                'patents' => [
                    [
                        'title' => 'Paten Baru',
                        'registration_number' => 'IDP000222222',
                        'status' => 'Granted',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('outputs', 1);
        $this->assertDatabaseHas('outputs', ['title' => 'Paten Baru']);
        $this->assertDatabaseMissing('outputs', ['title' => 'Paten Lama']);
    }

    public function test_patent_output_with_missing_title_or_registration_number_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.patents.update', $proposal), [
                'patents' => [
                    [
                        'title' => '',
                        'registration_number' => '',
                        'status' => 'Pending',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'patents.0.title',
                'patents.0.registration_number',
            ]);

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_patent_output_with_invalid_registration_number_characters_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.patents.update', $proposal), [
                'patents' => [
                    [
                        'title' => 'Paten Test',
                        'registration_number' => 'IDP@#$%', // karakter tidak valid
                        'status' => 'Pending',
                    ],
                ],
            ])
            ->assertSessionHasErrors('patents.0.registration_number');

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_more_than_five_patent_outputs_are_rejected(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $patents = [];
        for ($i = 1; $i <= 6; $i++) {
            $patents[] = [
                'title' => "Paten {$i}",
                'registration_number' => "IDP{$i}",
                'status' => 'Pending',
            ];
        }

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.patents.update', $proposal), [
                'patents' => $patents,
            ])
            ->assertSessionHasErrors([
                'patents' => 'Maksimal 5 luaran paten dapat disimpan.',
            ]);

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_patent_output_update_returns_json_for_api_callers(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->putJson(route('dosen.proposal.outputs.patents.update', $proposal), [
                'patents' => [
                    [
                        'title' => 'Paten API',
                        'registration_number' => 'IDP999999',
                        'status' => 'Published',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('patents.0.title', 'Paten API');
    }

    public function test_non_owner_cannot_save_patent_outputs(): void
    {
        [, $proposal] = $this->createProposalWithProgressReport();
        $otherUser = User::create(['name' => 'Lain', 'role' => 'Dosen Pengusul']);

        $this->actingAs($otherUser)
            ->put(route('dosen.proposal.outputs.patents.update', $proposal), [
                'patents' => [
                    [
                        'title' => 'Paten',
                        'registration_number' => 'IDP000123',
                        'status' => 'Pending',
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
