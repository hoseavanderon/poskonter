<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairLcdGroup extends Model
{
    protected $table = 'repair_lcd_groups';

    protected $fillable = [
        'name',
        'note',
    ];

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(
            RepairDevice::class,
            'repair_lcd_group_device',
            'repair_lcd_group_id',
            'repair_device_id'
        )->withTimestamps();
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(RepairLcdAlias::class, 'repair_lcd_group_id');
    }
}
