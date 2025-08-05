<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Employee;
use App\Models\AccessLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ControlIdService
{
    /**
     * Sincroniza funcionários com um dispositivo Control ID Flex
     */
    public function syncEmployees(Device $device)
    {
        try {
            $employees = Employee::with(['accessGroups.devices'])
                ->whereHas('accessGroups.devices', function ($query) use ($device) {
                    $query->where('devices.id', $device->id);
                })
                ->active()
                ->get();

            $response = Http::timeout(30)
                ->withBasicAuth($device->username, $device->password)
                ->post($device->getConnectionUrl() . '/api/users/sync', [
                    'users' => $employees->map(function ($employee) {
                        return [
                            'id' => $employee->employee_code,
                            'name' => $employee->name,
                            'card_number' => $employee->card_number,
                            'fingerprint_id' => $employee->fingerprint_id,
                            'face_id' => $employee->face_id,
                            'access_groups' => $employee->accessGroups->pluck('code')->toArray(),
                        ];
                    })->toArray()
                ]);

            if ($response->successful()) {
                $device->updateStatus('online');
                Log::info("Funcionários sincronizados com dispositivo {$device->name}");
                return true;
            }

            Log::error("Erro ao sincronizar funcionários com dispositivo {$device->name}: " . $response->body());
            return false;

        } catch (\Exception $e) {
            Log::error("Exceção ao sincronizar funcionários com dispositivo {$device->name}: " . $e->getMessage());
            $device->updateStatus('offline');
            return false;
        }
    }

    /**
     * Recebe logs de acesso do dispositivo
     */
    public function receiveAccessLog(array $logData, Device $device)
    {
        try {
            // Encontra o funcionário pelo identificador
            $employee = $this->findEmployeeByIdentifier($logData['auth_identifier'], $logData['auth_method']);
            
            if (!$employee) {
                Log::warning("Funcionário não encontrado para identificador: {$logData['auth_identifier']}");
                return $this->createDeniedLog($logData, $device, 'Funcionário não encontrado');
            }

            // Verifica se o funcionário tem acesso ao dispositivo
            if (!$employee->hasAccessToDevice($device->id)) {
                return $this->createDeniedLog($logData, $device, 'Acesso negado - Sem permissão');
            }

            // Verifica se o funcionário está ativo
            if (!$employee->isActive()) {
                return $this->createDeniedLog($logData, $device, 'Funcionário inativo');
            }

            // Cria o log de acesso permitido
            return AccessLog::create([
                'employee_id' => $employee->id,
                'device_id' => $device->id,
                'access_type' => $logData['access_type'] ?? 'entrance',
                'auth_method' => $logData['auth_method'],
                'auth_identifier' => $logData['auth_identifier'],
                'access_time' => $logData['access_time'] ?? now(),
                'device_log_id' => $logData['log_id'] ?? null,
                'device_data' => $logData,
                'notes' => 'Acesso permitido'
            ]);

        } catch (\Exception $e) {
            Log::error("Erro ao processar log de acesso: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Encontra funcionário pelo identificador de autenticação
     */
    private function findEmployeeByIdentifier($identifier, $authMethod)
    {
        return Employee::where(function ($query) use ($identifier, $authMethod) {
            switch ($authMethod) {
                case 'card':
                    $query->where('card_number', $identifier);
                    break;
                case 'fingerprint':
                    $query->where('fingerprint_id', $identifier);
                    break;
                case 'face':
                    $query->where('face_id', $identifier);
                    break;
                default:
                    $query->where('employee_code', $identifier);
            }
        })->first();
    }

    /**
     * Cria log de acesso negado
     */
    private function createDeniedLog($logData, Device $device, $reason)
    {
        return AccessLog::create([
            'employee_id' => null,
            'device_id' => $device->id,
            'access_type' => 'denied',
            'auth_method' => $logData['auth_method'],
            'auth_identifier' => $logData['auth_identifier'],
            'access_time' => $logData['access_time'] ?? now(),
            'device_log_id' => $logData['log_id'] ?? null,
            'device_data' => $logData,
            'notes' => $reason
        ]);
    }

    /**
     * Verifica status do dispositivo
     */
    public function checkDeviceStatus(Device $device)
    {
        try {
            $response = Http::timeout(10)
                ->withBasicAuth($device->username, $device->password)
                ->get($device->getConnectionUrl() . '/api/status');

            if ($response->successful()) {
                $device->updateStatus('online');
                return true;
            }

            $device->updateStatus('offline');
            return false;

        } catch (\Exception $e) {
            $device->updateStatus('offline');
            Log::error("Erro ao verificar status do dispositivo {$device->name}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Sincroniza logs do dispositivo
     */
    public function syncDeviceLogs(Device $device, $lastSync = null)
    {
        try {
            $params = [];
            if ($lastSync) {
                $params['since'] = $lastSync->toISOString();
            }

            $response = Http::timeout(30)
                ->withBasicAuth($device->username, $device->password)
                ->get($device->getConnectionUrl() . '/api/logs', $params);

            if ($response->successful()) {
                $logs = $response->json('logs', []);
                
                foreach ($logs as $log) {
                    $this->receiveAccessLog($log, $device);
                }

                $device->update(['last_sync' => now()]);
                Log::info("Logs sincronizados do dispositivo {$device->name}: " . count($logs) . " registros");
                return count($logs);
            }

            return 0;

        } catch (\Exception $e) {
            Log::error("Erro ao sincronizar logs do dispositivo {$device->name}: " . $e->getMessage());
            return 0;
        }
    }
} 