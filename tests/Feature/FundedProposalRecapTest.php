<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalCoreBiaya;
use App\Models\ProposalCoreIdentitas;
use App\Models\Skala;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FundedProposalRecapTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_RECAP_ROUTE = 'admin.statistik.list';

    private const WAKIL_DEKAN_RECAP_ROUTE = 'wakil_dekan3.statistik.list';

    public function test_admin_and_wakil_dekan_3_can_view_total_anggaran_on_existing_history_pages(): void
    {
        $this->withoutVite();
        $this->createFundedProposal('Kegiatan Didanai 2026', 'Ketua Satu', 1_500_000, 2026, 1, 'Skema Penelitian');
        $this->createFundedProposal('Kegiatan Didanai 2025', 'Ketua Dua', 2_500_000, 2025, 2, 'Skema Pengabdian');

        $this->actingAs($this->createUser('Admin'))
            ->get(route(self::ADMIN_RECAP_ROUTE, 'proposal_didanai'))
            ->assertOk()
            ->assertSee('Daftar Proposal Didanai')
            ->assertSee('Total Anggaran')
            ->assertSee('Rp 4.000.000')
            ->assertSee('2 proposal didanai');

        $this->actingAs($this->createUser('Wakil Dekan 3'))
            ->get(route(self::WAKIL_DEKAN_RECAP_ROUTE, 'proposal_disetujui'))
            ->assertOk()
            ->assertSee('Riwayat Proposal Disetujui')
            ->assertSee('Total Anggaran')
            ->assertSee('Rp 4.000.000')
            ->assertSee('2 proposal didanai')
            ->assertSee('Semua tahun');
    }

    public function test_other_roles_are_forbidden_from_both_history_pages(): void
    {
        $this->withoutVite();
        $this->createFundedProposal('Kegiatan Didanai 2026', 'Ketua Satu');

        foreach (['Dosen Pengusul', 'Dosen', 'Dekan', 'Kepala Pusat 1', 'Wakil Rektor 3'] as $role) {
            $user = $this->createUser($role);

            $this->actingAs($user)
                ->get(route(self::ADMIN_RECAP_ROUTE, 'proposal_didanai'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route(self::WAKIL_DEKAN_RECAP_ROUTE, 'proposal_disetujui'))
                ->assertForbidden();
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route(self::ADMIN_RECAP_ROUTE, 'proposal_didanai'))
            ->assertRedirect(route('login'));

        $this->get(route(self::WAKIL_DEKAN_RECAP_ROUTE, 'proposal_disetujui'))
            ->assertRedirect(route('login'));
    }

    public function test_only_funded_proposals_are_listed_with_complete_columns_and_total_budget(): void
    {
        $this->withoutVite();
        $this->createFundedProposal('Kegiatan A', 'Ketua A', 1_500_000, 2026, 1, 'Skema Penelitian');
        $this->createFundedProposal('Kegiatan B', 'Ketua B', 2_500_000, 2025, 2, 'Skema Pengabdian');
        $this->createFundedProposal('Kegiatan Ditolak', 'Ketua C', 9_000_000, 2026, 1, 'Skema Penelitian', 'Tidak Didanai');
        $this->createFundedProposal('Kegiatan Menunggu', 'Ketua D', 8_000_000, 2026, 1, 'Skema Penelitian', null);

        $this->actingAs($this->createUser('Admin'))
            ->get(route(self::ADMIN_RECAP_ROUTE, 'proposal_didanai'))
            ->assertOk()
            ->assertSee('Kegiatan A')
            ->assertSee('Ketua A')
            ->assertSee('Prodi - Teknik Informatika')
            ->assertSee('Rp 1.500.000')
            ->assertSee('Kegiatan B')
            ->assertSee('Ketua B')
            ->assertSee('Prodi - Perpustakaan &amp; Sains Informasi', false)
            ->assertSee('Rp 2.500.000')
            ->assertSee('Rp 4.000.000')
            ->assertSee('2026')
            ->assertSee('2025')
            ->assertDontSee('Kegiatan Ditolak')
            ->assertDontSee('Kegiatan Menunggu');

        $this->actingAs($this->createUser('Wakil Dekan 3'))
            ->get(route(self::WAKIL_DEKAN_RECAP_ROUTE, 'proposal_disetujui'))
            ->assertOk()
            ->assertSee('Kegiatan A')
            ->assertSee('Ketua A')
            ->assertSee('Skema Penelitian')
            ->assertSee('Rp 1.500.000')
            ->assertSee('Kegiatan B')
            ->assertSee('Ketua B')
            ->assertSee('Skema Pengabdian')
            ->assertSee('Rp 2.500.000')
            ->assertSee('Rp 4.000.000')
            ->assertSee('2026')
            ->assertSee('2025')
            ->assertDontSee('Kegiatan Ditolak')
            ->assertDontSee('Kegiatan Menunggu');
    }

    public function test_total_anggaran_can_be_filtered_by_year(): void
    {
        $this->withoutVite();
        $this->createFundedProposal('Kegiatan 2026 Satu', 'Ketua A', 1_000_000, 2026);
        $this->createFundedProposal('Kegiatan 2026 Dua', 'Ketua B', 2_000_000, 2026);
        $this->createFundedProposal('Kegiatan 2025', 'Ketua C', 3_000_000, 2025);

        foreach ([
            [self::ADMIN_RECAP_ROUTE, 'proposal_didanai', 'Admin'],
            [self::WAKIL_DEKAN_RECAP_ROUTE, 'proposal_disetujui', 'Wakil Dekan 3'],
        ] as [$routeName, $kategori, $role]) {
            $user = $this->createUser($role);

            $this->actingAs($user)
                ->get(route($routeName, [$kategori, 'year' => 2026]))
                ->assertOk()
                ->assertSee('Rp 3.000.000')
                ->assertSee('2 proposal didanai')
                ->assertDontSee('Kegiatan 2025');

            $this->actingAs($user)
                ->get(route($routeName, [$kategori, 'year' => 2025]))
                ->assertOk()
                ->assertSee('Rp 3.000.000')
                ->assertSee('1 proposal didanai')
                ->assertSee('Kegiatan 2025');

            $this->actingAs($user)
                ->get(route($routeName, [$kategori, 'year' => 2024]))
                ->assertOk()
                ->assertSee('Rp 0')
                ->assertSee('Belum ada proposal didanai');
        }
    }

    public function test_total_anggaran_covers_all_rows_across_pages(): void
    {
        $this->withoutVite();
        foreach (range(1, 12) as $index) {
            $this->createFundedProposal('Kegiatan '.$index, 'Ketua '.$index, 1_000_000, 2026);
        }

        foreach ([
            [self::ADMIN_RECAP_ROUTE, 'proposal_didanai', 'Admin'],
            [self::WAKIL_DEKAN_RECAP_ROUTE, 'proposal_disetujui', 'Wakil Dekan 3'],
        ] as [$routeName, $kategori, $role]) {
            $this->actingAs($this->createUser($role))
                ->get(route($routeName, [$kategori, 'per_page' => 2]))
                ->assertOk()
                ->assertSee('Rp 12.000.000')
                ->assertSee('12 proposal didanai');
        }
    }

    public function test_empty_history_shows_the_expected_empty_state_message(): void
    {
        $this->withoutVite();
        $this->createFundedProposal('Kegiatan Tidak Didanai', 'Ketua A', 1_000_000, 2026, 1, 'Skema Penelitian', 'Tidak Didanai');

        foreach ([
            [self::ADMIN_RECAP_ROUTE, 'proposal_didanai', 'Admin'],
            [self::WAKIL_DEKAN_RECAP_ROUTE, 'proposal_disetujui', 'Wakil Dekan 3'],
        ] as [$routeName, $kategori, $role]) {
            $this->actingAs($this->createUser($role))
                ->get(route($routeName, $kategori))
                ->assertOk()
                ->assertSee('Total Anggaran')
                ->assertSee('Rp 0')
                ->assertSee('Belum ada proposal didanai')
                ->assertDontSee('Kegiatan Tidak Didanai');
        }
    }

    public function test_approved_or_completed_status_without_final_decision_is_included_in_total_anggaran(): void
    {
        $this->withoutVite();
        $this->createFundedProposal('Kegiatan Didanai', 'Ketua A', 1_000_000);
        $this->createFundedProposal('Kegiatan Selesai Lama', 'Ketua B', 2_500_000, 2026, 1, 'Skema Penelitian', null, 4);
        $this->createFundedProposal('Kegiatan Still Proses', 'Ketua C', 9_000_000, 2026, 1, 'Skema Penelitian', null, 3);

        foreach ([
            [self::ADMIN_RECAP_ROUTE, 'proposal_didanai', 'Admin'],
            [self::WAKIL_DEKAN_RECAP_ROUTE, 'proposal_disetujui', 'Wakil Dekan 3'],
        ] as [$routeName, $kategori, $role]) {
            $this->actingAs($this->createUser($role))
                ->get(route($routeName, $kategori))
                ->assertOk()
                ->assertSee('Kegiatan Didanai')
                ->assertSee('Kegiatan Selesai Lama')
                ->assertSee('Rp 2.500.000')
                ->assertSee('Rp 3.500.000')
                ->assertSee('2 proposal didanai')
                ->assertDontSee('Kegiatan Still Proses');
        }
    }

    public function test_dedicated_recap_page_and_endpoint_are_registered(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('rekap_proposal_didanai.index'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('api.rekap_proposal_didanai.index'));
    }

    public function test_dedicated_recap_page_and_endpoint_allow_admin_and_wakil_dekan_only(): void
    {
        $this->withoutVite();
        $funded = $this->createFundedProposal('Proposal didanai', 'Ketua A', 1_250_000);
        $this->createFundedProposal('Proposal tidak didanai', 'Ketua B', 4_000_000, 2026, 1, 'Skema Penelitian', 'Tidak Didanai');

        foreach (['Admin', 'Wakil Dekan'] as $role) {
            $user = $this->createUser($role);

            $this->actingAs($user)
                ->get(route('rekap_proposal_didanai.index'))
                ->assertOk()
                ->assertSee('Rekap Proposal Didanai')
                ->assertSee('Proposal didanai')
                ->assertSee('Rp 1.250.000')
                ->assertSee('Total Anggaran')
                ->assertDontSee('Proposal tidak didanai');

            $this->actingAs($user)
                ->getJson(route('api.rekap_proposal_didanai.index'))
                ->assertOk()
                ->assertJsonPath('data.0.id', $funded->id)
                ->assertJsonPath('total_anggaran', 1_250_000);
        }

        foreach (['Dosen Pengusul', 'Dosen', 'Dekan', 'Wakil Rektor 3'] as $role) {
            $user = $this->createUser($role);

            $this->actingAs($user)
                ->get(route('rekap_proposal_didanai.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->getJson(route('api.rekap_proposal_didanai.index'))
                ->assertForbidden();
        }
    }

    public function test_dedicated_recap_shows_empty_state_and_only_funded_rows(): void
    {
        $this->withoutVite();
        $this->createFundedProposal('Proposal tidak didanai', 'Ketua A', 1_000_000, 2026, 1, 'Skema Penelitian', 'Tidak Didanai');

        $this->actingAs($this->createUser('Admin'))
            ->get(route('rekap_proposal_didanai.index'))
            ->assertOk()
            ->assertSee('Belum ada proposal didanai')
            ->assertSee('Rp 0')
            ->assertDontSee('Proposal tidak didanai');
    }

    public function test_dedicated_page_total_includes_rows_on_other_pages(): void
    {
        $this->withoutVite();
        foreach (range(1, 12) as $index) {
            $this->createFundedProposal('Kegiatan '.$index, 'Ketua '.$index, 1_000_000, 2026);
        }

        $this->actingAs($this->createUser('Admin'))
            ->get(route('rekap_proposal_didanai.index', ['per_page' => 2]))
            ->assertOk()
            ->assertSee('Rp 12.000.000')
            ->assertSee('12 proposal didanai');
    }

    private function createFundedProposal(
        string $judul,
        string $namaKetua,
        int $anggaran = 1_000_000,
        int $tahun = 2026,
        int $skemaId = 1,
        string $namaSkema = 'Skema Penelitian',
        ?string $statusKeputusan = 'Didanai',
        ?int $statusProgress = null
    ): Proposal {
        $skala = Skala::firstOrCreate(['nama' => 'Prodi']);
        Skema::firstOrCreate(['id' => $skemaId], [
            'skala_id' => $skala->id,
            'nama' => $namaSkema,
            'label_dropdown' => 'Umum',
            'is_active' => true,
        ]);

        $ketua = User::firstOrCreate([
            'name' => $namaKetua,
            'role' => 'Dosen Pengusul',
        ], [
            'username' => 'ketua_'.Str::slug($namaKetua, '_'),
        ]);

        $proposal = Proposal::create([
            'user_id' => $ketua->id,
            'tahun_pelaksanaan' => $tahun,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => $skemaId,
            'kategori' => 'Penelitian',
            'status_progress' => $statusProgress ?? ($statusKeputusan === 'Didanai' ? 4 : 3),
            'status_keputusan' => $statusKeputusan,
        ]);

        ProposalCoreIdentitas::create([
            'proposal_id' => $proposal->id,
            'judul' => $judul,
            'abstrak' => 'Abstrak kegiatan.',
            'keyword' => 'kegiatan',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Umum',
        ]);

        ProposalCoreBiaya::create([
            'proposal_id' => $proposal->id,
            'honor_output' => $anggaran,
            'belanja_non_operasional' => 0,
            'transportasi' => 0,
            'lain_lain' => 0,
            'jumlah_tendik' => 0,
            'jumlah_mahasiswa' => 0,
        ]);

        return $proposal;
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => $role,
            'username' => 'user_'.User::count().'_'.uniqid(),
            'role' => $role,
        ]);
    }
}
