<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meeting extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'period_id',
        'proker_id',
        'title',
        'type',
        'held_at',
        'minutes',
    ];

    protected function casts(): array
    {
        return [
            'held_at' => 'date',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'rapat_umum' => 'Rapat Umum',
            'rapat_bph' => 'Rapat BPH',
            'rapat_divisi' => 'Rapat Divisi',
            'rapat_proker' => 'Rapat Proker',
            'rapat_evaluasi' => 'Rapat Evaluasi',
            default => ucfirst(str_replace('_', ' ', $this->type)),
        };
    }
}
