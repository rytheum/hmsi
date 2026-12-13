<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proposal extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'proker_id',
        'version',
        'file_url',
        'internal_check_status',
        'checked_by',
        'status',
    ];

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'checked_by');
    }

    public function approvalSteps(): HasMany
    {
        return $this->hasMany(ApprovalStep::class)->orderBy('step_order');
    }
}
