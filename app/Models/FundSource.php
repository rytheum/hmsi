<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FundSource extends Model
{
    use Auditable, HasFactory;

    public const TYPES = [
        'LK_UNIVERSITAS' => 'LK Universitas',
        'LK_PRODI' => 'LK Prodi',
        'KAS_HMSI' => 'Kas HMSI',
        'SPONSOR' => 'Sponsor',
        'LAINNYA' => 'Lainnya',
    ];

    protected $fillable = [
        'name',
        'type',
    ];

    public function financeTransactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
