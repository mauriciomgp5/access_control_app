<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\AccessGroup;
use App\Models\Employee;
use App\Models\Device;
use Illuminate\Database\Seeder;

class AccessControlSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Criar departamentos
        $departments = [
            ['name' => 'Administração', 'code' => 'ADM'],
            ['name' => 'Recursos Humanos', 'code' => 'RH'],
            ['name' => 'Tecnologia da Informação', 'code' => 'TI'],
            ['name' => 'Financeiro', 'code' => 'FIN'],
            ['name' => 'Operações', 'code' => 'OPS'],
        ];

        foreach ($departments as $dept) {
            Department::create($dept);
        }

        // Criar grupos de acesso
        $accessGroups = [
            [
                'name' => 'Acesso Total',
                'code' => 'TOTAL',
                'description' => 'Acesso completo a todas as áreas',
                'start_time' => '06:00:00',
                'end_time' => '22:00:00',
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
            ],
            [
                'name' => 'Acesso Comercial',
                'code' => 'COMERCIAL',
                'description' => 'Acesso apenas às áreas comerciais',
                'start_time' => '08:00:00',
                'end_time' => '18:00:00',
                'days_of_week' => [1, 2, 3, 4, 5],
            ],
            [
                'name' => 'Acesso Administrativo',
                'code' => 'ADMIN',
                'description' => 'Acesso às áreas administrativas',
                'start_time' => '07:00:00',
                'end_time' => '19:00:00',
                'days_of_week' => [1, 2, 3, 4, 5],
            ],
            [
                'name' => 'Acesso Noturno',
                'code' => 'NOTURNO',
                'description' => 'Acesso para funcionários do turno noturno',
                'start_time' => '18:00:00',
                'end_time' => '06:00:00',
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
            ],
        ];

        foreach ($accessGroups as $group) {
            AccessGroup::create($group);
        }

        // Criar dispositivos Control ID Flex
        $devices = [
            [
                'name' => 'Porta Principal',
                'serial_number' => 'CID001',
                'ip_address' => '192.168.1.100',
                'port' => 80,
                'username' => 'admin',
                'password' => 'admin123',
                'type' => 'both',
                'location' => 'Entrada Principal',
                'capabilities' => ['card', 'fingerprint', 'face'],
            ],
            [
                'name' => 'Porta Escritório',
                'serial_number' => 'CID002',
                'ip_address' => '192.168.1.101',
                'port' => 80,
                'username' => 'admin',
                'password' => 'admin123',
                'type' => 'both',
                'location' => 'Área Administrativa',
                'capabilities' => ['card', 'fingerprint'],
            ],
            [
                'name' => 'Porta TI',
                'serial_number' => 'CID003',
                'ip_address' => '192.168.1.102',
                'port' => 80,
                'username' => 'admin',
                'password' => 'admin123',
                'type' => 'both',
                'location' => 'Departamento de TI',
                'capabilities' => ['card', 'fingerprint', 'face'],
            ],
        ];

        foreach ($devices as $device) {
            Device::create($device);
        }

        // Criar funcionários de exemplo
        $employees = [
            [
                'name' => 'João Silva',
                'employee_code' => 'EMP001',
                'card_number' => '1234567890',
                'fingerprint_id' => 'FP001',
                'face_id' => 'FACE001',
                'email' => 'joao.silva@empresa.com',
                'phone' => '(11) 99999-9999',
                'position' => 'Gerente Administrativo',
                'department_id' => 1, // Administração
                'hire_date' => '2023-01-15',
                'status' => 'active',
            ],
            [
                'name' => 'Maria Santos',
                'employee_code' => 'EMP002',
                'card_number' => '1234567891',
                'fingerprint_id' => 'FP002',
                'email' => 'maria.santos@empresa.com',
                'phone' => '(11) 99999-9998',
                'position' => 'Analista de RH',
                'department_id' => 2, // RH
                'hire_date' => '2023-02-20',
                'status' => 'active',
            ],
            [
                'name' => 'Pedro Costa',
                'employee_code' => 'EMP003',
                'card_number' => '1234567892',
                'fingerprint_id' => 'FP003',
                'face_id' => 'FACE002',
                'email' => 'pedro.costa@empresa.com',
                'phone' => '(11) 99999-9997',
                'position' => 'Desenvolvedor',
                'department_id' => 3, // TI
                'hire_date' => '2023-03-10',
                'status' => 'active',
            ],
            [
                'name' => 'Ana Oliveira',
                'employee_code' => 'EMP004',
                'card_number' => '1234567893',
                'fingerprint_id' => 'FP004',
                'email' => 'ana.oliveira@empresa.com',
                'phone' => '(11) 99999-9996',
                'position' => 'Contador',
                'department_id' => 4, // Financeiro
                'hire_date' => '2023-04-05',
                'status' => 'active',
            ],
        ];

        foreach ($employees as $employee) {
            Employee::create($employee);
        }

        // Associar funcionários aos grupos de acesso
        $employee1 = Employee::where('employee_code', 'EMP001')->first();
        $employee1->accessGroups()->attach([1, 3]); // Acesso Total + Administrativo

        $employee2 = Employee::where('employee_code', 'EMP002')->first();
        $employee2->accessGroups()->attach([2, 3]); // Comercial + Administrativo

        $employee3 = Employee::where('employee_code', 'EMP003')->first();
        $employee3->accessGroups()->attach([1, 4]); // Acesso Total + Noturno

        $employee4 = Employee::where('employee_code', 'EMP004')->first();
        $employee4->accessGroups()->attach([3]); // Apenas Administrativo

        // Associar grupos de acesso aos dispositivos
        $accessGroup1 = AccessGroup::where('code', 'TOTAL')->first();
        $accessGroup1->devices()->attach([1, 2, 3], ['access_type' => 'both']);

        $accessGroup2 = AccessGroup::where('code', 'COMERCIAL')->first();
        $accessGroup2->devices()->attach([1, 2], ['access_type' => 'both']);

        $accessGroup3 = AccessGroup::where('code', 'ADMIN')->first();
        $accessGroup3->devices()->attach([2, 3], ['access_type' => 'both']);

        $accessGroup4 = AccessGroup::where('code', 'NOTURNO')->first();
        $accessGroup4->devices()->attach([1, 3], ['access_type' => 'both']);

        $this->command->info('Dados de exemplo criados com sucesso!');
        $this->command->info('- 5 Departamentos');
        $this->command->info('- 4 Grupos de Acesso');
        $this->command->info('- 3 Dispositivos Control ID Flex');
        $this->command->info('- 4 Funcionários com permissões configuradas');
    }
}
