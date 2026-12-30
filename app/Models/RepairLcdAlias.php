<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairLcdAlias extends Model
{
    protected $table = 'repair_lcd_aliases';

    protected $fillable = [
        'repair_lcd_group_id',
        'label',
        'repair_device_id',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(RepairLcdGroup::class, 'repair_lcd_group_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(RepairDevice::class, 'repair_device_id');
    }
}
