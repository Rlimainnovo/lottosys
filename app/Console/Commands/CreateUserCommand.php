<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateUserCommand extends Command
{
    /**
     * Nome do comando
     */
    protected $signature = 'create:user 
                            {email : Email do usuário} 
                            {password : Senha do usuário} 
                            {--first_name= : Primeiro nome} 
                            {--last_name= : Sobrenome} 
                            {--role= : Papel (role) a atribuir}';

    /**
     * Descrição do comando
     */
    protected $description = 'Cria um novo usuário no sistema e atribui uma role';

    /**
     * Execução do comando
     */
    public function handle()
    {
        $email = $this->argument('email');
        $password = $this->argument('password');
        $firstName = $this->option('first_name') ?? 'Usuário';
        $lastName = $this->option('last_name') ?? '';
        $roleName = $this->option('role');

        // Verifica duplicado
        if (User::where('email', $email)->exists()) {
            $this->error("Já existe um usuário com o email: {$email}");
            return 1;
        }

        // Cria o usuário
        $user = User::create([
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'email'      => $email,
            'password'   => Hash::make($password),
            'status'     => 1, // ativo
        ]);

        // Atribui role, se existir
        if ($roleName) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                $this->warn("Role '{$roleName}' não encontrada. Criando...");
                $role = Role::create(['name' => $roleName]);
            }
            $user->assignRole($role);
            $this->info("Role '{$roleName}' atribuída ao usuário.");
        }

        $this->info("Usuário criado com sucesso!");
        $this->line("ID: {$user->id}");
        $this->line("Nome: {$user->first_name} {$user->last_name}");
        $this->line("Email: {$user->email}");

        return 0;
    }
}
