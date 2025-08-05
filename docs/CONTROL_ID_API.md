# API Control iD - Documentação de Uso

Esta documentação explica como usar a implementação da API Control iD baseada na [documentação oficial](https://www.controlid.com.br/docs/access-api-pt/primeiros-passos/realizar-login/).

## 🔐 Autenticação Baseada em Sessão

A implementação segue o padrão oficial da Control iD, que utiliza autenticação baseada em sessão (token) em vez de autenticação básica HTTP.

### Fluxo de Autenticação

1. **Login**: Faz login com usuário e senha para obter um token de sessão
2. **Cache**: O token é armazenado em cache por 30 minutos
3. **Validação**: Antes de cada requisição, verifica se a sessão ainda é válida
4. **Renovação**: Se a sessão expirar, automaticamente faz novo login
5. **Logout**: Remove a sessão do cache quando necessário

## 🛠️ Serviço ControlIdService

### Métodos Principais

#### `login(Device $device)`
Realiza login no dispositivo e retorna o token de sessão.

```php
$controlIdService = app(ControlIdService::class);
$device = Device::find(1);
$session = $controlIdService->login($device);

if ($session) {
    echo "Login realizado! Token: " . substr($session, 0, 20) . "...";
}
```

#### `isSessionValid(Device $device)`
Verifica se a sessão atual ainda é válida.

```php
$isValid = $controlIdService->isSessionValid($device);
```

#### `getSession(Device $device)`
Obtém a sessão atual (do cache ou faz novo login se necessário).

```php
$session = $controlIdService->getSession($device);
```

#### `logout(Device $device)`
Realiza logout e remove a sessão do cache.

```php
$controlIdService->logout($device);
```

#### `authenticatedRequest(Device $device, $endpoint, $data, $method)`
Faz uma requisição autenticada para qualquer endpoint da API.

```php
$result = $controlIdService->authenticatedRequest(
    $device,
    '/api/users/sync',
    ['users' => $usersData],
    'POST'
);
```

## 🚀 Comando de Teste

Use o comando Artisan para testar a conexão com os dispositivos:

```bash
# Testa todos os dispositivos ativos
php artisan controlid:test-login

# Testa um dispositivo específico
php artisan controlid:test-login 1
```

## 📡 API REST

### Endpoints Disponíveis

#### `GET /api/controlid/devices`
Lista todos os dispositivos com status.

```bash
curl -X GET http://localhost:8000/api/controlid/devices
```

#### `POST /api/controlid/test-login`
Testa o login com um dispositivo específico.

```bash
curl -X POST http://localhost:8000/api/controlid/test-login \
  -H "Content-Type: application/json" \
  -d '{"device_id": 1}'
```

#### `POST /api/controlid/check-status`
Verifica o status de um dispositivo.

```bash
curl -X POST http://localhost:8000/api/controlid/check-status \
  -H "Content-Type: application/json" \
  -d '{"device_id": 1}'
```

#### `POST /api/controlid/sync-employees`
Sincroniza funcionários com um dispositivo.

```bash
curl -X POST http://localhost:8000/api/controlid/sync-employees \
  -H "Content-Type: application/json" \
  -d '{"device_id": 1}'
```

#### `POST /api/controlid/sync-logs`
Sincroniza logs de um dispositivo.

```bash
curl -X POST http://localhost:8000/api/controlid/sync-logs \
  -H "Content-Type: application/json" \
  -d '{"device_id": 1, "since": "2024-01-01T00:00:00Z"}'
```

## 📋 Exemplo de Uso Completo

```php
use App\Services\ControlIdService;
use App\Models\Device;

class ExemploController extends Controller
{
    public function exemplo(ControlIdService $controlIdService)
    {
        $device = Device::find(1);
        
        // 1. Faz login
        $session = $controlIdService->login($device);
        
        if (!$session) {
            return response()->json(['error' => 'Falha no login'], 400);
        }
        
        // 2. Verifica status
        $isOnline = $controlIdService->checkDeviceStatus($device);
        
        // 3. Sincroniza funcionários
        $syncSuccess = $controlIdService->syncEmployees($device);
        
        // 4. Sincroniza logs
        $logCount = $controlIdService->syncDeviceLogs($device);
        
        // 5. Faz logout
        $controlIdService->logout($device);
        
        return response()->json([
            'session' => substr($session, 0, 20) . '...',
            'online' => $isOnline,
            'sync_success' => $syncSuccess,
            'logs_synced' => $logCount
        ]);
    }
}
```

## 🔧 Configuração do Dispositivo

Certifique-se de que os dispositivos estejam configurados corretamente:

```php
// Exemplo de dispositivo no seeder
Device::create([
    'name' => 'Porta Principal',
    'serial_number' => 'CID001',
    'ip_address' => '192.168.1.100',
    'port' => 80,
    'username' => 'admin',
    'password' => 'admin123',
    'type' => 'both',
    'location' => 'Entrada Principal',
    'capabilities' => ['card', 'fingerprint', 'face'],
]);
```

## ⚠️ Considerações Importantes

1. **Timeout**: As requisições têm timeout de 30 segundos
2. **Cache**: As sessões são armazenadas em cache por 30 minutos
3. **Renovação Automática**: A sessão é renovada automaticamente quando expira
4. **Logs**: Todas as operações são logadas para debug
5. **Tratamento de Erros**: Erros são capturados e logados adequadamente

## 🐛 Debug e Logs

Os logs são gravados em `storage/logs/laravel.log` com as seguintes informações:

- Login/logout de dispositivos
- Validação de sessões
- Erros de comunicação
- Sincronização de dados

Para debug, você pode usar:

```php
Log::info("Debug: " . json_encode($data));
```

## 📚 Referências

- [Documentação Oficial Control iD](https://www.controlid.com.br/docs/access-api-pt/primeiros-passos/realizar-login/)
- [Laravel HTTP Client](https://laravel.com/docs/http-client)
- [Laravel Cache](https://laravel.com/docs/cache) 