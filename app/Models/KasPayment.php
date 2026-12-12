<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KasPayment extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'bill_id',
        'paid_at',
        'proof_url',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'date',
        ];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(KasBill::class, 'bill_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'verified_by');
    }

    public function financeTransaction(): HasOne
    {
        return $this->hasOne(FinanceTransaction::class, 'kas_payment_id');
    }
}
