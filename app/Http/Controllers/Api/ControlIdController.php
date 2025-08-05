<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\ControlIdService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ControlIdController extends Controller
{
    protected ControlIdService $controlIdService;

    public function __construct(ControlIdService $controlIdService)
    {
        $this->controlIdService = $controlIdService;
    }

    /**
     * Testa o login com um dispositivo específico
     */
    public function testLogin(Request $request): JsonResponse
    {
        $request->validate([
            'device_id' => 'required|exists:devices,id'
        ]);

        $device = Device::findOrFail($request->device_id);
        
        try {
            $session = $this->controlIdService->login($device);
            
            if ($session) {
                return response()->json([
                    'success' => true,
                    'message' => 'Login realizado com sucesso',
                    'device' => $device->name,
                    'session_token' => substr($session, 0, 20) . '...',
                    'session_valid' => $this->controlIdService->isSessionValid($device)
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Falha no login',
                'device' => $device->name
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro interno: ' . $e->getMessage(),
                'device' => $device->name
            ], 500);
        }
    }

    /**
     * Verifica o status de um dispositivo
     */
    public function checkStatus(Request $request): JsonResponse
    {
        $request->validate([
            'device_id' => 'required|exists:devices,id'
        ]);

        $device = Device::findOrFail($request->device_id);
        
        try {
            $isOnline = $this->controlIdService->checkDeviceStatus($device);
            $sessionValid = $this->controlIdService->isSessionValid($device);
            
            return response()->json([
                'success' => true,
                'device' => [
                    'id' => $device->id,
                    'name' => $device->name,
                    'ip_address' => $device->ip_address,
                    'status' => $device->status,
                    'is_online' => $isOnline,
                    'session_valid' => $sessionValid,
                    'last_sync' => $device->last_sync
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao verificar status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Sincroniza funcionários com um dispositivo
     */
    public function syncEmployees(Request $request): JsonResponse
    {
        $request->validate([
            'device_id' => 'required|exists:devices,id'
        ]);

        $device = Device::findOrFail($request->device_id);
        
        try {
            $success = $this->controlIdService->syncEmployees($device);
            
            if ($success) {
                return response()->json([
                    'success' => true,
                    'message' => 'Funcionários sincronizados com sucesso',
                    'device' => $device->name
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Falha na sincronização',
                'device' => $device->name
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro na sincronização: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Sincroniza logs de um dispositivo
     */
    public function syncLogs(Request $request): JsonResponse
    {
        $request->validate([
            'device_id' => 'required|exists:devices,id',
            'since' => 'nullable|date'
        ]);

        $device = Device::findOrFail($request->device_id);
        $since = $request->since ? \Carbon\Carbon::parse($request->since) : null;
        
        try {
            $logCount = $this->controlIdService->syncDeviceLogs($device, $since);
            
            return response()->json([
                'success' => true,
                'message' => "Logs sincronizados com sucesso",
                'device' => $device->name,
                'logs_synced' => $logCount,
                'last_sync' => $device->last_sync
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro na sincronização de logs: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lista todos os dispositivos com status
     */
    public function listDevices(): JsonResponse
    {
        try {
            $devices = Device::active()->get()->map(function ($device) {
                return [
                    'id' => $device->id,
                    'name' => $device->name,
                    'ip_address' => $device->ip_address,
                    'port' => $device->port,
                    'status' => $device->status,
                    'location' => $device->location,
                    'capabilities' => $device->capabilities,
                    'last_sync' => $device->last_sync,
                    'is_active' => $device->is_active
                ];
            });

            return response()->json([
                'success' => true,
                'devices' => $devices
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao listar dispositivos: ' . $e->getMessage()
            ], 500);
        }
    }
} 