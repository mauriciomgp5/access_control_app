<?php

namespace App\Console\Commands;

use App\Models\Device;
use Illuminate\Console\Command;

class CheckDeviceData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'devices:check-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verifica se há dados incorretos nos dispositivos';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Verificando dados dos dispositivos...\n');

        $devices = Device::all();
        $issues = [];

        foreach ($devices as $device) {
            $deviceIssues = [];

            // Verifica se o serial_number parece ser uma senha
            if (strlen($device->serial_number) < 3 || strlen($device->serial_number) > 20) {
                $deviceIssues[] = 'Número de série com tamanho suspeito';
            }

            // Verifica se o password parece ser um serial
            if ($device->password && (str_starts_with(strtoupper($device->password), 'CID') || 
                str_starts_with(strtoupper($device->password), 'SN') ||
                preg_match('/^[A-Z0-9]{6,}$/', strtoupper($device->password)) ||
                preg_match('/^[0-9A-F]{6}\/[0-9]{6}$/', strtoupper($device->password)))) {
                $deviceIssues[] = 'Senha parece ser um número de série';
            }

            // Verifica se o serial_number parece ser uma senha
            if (preg_match('/^[a-z0-9]{6,}$/', strtolower($device->serial_number)) && 
                !str_starts_with(strtoupper($device->serial_number), 'CID') &&
                !str_starts_with(strtoupper($device->serial_number), 'SN') &&
                !preg_match('/^[0-9A-F]{6}\/[0-9]{6}$/', strtoupper($device->serial_number))) {
                $deviceIssues[] = 'Número de série parece ser uma senha';
            }

            // Verifica se serial_number e password são idênticos
            if ($device->password && $device->serial_number === $device->password) {
                $deviceIssues[] = 'Serial e Password são idênticos - provavelmente incorreto';
            }

            // Verifica se o IP é válido
            if (!filter_var($device->ip_address, FILTER_VALIDATE_IP)) {
                $deviceIssues[] = 'Endereço IP inválido';
            }

            // Verifica se a porta é válida
            if ($device->port < 1 || $device->port > 65535) {
                $deviceIssues[] = 'Porta inválida';
            }

            if (!empty($deviceIssues)) {
                $issues[] = [
                    'id' => $device->id,
                    'name' => $device->name,
                    'serial_number' => $device->serial_number,
                    'password' => $device->password ? '***' . substr($device->password, -3) : 'N/A',
                    'ip_address' => $device->ip_address,
                    'port' => $device->port,
                    'issues' => $deviceIssues
                ];
            }
        }

        if (empty($issues)) {
            $this->info('✅ Todos os dispositivos estão com dados corretos!');
            return 0;
        }

        $this->warn('⚠️ Encontrados ' . count($issues) . ' dispositivo(s) com problemas:\n');

        foreach ($issues as $issue) {
            $this->error("Dispositivo ID {$issue['id']}: {$issue['name']}");
            $this->line("  Serial: {$issue['serial_number']}");
            $this->line("  Password: {$issue['password']}");
            $this->line("  IP: {$issue['ip_address']}:{$issue['port']}");
            $this->line("  Problemas:");
            foreach ($issue['issues'] as $problem) {
                $this->line("    - {$problem}");
            }
            $this->line('');
        }

        $this->info('💡 Dicas para corrigir:');
        $this->line('  - Números de série geralmente começam com CID, SN, ou são alfanuméricos');
        $this->line('  - Senhas geralmente são strings menores e podem conter caracteres especiais');
        $this->line('  - Use o comando: php artisan devices:fix-data para tentar corrigir automaticamente');

        return 1;
    }
} 