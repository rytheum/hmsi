<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Proker extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'period_id',
        'lead_division_id',
        'name',
        'goal',
        'target_participants',
        'planned_date',
        'est_budget',
        'fund_source_id',
        'success_indicator',
        'in_rpk',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'planned_date' => 'date',
            'est_budget' => 'decimal:2',
            'in_rpk' => 'boolean',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function leadDivision(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'lead_division_id');
    }

    public function fundSource(): BelongsTo
    {
        return $this->belongsTo(FundSource::class);
    }

    public function squad(): HasOne
    {
        return $this->hasOne(Squad::class);
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class)->orderByDesc('version');
    }

    public function budgetRequests(): HasMany
    {
        return $this->hasMany(BudgetRequest::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(Partner::class, 'proker_partners')
            ->withPivot('status')
            ->withTimestamps();
    }
}
