<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'entity',
        'entity_id',
        'action',
        'diff',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'diff' => 'array',
            'changed_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'user_id');
    }

    public function entityLabel(): string
    {
        return match ($this->entity) {
            'members' => 'Anggota',
            'member_periods' => 'Kepengurusan',
            'periods' => 'Periode',
            'divisions' => 'Divisi',
            'settings' => 'Pengaturan SOP',
            'recruitment_applications' => 'Seleksi Calon Anggota',
            'meetings' => 'Rapat',
            'attendances' => 'Absensi',
            'fund_sources' => 'Sumber Dana',
            'kas_bills' => 'Tagihan Kas',
            'kas_payments' => 'Pembayaran Kas',
            'finance_transactions' => 'Transaksi Keuangan',
            'prokers' => 'Program Kerja',
            'squads' => 'Kepanitiaan (Squad)',
            'squad_members' => 'Anggota Squad',
            'partners' => 'Mitra',
            'proker_partners' => 'Kemitraan Proker',
            'proposals' => 'Proposal',
            'approval_steps' => 'Tahap Persetujuan',
            'budget_requests' => 'Pengajuan RAB',
            'budget_items' => 'Rincian RAB',
            'reports' => 'Laporan LPU/LPJ',
            'letters' => 'Persuratan',
            'documents' => 'Arsip Dokumen',
            'eval_indicators' => 'Indikator Evaluasi',
            'eval_scores' => 'Nilai Evaluasi',
            'eval_findings' => 'Temuan Evaluasi',
            'feedbacks' => 'Aspirasi & Laporan',
            'achievements' => 'Prestasi Anggota',
            'inventory_items' => 'Barang Inventaris',
            'inventory_loans' => 'Peminjaman Inventaris',
            default => ucfirst(str_replace('_', ' ', $this->entity)),
        };
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'created' => 'Tambah',
            'updated' => 'Ubah',
            'deleted' => 'Hapus',
            'login' => 'Login',
            default => ucfirst($this->action),
        };
    }

    public function actionBadgeClass(): string
    {
        return match ($this->action) {
            'created' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'updated' => 'bg-amber-50 text-amber-800 border-amber-200',
            'deleted' => 'bg-rose-50 text-rose-700 border-rose-200',
            'login' => 'bg-sky-50 text-sky-700 border-sky-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    /**
     * @return array<int, array{field: string, old: ?string, new: ?string}>
     */
    public function formattedChanges(): array
    {
        $diff = $this->diff ?? [];
        $ignored = ['id', 'created_at', 'updated_at'];

        if ($this->action === 'updated') {
            $old = $diff['old'] ?? [];
            $new = $diff['new'] ?? [];
            $items = [];

            foreach ($new as $key => $newValue) {
                if (in_array($key, $ignored, true)) {
                    continue;
                }
                $items[] = [
                    'field' => $this->fieldLabel($key),
                    'old' => $this->formatValue($old[$key] ?? null),
                    'new' => $this->formatValue($newValue),
                ];
            }

            return $items;
        }

        if ($this->action === 'created') {
            $data = $diff['new'] ?? $diff;
            $items = [];

            foreach ($data as $key => $value) {
                if (in_array($key, $ignored, true) || $value === null || $value === '') {
                    continue;
                }
                $items[] = [
                    'field' => $this->fieldLabel($key),
                    'old' => null,
                    'new' => $this->formatValue($value),
                ];
            }

            return $items;
        }

        if ($this->action === 'deleted') {
            $data = $diff['old'] ?? $diff;
            $items = [];

            foreach ($data as $key => $value) {
                if (in_array($key, $ignored, true) || $value === null || $value === '') {
                    continue;
                }
                $items[] = [
                    'field' => $this->fieldLabel($key),
                    'old' => $this->formatValue($value),
                    'new' => null,
                ];
            }

            return $items;
        }

        $items = [];
        foreach ($diff as $key => $value) {
            $items[] = [
                'field' => $this->fieldLabel($key),
                'old' => null,
                'new' => $this->formatValue($value),
            ];
        }

        return $items;
    }

    protected function fieldLabel(string $key): string
    {
        return match ($key) {
            'name' => 'Nama',
            'nim' => 'NIM',
            'email' => 'Email',
            'phone' => 'No. HP',
            'angkatan' => 'Angkatan',
            'lkmm1_status' => 'LKMM I',
            'agreed_tata_tertib' => 'Setuju Tata Tertib',
            'period_id' => 'ID Periode',
            'member_id' => 'ID Anggota',
            'division_id' => 'ID Divisi',
            'preferred_division_id' => 'ID Divisi Pilihan',
            'placed_division_id' => 'ID Divisi Penempatan',
            'meeting_id' => 'ID Rapat',
            'position' => 'Jabatan',
            'role' => 'Role',
            'status' => 'Status',
            'start_date' => 'Tgl Mulai',
            'end_date' => 'Tgl Selesai',
            'is_active' => 'Periode Aktif',
            'key' => 'Parameter',
            'value' => 'Nilai',
            'stage' => 'Tahap',
            'score' => 'Skor',
            'interview_done' => 'Wawancara',
            'title' => 'Judul',
            'type' => 'Jenis',
            'held_at' => 'Tgl Rapat',
            'minutes' => 'Notulensi',
            'reason' => 'Keterangan',
            'ip' => 'Alamat IP',
            default => ucfirst(str_replace('_', ' ', $key)),
        };
    }

    protected function formatValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            return implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $value));
        }

        return Str::limit((string) $value, 80);
    }
}
