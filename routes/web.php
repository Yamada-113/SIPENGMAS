<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\File;

// =========================================================================
// CONTROLLER IMPORTS
// =========================================================================

// --- GENERAL ---
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\ProposalFileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Admin\JenisKegiatanController;
use App\Http\Controllers\Api\RoleController as ApiRoleController;
use App\Http\Controllers\Api\JenisKegiatanController as ApiJenisKegiatanController;
use App\Http\Controllers\Api\SkemaController as ApiSkemaController;

// --- ADMIN ---
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminManageUserController;
use App\Http\Controllers\Admin\AdminOutputRecapController;
use App\Http\Controllers\Admin\AdminRekapitulasiProposalController;
use App\Http\Controllers\Admin\AdminListStatistikController;
use App\Http\Controllers\Admin\AdminUploadPanduanController;
use App\Http\Controllers\Admin\AdminDetailProposalController;
use App\Http\Controllers\Admin\AdminCustomizationController;
use App\Http\Controllers\Admin\AdminAnnouncementController;
use App\Http\Controllers\Admin\AdminContractController;
use App\Http\Controllers\Admin\AdminDeadlineController;
use App\Http\Controllers\Admin\EmailBlastController;
use App\Http\Controllers\Admin\ScholarSyncController;
use App\Http\Controllers\Dosen\PublikasiDosenController;

// --- DOSEN ---
use App\Http\Controllers\Dosen\DosenDashboardController;
use App\Http\Controllers\Dosen\DosenDetailProposalController;
use App\Http\Controllers\Dosen\DosenPengajuanSkemaDanForm;
use App\Http\Controllers\Dosen\DosenPengajuanProposalController;
use App\Http\Controllers\Dosen\DosenLampiranProposalController;
use App\Http\Controllers\Dosen\DosenProposalDocumentController;
use App\Http\Controllers\Dosen\DosenProgressReportController;
use App\Http\Controllers\Dosen\DosenAssignmentLetterController;
use App\Http\Controllers\Dosen\DosenActivityDocumentController;
use App\Http\Controllers\Dosen\DosenJournalOutputController;
use App\Http\Controllers\Dosen\DosenManuscriptOutputController;
use App\Http\Controllers\Dosen\DosenPatentOutputController;
use App\Http\Controllers\Dosen\DosenOutputController;
use App\Http\Controllers\Dosen\DosenActivityVideoController;
use App\Http\Controllers\Dosen\DosenMediaLinkController;
use App\Http\Controllers\Dosen\DosenCekAnggotaProposal;
use App\Http\Controllers\Dosen\DosenKonfirmasiAnggotaController;
use App\Http\Controllers\Dosen\DosenListStatistikController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\PanduanController;
use App\Http\Controllers\Api\DocumentTemplateController;
use App\Http\Controllers\Api\AgregatKinerjaController;
use App\Http\Controllers\Api\DataHistorisController;
use App\Http\Controllers\Api\DeadlineController as ApiDeadlineController;
use App\Http\Controllers\Api\FundedProposalController;
use App\Http\Controllers\Api\ProgressReportRecapController;
use App\Http\Controllers\Api\ProposalDetailController;
use App\Http\Controllers\Api\RekapProposalController;
use App\Http\Controllers\Api\RingkasanCapaianController;
use App\Http\Controllers\Api\SelectionApplicantController;
use App\Http\Controllers\Api\KriteriaPenilaianController as ApiKriteriaPenilaianController;
use App\Http\Controllers\Api\ChecklistItemController as ApiChecklistItemController;
use App\Http\Controllers\Api\ProposalChecklistController as ApiProposalChecklistController;
use App\Http\Controllers\Api\ProposalPenilaianController as ApiProposalPenilaianController;

// --- WAKIL DEKAN 3 ---
use App\Http\Controllers\WakilDekan3\WakilDekan3DashboardController;
use App\Http\Controllers\WakilDekan3\WakilDekan3ValidasiController;
use App\Http\Controllers\WakilDekan3\WakilDekan3DetailProposalController;
use App\Http\Controllers\WakilDekan3\WakilDekan3ListStatistikController;
use App\Http\Controllers\WakilDekan3\AdministrativeVerificationController;

// --- DEKAN ---
use App\Http\Controllers\Dekan\DekanDashboardController;
use App\Http\Controllers\Dekan\DekanMonitoringController;
use App\Http\Controllers\Dekan\DekanListStatistikController;
use App\Http\Controllers\Dekan\DekanDetailProposalController;

// --- KEPALA PUSAT ---
use App\Http\Controllers\KepalaPusat\KepalaPusatDashboardController;
use App\Http\Controllers\KepalaPusat\KepalaPusatValidasiController;
use App\Http\Controllers\KepalaPusat\KepalaPusatDetailProposalController;
use App\Http\Controllers\KepalaPusat\KepalaPusatListStatistikController;

// --- WAKIL REKTOR 3 ---
use App\Http\Controllers\WakilRektor3\WakilRektor3DashboardController;
use App\Http\Controllers\WakilRektor3\WakilRektor3ValidasiController;
use App\Http\Controllers\WakilRektor3\WakilRektor3DetailProposalController;
use App\Http\Controllers\WakilRektor3\WakilRektor3ListStatistikController;

// =========================================================================
// PUBLIC ROUTES
// =========================================================================
Route::get('/', function () {
    return view('public.home');
});

Route::get('/proposal/{proposal}/file', [ProposalFileController::class, 'show'])
    ->name('proposal.file.show');
Route::get('/proposal/{proposal}/lampiran/{document}/file', [ProposalFileController::class, 'showAttachment'])
    ->name('proposal.attachment.show');
Route::get('/proposal/{proposal}/contract/file', [ProposalFileController::class, 'showContract'])
    ->name('proposal.contract.show');

// --- B-04/T-14: PANDUAN PUBLIK ---
Route::get('/api/panduan', [PanduanController::class, 'index'])
    ->name('api.panduan.index');
Route::get('/api/panduan/{panduan}', [PanduanController::class, 'show'])
    ->whereNumber('panduan')
    ->name('api.panduan.show');
