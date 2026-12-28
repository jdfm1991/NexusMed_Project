<?php

namespace Database\Seeders;

use App\Models\Catalog\Cie10Chapter;
use Illuminate\Database\Seeder;

class Cie10ChapterSeeder extends Seeder
{
    public function run(): void
    {
        $chapters = [
            ['code' => 'I', 'name' => 'Ciertas enfermedades infecciosas y parasitarias'],
            ['code' => 'II', 'name' => 'Tumores (neoplasias)'],
            ['code' => 'III', 'name' => 'Enfermedades de la sangre y de los órganos hematopoyéticos'],
            ['code' => 'IV', 'name' => 'Enfermedades endocrinas, nutricionales y metabólicas'],
            ['code' => 'V', 'name' => 'Trastornos mentales y del comportamiento'],
            ['code' => 'VI', 'name' => 'Enfermedades del sistema nervioso'],
            ['code' => 'VII', 'name' => 'Enfermedades del ojo y sus anexos'],
            ['code' => 'VIII', 'name' => 'Enfermedades del oído y de la apófisis mastoides'],
            ['code' => 'IX', 'name' => 'Enfermedades del sistema circulatorio'],
            ['code' => 'X', 'name' => 'Enfermedades del sistema respiratorio'],
            ['code' => 'XI', 'name' => 'Enfermedades del sistema digestivo'],
            ['code' => 'XII', 'name' => 'Enfermedades de la piel y del tejido subcutáneo'],
            ['code' => 'XIII', 'name' => 'Enfermedades del sistema osteomuscular y del tejido conjuntivo'],
            ['code' => 'XIV', 'name' => 'Enfermedades del sistema genitourinario'],
            ['code' => 'XV', 'name' => 'Embarazo, parto y puerperio'],
            ['code' => 'XVI', 'name' => 'Ciertas afecciones originadas en el período perinatal'],
            ['code' => 'XVII', 'name' => 'Malformaciones congénitas, deformidades y anomalías cromosómicas'],
            ['code' => 'XVIII', 'name' => 'Síntomas, signos y hallazgos anormales clínicos y de laboratorio'],
            ['code' => 'XIX', 'name' => 'Traumatismos, envenenamientos y algunas otras consecuencias de causas externas'],
            ['code' => 'XX', 'name' => 'Causas externas de morbilidad y de mortalidad'],
            ['code' => 'XXI', 'name' => 'Factores que influyen en el estado de salud y contacto con los servicios de salud'],
        ];

        foreach ($chapters as $chapter) {
            Cie10Chapter::firstOrCreate(
                ['code' => $chapter['code']],
                ['name' => $chapter['name'], 'is_active' => true]
            );
        }

        $this->command->info('Capítulos CIE-10 sembrados: ' . count($chapters));
    }
}