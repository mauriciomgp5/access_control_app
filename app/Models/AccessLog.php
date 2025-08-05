<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'device_id',
        'access_type',
        'auth_method',
        'auth_identifier',
        'access_time',
        'device_log_id',
        'device_data',
        'notes',
    ];

    protected $casts = [
        'access_time' => 'datetime',
        'device_data' => 'array',
    ];

    /**
     * Relacionamento com funcionário
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Relacionamento com dispositivo
     */
    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * Scope para entradas
     */
    public function scopeEntrances($query)
    {
        return $query->where('access_type', 'entrance');
    }

    /**
     * Scope para saídas
     */
    public function scopeExits($query)
    {
        return $query->where('access_type', 'exit');
    }

    /**
     * Scope para acessos negados
     */
    public function scopeDenied($query)
    {
        return $query->where('access_type', 'denied');
    }

    /**
     * Scope para um período específico
     */
    public function scopeInPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('access_time', [$startDate, $endDate]);
    }

    /**
     * Scope para um funcionário específico
     */
    public function scopeForEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope para um dispositivo específico
     */
    public function scopeForDevice($query, $deviceId)
    {
        return $query->where('device_id', $deviceId);
    }

    /**
     * Verifica se é uma entrada
     */
    public function isEntrance()
    {
        return $this->access_type === 'entrance';
    }

    /**
     * Verifica se é uma saída
     */
    public function isExit()
    {
        return $this->access_type === 'exit';
    }

    /**
     * Verifica se foi negado
     */
    public function isDenied()
    {
        return $this->access_type === 'denied';
    }
}
