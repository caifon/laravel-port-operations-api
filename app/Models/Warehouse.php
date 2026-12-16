<?php

namespace App\Models;

use Database\Factories\WarehouseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    /** @use HasFactory<WarehouseFactory> */
    use HasFactory;

    protected $fillable = ['name', 'code', 'city', 'capacity_containers'];

    protected function casts(): array
    {
        return ['capacity_containers' => 'integer'];
    }

    public function containers(): HasMany
    {
        return $this->hasMany(Container::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class);
    }
}
