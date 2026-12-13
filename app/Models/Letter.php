<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Letter extends Model
{
    use Auditable, HasFactory;

    public const TYPES = [
        'peminjaman_ruangan' => 'Peminjaman Ruangan (UAA/UBK 3)',
        'peminjaman_elf' => 'Peminjaman Elf (TU FTC)',
        'surat_universitas' => 'Surat Universitas',
        'surat_lainnya' => 'Surat Lainnya',
    ];

    protected $fillable = [
        'period_id',
        'proker_id',
        'number',
        'type',
        'destination',
        'subject',
        'file_url',
        'status',
        'created_by',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
