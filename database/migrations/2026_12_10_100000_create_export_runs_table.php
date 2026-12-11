<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro delle esportazioni.
 *
 * Si conserva il record, non il file. Un xlsx pieno di persone fisiche
 * dimenticato in storage/app sarebbe un incidente in attesa; e un file
 * rigenerato dai parametri salvati qui e anche aggiornato a oggi, invece
 * che fermo al giorno in cui fu prodotto.
 *
 * Nessun updated_at: una riga di registro non si modifica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('export_runs', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('profile');
            $table->string('format', 10);
            $table->json('filters_json')->nullable();
            $table->json('columns_json')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->string('file_name');

            $table->timestamp('created_at')->nullable();

            $table->index('profile');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_runs');
    }
};
