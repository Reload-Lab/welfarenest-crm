<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Tipo di attivita (colonna E del foglio ClientiFornitoriIstituzioni).
 *
 * I code sono espliciti e immutabili: sono la chiave con cui il modulo di
 * importazione e i dati esistenti referenziano la tipologia. I name sono
 * etichette di interfaccia, modificabili dalla gestione anagrafiche: per
 * questo il seeder inserisce solo cio che manca e non sovrascrive mai.
 *
 * Revisione del 04/12/2026: la tabella passa da 35 a 23 voci + il ripiego.
 * Ventuno code su ventitre erano gia in archivio e cambiano solo il name,
 * ed e esattamente il motivo per cui i code sono stabili: 230 delle 300
 * organizzazioni in produzione non vanno toccate.
 *
 * Su prod il rename NON avviene qui (insertOrIgnore non aggiorna le righe
 * esistenti): lo fa il comando organizations:reclassify, che e anche il
 * solo punto in cui le dodici tipologie uscite dall'elenco vengono
 * disattivate. Quelle dodici non compaiono in questo seeder di proposito:
 * su un'installazione nuova non devono nascere, su prod restano come
 * righe disattivate con le organizzazioni ancora attaccate, che e la
 * lista di lavorazione di chi dovra smistarle.
 */
class OrganizationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'societa_di_comunicazione',     'name' => 'Comunicazione e servizi'],
            ['code' => 'cooperativa',                  'name' => 'Cooperativa'],
            ['code' => 'formazione',                   'name' => 'Formazione'],
            ['code' => 'welfare_aziendale',            'name' => 'Welfare Aziendale'],
            ['code' => 'altro',                        'name' => 'Altro'],
            ['code' => 'banca',                        'name' => 'Banca'],
            ['code' => 'big_pharma',                   'name' => 'Big pharma'],
            ['code' => 'broker',                       'name' => 'Intermediario assicurativo'],
            ['code' => 'cassa_di_previdenza',          'name' => 'Cassa di previdenza'],
            ['code' => 'compagnia_di_assicurazione',   'name' => 'Compagnia di assicurazione'],
            ['code' => 'ente_bilaterale',              'name' => 'Ente bilaterale'],
            ['code' => 'erogatore_sanitario',          'name' => 'Erogatore sanitario / Clinica'],
            ['code' => 'fondo_pensione',               'name' => 'Fondo pensione'],
            ['code' => 'fondo_sanitario',              'name' => 'Fondo sanitario'],
            ['code' => 'sgr',                          'name' => 'SGR'],
            ['code' => 'sms',                          'name' => 'SMS'],
            ['code' => 'societa_it',                   'name' => 'IT'],
            ['code' => 'studio_attuariale',            'name' => 'Studio attuariale'],
            ['code' => 'studio_commercialista',        'name' => 'Studio commercialista'],
            ['code' => 'studio_consulenza_del_lavoro', 'name' => 'Studio consulenza del lavoro'],
            ['code' => 'studio_legale',                'name' => 'Studio legale'],
            ['code' => 'tpa',                          'name' => 'TPA'],
            ['code' => 'universita_centro_di_ricerca', 'name' => 'Università / Centro di ricerca'],

            // Ripiego per le organizzazioni importate senza tipo. Disattivato
            // di proposito: non compare nei menu a tendina, lo assegna solo il
            // modulo di importazione, e il filtro sul tipo diventa la lista
            // delle organizzazioni da classificare a mano.
            //
            // NON eliminare: e il fallback su cui poggia ImportExecutor
            // quando la cella tipologia del file e vuota.
            ['code' => 'da_classificare',              'name' => 'Da classificare', 'is_active' => false],
        ];

        foreach ($items as $index => $item) {
            DB::table('organization_types')->insertOrIgnore([
                'code' => $item['code'],
                'name' => $item['name'],
                'description' => null,
                'sort_order' => $index + 1,
                'is_active' => $item['is_active'] ?? true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
