<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'employee_number',
        'employee_code',
        'rfc',
        'curp',
        'nss_imss',
        'codigo_postal',
        'regimen_fiscal',
        'position',
        'department',
        'hire_date',
        'daily_salary',
        'integrated_daily_salary',
        'contract_type',
        'workday_type',
        'payment_frequency',
        'bank_name',
        'clabe',
        'infonavit_credit',
        'fonacot_credit',
        'pin',
        'face_descriptor',
        'email',
        'phone',
        'address',
        'emergency_contact_name',
        'emergency_contact_relationship',
        'emergency_contact_phone',
        'blood_type',
        'allergies_notes',
        'password',
        'allow_remote_checkin',
        'is_active',
        'google_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'face_descriptor' => 'array',
            'allow_remote_checkin' => 'boolean',
            'is_active' => 'boolean',
            'hire_date' => 'date',
            'daily_salary' => 'decimal:2',
            'integrated_daily_salary' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function scopeForCurrentCompany(Builder $query): Builder
    {
        if (Auth::hasUser() && Auth::user()->company_id !== null) {
            return $query->where('company_id', Auth::user()->company_id);
        }

        return $query;
    }

    public function isSuperadmin(): bool
    {
        return $this->hasRole('Superadmin') && $this->company_id === null;
    }
}