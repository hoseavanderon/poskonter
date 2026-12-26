<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairServicePrice extends Model
{
    protected $table = 'repair_service_prices';

    protected $fillable = [
        'repair_device_id',
        'repair_service_type_id',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(RepairDevice::class, 'repair_device_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(RepairServiceType::class, 'repair_service_type_id');
    }
}
