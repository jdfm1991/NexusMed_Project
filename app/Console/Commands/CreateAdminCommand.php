<?php

namespace App\Console\Commands;

use App\Models\Identity\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'nexusmed:create-admin 
                            {--email= : Email del administrador}
                            {--name= : Nombre del administrador}
                            {--password= : Contraseña (si no se pasa, se genera una aleatoria)}';

    protected $description = 'Crea el usuario Super-admin inicial si no existe ninguno';

    public function handle(): int
    {
        // Verificar si ya existe un Super-admin
        $existingAdmin = User::where('is_super_admin', true)->first();

        if ($existingAdmin) {
            $this->info("Ya existe un Super-admin: {$existingAdmin->email}");
            return self::SUCCESS;
        }

        $email = $this->option('email') ?? $this->ask('Email del administrador');
        $name = $this->option('name') ?? $this->ask('Nombre del administrador');
        $password = $this->option('password') ?? Str::password(16);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('El email no es válido.');
            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password_hash' => Hash::make($password),
            'is_active' => true,
            'is_super_admin' => true,
        ]);

        $this->info('Super-admin creado correctamente.');
        $this->line("Email: {$email}");
        $this->line("Contraseña: {$password}");
        $this->warn('Guarda esta contraseña en un lugar seguro. No se volverá a mostrar.');

        return self::SUCCESS;
    }
}