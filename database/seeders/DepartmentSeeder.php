<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'amministrazione', 'name' => 'Amministrazione'],
            ['code' => 'legale_compliance', 'name' => 'Legale/Compliance'],
            ['code' => 'hr', 'name' => 'HR'],
            ['code' => 'segreteria', 'name' => 'Segreteria'],
            ['code' => 'commerciale', 'name' => 'Vendite/Commerciale'],
            ['code' => 'comunicazione', 'name' => 'Comunicazione/Marketing'],
            ['code' => 'formazione', 'name' => 'Formazione'],
            ['code' => 'liquidazioni', 'name' => 'Liquidazioni'],
            ['code' => 'operativa', 'name' => 'Operativa'],
            ['code' => 'direzione', 'name' => 'Direzione'],
            ['code' => 'presidenza', 'name' => 'Presidenza'],
            ['code' => 'finanza', 'name' => 'Finanza'],
            ['code' => 'it', 'name' => 'IT'],
        ];

        foreach ($items as $index => $item) {

            DB::table('departments')->updateOrInsert(
                ['code' => $item['code']],
                [
                    'code' => $item['code'],
                    'name' => $item['name'],
                    'description' => null,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

        }

    }
}
