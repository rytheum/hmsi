<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLoan extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'item_id',
        'member_id',
        'proker_id',
        'loaned_at',
        'returned_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'loaned_at' => 'date',
            'returned_at' => 'date',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }
}
