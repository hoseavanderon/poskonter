<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
}
