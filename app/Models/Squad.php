<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Squad extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'proker_id',
        'chair_member_id',
        'status',
        'dissolved_at',
    ];

    protected function casts(): array
    {
        return [
            'dissolved_at' => 'date',
        ];
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function chair(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'chair_member_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(SquadMember::class);
    }
}
