<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scorpora la classificazione delle organizzazioni in campi ortogonali.
 *
 * Fino a oggi organization_types rispondeva da solo a quattro domande
 * diverse (che cosa e il soggetto, quanto e grande, in che mercato opera,
 * che cosa fa). Qui nascono le tre tabelle mancanti; organization_types
 * resta e cambia significato, diventando il solo "tipo di attivita".
 *
 * Le tre colonne sono nullable per forza: le 300 organizzazioni gia in
 * archivio non hanno questi valori e vanno assegnati a mano o dal comando
 * organizations:reclassify. ON DELETE SET NULL per coerenza con
 * qualification_id e department_id su person_organization_relations.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['organization_natures', 'organization_sizes', 'organization_sectors'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->engine = 'InnoDB';

                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->string('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index('is_active');
            });
        }

        Schema::table('organizations', function (Blueprint $table) {
            $table->foreignId('organization_nature_id')
                ->nullable()
                ->after('organization_type_id')
                ->constrained('organization_natures')
                ->nullOnDelete();

            $table->foreignId('organization_size_id')
                ->nullable()
                ->after('organization_nature_id')
                ->constrained('organization_sizes')
                ->nullOnDelete();

            $table->foreignId('organization_sector_id')
                ->nullable()
                ->after('organization_size_id')
                ->constrained('organization_sectors')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropForeign(['organization_nature_id']);
            $table->dropForeign(['organization_size_id']);
            $table->dropForeign(['organization_sector_id']);

            $table->dropColumn([
                'organization_nature_id',
                'organization_size_id',
                'organization_sector_id',
            ]);
        });

        Schema::dropIfExists('organization_sectors');
        Schema::dropIfExists('organization_sizes');
        Schema::dropIfExists('organization_natures');
    }
};
