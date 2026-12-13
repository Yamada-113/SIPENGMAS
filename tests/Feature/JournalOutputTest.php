<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JournalOutputTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_save_multiple_journal_outputs_after_uploading_progress_report(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $journals = [
            [
                'title' => 'Sistem Informasi Pengabdian Masyarakat Berbasis Web',
                'journal_name' => 'Jurnal Teknologi dan Inovasi',
                'status' => 'Published',
                'url_or_doi' => 'https://doi.org/10.1234/jti.2026.01',
            ],
            [
                'title' => 'Pelatihan Literasi Digital UMKM',
                'journal_name' => 'Jurnal Pengabdian Nusantara',
                'status' => 'Accepted',
                'url_or_doi' => 'https://jpn.ac.id/article/view/99',
            ],
        ];

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.journals.update', $proposal), [
                'journals' => $journals,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('outputs', 2);
        $this->assertDatabaseHas('outputs', [
            'proposal_id' => $proposal->id,
            'type' => 'jurnal',
            'title' => 'Sistem Informasi Pengabdian Masyarakat Berbasis Web',
            'journal_name' => 'Jurnal Teknologi dan Inovasi',
            'status' => 'Published',
            'url_or_doi' => 'https://doi.org/10.1234/jti.2026.01',
        ]);
    }

    public function test_journal_outputs_cannot_be_saved_before_progress_report_is_uploaded(): void
    {
        [$owner, $proposal] = $this->createProposal(); // tanpa laporan kemajuan

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.journals.update', $proposal), [
                'journals' => [
                    [
                        'title' => 'Judul Jurnal',
                        'journal_name' => 'Nama Jurnal',
                        'status' => 'Published',
                        'url_or_doi' => 'https://doi.org/10.1234/test',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'journals' => 'Luaran jurnal hanya dapat dicatat setelah laporan kemajuan diunggah.',
            ]);

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_saving_journal_outputs_replaces_previous_set(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.journals.update', $proposal), [
                'journals' => [
                    [
                        'title' => 'Jurnal Lama',
                        'journal_name' => 'Jurnal A',
                        'status' => 'Published',
                        'url_or_doi' => 'https://doi.org/10.1234/old',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.journals.update', $proposal), [
                'journals' => [
                    [
                        'title' => 'Jurnal Baru',
                        'journal_name' => 'Jurnal B',
                        'status' => 'Accepted',
                        'url_or_doi' => 'https://doi.org/10.1234/new',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('outputs', 1);
        $this->assertDatabaseHas('outputs', ['title' => 'Jurnal Baru']);
        $this->assertDatabaseMissing('outputs', ['title' => 'Jurnal Lama']);
    }

    public function test_journal_output_with_missing_title_or_journal_name_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.journals.update', $proposal), [
                'journals' => [
                    [
                        'title' => '',
                        'journal_name' => '',
                        'status' => 'Published',
                        'url_or_doi' => 'https://doi.org/10.1234/test',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'journals.0.title',
                'journals.0.journal_name',
            ]);

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_journal_output_with_invalid_url_or_doi_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.journals.update', $proposal), [
                'journals' => [
                    [
                        'title' => 'Judul Artikel',
                        'journal_name' => 'Nama Jurnal',
                        'status' => 'Published',
                        'url_or_doi' => 'bukan-url-atau-doi',
                    ],
                ],
            ])
            ->assertSessionHasErrors('journals.0.url_or_doi');

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_more_than_five_journal_outputs_are_rejected(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $journals = [];
        for ($i = 1; $i <= 6; $i++) {
            $journals[] = [
                'title' => "Artikel {$i}",
                'journal_name' => 'Jurnal Ilmiah',
                'status' => 'Published',
                'url_or_doi' => "https://doi.org/10.1234/{$i}",
            ];
        }

        $this->actingAs($owner)
            ->put(route('dosen.proposal.outputs.journals.update', $proposal), [
                'journals' => $journals,
            ])
            ->assertSessionHasErrors([
                'journals' => 'Maksimal 5 luaran jurnal dapat disimpan.',
            ]);

        $this->assertDatabaseCount('outputs', 0);
    }

    public function test_journal_output_update_returns_json_for_api_callers(): void
    {
        [$owner, $proposal] = $this->createProposalWithProgressReport();

        $this->actingAs($owner)
            ->putJson(route('dosen.proposal.outputs.journals.update', $proposal), [
                'journals' => [
                    [
                        'title' => 'Artikel API',
                        'journal_name' => 'Jurnal API',
                        'status' => 'Published',
                        'url_or_doi' => 'https://doi.org/10.1234/api',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('journals.0.title', 'Artikel API');
    }

    public function test_non_owner_cannot_save_journal_outputs(): void
    {
        [, $proposal] = $this->createProposalWithProgressReport();
        $otherUser = User::create(['name' => 'Lain', 'role' => 'Dosen Pengusul']);

        $this->actingAs($otherUser)
            ->put(route('dosen.proposal.outputs.journals.update', $proposal), [
                'journals' => [
                    [
                        'title' => 'Artikel',
                        'journal_name' => 'Jurnal',
                        'status' => 'Published',
                        'url_or_doi' => 'https://doi.org/10.1234/test',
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
