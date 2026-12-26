<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairDevice extends Model
{
    protected $table = 'repair_devices';

    protected $fillable = [
        'repair_brand_id',
        'model',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(RepairBrand::class, 'repair_brand_id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(RepairServicePrice::class, 'repair_device_id');
    }
}
