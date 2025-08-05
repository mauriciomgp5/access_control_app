# Sistema de Controle de Acesso - Control ID Flex

Sistema completo de controle de acesso desenvolvido em Laravel com integração ao Control ID Flex, utilizando FilamentPHP para a interface administrativa.

## 🚀 Funcionalidades

### Gestão de Entidades
- **Departamentos**: Organização hierárquica da empresa
- **Funcionários**: Cadastro completo com múltiplos métodos de autenticação
- **Grupos de Acesso**: Controle granular de permissões com horários e dias da semana
- **Dispositivos**: Gerenciamento de Control ID Flex com status em tempo real
- **Logs de Acesso**: Rastreamento completo de todas as entradas e saídas

### Métodos de Autenticação Suportados
- 🪪 Cartão RFID
- 👆 Digital
- 👤 Reconhecimento Facial
- 🔑 Senha
- 👨‍💼 Manual

### Controle de Acesso Avançado
- Horários específicos por grupo
- Dias da semana configuráveis
- Validade temporal de permissões
- Múltiplos dispositivos por funcionário
- Status em tempo real dos dispositivos

## 🛠️ Tecnologias Utilizadas

- **Laravel 11** - Framework PHP
- **FilamentPHP 3** - Interface administrativa
- **MySQL/PostgreSQL** - Banco de dados
- **Control ID Flex** - Dispositivos de controle de acesso

## 📋 Pré-requisitos

- PHP 8.2+
- Composer
- MySQL/PostgreSQL
- Node.js (para assets)

## 🔧 Instalação

1. **Clone o repositório**
```bash
git clone [url-do-repositorio]
cd sistema-controle-acesso
```

2. **Instale as dependências**
```bash
composer install
npm install
```

3. **Configure o ambiente**
```bash
cp .env.example .env
php artisan key:generate
```

4. **Configure o banco de dados**
```bash
# Edite o .env com suas configurações de banco
php artisan migrate
php artisan db:seed
```

5. **Compile os assets**
```bash
npm run build
```

6. **Crie um usuário administrador**
```bash
php artisan make:filament-user
```

## 🏗️ Estrutura do Banco de Dados

### Tabelas Principais
- `departments` - Departamentos da empresa
- `employees` - Funcionários com dados de autenticação
- `access_groups` - Grupos de acesso com regras temporais
- `devices` - Dispositivos Control ID Flex
- `access_logs` - Logs de todas as tentativas de acesso
- `employee_access_group` - Relacionamento N:N entre funcionários e grupos
- `access_group_device` - Relacionamento N:N entre grupos e dispositivos

## 🔌 Integração Control ID Flex

O sistema está preparado para integração com dispositivos Control ID Flex através de:

- **API REST** para comunicação bidirecional
- **Sincronização automática** de logs
- **Monitoramento de status** dos dispositivos
- **Configuração remota** de permissões

### Endpoints de Integração
- `POST /api/access-log` - Receber logs do dispositivo
- `GET /api/employees` - Sincronizar funcionários
- `GET /api/access-groups` - Sincronizar grupos de acesso
- `POST /api/device-status` - Atualizar status do dispositivo

## 📊 Dashboard

O sistema inclui um dashboard completo com:

- **Visão geral** de acessos do dia
- **Gráficos** de entradas/saídas por período
- **Status** dos dispositivos em tempo real
- **Alertas** de funcionários com acesso negado
- **Relatórios** exportáveis

## 🔐 Segurança

- **Soft Deletes** para auditoria completa
- **Logs detalhados** de todas as ações
- **Validação** de permissões em tempo real
- **Criptografia** de senhas e dados sensíveis
- **Rate Limiting** nas APIs

## 📈 Relatórios

- Relatório de presença por funcionário
- Análise de horários de entrada/saída
- Estatísticas de uso por dispositivo
- Exportação para Excel/PDF
- Filtros por período, departamento e funcionário

## 🚀 Deploy

### Docker
```bash
docker-compose up -d
```

### Produção
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 📝 Licença

Este projeto está sob a licença MIT. Veja o arquivo [LICENSE](LICENSE) para mais detalhes.

## 🤝 Contribuição

1. Fork o projeto
2. Crie uma branch para sua feature (`git checkout -b feature/AmazingFeature`)
3. Commit suas mudanças (`git commit -m 'Add some AmazingFeature'`)
4. Push para a branch (`git push origin feature/AmazingFeature`)
5. Abra um Pull Request

## 📞 Suporte

Para suporte técnico ou dúvidas sobre a integração com Control ID Flex, entre em contato através dos canais oficiais.

---

**Desenvolvido com ❤️ para controle de acesso eficiente e seguro**
