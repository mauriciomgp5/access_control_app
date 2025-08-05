<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccessGroup extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'start_time',
        'end_time',
        'days_of_week',
        'is_active',
    ];

    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'days_of_week' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Relacionamento com funcionários (many-to-many)
     */
    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'employee_access_group')
                    ->withPivot(['start_date', 'end_date', 'is_active'])
                    ->withTimestamps();
    }

    /**
     * Relacionamento com dispositivos (many-to-many)
     */
    public function devices()
    {
        return $this->belongsToMany(Device::class, 'access_group_device')
                    ->withPivot(['access_type', 'is_active'])
                    ->withTimestamps();
    }

    /**
     * Scope para grupos ativos
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Verifica se o acesso é permitido no horário atual
     */
    public function isAccessAllowed()
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();
        $currentTime = $now->format('H:i:s');
        $currentDay = $now->dayOfWeek;

        // Verifica se o dia atual está permitido
        if ($this->days_of_week && !in_array($currentDay, $this->days_of_week)) {
            return false;
        }

        // Verifica se está no horário permitido
        if ($this->start_time && $this->end_time) {
            return $currentTime >= $this->start_time->format('H:i:s') && 
                   $currentTime <= $this->end_time->format('H:i:s');
        }

        return true;
    }
}
