<?php

namespace App\Models;

use App\Enums\ContainerStatus;
use Database\Factories\ContainerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Container extends Model
{
    /** @use HasFactory<ContainerFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'disponivel'];

    protected $fillable = [
        'client_id', 'warehouse_id', 'code', 'type', 'status', 'gross_weight_kg',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContainerStatus::class,
            'gross_weight_kg' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class)->latest('started_at');
    }

    public function openMovement(): HasOne
    {
        return $this->hasOne(Movement::class)->where('status', 'aberta');
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeSearchCode(Builder $query, string $term): Builder
    {
        return $query->where('code', 'like', '%'.strtoupper($term).'%');
    }
}
