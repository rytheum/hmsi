<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Partner extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'name',
        'type',
        'contact',
    ];

    public function prokers(): BelongsToMany
    {
        return $this->belongsToMany(Proker::class, 'proker_partners')
            ->withPivot('status')
            ->withTimestamps();
    }
}
