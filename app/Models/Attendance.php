<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'company_id',
        'branch_id',
        'user_id',
        'type',
        'method',
        'confidence',
        'latitude',
        'longitude',
        'accuracy_meters',
        'distance_meters',
        'is_within_geofence',
        'is_remote',
        'notes',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'confidence' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy_meters' => 'float',
            'distance_meters' => 'integer',
            'is_within_geofence' => 'boolean',
            'is_remote' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
    public function company()
        {
            return $this->belongsTo(Company::class);
        }

}