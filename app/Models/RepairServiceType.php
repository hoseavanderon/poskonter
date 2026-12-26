<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairServiceType extends Model
{
    protected $table = 'repair_services_type';

    protected $fillable = [
        'name',
    ];

    public function prices(): HasMany
    {
        return $this->hasMany(RepairServicePrice::class, 'repair_service_type_id');
    }
}
