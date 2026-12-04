<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Settore merceologico (colonna D). Tredici voci, nell'ordine del foglio.
 *
 * Attenzione: in piu di un caso questa tabella e il livello superiore del
 * tipo di attivita (organization_types), non un campo parallelo. "Studi
 * professionali" contiene Studio attuariale / commercialista / consulenza
 * del lavoro / legale; "Credito e assicurazioni" contiene Banca, SGR,
 * Compagnia di assicurazione e Intermediario assicurativo; "Chimico"
 * contiene Big pharma. Finche il cliente non chiarisce se D vada compilata
 * anche quando E la implica, il campo resta facoltativo.
 */
class OrganizationSectorSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'metalmeccanico',         'name' => 'Metalmeccanico e industria meccanica'],
            ['code' => 'terziario',              'name' => 'Terziario, commercio, distribuzione, servizi'],
            ['code' => 'moda_tessile',           'name' => 'Moda, tessile, calzature'],
            ['code' => 'chimico',                'name' => 'Chimico (gomma-plastica e affini)'],
            ['code' => 'studi_professionali',    'name' => 'Studi professionali'],
            ['code' => 'edilizia',               'name' => 'Edilizia'],
            ['code' => 'artigianato',            'name' => 'Artigianato'],
            ['code' => 'logistica_trasporti',    'name' => 'Logistica e trasporti'],
            ['code' => 'energia_petrolio',       'name' => 'Energia e petrolio'],
            ['code' => 'multiutility',           'name' => 'Acqua, luce, gas, multiutility'],
            ['code' => 'alimentare_agricoltura', 'name' => 'Alimentare, agricoltura, legno-arredo'],
            ['code' => 'telecomunicazioni',      'name' => 'Telecomunicazioni'],
            ['code' => 'credito_assicurazioni',  'name' => 'Credito e assicurazioni'],
        ];

        foreach ($items as $index => $item) {
            DB::table('organization_sectors')->insertOrIgnore([
                'code' => $item['code'],
                'name' => $item['name'],
                'description' => null,
                'sort_order' => $index + 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
