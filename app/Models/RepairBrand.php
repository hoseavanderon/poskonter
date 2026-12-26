<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairBrand extends Model
{
    protected $table = 'repair_brand';

    protected $fillable = [
        'brand',
    ];

    public function devices(): HasMany
    {
        return $this->hasMany(RepairDevice::class, 'repair_brand_id');
    }
}
