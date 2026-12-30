<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairDeviceLcdLabel extends Model
{
    protected $table = 'repair_device_lcd_labels';

    protected $fillable = [
        'repair_device_id',
        'label',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(RepairDevice::class, 'repair_device_id');
    }
}
