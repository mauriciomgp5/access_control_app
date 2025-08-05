# Correção de Dados de Dispositivos

Este documento explica como identificar e corrigir problemas com dados incorretos nos dispositivos Control iD.

## 🔍 Problema Identificado

Foi identificado que em alguns casos, o número de série do dispositivo pode estar sendo salvo no campo `password` e vice-versa. Isso pode acontecer por:

- Erro de digitação durante o cadastro
- Confusão entre os campos no formulário
- Problemas na validação de dados

## 🛠️ Comandos de Diagnóstico e Correção

### 1. Verificar Dados dos Dispositivos

```bash
php artisan devices:check-data
```

Este comando verifica todos os dispositivos e identifica possíveis problemas:

- Números de série que parecem ser senhas
- Senhas que parecem ser números de série
- Endereços IP inválidos
- Portas inválidas

**Exemplo de saída:**
```
🔍 Verificando dados dos dispositivos...

⚠️ Encontrados 2 dispositivo(s) com problemas:

Dispositivo ID 1: Porta Principal
  Serial: admin123
  Password: CID001
  IP: 192.168.1.100:80
  Problemas:
    - Número de série parece ser uma senha
    - Senha parece ser um número de série
```

### 2. Corrigir Dados Automaticamente

```bash
# Modo de simulação (recomendado primeiro)
php artisan devices:fix-data --dry-run

# Aplicar correções
php artisan devices:fix-data
```

O comando tenta corrigir automaticamente os problemas encontrados:

- Troca serial_number e password quando detecta que estão invertidos
- Identifica padrões comuns de números de série (CID, SN, etc.)
- Identifica padrões comuns de senhas (admin, admin123, etc.)

**Exemplo de saída:**
```
🔧 Corrigindo dados dos dispositivos...

📝 Resumo das correções:
  - Dispositivos verificados: 3
  - Problemas encontrados: 1
  - Correções aplicadas: 1

Dispositivo ID 1: Porta Principal
  - Trocar serial_number (admin123) com password (CID001)
  Antes: Serial=admin123, Password=CID001
  Depois: Serial=CID001, Password=admin123

✅ Correções aplicadas! Execute "php artisan devices:check-data" para verificar.
```

## 📋 Padrões Reconhecidos

### Números de Série (Serial Number)
- Começam com: `CID`, `SN`, `SER`
- Formato: `[A-Z]{2,3}[0-9]{4,}`
- Exemplos: `CID001`, `SN123456`, `SER789012`

### Senhas (Password)
- Padrões comuns: `admin`, `admin123`, `password`, `123456`
- Tamanho: 4-12 caracteres
- Formato: `[a-z0-9]{4,12}`

## 🔧 Melhorias no Formulário

O formulário de dispositivos foi melhorado com:

- **Placeholders**: Textos de exemplo nos campos
- **Helper Text**: Dicas sobre o que preencher em cada campo
- **Validações**: Regras mais rigorosas para evitar erros

### Campos Melhorados

```php
// Número de Série
Forms\Components\TextInput::make('serial_number')
    ->label('Número de Série')
    ->helperText('Ex: CID001, SN123456, etc.')
    ->placeholder('Digite o número de série do dispositivo')

// Usuário
Forms\Components\TextInput::make('username')
    ->label('Usuário')
    ->helperText('Usuário de acesso ao dispositivo Control iD')
    ->placeholder('Ex: admin')

// Senha
Forms\Components\TextInput::make('password')
    ->label('Senha')
    ->helperText('Senha de acesso ao dispositivo Control iD')
    ->placeholder('Digite a senha do dispositivo')
```

## 🚨 Casos que Requerem Intervenção Manual

Alguns problemas não podem ser corrigidos automaticamente:

1. **Dados ambíguos**: Quando não é claro se é serial ou senha
2. **Dados inválidos**: IPs ou portas incorretas
3. **Dados ausentes**: Campos obrigatórios vazios

Nestes casos, o comando irá alertar e você deve corrigir manualmente no painel administrativo.

## 📊 Validações Adicionadas

### Regras de Validação no Modelo

```php
public static function rules()
{
    return [
        'name' => 'required|string|max:255',
        'serial_number' => 'required|string|max:255|unique:devices,serial_number',
        'ip_address' => 'required|ip',
        'port' => 'required|integer|min:1|max:65535',
        'username' => 'nullable|string|max:255',
        'password' => 'nullable|string|max:255',
        'type' => 'required|in:entrance,exit,both',
        'location' => 'nullable|string|max:255',
        'status' => 'required|in:online,offline,maintenance',
        'capabilities' => 'nullable|array',
        'is_active' => 'boolean',
    ];
}
```

### Mensagens Personalizadas

```php
public static function messages()
{
    return [
        'serial_number.unique' => 'Este número de série já está sendo usado por outro dispositivo.',
        'ip_address.ip' => 'O endereço IP deve ser válido.',
        'port.integer' => 'A porta deve ser um número inteiro.',
        'port.min' => 'A porta deve ser maior que 0.',
        'port.max' => 'A porta deve ser menor que 65536.',
    ];
}
```

## 🔄 Fluxo Recomendado

1. **Verificar**: `php artisan devices:check-data`
2. **Simular correções**: `php artisan devices:fix-data --dry-run`
3. **Aplicar correções**: `php artisan devices:fix-data`
4. **Verificar novamente**: `php artisan devices:check-data`
5. **Corrigir manualmente** os casos que não foram resolvidos automaticamente

## 💡 Dicas para Evitar Problemas

1. **Use os placeholders** como guia ao preencher os campos
2. **Verifique os dados** antes de salvar
3. **Use números de série consistentes**: CID001, CID002, etc.
4. **Use senhas padrão**: admin, admin123, etc.
5. **Execute verificações regulares** com `php artisan devices:check-data`

## 🆘 Suporte

Se encontrar problemas que não podem ser resolvidos automaticamente:

1. Execute `php artisan devices:check-data` para identificar o problema
2. Corrija manualmente no painel administrativo
3. Execute novamente para verificar se foi resolvido
4. Se persistir, verifique os logs em `storage/logs/laravel.log` 