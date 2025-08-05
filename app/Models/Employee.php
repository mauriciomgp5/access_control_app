<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'employee_code',
        'card_number',
        'fingerprint_id',
        'face_id',
        'email',
        'phone',
        'position',
        'department_id',
        'hire_date',
        'termination_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'hire_date' => 'date',
        'termination_date' => 'date',
    ];

    /**
     * Relacionamento com departamento
     */
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Relacionamento com grupos de acesso (many-to-many)
     */
    public function accessGroups()
    {
        return $this->belongsToMany(AccessGroup::class, 'employee_access_group')
                    ->withPivot(['start_date', 'end_date', 'is_active'])
                    ->withTimestamps();
    }

    /**
     * Relacionamento com logs de acesso
     */
    public function accessLogs()
    {
        return $this->hasMany(AccessLog::class);
    }

    /**
     * Scope para funcionários ativos
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Verifica se o funcionário tem acesso a um dispositivo específico
     */
    public function hasAccessToDevice($deviceId)
    {
        return $this->accessGroups()
                    ->whereHas('devices', function ($query) use ($deviceId) {
                        $query->where('devices.id', $deviceId)
                              ->where('access_group_device.is_active', true);
                    })
                    ->where('employee_access_group.is_active', true)
                    ->where(function ($query) {
                        $query->whereNull('employee_access_group.start_date')
                              ->orWhere('employee_access_group.start_date', '<=', now());
                    })
                    ->where(function ($query) {
                        $query->whereNull('employee_access_group.end_date')
                              ->orWhere('employee_access_group.end_date', '>=', now());
                    })
                    ->exists();
    }

    /**
     * Verifica se o funcionário está ativo
     */
    public function isActive()
    {
        return $this->status === 'active' && 
               (!$this->termination_date || $this->termination_date->isFuture());
    }
}
