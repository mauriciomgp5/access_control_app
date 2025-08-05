<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\ControlIdService;
use Illuminate\Console\Command;

class TestControlIdLogin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'controlid:test-login {device_id? : ID do dispositivo específico}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Testa o login com dispositivos Control iD';

    /**
     * Execute the console command.
     */
    public function handle(ControlIdService $controlIdService)
    {
        $deviceId = $this->argument('device_id');
        
        if ($deviceId) {
            $devices = Device::where('id', $deviceId)->get();
        } else {
            $devices = Device::active()->get();
        }

        if ($devices->isEmpty()) {
            $this->error('Nenhum dispositivo encontrado.');
            return 1;
        }

        $this->info("Testando login em " . $devices->count() . " dispositivo(s)...\n");

        foreach ($devices as $device) {
            $this->info("=== Dispositivo: {$device->name} ===");
            $this->info("IP: {$device->ip_address}:{$device->port}");
            $this->info("Usuário: {$device->username}");
            
            // Testa o login
            $this->info("\n🔄 Tentando fazer login...");
            $session = $controlIdService->login($device);
            
            if ($session) {
                $this->info("✅ Login realizado com sucesso!");
                $this->info("📋 Token de sessão: " . substr($session, 0, 20) . "...");
                
                // Testa verificação de sessão
                $this->info("\n🔄 Verificando validade da sessão...");
                if ($controlIdService->isSessionValid($device)) {
                    $this->info("✅ Sessão válida!");
                } else {
                    $this->warn("⚠️ Sessão inválida!");
                }
                
                // Testa status do dispositivo
                $this->info("\n🔄 Verificando status do dispositivo...");
                if ($controlIdService->checkDeviceStatus($device)) {
                    $this->info("✅ Dispositivo online!");
                } else {
                    $this->warn("⚠️ Dispositivo offline!");
                }
                
                // Testa logout
                $this->info("\n🔄 Fazendo logout...");
                if ($controlIdService->logout($device)) {
                    $this->info("✅ Logout realizado com sucesso!");
                } else {
                    $this->warn("⚠️ Erro no logout!");
                }
                
            } else {
                $this->error("❌ Falha no login!");
            }
            
            $this->info("\n" . str_repeat("-", 50) . "\n");
        }

        $this->info("Teste concluído!");
        return 0;
    }
} 