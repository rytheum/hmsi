<?php

namespace App\Support;

use App\Models\Period;
use Illuminate\Support\Collection;

class PeriodContext
{
    protected ?Period $resolvedPeriod = null;

    protected bool $resolved = false;

    public function current(): ?Period
    {
        if ($this->resolved) {
            return $this->resolvedPeriod;
        }

        $selectedId = session('selected_period_id');

        if ($selectedId) {
            $this->resolvedPeriod = Period::query()->find($selectedId);
        }

        if (! $this->resolvedPeriod) {
            $this->resolvedPeriod = Period::active()
                ?? Period::query()->orderByDesc('start_date')->first();
        }

        $this->resolved = true;

        return $this->resolvedPeriod;
    }

    public function all(): Collection
    {
        return Period::query()->orderByDesc('start_date')->get();
    }

    public function switchTo(int $periodId): void
    {
        $period = Period::query()->findOrFail($periodId);
        session(['selected_period_id' => $period->id]);
        $this->resolvedPeriod = $period;
        $this->resolved = true;
    }

    public function isReadOnly(): bool
    {
        $current = $this->current();

        return $current !== null && ! $current->is_active;
    }

    public function reset(): void
    {
        $this->resolvedPeriod = null;
        $this->resolved = false;
    }
}
