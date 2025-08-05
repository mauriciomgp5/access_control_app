<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\ControlIdService;
use Illuminate\Console\Command;

class SyncControlIdDevices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'controlid:sync {--device= : ID específico do dispositivo} {--logs-only : Sincronizar apenas logs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sincroniza dispositivos Control ID Flex';

    /**
     * Execute the console command.
     */
    public function handle(ControlIdService $controlIdService)
    {
        $this->info('Iniciando sincronização com dispositivos Control ID Flex...');

        $query = Device::active();
        
        if ($deviceId = $this->option('device')) {
            $query->where('id', $deviceId);
        }

        $devices = $query->get();

        if ($devices->isEmpty()) {
            $this->warn('Nenhum dispositivo ativo encontrado.');
            return 1;
        }

        $bar = $this->output->createProgressBar($devices->count());
        $bar->start();

        $successCount = 0;
        $errorCount = 0;

        foreach ($devices as $device) {
            try {
                // Verifica status do dispositivo
                $isOnline = $controlIdService->checkDeviceStatus($device);

                if (!$isOnline) {
                    $this->newLine();
                    $this->warn("Dispositivo {$device->name} está offline.");
                    $errorCount++;
                    continue;
                }

                if ($this->option('logs-only')) {
                    // Sincroniza apenas logs
                    $logCount = $controlIdService->syncDeviceLogs($device, $device->last_sync);
                    if ($logCount > 0) {
                        $this->newLine();
                        $this->info("Sincronizados {$logCount} logs do dispositivo {$device->name}");
                    }
                } else {
                    // Sincroniza funcionários e logs
                    $success = $controlIdService->syncEmployees($device);
                    if ($success) {
                        $controlIdService->syncDeviceLogs($device, $device->last_sync);
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                }

            } catch (\Exception $e) {
                $this->newLine();
                $this->error("Erro ao sincronizar dispositivo {$device->name}: " . $e->getMessage());
                $errorCount++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        if ($successCount > 0) {
            $this->info("✅ {$successCount} dispositivo(s) sincronizado(s) com sucesso.");
        }

        if ($errorCount > 0) {
            $this->warn("⚠️  {$errorCount} dispositivo(s) com erro na sincronização.");
        }

        $this->info('Sincronização concluída!');

        return 0;
    }
}
