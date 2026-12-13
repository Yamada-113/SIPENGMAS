<?php

namespace Tests\Feature;

use App\Models\Output;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutputRecapTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_output_recap(): void
    {
        [$owner, $proposal] = $this->createProposalWithOutputs();
        $admin = $this->createUser('Admin');

        $this->actingAs($admin)
            ->getJson(route('admin.rekapitulasi.output_recap', $proposal))
            ->assertOk()
            ->assertJsonPath('proposal.id', $proposal->id)
            ->assertJsonPath('recap.0.type', 'jurnal')
            ->assertJsonPath('recap.0.is_collected', true)
            ->assertJsonPath('recap.0.total', 2)
            ->assertJsonPath('recap.1.type', 'manuskrip')
            ->assertJsonPath('recap.1.is_collected', true)
            ->assertJsonPath('recap.1.total', 1)
            ->assertJsonPath('recap.2.type', 'paten')
            ->assertJsonPath('recap.2.is_collected', true)
            ->assertJsonPath('recap.2.total', 1);
    }

    public function test_active_penanggung_jawab_can_view_output_recap(): void
    {
        [$owner, $proposal] = $this->createProposalWithOutputs();
        $penanggungJawab = $this->createUser('Dosen Penanggung Jawab');
        $proposal->update(['penanggung_jawab_id' => $penanggungJawab->id]);

        $this->actingAs($penanggungJawab)
            ->getJson(route('admin.rekapitulasi.output_recap', $proposal))
            ->assertOk()
            ->assertJsonPath('recap.0.is_collected', true);
    }

    public function test_penanggung_jawab_not_assigned_cannot_view_output_recap(): void
    {
        [$owner, $proposal] = $this->createProposalWithOutputs();
        $otherPj = $this->createUser('Dosen Penanggung Jawab');

        $this->actingAs($otherPj)
            ->getJson(route('admin.rekapitulasi.output_recap', $proposal))
            ->assertForbidden();
    }

    public function test_proposal_owner_cannot_view_output_recap(): void
    {
        [$owner, $proposal] = $this->createProposalWithOutputs();

        $this->actingAs($owner)
            ->getJson(route('admin.rekapitulasi.output_recap', $proposal))
            ->assertForbidden();
    }

    public function test_approved_member_cannot_view_output_recap(): void
    {
        [$owner, $proposal] = $this->createProposalWithOutputs();
        $member = $this->createUser('Dosen', 'Anggota Disetujui', ['nidn' => '112233']);
        $proposal->anggotaDosen()->create([
            'nidn' => '112233',
            'nama' => 'Anggota Disetujui',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
            'is_approved_dosen' => 1,
        ]);

        $this->actingAs($member)
            ->getJson(route('admin.rekapitulasi.output_recap', $proposal))
            ->assertForbidden();
    }

    public function test_guest_cannot_view_output_recap(): void
    {
        [, $proposal] = $this->createProposalWithOutputs();

        $this->getJson(route('admin.rekapitulasi.output_recap', $proposal))
            ->assertUnauthorized();
    }

    public function test_output_recap_shows_zero_when_no_outputs(): void
    {
        [$owner, $proposal] = $this->createProposal(); // tanpa outputs
        $admin = $this->createUser('Admin');

        $this->actingAs($admin)
            ->getJson(route('admin.rekapitulasi.output_recap', $proposal))
            ->assertOk()
            ->assertJsonPath('recap.0.type', 'jurnal')
            ->assertJsonPath('recap.0.is_collected', false)
            ->assertJsonPath('recap.0.total', 0)
            ->assertJsonPath('recap.1.type', 'manuskrip')
            ->assertJsonPath('recap.1.is_collected', false)
            ->assertJsonPath('recap.1.total', 0)
            ->assertJsonPath('recap.2.type', 'paten')
            ->assertJsonPath('recap.2.is_collected', false)
            ->assertJsonPath('recap.2.total', 0);
    }

    private function createProposalWithOutputs(): array
    {
        [$owner, $proposal] = $this->createProposal();

        // Buat progress report dulu supaya proposal memenuhi syarat
        $proposal->progressReports()->create([
            'uploaded_by' => $owner->id,
            'original_name' => 'laporan-kemajuan.pdf',
            'file_path' => 'progress-reports/1/laporan.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ]);

        // Jurnal
        $proposal->outputs()->create([
            'uploaded_by' => $owner->id,
            'type' => 'jurnal',
            'title' => 'Artikel Jurnal 1',
            'journal_name' => 'Jurnal Ilmiah',
            'status' => 'Published',
            'url_or_doi' => 'https://doi.org/10.1234/test1',
        ]);
        $proposal->outputs()->create([
            'uploaded_by' => $owner->id,
            'type' => 'jurnal',
            'title' => 'Artikel Jurnal 2',
            'journal_name' => 'Jurnal Lain',
            'status' => 'Accepted',
            'url_or_doi' => 'https://doi.org/10.1234/test2',
        ]);

        // Manuskrip
        $proposal->outputs()->create([
            'uploaded_by' => $owner->id,
            'type' => 'manuskrip',
            'title' => 'Manuskrip 1',
            'journal_name' => null,
            'status' => 'Draft',
            'url_or_doi' => null,
        ]);

        // Paten
        $proposal->outputs()->create([
            'uploaded_by' => $owner->id,
            'type' => 'paten',
            'title' => 'Paten 1',
            'journal_name' => 'IDP000123',
            'status' => 'Granted',
            'url_or_doi' => null,
        ]);

        return [$owner, $proposal];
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

    private function createUser(string $role, string $name = '', array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $name ?: $role,
            'role' => $role,
        ], $attributes));
    }
}
