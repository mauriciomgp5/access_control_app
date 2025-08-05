<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Employee;
use App\Models\AccessLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ControlIdService
{
    /**
     * Realiza login na API Control iD e retorna o token de sessão
     * Baseado na documentação oficial: https://www.controlid.com.br/docs/access-api-pt/primeiros-passos/realizar-login/
     */
    public function login(Device $device)
    {
        try {
            $loginData = [
                'login' => $device->username,
                'password' => $device->password
            ];

            $response = Http::timeout(30)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($device->getConnectionUrl() . '/login.fcgi', $loginData);

            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['session'])) {
                    // Armazena o token de sessão no cache por 30 minutos
                    $cacheKey = "controlid_session_{$device->id}";
                    Cache::put($cacheKey, $data['session'], now()->addMinutes(30));
                    
                    Log::info("Login realizado com sucesso no dispositivo {$device->name}. Sessão: {$data['session']}");
                    return $data['session'];
                }
            }

            Log::error("Erro no login do dispositivo {$device->name}: " . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error("Exceção no login do dispositivo {$device->name}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Verifica se a sessão ainda é válida
     */
    public function isSessionValid(Device $device)
    {
        try {
            $session = $this->getSession($device);
            
            if (!$session) {
                return false;
            }

            $response = Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($device->getConnectionUrl() . '/session_is_valid.fcgi', [
                    'session' => $session
                ]);

            return $response->successful() && $response->json('valid', false);

        } catch (\Exception $e) {
            Log::error("Erro ao verificar sessão do dispositivo {$device->name}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Realiza logout da sessão
     */
    public function logout(Device $device)
    {
        try {
            $session = $this->getSession($device);
            
            if (!$session) {
                return true; // Já não há sessão ativa
            }

            $response = Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($device->getConnectionUrl() . '/logout.fcgi', [
                    'session' => $session
                ]);

            // Remove a sessão do cache independente da resposta
            $cacheKey = "controlid_session_{$device->id}";
            Cache::forget($cacheKey);

            if ($response->successful()) {
                Log::info("Logout realizado com sucesso no dispositivo {$device->name}");
                return true;
            }

            Log::warning("Erro no logout do dispositivo {$device->name}: " . $response->body());
            return false;

        } catch (\Exception $e) {
            Log::error("Exceção no logout do dispositivo {$device->name}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtém a sessão atual do dispositivo (do cache ou faz novo login)
     */
    public function getSession(Device $device)
    {
        $cacheKey = "controlid_session_{$device->id}";
        $session = Cache::get($cacheKey);

        if (!$session) {
            // Se não há sessão no cache, tenta fazer login
            $session = $this->login($device);
        } elseif (!$this->isSessionValid($device)) {
            // Se a sessão expirou, remove do cache e faz novo login
            Cache::forget($cacheKey);
            $session = $this->login($device);
        }

        return $session;
    }

    /**
     * Faz uma requisição autenticada para a API Control iD
     */
    public function authenticatedRequest(Device $device, $endpoint, $data = [], $method = 'POST')
    {
        try {
            $session = $this->getSession($device);
            
            if (!$session) {
                throw new \Exception("Não foi possível obter sessão válida para o dispositivo {$device->name}");
            }

            $requestData = array_merge(['session' => $session], $data);

            $response = Http::timeout(30)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->$method($device->getConnectionUrl() . $endpoint, $requestData);

            if ($response->successful()) {
                return $response->json();
            }

            // Se a sessão expirou, tenta renovar e fazer a requisição novamente
            if ($response->status() === 401 || $response->status() === 403) {
                Log::info("Sessão expirada para dispositivo {$device->name}, tentando renovar...");
                
                $this->logout($device);
                $session = $this->login($device);
                
                if ($session) {
                    $requestData['session'] = $session;
                    
                    $response = Http::timeout(30)
                        ->withHeaders([
                            'Content-Type' => 'application/json',
                            'Accept' => 'application/json',
                        ])
                        ->$method($device->getConnectionUrl() . $endpoint, $requestData);
                        
                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }

            Log::error("Erro na requisição autenticada para dispositivo {$device->name}: " . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error("Exceção na requisição autenticada para dispositivo {$device->name}: " . $e->getMessage());
            return null;
        }
    }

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

            $usersData = $employees->map(function ($employee) {
                return [
                    'id' => $employee->employee_code,
                    'name' => $employee->name,
                    'card_number' => $employee->card_number,
                    'fingerprint_id' => $employee->fingerprint_id,
                    'face_id' => $employee->face_id,
                    'access_groups' => $employee->accessGroups->pluck('code')->toArray(),
                ];
            })->toArray();

            $result = $this->authenticatedRequest($device, '/api/users/sync', [
                'users' => $usersData
            ]);

            if ($result !== null) {
                $device->updateStatus('online');
                Log::info("Funcionários sincronizados com dispositivo {$device->name}");
                return true;
            }

            Log::error("Erro ao sincronizar funcionários com dispositivo {$device->name}");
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
            $result = $this->authenticatedRequest($device, '/api/status', [], 'GET');

            if ($result !== null) {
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

            $result = $this->authenticatedRequest($device, '/api/logs', $params, 'GET');

            if ($result !== null) {
                $logs = $result['logs'] ?? [];
                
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