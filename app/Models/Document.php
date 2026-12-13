<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use Auditable, HasFactory;

    public const CATEGORIES = [
        'proposal' => 'Proposal',
        'rab' => 'RAB',
        'rundown' => 'Rundown',
        'bukti_transaksi' => 'Bukti Transaksi',
        'dokumentasi' => 'Dokumentasi',
        'lpj' => 'LPJ',
        'sertijab' => 'Sertijab',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'period_id',
        'proker_id',
        'category',
        'title',
        'file_url',
        'uploaded_by',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'uploaded_by');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