Route::get('/api/panduan/{panduan}/download', [PanduanController::class, 'download'])
    ->whereNumber('panduan')
    ->name('api.panduan.download');

// --- B-05/T-26: TEMPLAT DOKUMEN PUBLIK ---
foreach (['templates', 'templat', 'template', 'template-dokumen', 'document-templates'] as $prefix) {
    $slug = str_replace('-', '_', $prefix);
    Route::get("/api/$prefix", [DocumentTemplateController::class, 'index'])
        ->name("api.$slug.index");
    Route::get("/api/$prefix/{filename}/download", [DocumentTemplateController::class, 'download'])
        ->name("api.$slug.download");
    Route::get("/api/$prefix/download/{filename}", [DocumentTemplateController::class, 'download'])
        ->name("api.$slug.download.alias");
}

// --- B-11/T-76: ARSIP CALL DITUTUP (PUBLIK) ---
Route::get('/api/announcements/archive', [AnnouncementController::class, 'archive'])
    ->name('api.announcements.archive');
Route::get('/api/announcements/arsip', [AnnouncementController::class, 'archive'])
    ->name('api.announcements.arsip');
Route::get('/api/arsip-call', [AnnouncementController::class, 'archive'])
    ->name('api.arsip_call.index');
Route::get('/api/archive-calls', [AnnouncementController::class, 'archive'])
    ->name('api.archive_calls.index');
Route::get('/api/call-ditutup', [AnnouncementController::class, 'archive'])
    ->name('api.call_ditutup.index');

