<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'name',
        'qty',
        'condition',
    ];

    public function loans(): HasMany
    {
        return $this->hasMany(InventoryLoan::class, 'item_id');
    }
}
