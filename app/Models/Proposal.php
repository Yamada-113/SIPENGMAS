<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\ProposalLampiran;

class Proposal extends Model
{
    use HasFactory;

    protected $table = 'proposal';

    protected $fillable = [
        'user_id',
        'tahun_pelaksanaan',
        'skala_pelaksanaan',
        'skema',
        'kategori',
        'status_progress',
        'submitted_at',
        'feedback',
        'status_keputusan',
        'dana_disetujui',
        'masukan_reviewer',
        'video_url',
        'activity_completed_at',
        'catatan_keputusan',
        'keputusan_oleh',
        'keputusan_pada',
        'file_proposal',
        'file_proposal_original_name',
        'file_proposal_size',
        'file_proposal_mime_type',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'file_proposal_size' => 'integer',
        'dana_disetujui' => 'decimal:2',
        'submitted_at' => 'datetime',
        'keputusan_pada' => 'datetime',
        'activity_completed_at' => 'datetime',
    ];

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class, 'proposal_id');
    }

    /**
     * Surat tugas kegiatan yang diunggah pengusul.
     */
    public function assignmentLetter(): HasOne
    {
        return $this->hasOne(AssignmentLetter::class, 'proposal_id');
    }

    /**
     * Laporan kemajuan kegiatan yang diunggah pengusul.
     */
    public function progressReports(): HasMany
    {
        return $this->hasMany(ProgressReport::class, 'proposal_id');
    }

    /**
     * Laporan akhir kegiatan yang diunggah pengusul.
     */
    public function finalReports(): HasMany
    {
        return $this->hasMany(FinalReport::class, 'proposal_id');
    }

    /**
     * Anggota non-dosen (selain mahasiswa) yang tercatat pada proposal.
     */
    public function members(): HasMany
    {
        return $this->hasMany(ProposalMember::class, 'proposal_id')->orderBy('id');
    }

    public function proposalMembers(): HasMany
    {
        return $this->members();
    }

    public function nonDosenMembers(): HasMany
    {
        return $this->members()->where('jenis', 'non_dosen');
    }

    public function anggotaNonDosen(): HasMany
    {
        return $this->nonDosenMembers();
    }

    /**
     * Dokumentasi kegiatan Pengabdian yang diunggah pengusul.
     */
    public function activityDocuments(): HasMany
    {
        return $this->hasMany(ActivityDocument::class, 'proposal_id');
    }

    /**
     * Kegiatan dianggap terdokumentasi jika sudah memiliki minimal satu berkas.
     */
    public function hasActivityDocumentation(): bool
    {
        return $this->activityDocuments()->exists();
    }

    /**
     * Luaran kegiatan (jurnal, dll.) yang dicatat pengusul.
     */
    public function outputs(): HasMany
    {
        return $this->hasMany(Output::class, 'proposal_id');
    }

    /**
     * Tautan publikasi media massa kegiatan Pengabdian.
     */
    public function mediaLinks(): HasMany
    {
        return $this->hasMany(MediaLink::class, 'proposal_id')->orderBy('id');
    }

    /**
     * Kegiatan dianggap punya publikasi jika sudah memiliki minimal satu tautan.
     */
    public function hasMediaLinks(): bool
    {
        return $this->mediaLinks()->exists();
    }

    // =========================================================================
    // RELATIONS (ELOQUENT RELATIONSHIPS)
    // =========================================================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function identitas(): HasOne
    {
        return $this->hasOne(ProposalCoreIdentitas::class, 'proposal_id');
    }

    public function atribut(): HasOne
    {
        return $this->hasOne(ProposalCoreAtribut::class, 'proposal_id');
    }
    public function skemaRef()
    {
        return $this->belongsTo(\App\Models\Skema::class, 'skema', 'id');
    }

    public function uraian(): HasOne
    {
        return $this->hasOne(ProposalCoreUraian::class, 'proposal_id');
    }

    public function anggotaDosen(): HasMany
    {
        return $this->hasMany(ProposalCoreAnggotaDosen::class, 'proposal_id');
    }

    public function anggotaMahasiswa(): HasMany
    {
        return $this->hasMany(ProposalCoreAnggotaMahasiswa::class, 'proposal_id');
    }

    public function biaya(): HasOne
    {
        return $this->hasOne(ProposalCoreBiaya::class, 'proposal_id');
    }

    public function pengesahan(): HasOne
    {
        return $this->hasOne(ProposalCorePengesahan::class, 'proposal_id');
    }
    public function lampiran(): HasMany
    {
        return $this->hasMany(ProposalLampiran::class, 'proposal_id');
    }

    public function verificationChecklist(): HasOne
    {
        return $this->hasOne(VerificationChecklist::class, 'proposal_id');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(ProposalPenilaian::class, 'proposal_id');
    }

    public function checklistVerifications(): HasMany
    {
        return $this->hasMany(ChecklistVerification::class, 'proposal_id');
    }

    // =========================================================================
    // ACCESSORS (VIRTUAL ATTRIBUTES)
    // =========================================================================

    /**
     * Nilai akhir proposal dihitung dari nilai per kriteria dikalikan bobot
     * kriteria aktif di database. Mengembalikan 0 jika belum ada nilai atau
     * kriteria belum lengkap agar tidak terjadi pembagian dengan nol.
     */
    public function hitungNilaiAkhir(): int|float
    {
        $kriterias = KriteriaPenilaian::query()
            ->where('is_active', true)
            ->get();

        $totalBobot = (float) $kriterias->sum('bobot');
        if ($kriterias->isEmpty() || $totalBobot <= 0) {
            return 0;
        }

        $penilaians = $this->relationLoaded('penilaians')
            ? $this->penilaians->keyBy('kriteria_penilaian_id')
            : $this->penilaians()->get()->keyBy('kriteria_penilaian_id');

        $total = 0.0;
        foreach ($kriterias as $kriteria) {
            $penilaian = $penilaians->get($kriteria->id);
            if ($penilaian === null || $penilaian->nilai === null) {
                return 0;
            }

            $total += (float) $penilaian->nilai * (float) $kriteria->bobot;
        }

        $hasil = round($total / $totalBobot, 2);

        return floor($hasil) === $hasil ? (int) $hasil : $hasil;
    }

    public function getNilaiAkhirAttribute(): int|float
    {
        return $this->hitungNilaiAkhir();
    }

    public function getTotalSkorAttribute(): int|float
    {
        return $this->hitungNilaiAkhir();
    }

    public function getStatusPenilaianAttribute(): string
    {
        $kriterias = KriteriaPenilaian::query()
            ->where('is_active', true)
            ->get();

        if ($kriterias->isEmpty()) {
            return 'belum_dinilai';
        }

        $penilaians = $this->relationLoaded('penilaians')
            ? $this->penilaians->keyBy('kriteria_penilaian_id')
            : $this->penilaians()->get()->keyBy('kriteria_penilaian_id');

        if ($penilaians->isEmpty()) {
            return 'belum_dinilai';
        }

        foreach ($kriterias as $kriteria) {
            $penilaian = $penilaians->get($kriteria->id);
            if ($penilaian === null || $penilaian->nilai === null) {
                return 'belum_lengkap';
            }
        }

        return 'lengkap';
    }

    /**
     * 1. Total Dana (Dihitung Otomatis dari Relasi Biaya)
     * Cara panggil: $proposal->total_dana
     */
    public function getTotalDanaAttribute()
    {
        if (!$this->biaya) {
            return 0;
        }

        return ((int) $this->biaya->honor_output) +
               ((int) $this->biaya->belanja_non_operasional) +
            //    $this->biaya->bahan_habis_pakai +
               ((int) $this->biaya->transportasi) +
               ((int) $this->biaya->lain_lain);

    }

    public function getFileProposalSizeFormattedAttribute(): ?string
    {
        if ($this->file_proposal_size === null) {
            return null;
        }

        if ($this->file_proposal_size >= 1024 * 1024) {
            return number_format($this->file_proposal_size / (1024 * 1024), 2, ',', '.').' MB';
        }

        return number_format($this->file_proposal_size / 1024, 2, ',', '.').' KB';
    }

    /**
     * 2. Label Status (Konsisten untuk Semua Role)
     * Cara panggil: $proposal->status_label
     */
    public function getStatusLabelAttribute()
    {
        if ($this->status_keputusan !== null) {
            return $this->status_keputusan;
        }

        return match ($this->status_progress) {
            0 => 'Menunggu Anggota',
            1 => 'Menunggu Verifikasi Administrasi',
            2 => 'Menunggu Validasi Pusat',
            3 => 'Menunggu Validasi Warek',
            4 => 'Didanai / Selesai',
            99 => 'Ditolak',
            default => 'Status Tidak Diketahui',
        };
    }

    /**
     * 3. Warna Status (Bootstrap Class)
     * Cara panggil: $proposal->status_color
     */
    public function getStatusColorAttribute()
    {
        if ($this->status_keputusan === 'Didanai') {
            return 'success';
        }

        if ($this->status_keputusan === 'Direvisi') {
            return 'warning';
        }

        if (in_array($this->status_keputusan, ['Ditolak', 'Tidak Didanai'], true)) {
            return 'danger';
        }

        return match ($this->status_progress) {
            0 => 'warning',      // Kuning
            1 => 'info',         // Biru Muda
            2 => 'primary',      // Biru
            3 => 'primary',      // Biru
            4 => 'success',      // Hijau
            99 => 'danger',      // Merah
            default => 'secondary', // Abu-abu
        };
    }


    /**
     * 4. Label Skema Lengkap (Gabungan Skala & ID)
     * Cara panggil: $proposal->skema_label
     */
    public function getSkemaLabelAttribute()
    {
        $idSkema = (string) $this->skema;
        $skala = $this->skala_pelaksanaan;

        if ($skala == 'Prodi') {
            return match ($idSkema) {
                '1' => 'Prodi - Teknik Informatika',
                '2' => 'Prodi - Perpustakaan & Sains Informasi',
                default => 'Prodi - ID: ' . $idSkema,
            };
        } elseif ($skala == 'Pusat') {
            return match ($idSkema) {
                '1' => 'Pusat - Peduli Penglihatan',
                '2' => 'Pusat - Peduli TB',
                '3' => 'Pusat - Pemberdayaan Desa',
                '4' => 'Pusat - Peduli HIV/AIDS',
                '5' => 'Pusat - Pelayanan Keluarga Sejahtera',
                default => 'Pusat - ID: ' . $idSkema,
            };
        }

        return $skala . ' - ' . $idSkema;
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    public function isJalurPusat()
    {
        return $this->skala_pelaksanaan === 'Pusat';
    }
}