// =========================================================================
// AUTHENTICATED ROUTES
// =========================================================================
Route::middleware('auth')->group(function () {

    Route::get('/dashboard', DashboardRedirectController::class)
        ->name('dashboard');

    // --- UTILITY & PROFILE ---
    Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('mark_all_read');
    Route::get('/notification/read/{id}', [NotificationController::class, 'readAndRedirect'])->name('notification.read');
    Route::post('/profile/upload-signature-ajax', [ProfileController::class, 'uploadSignatureAjax'])
        ->name('profile.upload_signature_ajax');
    Route::controller(ProfileController::class)->group(function () {
        Route::get('/profile', 'edit')->name('profile.edit');
        Route::patch('/profile', 'update')->name('profile.update');
    });
    Route::post('/notify-dekan-ttd', [WakilDekan3ValidasiController::class, 'notifyDekanUploadTTD'])
        ->name('wakil_dekan3.notify.dekan');

    // --- API CHECKER ---
    Route::get('/api/ldap-check', [DosenCekAnggotaProposal::class, 'checkId'])->name('api.ldap_check');
    Route::get('/api/jenis-kegiatan', [ApiJenisKegiatanController::class, 'index'])
        ->name('api.jenis_kegiatan');
    Route::get('/api/skemas/aktif', [ApiSkemaController::class, 'active'])
        ->name('api.skemas.active');
    Route::get('/api/rekap-laporan-kegiatan', [ProgressReportRecapController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3')
        ->name('api.rekap_laporan_kegiatan.index');
    Route::get('/api/deadlines', [ApiDeadlineController::class, 'index'])
        ->name('api.deadlines.index');
    Route::get('/api/deadlines/status', [ApiDeadlineController::class, 'index'])
        ->name('api.deadlines.status');
    Route::get('/api/status-tenggat', [ApiDeadlineController::class, 'index'])
        ->name('api.status_tenggat.index');
    Route::get('/api/tenggat-waktu', [ApiDeadlineController::class, 'index'])
        ->name('api.tenggat_waktu.index');
    Route::get('/api/tenggat', [ApiDeadlineController::class, 'index'])
        ->name('api.tenggat.index');
    Route::get('/api/monitoring-tenggat', [ApiDeadlineController::class, 'index'])
        ->name('api.monitoring_tenggat.index');
    Route::get('/api/monitoring-keterlambatan', [ApiDeadlineController::class, 'index'])
        ->name('api.monitoring_keterlambatan.index');
    Route::get('/api/monitoring-deadline', [ApiDeadlineController::class, 'index'])
        ->name('api.monitoring_deadline.index');
    Route::get('/api/status-deadline', [ApiDeadlineController::class, 'index'])
        ->name('api.status_deadline.index');
    Route::get('/api/rekap-tenggat', [ApiDeadlineController::class, 'index'])
        ->name('api.rekap_tenggat.index');
    Route::post('/api/deadlines', [AdminDeadlineController::class, 'store'])
        ->middleware('role:Admin')
        ->name('api.deadlines.store');
    Route::match(['put', 'patch'], '/api/deadlines/{deadline}', [AdminDeadlineController::class, 'updateDeadline'])
        ->middleware('role:Admin')
        ->name('api.deadlines.update');
    Route::delete('/api/deadlines/{deadline}', [AdminDeadlineController::class, 'destroy'])
        ->middleware('role:Admin')
        ->name('api.deadlines.destroy');
    Route::get('/api/rekap-proposal', [RekapProposalController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.rekap_proposal.index');
    Route::get('/api/rekap-proposal/didanai', [RekapProposalController::class, 'didanai'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.rekap_proposal.didanai');
    Route::get('/api/rekap-proposal/tidak-didanai', [RekapProposalController::class, 'tidakDidanai'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.rekap_proposal.tidak_didanai');
    Route::get('/api/rekap-proposal-didanai', [RekapProposalController::class, 'didanai'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.rekap_proposal_didanai.index');

    Route::get('/api/rekap-proposal-tidak-didanai', [RekapProposalController::class, 'tidakDidanai'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.rekap_proposal_tidak_didanai.index');
    Route::get('/api/rekap-proposal/tidak_didanai', [RekapProposalController::class, 'tidakDidanai'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.rekap_proposal_tidak_didanai');
    Route::get('/rekap/proposal-didanai', [RekapProposalController::class, 'page'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('rekap_proposal_didanai.index');
    Route::get('/rekap/proposal-ditolak', [RekapProposalController::class, 'pageDitolak'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('rekap_proposal_ditolak.index');
    Route::get('/api/ringkasan-capaian', [RingkasanCapaianController::class, 'index'])
        ->name('api.ringkasan_capaian.index');
    Route::get('/api/ringkasan-capaian/{user}', [RingkasanCapaianController::class, 'show'])
        ->whereNumber('user')
        ->name('api.ringkasan_capaian.show');
    Route::get('/api/ringkasan-capaian/dosen/{user}', [RingkasanCapaianController::class, 'dosen'])
        ->whereNumber('user')
        ->name('api.ringkasan_capaian.dosen');
    Route::get('/api/profile/ringkasan-capaian', [RingkasanCapaianController::class, 'index'])
        ->name('api.profile.ringkasan_capaian.index');
    Route::get('/api/profile/ringkasan-capaian/{user}', [RingkasanCapaianController::class, 'show'])
        ->whereNumber('user')
        ->name('api.profile.ringkasan_capaian.show');
    Route::get('/api/dosen/{user}/ringkasan-capaian', [RingkasanCapaianController::class, 'show'])
        ->whereNumber('user')
        ->name('api.dosen.ringkasan_capaian.show');
    Route::get('/api/statistik/ringkasan-capaian', [RingkasanCapaianController::class, 'index'])
        ->name('api.statistik.ringkasan_capaian.index');
    Route::get('/api/statistik/ringkasan-capaian/{user}', [RingkasanCapaianController::class, 'show'])
        ->whereNumber('user')
        ->name('api.statistik.ringkasan_capaian.show');
    Route::get('/api/profil/ringkasan-capaian', [RingkasanCapaianController::class, 'index'])
        ->name('api.profil.ringkasan_capaian.index');
    Route::get('/api/profil/ringkasan-capaian/{user}', [RingkasanCapaianController::class, 'show'])
        ->whereNumber('user')
        ->name('api.profil.ringkasan_capaian.show');
    Route::get('/api/dosen/ringkasan-capaian', [RingkasanCapaianController::class, 'index'])
        ->name('api.dosen.ringkasan_capaian.index');
    Route::get('/api/agregat-kinerja', [AgregatKinerjaController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.agregat_kinerja.index');
    Route::get('/api/agregat-kinerja-dosen', [AgregatKinerjaController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.agregat_kinerja_dosen.index');
    Route::get('/api/rekap-kinerja', [AgregatKinerjaController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.rekap_kinerja.index');
    Route::get('/api/rekap-agregat', [AgregatKinerjaController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.rekap_agregat.index');
    Route::get('/api/kinerja-dosen', [AgregatKinerjaController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.kinerja_dosen.index');
    Route::get('/api/statistik/agregat-kinerja', [AgregatKinerjaController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.statistik.agregat_kinerja.index');
    Route::get('/api/data-historis', [DataHistorisController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.data_historis.index');
    Route::get('/api/historis', [DataHistorisController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.historis.index');
    Route::get('/api/rekap-historis', [DataHistorisController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.rekap_historis.index');
    Route::get('/api/statistik/data-historis', [DataHistorisController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.statistik.data_historis.index');
    Route::get('/api/statistik/historis', [DataHistorisController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.statistik.historis.index');
    Route::get('/api/data-historis-tahunan', [DataHistorisController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.data_historis_tahunan.index');
    Route::get('/api/historis-tahunan', [DataHistorisController::class, 'index'])
        ->middleware('role:Admin,Wakil Dekan 3,Wakil Dekan')
        ->name('api.historis_tahunan.index');
    Route::get('/pemantauan-laporan-kegiatan', function () {
        return view('shared.progress_report_recap');
    })
        ->middleware('role:Admin,Wakil Dekan 3')
        ->name('pemantauan_laporan_kegiatan.index');
    Route::get('/api/proposal/{proposal}/detail', [ProposalDetailController::class, 'show'])
        ->name('api.proposal.detail.show');
    Route::get('/api/proposal/{proposal}/contract', [ProposalDetailController::class, 'contract'])
        ->name('api.proposal.contract.show');
    Route::get('/api/proposal/{proposal}/evidence', [ProposalDetailController::class, 'evidence'])
        ->name('api.proposal.evidence.show');
    Route::get('/api/announcements', [AnnouncementController::class, 'index'])
        ->name('api.announcements.index');
    Route::get('/api/penerima-hibah', [FundedProposalController::class, 'index'])
        ->name('api.penerima_hibah.index');
    Route::get('/api/pengusul-seleksi', [SelectionApplicantController::class, 'index'])
        ->name('api.pengusul_seleksi.index');
    Route::view('/pengumuman/penerima-hibah', 'shared.funded_proposals')
        ->name('penerima_hibah.page');
    Route::view('/pengumuman/pengusul-seleksi', 'shared.selection_applicants')
        ->name('pengusul_seleksi.page');
    Route::get('/api/announcements/{announcement}', [AnnouncementController::class, 'show'])
        ->name('api.announcements.show');
    Route::get('/api/announcements/{announcement}/attachment', [AnnouncementController::class, 'download'])
        ->name('api.announcements.download');
    Route::post('/api/announcements', [AnnouncementController::class, 'store'])
        ->middleware('role:Admin')
        ->name('api.announcements.store');
    Route::match(['put', 'patch'], '/api/announcements/{announcement}', [AnnouncementController::class, 'update'])
        ->middleware('role:Admin')
        ->name('api.announcements.update');
    Route::delete('/api/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
        ->middleware('role:Admin')
        ->name('api.announcements.destroy');

    // --- A-03/A-04: MANAJEMEN ROLE & HAK AKSES (KHUSUS ADMIN) ---
    Route::middleware('role:Admin')->group(function () {
        $roleRouteSets = [
            ['api/roles', 'api.roles'],
            ['api/role', 'api.role'],
            ['api/manajemen-role', 'api.manajemen_role'],
            ['api/role-management', 'api.role_management'],
            ['api/admin/roles', 'api.admin.roles'],
            ['admin/roles', 'admin.roles'],
            ['admin/role', 'admin.role'],
            ['admin/manajemen-role', 'admin.manajemen_role'],
            ['admin/manajemen-role', 'manajemen_role'],
            ['admin/role-management', 'admin.role_management'],
        ];

        foreach ($roleRouteSets as [$uri, $name]) {
            Route::get("/$uri", [ApiRoleController::class, 'index'])
                ->name("$name.index");
            Route::post("/$uri", [ApiRoleController::class, 'store'])
                ->name("$name.store");
            Route::get("/$uri/{role}", [ApiRoleController::class, 'show'])
                ->whereNumber('role')
                ->name("$name.show");
            Route::match(['put', 'patch'], "/$uri/{role}", [ApiRoleController::class, 'update'])
                ->whereNumber('role')
                ->name("$name.update");
            Route::delete("/$uri/{role}", [ApiRoleController::class, 'destroy'])
                ->whereNumber('role')
                ->name("$name.destroy");
        }
    });

    // --- F-03: KRITERIA & BOBOT PENILAIAN ---
    Route::middleware('role:Admin')->group(function () {
        Route::get('/api/kriteria-penilaian', [ApiKriteriaPenilaianController::class, 'index'])
            ->name('api.kriteria_penilaian.index');
        Route::post('/api/kriteria-penilaian', [ApiKriteriaPenilaianController::class, 'store'])
            ->name('api.kriteria_penilaian.store');
        Route::match(['put', 'patch'], '/api/kriteria-penilaian/bobot', [ApiKriteriaPenilaianController::class, 'updateBobot'])
            ->name('api.kriteria_penilaian.bobot.update');
        Route::get('/api/kriteria-penilaian/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'show'])
            ->whereNumber('kriteriaPenilaian')
            ->name('api.kriteria_penilaian.show');
        Route::match(['put', 'patch'], '/api/kriteria-penilaian/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'update'])
            ->whereNumber('kriteriaPenilaian')
            ->name('api.kriteria_penilaian.update');
        Route::delete('/api/kriteria-penilaian/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'destroy'])
            ->whereNumber('kriteriaPenilaian')
            ->name('api.kriteria_penilaian.destroy');

        Route::get('/api/kriteria', [ApiKriteriaPenilaianController::class, 'index'])
            ->name('api.kriteria.index');
        Route::post('/api/kriteria', [ApiKriteriaPenilaianController::class, 'store'])
            ->name('api.kriteria.store');
        Route::get('/api/kriteria/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'show'])
            ->whereNumber('kriteriaPenilaian')
            ->name('api.kriteria.show');
        Route::match(['put', 'patch'], '/api/kriteria/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'update'])
            ->whereNumber('kriteriaPenilaian')
            ->name('api.kriteria.update');
        Route::delete('/api/kriteria/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'destroy'])
            ->whereNumber('kriteriaPenilaian')
            ->name('api.kriteria.destroy');

        Route::get('/api/bobot-penilaian', [ApiKriteriaPenilaianController::class, 'index'])
            ->name('api.bobot_penilaian.index');
        Route::get('/api/penilaian-kriteria', [ApiKriteriaPenilaianController::class, 'index'])
            ->name('api.penilaian_kriteria.index');
        Route::post('/api/penilaian-kriteria', [ApiKriteriaPenilaianController::class, 'store'])
            ->name('api.penilaian_kriteria.store');
        Route::match(['put', 'patch'], '/api/penilaian-kriteria/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'update'])
            ->whereNumber('kriteriaPenilaian')
            ->name('api.penilaian_kriteria.update');
        Route::delete('/api/penilaian-kriteria/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'destroy'])
            ->whereNumber('kriteriaPenilaian')
            ->name('api.penilaian_kriteria.destroy');
        Route::post('/api/bobot-penilaian', [ApiKriteriaPenilaianController::class, 'store'])
            ->name('api.bobot_penilaian.store');
        Route::match(['put', 'patch'], '/api/bobot-penilaian', [ApiKriteriaPenilaianController::class, 'updateBobot'])
            ->name('api.bobot_penilaian.update');
        Route::match(['put', 'patch'], '/api/bobot-penilaian/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'update'])
            ->whereNumber('kriteriaPenilaian')
            ->name('api.bobot_penilaian.item.update');
        Route::delete('/api/bobot-penilaian/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'destroy'])
            ->whereNumber('kriteriaPenilaian')
            ->name('api.bobot_penilaian.destroy');

        Route::get('/admin/kriteria-penilaian', [ApiKriteriaPenilaianController::class, 'index'])
            ->name('admin.kriteria_penilaian.index');
        Route::post('/admin/kriteria-penilaian', [ApiKriteriaPenilaianController::class, 'store'])
            ->name('admin.kriteria_penilaian.store');
        Route::match(['put', 'patch'], '/admin/kriteria-penilaian/bobot', [ApiKriteriaPenilaianController::class, 'updateBobot'])
            ->name('admin.kriteria_penilaian.bobot.update');
        Route::get('/admin/kriteria-penilaian/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'show'])
            ->whereNumber('kriteriaPenilaian')
            ->name('admin.kriteria_penilaian.show');
        Route::match(['put', 'patch'], '/admin/kriteria-penilaian/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'update'])
            ->whereNumber('kriteriaPenilaian')
            ->name('admin.kriteria_penilaian.update');
        Route::delete('/admin/kriteria-penilaian/{kriteriaPenilaian}', [ApiKriteriaPenilaianController::class, 'destroy'])
            ->whereNumber('kriteriaPenilaian')
            ->name('admin.kriteria_penilaian.destroy');
    });

    // --- F-05: MASTER ITEM CHECKLIST KELENGKAPAN ---
    Route::middleware('role:Admin')->group(function () {
        foreach (['checklist-items', 'checklist-kelengkapan', 'item-checklist', 'master-checklist'] as $prefix) {
            $slug = str_replace('-', '_', $prefix);
            Route::get("/api/$prefix", [ApiChecklistItemController::class, 'index'])
                ->name("api.$slug.index");
            Route::post("/api/$prefix", [ApiChecklistItemController::class, 'store'])
                ->name("api.$slug.store");
            Route::get("/api/$prefix/{checklistItem}", [ApiChecklistItemController::class, 'show'])
                ->whereNumber('checklistItem')
                ->name("api.$slug.show");
            Route::match(['put', 'patch'], "/api/$prefix/{checklistItem}", [ApiChecklistItemController::class, 'update'])
                ->whereNumber('checklistItem')
                ->name("api.$slug.update");
            Route::delete("/api/$prefix/{checklistItem}", [ApiChecklistItemController::class, 'destroy'])
                ->whereNumber('checklistItem')
                ->name("api.$slug.destroy");
        }

        Route::get('/admin/checklist-items', [ApiChecklistItemController::class, 'index'])
            ->name('admin.checklist_items.index');
        Route::post('/admin/checklist-items', [ApiChecklistItemController::class, 'store'])
            ->name('admin.checklist_items.store');
        Route::get('/admin/checklist-items/{checklistItem}', [ApiChecklistItemController::class, 'show'])
            ->whereNumber('checklistItem')
            ->name('admin.checklist_items.show');
        Route::match(['put', 'patch'], '/admin/checklist-items/{checklistItem}', [ApiChecklistItemController::class, 'update'])
            ->whereNumber('checklistItem')
            ->name('admin.checklist_items.update');
        Route::delete('/admin/checklist-items/{checklistItem}', [ApiChecklistItemController::class, 'destroy'])
            ->whereNumber('checklistItem')
            ->name('admin.checklist_items.destroy');
    });

    // --- F-04: NILAI AKHIR PROPOSAL BERDASARKAN BOBOT ---
    Route::get('/api/proposal/{proposal}/nilai', [ApiProposalPenilaianController::class, 'show'])
        ->name('api.proposal.nilai.show');
    Route::get('/api/proposal/{proposal}/penilaian', [ApiProposalPenilaianController::class, 'show'])
        ->name('api.proposal.penilaian.show');
    Route::get('/api/proposal/{proposal}/nilai-akhir', [ApiProposalPenilaianController::class, 'nilaiAkhir'])
        ->name('api.proposal.nilai_akhir.show');
    Route::get('/api/proposal/{proposal}/skor', [ApiProposalPenilaianController::class, 'nilaiAkhir'])
        ->name('api.proposal.skor.show');
    Route::match(['put', 'patch', 'post'], '/api/proposal/{proposal}/nilai', [ApiProposalPenilaianController::class, 'update'])
        ->name('api.proposal.nilai.update');
    Route::match(['put', 'patch', 'post'], '/api/proposal/{proposal}/penilaian', [ApiProposalPenilaianController::class, 'update'])
        ->name('api.proposal.penilaian.update');

    // --- F-06: VERIFIKASI CHECKLIST KELENGKAPAN PROPOSAL ---
    foreach (['checklist', 'checklist-kelengkapan', 'verifikasi-checklist', 'verification-checklist', 'checklist-verification', 'checklist-verifikasi'] as $segment) {
        $slug = str_replace('-', '_', $segment);
        Route::get("/api/proposal/{proposal}/$segment", [ApiProposalChecklistController::class, 'show'])
            ->name("api.proposal.$slug.show");
        Route::match(['put', 'patch', 'post'], "/api/proposal/{proposal}/$segment", [ApiProposalChecklistController::class, 'update'])
            ->name("api.proposal.$slug.update");
        Route::match(['put', 'patch', 'post'], "/api/proposal/{proposal}/$segment/{checklistItem}", [ApiProposalChecklistController::class, 'updateItem'])
            ->whereNumber('checklistItem')
            ->name("api.proposal.$slug.item.update");
    }
    Route::get('/api/proposal/{proposal}/checklist-items', [ApiProposalChecklistController::class, 'show'])
        ->name('api.proposal.checklist_items.show');
    Route::match(['put', 'patch', 'post'], '/api/proposal/{proposal}/checklist-items', [ApiProposalChecklistController::class, 'update'])
        ->name('api.proposal.checklist_items.update');

    // =====================================================================
    // SHARED ACTIONS (Digunakan oleh Admin/Wadek/Kapus/Warek untuk Approval)
    // =====================================================================
    Route::controller(ProposalController::class)->group(function () {
        Route::post('/proposal/{id}/approve', 'approve')->name('proposal.approve');
        Route::post('/proposal/{id}/reject', 'reject')->name('proposal.reject');
    });
    Route::get('/image-view/{filename}', function ($filename) {
        $path = storage_path('app/public/tanda_tangan/' . $filename);

        if (!file_exists($path)) {
            abort(404);
        }

        $file = File::get($path);
        $type = File::mimeType($path);

        $response = Response::make($file, 200);
        $response->header("Content-Type", $type);

        return $response;
    })->name('storage.view');

    // =====================================================================
    // 1. ADMIN SECTION
    // =====================================================================
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::view('/kelola-role', 'admin.roles.index')
            ->middleware('role:Admin')
            ->name('roles.page');
        Route::middleware('role:Admin')->controller(AdminDeadlineController::class)->group(function () {
            Route::get('/deadlines', 'index')->name('deadlines.index');
            Route::post('/deadlines', 'store')->name('deadlines.store');
            Route::put('/deadlines', 'update')->name('deadlines.update');
        });
        Route::post('/rekapitulasi/{proposal}/kontrak', [AdminContractController::class, 'store'])
            ->middleware('role:Admin')
            ->name('rekapitulasi.kontrak.store');
        Route::get('/rekapitulasi/{proposal}/kontrak', [AdminContractController::class, 'download'])
            ->middleware('role:Admin')
            ->name('rekapitulasi.kontrak.download');
        Route::put('/deadlines/progress-report', [AdminDeadlineController::class, 'updateProgressReport'])
            ->middleware('role:Admin')
            ->name('deadlines.progress_report.update');
        Route::delete('/deadlines/progress-report', [AdminDeadlineController::class, 'destroyProgressReport'])
            ->middleware('role:Admin')
            ->name('deadlines.progress_report.destroy');
        Route::put('/deadlines/final-report', [AdminDeadlineController::class, 'updateFinalReport'])
            ->middleware('role:Admin')
            ->name('deadlines.final_report.update');
        Route::delete('/deadlines/final-report', [AdminDeadlineController::class, 'destroyFinalReport'])
            ->middleware('role:Admin')
            ->name('deadlines.final_report.destroy');
        Route::put('/deadlines/proposal/{announcement}', [AdminDeadlineController::class, 'updateProposal'])
            ->middleware('role:Admin')
            ->name('deadlines.proposal.update');
        Route::delete('/deadlines/proposal/{announcement}', [AdminDeadlineController::class, 'destroyProposal'])
            ->middleware('role:Admin')
            ->name('deadlines.proposal.destroy');
        Route::match(['put', 'patch'], '/deadlines/{deadline}', [AdminDeadlineController::class, 'updateDeadline'])
            ->middleware('role:Admin')
            ->whereNumber('deadline')
            ->name('deadlines.deadline.update');
        Route::delete('/deadlines/{deadline}', [AdminDeadlineController::class, 'destroy'])
            ->middleware('role:Admin')
            ->whereNumber('deadline')
            ->name('deadlines.destroy');
        Route::delete('/deadlines/type/{type}', [AdminDeadlineController::class, 'destroyByType'])
            ->middleware('role:Admin')
            ->name('deadlines.type.destroy');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->middleware('role:Admin')
            ->name('dashboard');
        Route::get('/pengumuman', [AdminAnnouncementController::class, 'index'])
            ->middleware('role:Admin')
            ->name('announcements.index');

        Route::get('/rekapitulasi/detail/{id}', [AdminDetailProposalController::class, 'show'])
            ->middleware('role:Admin')
            ->name('rekapitulasi.detail');

        Route::get('/customization', [AdminCustomizationController::class, 'index'])->name('customization');

        Route::get('/customization/general', [AdminCustomizationController::class, 'general'])->name('customization.general');
        Route::post('/customization/general', [AdminCustomizationController::class, 'update'])->name('customization.update');

        Route::middleware('role:Admin')->group(function () {
            Route::get('/customization/skema', [AdminCustomizationController::class, 'skema'])->name('customization.skema');
            Route::post('/customization/skala', [AdminCustomizationController::class, 'storeSkala'])->name('customization.skala.store');
            Route::put('/customization/skala/{id}', [AdminCustomizationController::class, 'updateSkala'])->name('customization.skala.update');
            Route::delete('/customization/skala/{id}', [AdminCustomizationController::class, 'destroySkala'])->name('customization.skala.delete');
            Route::post('/customization/skema', [AdminCustomizationController::class, 'storeSkema'])->name('customization.skema.store');
            Route::put('/customization/skema/{id}', [AdminCustomizationController::class, 'updateSkema'])->name('customization.skema.update');
            Route::delete('/customization/skema/{id}', [AdminCustomizationController::class, 'destroySkema'])->name('customization.skema.delete');
        });

        Route::get('/customization/prodi', [AdminCustomizationController::class, 'prodi'])->name('customization.prodi');
        Route::post('/customization/prodi', [AdminCustomizationController::class, 'storeProdi'])->name('customization.prodi.store');
        Route::put('/customization/prodi/{id}', [AdminCustomizationController::class, 'updateProdi'])->name('customization.prodi.update');
        Route::delete('/customization/prodi/{id}', [AdminCustomizationController::class, 'destroyProdi'])->name('customization.prodi.delete');

        Route::get('/customization/profile', [AdminCustomizationController::class, 'profileAttributes'])->name('customization.profile');

        Route::middleware('role:Admin')->group(function () {
            Route::get('/customization/jenis-kegiatan', [JenisKegiatanController::class, 'index'])
                ->name('customization.jenis_kegiatan');
            Route::post('/customization/jenis-kegiatan', [JenisKegiatanController::class, 'store'])
                ->name('customization.jenis_kegiatan.store');
            Route::put('/customization/jenis-kegiatan/{jenisKegiatan}', [JenisKegiatanController::class, 'update'])
                ->name('customization.jenis_kegiatan.update');
        });

       Route::view('/customization/checklist', 'admin.customization.checklist')
       ->middleware('role:Admin')
       ->name('customization.checklist');
        Route::post('/customization/fakultas', [AdminCustomizationController::class, 'storeFakultas'])->name('customization.fakultas.store');
        Route::delete('/customization/fakultas/{id}', [AdminCustomizationController::class, 'destroyFakultas'])->name('customization.fakultas.delete');

        Route::post('/customization/fakultas-prodi', [AdminCustomizationController::class, 'storeFakultasProdi'])->name('customization.fakultas_prodi.store');
        Route::delete('/customization/fakultas-prodi/{id}', [AdminCustomizationController::class, 'destroyFakultasProdi'])->name('customization.fakultas_prodi.delete');

        Route::post('/customization/jabatan', [AdminCustomizationController::class, 'storeJabatan'])->name('customization.jabatan.store');
        Route::delete('/customization/jabatan/{id}', [AdminCustomizationController::class, 'destroyJabatan'])->name('customization.jabatan.delete');

        Route::controller(AdminManageUserController::class)->middleware('role:Admin')->group(function () {
            Route::get('/manajemen-user', 'index')->name('manajemen_user');
            Route::post('/manajemen-user', 'store')->name('manajemen_user.store');
            Route::put('/manajemen-user/{user}', 'update')->name('manajemen_user.update');
            Route::delete('/manajemen-user/{user}', 'destroy')->name('manajemen_user.destroy');
        });

        Route::controller(AdminRekapitulasiProposalController::class)->group(function () {
            Route::get('/rekapitulasi', 'index')->name('rekapitulasi');
            Route::patch('/rekapitulasi/{id}/keputusan', 'updateKeputusan')
                ->middleware('role:Admin')
                ->name('rekapitulasi.keputusan');
            Route::get('/rekapitulasi/export-excel', 'exportExcel')->name('rekap.export');
        });

        Route::get('/rekapitulasi/{proposal}/output-recap', [AdminOutputRecapController::class, 'show'])
            ->name('rekapitulasi.output_recap');

        Route::get('/statistik/{kategori}', [AdminListStatistikController::class, 'list'])
            ->middleware('role:Admin')
            ->name('statistik.list');
        Route::post('/panduan/store', [AdminUploadPanduanController::class, 'store'])->name('panduan.store');
    });

    // =====================================================================
    // 2. DOSEN SECTION
    // =====================================================================
    Route::prefix('dosen')->name('dosen.')->group(function () {
        Route::get('/dashboard', [DosenDashboardController::class, 'index'])
            ->middleware('role:Dosen,Dosen Pengusul')
            ->name('dashboard');
        Route::get('/penelitian', [DosenDashboardController::class, 'index'])
            ->middleware('role:Dosen,Dosen Pengusul')
            ->name('penelitian');
        Route::get('/pengabdian', [DosenDashboardController::class, 'index'])
            ->middleware('role:Dosen,Dosen Pengusul')
            ->name('pengabdian');
        Route::get('/call-penelitian', [DosenDashboardController::class, 'callPenelitian'])
            ->middleware('role:Dosen,Dosen Pengusul')
            ->name('call_penelitian');
        Route::get('/call-pengabdian', [DosenDashboardController::class, 'callPengabdian'])
            ->middleware('role:Dosen,Dosen Pengusul')
            ->name('call_pengabdian');

        // Pengajuan
        Route::controller(DosenPengajuanSkemaDanForm::class)->group(function () {
            Route::get('/pengajuan/skema', 'showSkema')->name('pengajuan.skema');
            Route::get('/pengajuan/form/{year}/{skemaId}/{role}', 'showForm')->name('pengajuan.form');
        });

        // Cek LDAP Dosen & Mahasiswa
        Route::get('/pengajuan/check-dosen', [DosenCekAnggotaProposal::class, 'checkId'])->name('pengajuan.check-dosen');
        Route::get('/pengajuan/check-mahasiswa', [DosenCekAnggotaProposal::class, 'checkMahasiswa'])->name('pengajuan.check-mahasiswa');

        Route::post('/tesproposal/store', [DosenPengajuanProposalController::class, 'store'])->name('tesproposal.store');
        Route::post('/pengajuan/lampiran/{proposal_id}', [DosenLampiranProposalController::class, 'store'])->name('lampiran.store');
        Route::post('/proposal/{proposal}/documents', [DosenProposalDocumentController::class, 'store'])
            ->name('proposal.documents.store');
        Route::delete('/proposal/{proposal}/documents/{document}', [DosenProposalDocumentController::class, 'destroy'])
            ->name('proposal.documents.destroy');
        Route::post('/proposal/{proposal}/progress-reports', [DosenProgressReportController::class, 'store'])
            ->name('proposal.progress_reports.store');
        Route::get('/proposal/{proposal}/progress-reports/{report}/file', [DosenProgressReportController::class, 'download'])
            ->name('proposal.progress_reports.download');
        Route::post('/proposal/{proposal}/activity-documents', [DosenActivityDocumentController::class, 'store'])
            ->name('proposal.activity_documents.store');
        Route::get('/proposal/{proposal}/activity-documents/{document}/file', [DosenActivityDocumentController::class, 'download'])
            ->name('proposal.activity_documents.download');
        Route::post('/proposal/{proposal}/activity-completion', [DosenActivityDocumentController::class, 'complete'])
            ->name('proposal.activity.complete');
        Route::put('/proposal/{proposal}/outputs/journals', [DosenJournalOutputController::class, 'update'])
            ->name('proposal.outputs.journals.update');
        Route::put('/proposal/{proposal}/outputs/manuscripts', [DosenManuscriptOutputController::class, 'update'])
            ->name('proposal.outputs.manuscripts.update');
        Route::put('/proposal/{proposal}/outputs/patents', [DosenPatentOutputController::class, 'update'])
            ->name('proposal.outputs.patents.update');
        Route::match(['put', 'patch'], '/proposal/{proposal}/outputs/{output}', [DosenOutputController::class, 'update'])
            ->name('proposal.outputs.update');
        Route::match(['put', 'patch'], '/proposal/{proposal}/outputs/{output}/status', [DosenOutputController::class, 'updateStatus'])
            ->name('proposal.outputs.status.update');
        Route::match(['put', 'patch'], '/proposal/{proposal}/outputs/{output}/publication', [DosenOutputController::class, 'updatePublication'])
            ->name('proposal.outputs.publication.update');
        Route::get('/proposal/{proposal}/outputs/{output}/history', [DosenOutputController::class, 'history'])
            ->name('proposal.outputs.history');
        Route::post('/proposal/{proposal}/assignment-letter', [DosenAssignmentLetterController::class, 'store'])
            ->name('proposal.assignment_letter.store');
        Route::get('/proposal/{proposal}/assignment-letter/file', [DosenAssignmentLetterController::class, 'download'])
            ->name('proposal.assignment_letter.download');
        Route::put('/proposal/{proposal}/video', [DosenActivityVideoController::class, 'update'])
            ->name('proposal.video.update');
        Route::put('/proposal/{proposal}/media-links', [DosenMediaLinkController::class, 'update'])
            ->name('proposal.media_links.update');

        // Konfirmasi Anggota
        Route::controller(DosenKonfirmasiAnggotaController::class)->group(function () {
            Route::get('/anggota_request', 'index')->name('anggota_request');
            Route::post('/anggota_request/{id}/terima', 'terima')->name('anggota.terima');
            Route::post('/anggota_request/{id}/tolak', 'tolak')->name('anggota.tolak');
        });

        // Detail & Export
        Route::controller(DosenDetailProposalController::class)->group(function () {
            Route::get('/proposal/{id}/detail', 'detail')->name('detail_proposal');
            Route::get('/proposal/{id}/export-pdf', 'exportPdf')->name('proposal.export_pdf');
        });

        // Statistik
        Route::get('/statistik/{kategori}', [DosenListStatistikController::class, 'showList'])->name('statistik.list');
    });

    // =====================================================================
    // 3. WAKIL DEKAN 3 SECTION (FIXED & STANDARDIZED)
    // =====================================================================
    Route::prefix('wakil_dekan3')->name('wakil_dekan3.')->group(function () {
        Route::middleware('role:Wakil Dekan 3')->group(function () {
            Route::get('/proposals/{proposal}/administrative-verification', [AdministrativeVerificationController::class, 'page'])
                ->name('administrative_verification.page');
            Route::get('/api/proposals/{proposal}/administrative-verification', [AdministrativeVerificationController::class, 'show'])
                ->name('administrative_verification.show');
            Route::patch('/api/proposals/{proposal}/administrative-verification', [AdministrativeVerificationController::class, 'store'])
                ->name('administrative_verification.store');
        });

        Route::view('/pengesahan', 'wakil_dekan3.signature_queue')
            ->middleware('role:Wakil Dekan 3')
            ->name('signature_queue');

        Route::get('/dashboard', [WakilDekan3DashboardController::class, 'index'])
            ->middleware('role:Wakil Dekan 3')
            ->name('dashboard');

        Route::controller(WakilDekan3ValidasiController::class)->group(function () {
            Route::get('/api/antrian-pengesahan', 'signatureQueue')
                ->middleware('role:Wakil Dekan 3')
                ->name('api.antrian_pengesahan');
            Route::get('/validasi', 'index')
                ->middleware('role:Wakil Dekan 3')
                ->name('validasi');
            Route::patch('/validasi/{id}/keputusan', 'updateKeputusan')
                ->middleware('role:Wakil Dekan 3')
                ->name('validasi.keputusan');
            Route::post('/notify/dekan', 'notifyDekanUploadTTD')
                ->middleware('role:Wakil Dekan 3')
                ->name('notify.dekan');
        });

        Route::get('/validasi/{id}/detail', [WakilDekan3DetailProposalController::class, 'show'])
            ->middleware('role:Wakil Dekan 3')
            ->name('validasi.detail');
        Route::get('/statistik/{kategori}', [WakilDekan3ListStatistikController::class, 'showList'])
            ->middleware('role:Wakil Dekan 3')
            ->name('statistik.list');
    });

    // =====================================================================
    // 4. KEPALA PUSAT SECTION (FIXED & STANDARDIZED)
    // =====================================================================
    Route::prefix('kepala_pusat')->name('kepala_pusat.')->group(function () {
        Route::get('/dashboard', [KepalaPusatDashboardController::class, 'index'])
            ->middleware('role:Kepala Pusat 1,Kepala Pusat 2,Kepala Pusat 3,Kepala Pusat 4,Kepala Pusat 5')
            ->name('dashboard');

        Route::controller(KepalaPusatValidasiController::class)->group(function () {
            Route::get('/validasi', 'index')->name('validasi');
            Route::patch('/validasi/{id}/keputusan', 'updateKeputusan')
                ->middleware('role:Kepala Pusat 1,Kepala Pusat 2,Kepala Pusat 3,Kepala Pusat 4,Kepala Pusat 5')
                ->name('validasi.keputusan');
        });

        Route::get('/validasi/{id}/detail', [KepalaPusatDetailProposalController::class, 'show'])->name('validasi.detail');
        Route::get('/statistik/{kategori}', [KepalaPusatListStatistikController::class, 'showList'])->name('statistik.list');
    });

    // =====================================================================
    // 5. WAKIL REKTOR 3 SECTION (FIXED & STANDARDIZED)
    // =====================================================================
    Route::prefix('wakil_rektor')->name('wakil_rektor.')->group(function () {
        Route::get('/dashboard', [WakilRektor3DashboardController::class, 'index'])
            ->middleware('role:Wakil Rektor 3')
            ->name('dashboard');

        Route::controller(WakilRektor3ValidasiController::class)->group(function () {
            Route::get('/validasi', 'index')->name('validasi');
            Route::patch('/validasi/{id}/keputusan', 'updateKeputusan')
                ->middleware('role:Wakil Rektor 3')
                ->name('validasi.keputusan');
        });

        Route::get('/validasi/{id}/detail', [WakilRektor3DetailProposalController::class, 'show'])->name('validasi.detail');
        Route::get('/statistik/{kategori}', [WakilRektor3ListStatistikController::class, 'showList'])->name('statistik.list');
    });

    // =====================================================================
    // 6. DEKAN SECTION
    // =====================================================================
    Route::prefix('dekan')->name('dekan.')->middleware('role:Dekan')->group(function () {
        Route::get('/dashboard', [DekanDashboardController::class, 'index'])
            ->name('dashboard');

        Route::controller(DekanMonitoringController::class)->group(function () {
            Route::get('/monitoring', 'index')->name('monitoring');
        });

        Route::get('/monitoring/{id}/detail', [DekanDetailProposalController::class, 'show'])->name('monitoring.detail');
        Route::get('/statistik/{kategori}', [DekanListStatistikController::class, 'showList'])->name('statistik.list');
    });

});

require __DIR__ . '/auth.php';
Route::get('/akses_ditolak', function () {
    return redirect()->route('dosen.dashboard')
        ->with('error', 'Anda tidak memiliki akses ke proposal ini.');
});

// =========================================================================
// SPRINT 6: EMAIL BLAST & GOOGLE SCHOLAR PUBLICATIONS
// =========================================================================
Route::middleware('auth')->group(function () {
    Route::middleware('role:Admin')->group(function () {
        Route::get('/api/admin/email-blasts', [EmailBlastController::class, 'index'])
            ->name('api.admin.email_blast.index');
        Route::post('/api/admin/email-blasts', [EmailBlastController::class, 'send'])
            ->name('api.admin.email_blast.send');

        Route::post('/api/admin/scholar-sync', [ScholarSyncController::class, 'trigger'])
            ->name('api.admin.scholar_sync.trigger');
        Route::get('/api/admin/scholar-sync/logs', [ScholarSyncController::class, 'logs'])
            ->name('api.admin.scholar_sync.logs');
    });

    Route::get('/api/publikasi-dosen', [PublikasiDosenController::class, 'index'])
        ->name('api.publikasi_dosen.index');
    Route::get('/api/publikasi-dosen/{publikasiDosen}', [PublikasiDosenController::class, 'show'])
        ->whereNumber('publikasiDosen')
        ->name('api.publikasi_dosen.show');
    Route::match(['put', 'patch'], '/api/publikasi-dosen/{publikasiDosen}', [PublikasiDosenController::class, 'update'])
        ->whereNumber('publikasiDosen')
        ->name('api.publikasi_dosen.update');
});
