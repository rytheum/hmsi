<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'period_id',
        'key',
        'value',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public static function getForPeriod(int $periodId, string $key, mixed $default = null): mixed
    {
        $setting = static::query()
            ->where('period_id', $periodId)
            ->where('key', $key)
            ->first();

        return $setting?->value ?? $default;
    }

    public static function setForPeriod(int $periodId, string $key, ?string $value): self
    {
        return static::query()->updateOrCreate(
            ['period_id' => $periodId, 'key' => $key],
            ['value' => $value]
        );
    }
}
