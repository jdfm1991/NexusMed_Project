<?php

namespace Database\Seeders;

use App\Models\Parties\Specialty;
use Illuminate\Database\Seeder;

class SpecialtySeeder extends Seeder
{
    public function run(): void
    {
        $specialties = [
            'Anestesiología',
            'Cardiología',
            'Cirugía General',
            'Dermatología',
            'Endocrinología',
            'Gastroenterología',
            'Ginecología y Obstetricia',
            'Medicina Interna',
            'Medicina General',
            'Nefrología',
            'Neumonología',
            'Neurología',
            'Oftalmología',
            'Oncología',
            'Ortopedia y Traumatología',
            'Otorrinolaringología',
            'Pediatría',
            'Psiquiatría',
            'Radiología',
            'Reumatología',
            'Urología',
            'Técnico en Imagenología',
            'Técnico en Laboratorio',
            'Instrumentador Quirúrgico',
            'Enfermería',
        ];

        foreach ($specialties as $name) {
            Specialty::firstOrCreate(
                ['name' => $name],
                ['is_active' => true]
            );
        }

        $this->command->info('Especialidades base creadas: ' . count($specialties));
    }
}