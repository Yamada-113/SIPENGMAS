<?php

namespace Tests\Feature;

use App\Models\JenisKegiatan;
use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\Skala;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LdapRecord\Connection;
use LdapRecord\Container;
use LdapRecord\Query\Builder;
use Mockery;
use Tests\TestCase;

class ProposalSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_proposal_form_field_names_are_accepted_by_the_submission_endpoint(): void
    {
        [$skema] = $this->createOptions();
        $user = $this->createDosen();

        $response = $this->actingAs($user)
            ->postJson(route('dosen.tesproposal.store'), [
                'tahun_pelaksanaan' => 2026,
                'skala_pelaksanaan' => 'Prodi',
                'skema' => $skema->id,
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['honor', 'kota_pengesahan'])
            ->assertJsonPath('errors.honor.0', 'Kolom honor wajib diisi.')
            ->assertJsonPath('errors.kota_pengesahan.0', 'Kolom kota pengesahan wajib diisi.')
            ->assertJsonMissingPath('errors.honor_output')
            ->assertJsonMissingPath('errors.kota');

        $this->assertSame(0, Proposal::count());
    }

    public function test_skema_selection_page_uses_the_active_skema_endpoint(): void
    {
        $this->createOptions();

        $this->actingAs($this->createDosen())
            ->get(route('dosen.pengajuan.skema'))
            ->assertOk()
            ->assertSee(json_encode(route('api.skemas.active')), false)
            ->assertSee('id="skema_terpilih"', false)
            ->assertSee('fetch(endpoint', false);
    }

    public function test_active_skema_endpoint_excludes_inactive_skemas_and_scales(): void
    {
        $activeSkala = Skala::create([
            'nama' => 'Prodi',
            'is_active' => true,
        ]);
        $inactiveSkala = Skala::create([
            'nama' => 'Pusat',
            'is_active' => false,
        ]);
        $activeSkema = Skema::create([
            'skala_id' => $activeSkala->id,
            'label_dropdown' => 'Teknik Informatika',
            'nama' => 'Skema Prodi',
            'is_active' => true,
        ]);
        Skema::create([
            'skala_id' => $activeSkala->id,
            'label_dropdown' => 'Skema Nonaktif',
            'nama' => 'Skema Nonaktif',
            'is_active' => false,
        ]);
        Skema::create([
            'skala_id' => $inactiveSkala->id,
            'label_dropdown' => 'Skala Nonaktif',
            'nama' => 'Skema Pada Skala Nonaktif',
            'is_active' => true,
        ]);

        $this->actingAs($this->createDosen())
            ->getJson(route('api.skemas.active'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeSkema->id)
            ->assertJsonPath('data.0.skala', 'Prodi')
            ->assertJsonPath('data.0.text', 'Teknik Informatika');
    }

    public function test_submission_rejects_missing_nonexistent_and_inactive_skema_ids(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $user = $this->createDosen();
        $payload = $this->validSubmission($skema, $jenisKegiatan);
        unset($payload['skema_id']);

        $this->actingAs($user)
            ->postJson(route('dosen.tesproposal.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('skema_id');

        $payload = $this->validSubmission($skema, $jenisKegiatan);
        $payload['skema_id'] = 999999;

        $this->postJson(route('dosen.tesproposal.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('skema_id');

        $skema->update(['is_active' => false]);
        $this->postJson(route('dosen.tesproposal.store'), $this->validSubmission($skema, $jenisKegiatan))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('skema_id');
    }

    public function test_activity_type_field_is_inside_the_proposal_identity_section(): void
    {
        [$skema] = $this->createOptions();

        $this->actingAs($this->createDosen())
            ->get(route('dosen.pengajuan.form', [
                'year' => 2026,
                'skemaId' => $skema->id,
                'role' => 'Prodi',
            ]))
            ->assertOk()
            ->assertSeeInOrder([
                '1. Identitas Usulan',
                'Jenis Kegiatan',
                'Abstrak',
            ]);
    }

    public function test_proposal_form_restores_main_submit_button_and_numbered_member_roles(): void
    {
        [$skema] = $this->createOptions();

        $this->actingAs($this->createDosen())
            ->get(route('dosen.pengajuan.form', [
                'year' => 2026,
                'skemaId' => $skema->id,
                'role' => 'Prodi',
            ]))
            ->assertOk()
            ->assertSee('Ajukan Proposal Pengabdian')
            ->assertSee('const role = `${rolePrefix} ${index + 1}`;', false)
            ->assertSee("updateMemberRows(dosenTbody, 'Anggota Pengusul')", false)
            ->assertSee("updateMemberRows(mhsTbody, 'Anggota Mahasiswa')", false);
    }

    public function test_proposal_form_renders_enter_to_add_green_rounded_keyword_chips(): void
    {
        [$skema] = $this->createOptions();

        $this->actingAs($this->createDosen())
            ->get(route('dosen.pengajuan.form', [
                'year' => 2026,
                'skemaId' => $skema->id,
                'role' => 'Prodi',
            ]))
            ->assertOk()
            ->assertSee('id="keyword-entry"', false)
            ->assertSee('type="hidden" name="keyword" id="keyword"', false)
            ->assertSee("event.key === 'Enter'", false)
            ->assertSee('bg-success', false)
            ->assertSee('border-radius: 50px;', false);
    }

    public function test_proposal_form_renders_inline_validation_feedback_targets(): void
    {
        [$skema] = $this->createOptions();

        $this->actingAs($this->createDosen())
            ->get(route('dosen.pengajuan.form', [
                'year' => 2026,
                'skemaId' => $skema->id,
                'role' => 'Prodi',
            ]))
            ->assertOk()
            ->assertSee('id="validation-anggota-dosen"', false)
            ->assertSee('id="validation-anggota-mhs"', false)
            ->assertSee('displayValidationErrors(payload.errors)', false)
            ->assertDontSee('validationMessages.join');
    }

    public function test_proposal_form_shows_student_requirement_and_blocks_removing_the_last_member(): void
    {
        [$skema] = $this->createOptions();

        $this->actingAs($this->createDosen())
            ->get(route('dosen.pengajuan.form', [
                'year' => 2026,
                'skemaId' => $skema->id,
                'role' => 'Prodi',
            ]))
            ->assertOk()
            ->assertSee('id="student-requirement-indicator"', false)
            ->assertSee('Syarat anggota mahasiswa belum terpenuhi (0/1).', false)
            ->assertSee('Ringkasan kelengkapan sebelum mengajukan')
            ->assertSee('id="requirement-metadata-status"', false)
            ->assertSee('id="requirement-budget-status"', false)
            ->assertSee('id="requirement-student-status"', false)
            ->assertSee('id="requirement-pdf-status"', false)
            ->assertSee('tbody.rows.length <= 1', false)
            ->assertSee('Minimal 1 anggota mahasiswa wajib ditambahkan', false);
    }

    public function test_proposal_form_shows_selected_skema_budget_and_live_validation(): void
    {
        [$skema] = $this->createOptions();
        $skema->update(['pagu_maksimum' => 25000000]);

        $this->actingAs($this->createDosen())
            ->get(route('dosen.pengajuan.form', [
                'year' => 2026,
                'skemaId' => $skema->id,
                'role' => 'Prodi',
            ]))
            ->assertOk()
            ->assertSee('data-budget-maximum="25000000"', false)
            ->assertSee('Pagu maksimum skema terpilih:', false)
            ->assertSee('Rp25.000.000')
            ->assertSee('updateBudgetIndicator(total)', false)
            ->assertSee('hitungTotalRab() > budgetMaximum', false)
            ->assertSee('Total anggaran proposal tidak boleh melebihi pagu maksimum', false);
    }

    public function test_proposal_form_previews_selected_pdf_name_and_size(): void
    {
        [$skema] = $this->createOptions();

        $this->actingAs($this->createDosen())
            ->get(route('dosen.pengajuan.form', [
                'year' => 2026,
                'skemaId' => $skema->id,
                'role' => 'Prodi',
            ]))
            ->assertOk()
            ->assertSee('accept="application/pdf,.pdf"', false)
            ->assertSee('id="upload-proposal-preview"', false)
            ->assertSee('id="upload-proposal-file-name"', false)
            ->assertSee('id="upload-proposal-file-size"', false)
            ->assertSee('file.name.toLowerCase().endsWith', false)
            ->assertSee('file.size > maximumProposalFileSize', false)
            ->assertSee('10 * 1024 * 1024', false);
    }

    public function test_enter_on_staff_or_student_lookup_triggers_lookup_instead_of_form_submission(): void
    {
        [$skema] = $this->createOptions();

        $this->actingAs($this->createDosen())
            ->get(route('dosen.pengajuan.form', [
                'year' => 2026,
                'skemaId' => $skema->id,
                'role' => 'Prodi',
            ]))
            ->assertOk()
            ->assertSee('id="btnCheckNIDN"', false)
            ->assertSee('id="btnCheckNPM"', false)
            ->assertSee("btn.type = 'button';", false)
            ->assertSee("input.addEventListener('keydown', function(event) {", false)
            ->assertSee('event.preventDefault();', false)
            ->assertSee('btn.click();', false)
            ->assertSee("proposalForm?.addEventListener('keydown'", false)
            ->assertSee('if (event.submitter && event.submitter !== submitButton)', false)
            ->assertSee('event.stopPropagation();', false);
    }

    public function test_submission_maps_form_values_to_proposal_records_and_returns_json_success(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $user = $this->createDosen();
        $payload = $this->validSubmission($skema, $jenisKegiatan);
        $maxFileSize = 10 * 1024 * 1024;
        $payload['file_proposal'] = UploadedFile::fake()->createWithContent(
            'proposal.pdf',
            "%PDF-1.4\n".str_repeat('x', $maxFileSize - 9)
        );
        $originalContainer = $this->mockMahasiswaDirectory([
            [
                'description' => ['2026000001'],
                'displayname' => ['Nama Resmi Mahasiswa'],
            ],
        ], ['2026000001']);

        try {
            $response = $this->actingAs($user)
                ->postJson(route('dosen.tesproposal.store'), $payload)
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('redirect', route('dosen.pengabdian'));
        } finally {
            Container::setInstance($originalContainer);
        }

        $proposal = Proposal::firstOrFail();
        $this->assertSame(1, $proposal->status_progress);
        $this->assertNotNull($proposal->submitted_at);
        $this->assertSame('proposal.pdf', $proposal->file_proposal_original_name);
        $this->assertSame(10 * 1024 * 1024, $proposal->file_proposal_size);
        $this->assertSame('application/pdf', $proposal->file_proposal_mime_type);
        $this->assertMatchesRegularExpression('/^proposal_files\/[A-Za-z0-9]+\.pdf$/', $proposal->file_proposal);
        Storage::disk('local')->assertExists($proposal->file_proposal);
        $this->assertSame(1000000, $proposal->biaya->honor_output);
        $this->assertSame(2000000, $proposal->biaya->belanja_non_operasional);
        $this->assertSame(3000000, $proposal->biaya->transportasi);
        $this->assertSame(4000000, $proposal->biaya->lain_lain);
        $this->assertSame('pengabdian, layanan masyarakat', ProposalCoreIdentitas::firstOrFail()->keyword);
        $this->assertSame('Jakarta', $proposal->pengesahan->kota);
        $this->assertSame('Dekan', $proposal->pengesahan->jabatan_mengetahui);
        $this->assertSame('Nama Resmi Mahasiswa', $proposal->anggotaMahasiswa()->firstOrFail()->nama);
        $this->actingAs($user)
            ->get(route('proposal.file.show', $proposal))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($user)
            ->get(route('dosen.detail_proposal', $proposal->id))
            ->assertOk()
            ->assertSee('proposal.pdf')
            ->assertSee('10,00 MB');
    }

    public function test_submission_saves_non_dosen_members_and_displays_them_in_proposal_detail(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $user = $this->createDosen();
        $payload = $this->validSubmission($skema, $jenisKegiatan);
        $payload['anggota_non_dosen'] = [[
            'nama' => 'Mitra Kegiatan',
            'instansi' => 'Komunitas Sejahtera',
            'peran' => 'Fasilitator',
            'jenis' => 'non_dosen',
        ]];
        $originalContainer = $this->mockMahasiswaDirectory([
            [
                'description' => ['2026000001'],
                'displayname' => ['Nama Resmi Mahasiswa'],
            ],
        ], ['2026000001']);

        try {
            $this->actingAs($user)
                ->postJson(route('dosen.tesproposal.store'), $payload)
                ->assertOk()
                ->assertJsonPath('success', true);
        } finally {
            Container::setInstance($originalContainer);
        }

        $proposal = Proposal::firstOrFail();
        $this->assertDatabaseHas('proposal_members', [
            'proposal_id' => $proposal->id,
            'jenis' => 'non_dosen',
            'nama' => 'Mitra Kegiatan',
            'instansi' => 'Komunitas Sejahtera',
            'peran' => 'Fasilitator',
        ]);
        $this->assertSame(1, $proposal->anggotaMahasiswa()->count());

        $this->actingAs($user)
            ->get(route('dosen.detail_proposal', $proposal->id))
            ->assertOk()
            ->assertSee('Mitra Kegiatan')
            ->assertSee('Komunitas Sejahtera')
            ->assertSee('Non-Dosen');

        $this->actingAs($user)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('anggota.non_dosen.0.nama', 'Mitra Kegiatan')
            ->assertJsonPath('anggota.non_dosen.0.jenis', 'non_dosen');

        $admin = User::create(['name' => 'Admin Detail', 'role' => 'Admin']);
        $this->actingAs($admin)
            ->get(route('admin.rekapitulasi.detail', $proposal->id))
            ->assertOk()
            ->assertSee('Mitra Kegiatan')
            ->assertSee('Komunitas Sejahtera')
            ->assertSee('Non-Dosen');
    }

    public function test_submission_rejects_incomplete_or_unsupported_non_dosen_member_data(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $invalidMembers = [
            ['nama' => '', 'instansi' => 'Instansi', 'peran' => 'Mitra'],
            ['nama' => 'Nama', 'instansi' => '', 'peran' => 'Mitra'],
            ['nama' => 'Nama', 'instansi' => 'Instansi', 'peran' => 'Mitra', 'jenis' => 'mahasiswa'],
        ];
        $invalidFields = [
            'anggota_non_dosen.0.nama',
            'anggota_non_dosen.0.instansi',
            'anggota_non_dosen.0.jenis',
        ];

        foreach ($invalidMembers as $index => $member) {
            $payload = $this->validSubmission($skema, $jenisKegiatan);
            $payload['anggota_non_dosen'] = [$member];

            $this->actingAs($this->createDosen())
                ->postJson(route('dosen.tesproposal.store'), $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors($invalidFields[$index]);
        }

        $this->assertSame(0, Proposal::count());
        $this->assertDatabaseCount('proposal_members', 0);
    }

    public function test_submission_enters_administrative_verification_without_blocking_member_invitations(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $owner = $this->createDosen();
        $members = [
            User::create(['name' => 'Dosen Anggota 1', 'role' => 'Dosen', 'nidn' => '1234567890']),
            User::create(['name' => 'Dosen Anggota 2', 'role' => 'Dosen', 'nidn' => '1234567891']),
        ];
        $payload = $this->validSubmission($skema, $jenisKegiatan);
        $payload['anggota_dosen'][] = [
            'nidn' => '1234567891',
            'nama' => 'Dosen Anggota 2',
            'prodi_dosen' => 'Teknik Informatika',
            'fakultas_dosen' => 'Fakultas Teknologi',
            'peran' => 'Anggota',
        ];
        $originalContainer = $this->mockMahasiswaDirectory([
            [
                'description' => ['2026000001'],
                'displayname' => ['Nama Resmi Mahasiswa'],
            ],
        ], ['2026000001']);

        try {
            $this->actingAs($owner)
                ->postJson(route('dosen.tesproposal.store'), $payload)
                ->assertOk()
                ->assertJsonPath('success', true);
        } finally {
            Container::setInstance($originalContainer);
        }

        $proposal = Proposal::firstOrFail();
        $memberRows = $proposal->anggotaDosen()->orderBy('nidn')->get();
        $submittedAt = $proposal->submitted_at;
        $this->assertSame(1, $proposal->status_progress);
        $this->assertNotNull($submittedAt);

        $this->actingAs($members[0])
            ->get(route('dosen.anggota_request'))
            ->assertOk()
            ->assertSee('Terima');

        $this->actingAs($members[0])
            ->post(route('dosen.anggota.terima', $memberRows[0]->id))
            ->assertRedirect();

        $this->assertSame(1, $proposal->refresh()->status_progress);
        $this->assertEquals($submittedAt, $proposal->submitted_at);

        $this->actingAs($members[1])
            ->post(route('dosen.anggota.terima', $memberRows[1]->id))
            ->assertRedirect();

        $this->assertSame(1, $proposal->refresh()->status_progress);
        $this->assertEquals($submittedAt, $proposal->submitted_at);
    }

    public function test_submission_requires_pdf_before_creating_a_proposal(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $payload = $this->validSubmission($skema, $jenisKegiatan);
        unset($payload['file_proposal']);

        $this->actingAs($this->createDosen())
            ->postJson(route('dosen.tesproposal.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file_proposal');

        $this->assertSame(0, Proposal::count());
        $this->assertSame([], Storage::disk('local')->allFiles('proposal_files'));
    }

    public function test_submission_rejects_total_budget_above_the_selected_skema_maximum(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $skema->update(['pagu_maksimum' => 9999999]);
        $payload = $this->validSubmission($skema, $jenisKegiatan);

        $this->actingAs($this->createDosen())
            ->postJson(route('dosen.tesproposal.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('honor')
            ->assertJsonPath(
                'errors.honor.0',
                'Total anggaran proposal tidak boleh melebihi pagu maksimum Rp9.999.999.'
            );

        $this->assertSame(0, Proposal::count());
    }

    public function test_submission_rejects_non_pdf_content_with_a_pdf_filename(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $payload = $this->validSubmission($skema, $jenisKegiatan);
        $payload['file_proposal'] = UploadedFile::fake()->createWithContent('proposal.pdf', 'This is not a PDF.');

        $this->actingAs($this->createDosen())
            ->postJson(route('dosen.tesproposal.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file_proposal')
            ->assertJsonPath('errors.file_proposal.0', 'Berkas proposal harus berupa PDF yang valid.');

        $this->assertSame(0, Proposal::count());
        $this->assertSame([], Storage::disk('local')->allFiles('proposal_files'));
    }

    public function test_submission_rejects_pdf_larger_than_ten_megabytes(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $payload = $this->validSubmission($skema, $jenisKegiatan);
        $maxFileSize = 10 * 1024 * 1024;
        $payload['file_proposal'] = UploadedFile::fake()->createWithContent(
            'proposal.pdf',
            "%PDF-1.4\n".str_repeat('x', $maxFileSize)
        );

        $this->actingAs($this->createDosen())
            ->postJson(route('dosen.tesproposal.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file_proposal')
            ->assertJsonPath('errors.file_proposal.0', 'Ukuran berkas proposal maksimal 10 MB.');

        $this->assertSame(0, Proposal::count());
        $this->assertSame([], Storage::disk('local')->allFiles('proposal_files'));
    }

    public function test_only_proposal_owner_or_reviewer_can_read_the_private_proposal_file(): void
    {
        Storage::fake('local');
        $owner = $this->createDosen();
        $otherUser = User::create([
            'name' => 'Dosen lain',
            'role' => 'Dosen Pengusul',
        ]);
        $path = 'proposal_files/private-document.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test document');
        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'status_progress' => 0,
            'file_proposal' => $path,
            'file_proposal_original_name' => 'proposal.pdf',
            'file_proposal_size' => 22,
            'file_proposal_mime_type' => 'application/pdf',
        ]);

        $this->actingAs($otherUser)
            ->get(route('proposal.file.show', $proposal))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('proposal.file.show', $proposal))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_student_lookup_rejects_non_ten_digit_npm(): void
    {
        $this->actingAs($this->createDosen())
            ->getJson(route('dosen.pengajuan.check-mahasiswa', ['id' => '12345']))
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'NPM harus terdiri dari tepat 10 digit angka.');
    }

    public function test_student_lookup_returns_the_directory_name_for_a_valid_npm(): void
    {
        $originalContainer = $this->mockMahasiswaDirectory([
            [
                'description' => ['2026000001'],
                'displayname' => ['Nama Mahasiswa'],
            ],
        ], ['2026000001']);

        try {
            $this->actingAs($this->createDosen())
                ->getJson(route('dosen.pengajuan.check-mahasiswa', ['id' => '2026000001']))
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('nama', 'Nama Mahasiswa');
        } finally {
            Container::setInstance($originalContainer);
        }
    }

    public function test_submission_rejects_non_ten_digit_student_npm(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $payload = $this->validSubmission($skema, $jenisKegiatan);
        $payload['anggota_mhs'][0]['npm'] = '20260001';

        $this->actingAs($this->createDosen())
            ->postJson(route('dosen.tesproposal.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('anggota_mhs.0.npm');

        $this->assertSame(0, Proposal::count());
    }

    public function test_submission_requires_at_least_one_student_member(): void
    {
        Storage::fake('public');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $user = $this->createDosen();
        $payload = $this->validSubmission($skema, $jenisKegiatan);
        unset($payload['anggota_mhs']);

        $this->actingAs($user)
            ->postJson(route('dosen.tesproposal.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.anggota_mhs.0', 'Minimal 1 anggota mahasiswa wajib ditambahkan');

        $payload = $this->validSubmission($skema, $jenisKegiatan);
        $payload['anggota_mhs'] = [];

        $this->postJson(route('dosen.tesproposal.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.anggota_mhs.0', 'Minimal 1 anggota mahasiswa wajib ditambahkan');

        $this->assertSame(0, Proposal::count());
    }

    public function test_submission_rejects_duplicate_student_npms(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $payload = $this->validSubmission($skema, $jenisKegiatan);
        $payload['anggota_mhs'][] = $payload['anggota_mhs'][0];

        $this->actingAs($this->createDosen())
            ->postJson(route('dosen.tesproposal.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('anggota_mhs.1.npm');

        $this->assertSame(0, Proposal::count());
    }

    public function test_submission_rejects_student_npm_missing_from_the_directory(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $originalContainer = $this->mockMahasiswaDirectory([], ['2026000001']);

        try {
            $this->actingAs($this->createDosen())
                ->postJson(route('dosen.tesproposal.store'), $this->validSubmission($skema, $jenisKegiatan))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('anggota_mhs.0.npm');
        } finally {
            Container::setInstance($originalContainer);
        }

        $this->assertSame(0, Proposal::count());
    }

    public function test_submission_returns_retryable_error_when_student_directory_is_unavailable(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $originalContainer = Container::getInstance();
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('setDispatcher')->once();
        $connection->shouldReceive('query')
            ->once()
            ->andThrow(new \RuntimeException('private LDAP connection detail'));
        $ldapContainer = new Container;
        $ldapContainer->addConnection($connection);
        $ldapContainer->setAsGlobal();

        try {
            $this->actingAs($this->createDosen())
                ->postJson(route('dosen.tesproposal.store'), $this->validSubmission($skema, $jenisKegiatan))
                ->assertStatus(503)
                ->assertJsonPath('success', false)
                ->assertJsonPath('message', 'Server direktori LDAP sedang tidak dapat dihubungi. Coba kembali beberapa saat lagi.')
                ->assertDontSee('private LDAP connection detail');
        } finally {
            Container::setInstance($originalContainer);
        }

        $this->assertSame(0, Proposal::count());
    }

    public function test_submission_failure_returns_json_without_exposing_exception_details(): void
    {
        Storage::fake('local');
        [$skema, $jenisKegiatan] = $this->createOptions();
        $user = $this->createDosen();
        $originalContainer = $this->mockMahasiswaDirectory([
            [
                'description' => ['2026000001'],
                'displayname' => ['Nama Resmi Mahasiswa'],
            ],
        ], ['2026000001']);

        Proposal::creating(function (): void {
            throw new \RuntimeException('private database detail');
        });

        try {
            $this->actingAs($user)
                ->postJson(route('dosen.tesproposal.store'), $this->validSubmission($skema, $jenisKegiatan))
                ->assertInternalServerError()
                ->assertJsonPath('success', false)
                ->assertJsonPath('message', 'Pengajuan belum tersimpan karena terjadi kesalahan. Data formulir tetap tersedia; silakan coba lagi.')
                ->assertDontSee('private database detail');
        } finally {
            Container::setInstance($originalContainer);
        }

        $this->assertSame(0, Proposal::count());
        $this->assertSame([], Storage::disk('local')->allFiles('proposal_files'));
    }

    public function test_ldap_check_failure_returns_a_retryable_message_without_exposing_details(): void
    {
        $originalContainer = Container::getInstance();
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('setDispatcher')->once();
        $connection->shouldReceive('query')
            ->once()
            ->andThrow(new \RuntimeException('private LDAP connection detail'));
        $ldapContainer = new Container;
        $ldapContainer->addConnection($connection);
        $ldapContainer->setAsGlobal();

        try {
            $this->actingAs($this->createDosen())
                ->getJson(route('dosen.pengajuan.check-dosen', ['id' => '1234567890']))
                ->assertStatus(503)
                ->assertJsonPath('success', false)
                ->assertJsonPath('message', 'Server direktori LDAP sedang tidak dapat dihubungi. Coba kembali beberapa saat lagi.')
                ->assertDontSee('private LDAP connection detail');
        } finally {
            Container::setInstance($originalContainer);
        }
    }

    private function createDosen(): User
    {
        return User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);
    }

    private function createOptions(): array
    {
        $skala = Skala::create([
            'nama' => 'Prodi',
            'is_active' => true,
        ]);
        $skema = Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Teknik Informatika',
            'nama' => 'Skema Prodi',
            'is_active' => true,
        ]);
        $jenisKegiatan = JenisKegiatan::create([
            'nama' => 'Pemberdayaan',
            'is_active' => true,
        ]);

        return [$skema, $jenisKegiatan];
    }

    private function validSubmission(Skema $skema, JenisKegiatan $jenisKegiatan): array
    {
        return [
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema_id' => $skema->id,
            'kategori' => 'Pengabdian',
            'file_proposal' => UploadedFile::fake()->createWithContent('proposal.pdf', "%PDF-1.4\nFake document"),
            'judul' => 'Judul proposal',
            'abstrak' => 'Abstrak proposal.',
            'keyword' => 'pengabdian, layanan masyarakat',
            'periode_kegiatan' => 1,
            'jenis_kegiatan_id' => $jenisKegiatan->id,
            'bidang_fokus' => 'Teknologi Informasi',
            'rumpun_ilmu' => 'Komputer',
            'nama_institusi_mitra' => 'Mitra',
            'penanggung_jawab_mitra' => '',
            'alamat_mitra' => 'Alamat mitra',
            'anggota_dosen' => [[
                'nidn' => '1234567890',
                'nama' => 'Anggota Dosen',
                'prodi_dosen' => 'Teknik Informatika',
                'fakultas_dosen' => 'Fakultas Teknologi',
                'peran' => 'Anggota',
            ]],
            'anggota_mhs' => [[
                'npm' => '2026000001',
                'nama' => 'Anggota Mahasiswa',
                'prodi' => 'Teknik Informatika',
                'peran' => 'Anggota',
            ]],
            'honor' => '1.000.000',
            'biaya_inovasi' => '2.000.000',
            'perjalanan_transportasi' => '3.000.000',
            'luaran' => '4.000.000',
            'kota_pengesahan' => 'Jakarta',
            'mengetahui_jabatan' => 'Dekan',
            'mengetahui_nama' => 'Nama Dekan',
            'mengetahui_nip' => '12345678901234567890',
            'menyetujui_jabatan' => 'Ketua',
            'menyetujui_nama' => 'Nama Ketua',
            'menyetujui_nip' => '12345678901234567891',
        ];
    }

    private function mockMahasiswaDirectory(array $entries, array $npms): Container
    {
        $originalContainer = Container::getInstance();
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('setDispatcher')->once();
        $query = Mockery::mock(Builder::class);
        $connection->shouldReceive('query')->once()->andReturn($query);
        $query->shouldReceive('whereIn')
            ->once()
            ->with('description', $npms)
            ->andReturnSelf();
        $query->shouldReceive('get')->once()->andReturn($entries);

        $ldapContainer = new Container;
        $ldapContainer->addConnection($connection);
        $ldapContainer->setAsGlobal();

        return $originalContainer;
    }
}
