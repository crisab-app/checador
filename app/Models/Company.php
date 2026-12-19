<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use HasUuids;

    // Agrega 'trial_ends_at' dentro de $fillable
    protected $fillable = [
        'name',
        'visual_id',
        'phone',
        'country',
        'timezone',
        'billing_plan',
        'trial_ends_at',
        'max_employees',
        'is_active',
        'rfc',
        'legal_name',
        'capital_regime',
        'tax_regime',
        'postal_code',
        'fiscal_address',
        'id_cif',
        'cfdi_use',
        'csf_path',
        'company_code',
        'rfc',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'max_employees' => 'integer',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function isTrialExpired(): bool
    {
        return $this->billing_plan === 'trial'
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isPast();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}