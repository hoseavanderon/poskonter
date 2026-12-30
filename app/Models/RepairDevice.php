<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    public function lcdGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            RepairLcdGroup::class,
            'repair_lcd_group_device',
            'repair_device_id',
            'repair_lcd_group_id'
        )->withTimestamps();
    }

    public function lcdLabels(): HasMany
    {
        return $this->hasMany(RepairDeviceLcdLabel::class, 'repair_device_id');
    }
}
