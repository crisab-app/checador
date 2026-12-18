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
        'name',
        'employee_number',
        'position',
        'pin',
        'face_descriptor',
        'employee_code',
        'email',
        'phone',
        'password',
        'allow_remote_checkin',
        'is_active',
        'google_id',
        'company_id',
        'branch_id',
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
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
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
    public function branch()
{
    return $this->belongsTo(\App\Models\Branch::class);
}
}