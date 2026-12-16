<?php

namespace App\Models;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use Database\Factories\MovementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Movement extends Model
{
    /** @use HasFactory<MovementFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'aberta'];

    protected $fillable = [
        'container_id', 'warehouse_id', 'origin_warehouse_id',
        'type', 'status', 'started_at', 'finished_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'status' => MovementStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function originWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'origin_warehouse_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', MovementStatus::Aberta);
    }

    public function scopeStartedBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->where('started_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->where('started_at', '<=', $to));
    }
}
