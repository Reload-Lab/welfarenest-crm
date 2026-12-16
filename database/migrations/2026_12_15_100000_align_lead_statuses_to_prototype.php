<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Allinea gli stati lead al prototipo approvato dal cliente, che ne prevede
 * quattro: Da contattare, In lavorazione, Convertito, Perso.
 *
 * I tre stati in più introdotti in fase di impostazione (qualified,
 * negotiation, unqualified) non vengono cancellati ma disattivati: se un
 * lead ci fosse già stato associato, cancellarli lo lascerebbe senza stato
 * (la foreign key è restrictOnDelete). Restano visibili e riattivabili da
 * Anagrafiche.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rename = [
            'new' => ['name' => 'Da contattare', 'sort_order' => 1],
            'contacted' => ['name' => 'In lavorazione', 'sort_order' => 2],
            'converted' => ['name' => 'Convertito', 'sort_order' => 3],
            'lost' => ['name' => 'Perso', 'sort_order' => 4],
        ];

        foreach ($rename as $code => $values) {
            DB::table('lead_statuses')
                ->where('code', $code)
                ->update($values + ['is_active' => true, 'updated_at' => now()]);
        }

        DB::table('lead_statuses')
            ->whereIn('code', ['qualified', 'negotiation', 'unqualified'])
            ->update([
                'is_active' => false,
                'sort_order' => 9,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $restore = [
            'new' => ['name' => 'Nuovo', 'sort_order' => 1],
            'contacted' => ['name' => 'Contattato', 'sort_order' => 2],
            'qualified' => ['name' => 'Qualificato', 'sort_order' => 3],
            'negotiation' => ['name' => 'In valutazione', 'sort_order' => 4],
            'converted' => ['name' => 'Convertito', 'sort_order' => 5],
            'lost' => ['name' => 'Perso', 'sort_order' => 6],
            'unqualified' => ['name' => 'Non qualificato', 'sort_order' => 7],
        ];

        foreach ($restore as $code => $values) {
            DB::table('lead_statuses')
                ->where('code', $code)
                ->update($values + ['is_active' => true, 'updated_at' => now()]);
        }
    }
};
