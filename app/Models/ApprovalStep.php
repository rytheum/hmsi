<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalStep extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'proposal_id',
        'step_order',
        'approver_role',
        'status',
        'signed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'date',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function isUnlocked(): bool
    {
        return ! static::query()
            ->where('proposal_id', $this->proposal_id)
            ->where('step_order', '<', $this->step_order)
            ->where('status', '!=', 'selesai')
            ->exists();
    }
}
