<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Device extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'serial_number',
        'ip_address',
        'port',
        'username',
        'password',
        'type',
        'location',
        'status',
        'capabilities',
        'last_sync',
        'is_active',
    ];

    protected $casts = [
        'port' => 'integer',
        'capabilities' => 'array',
        'last_sync' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'password',
    ];

    /**
     * Relacionamento com grupos de acesso (many-to-many)
     */
    public function accessGroups()
    {
        return $this->belongsToMany(AccessGroup::class, 'access_group_device')
                    ->withPivot(['access_type', 'is_active'])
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
     * Scope para dispositivos ativos
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope para dispositivos online
     */
    public function scopeOnline($query)
    {
        return $query->where('status', 'online');
    }

    /**
     * Verifica se o dispositivo tem uma determinada capacidade
     */
    public function hasCapability($capability)
    {
        return $this->capabilities && in_array($capability, $this->capabilities);
    }

    /**
     * Atualiza o status do dispositivo
     */
    public function updateStatus($status)
    {
        $this->update([
            'status' => $status,
            'last_sync' => now(),
        ]);
    }

    /**
     * Gera a URL de conexão com o dispositivo
     */
    public function getConnectionUrl()
    {
        $protocol = $this->port == 443 ? 'https' : 'http';
        return "{$protocol}://{$this->ip_address}:{$this->port}";
    }
}
