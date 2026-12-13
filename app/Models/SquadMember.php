<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SquadMember extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'squad_id',
        'member_id',
        'field',
        'role_desc',
    ];

    public function squad(): BelongsTo
    {
        return $this->belongsTo(Squad::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
