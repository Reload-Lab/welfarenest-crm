<?php

use App\Models\ActivityLog;
use App\Models\ExportRun;
use App\Models\Organization;
use App\Models\OrganizationType;
use App\Models\User;
use App\Services\Export\ExportProfile;
use App\Services\Export\Writers\CsvWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

/**
 * organizations.organization_type_id e NOT NULL e OrganizationType::$fillable
 * contiene solo 'name': il code va scritto forzando il modello.
 */
function exportTestOrganizationType(): OrganizationType
{
    $type = new OrganizationType;

    $type->forceFill([
        'code' => 'tipo_di_prova',
        'name' => 'Tipo di prova',
        'is_active' => true,
        'sort_order' => 1,
    ])->save();

    return $type;
}

function exportTestCsvLines(string $content): array
{
    $body = substr($content, strlen(CsvWriter::BOM));

    return array_values(array_filter(explode("\n", trim($body)), fn (string $line) => $line !== ''));
}

it('dichiara profili coerenti con se stessi', function () {
    $profiles = ExportProfile::all();

    expect($profiles)->not->toBeEmpty();

    foreach ($profiles as $profile) {
        expect($profile->formats())->not->toBeEmpty()
            ->and($profile->defaultColumnKeys())->not->toBeEmpty()
            // Ogni colonna predefinita deve esistere fra quelle dichiarate:
            // e l'errore di battitura che altrimenti si scopre a video.
            ->and(array_diff($profile->defaultColumnKeys(), $profile->columnKeys()))->toBe([]);

        foreach ($profile->columnDefinitions() as $definition) {
            expect($definition['value'] ?? null)->toBeCallable();
        }

        foreach ($profile->filterDefinitions() as $definition) {
            expect($definition['apply'] ?? null)->toBeCallable();
        }
    }
});

it('conta le righe che corrispondono ai filtri prima di generare', function () {
    exportTestOrganizationType();

    Organization::factory()->count(3)->create(['is_active' => true]);
    Organization::factory()->create(['is_active' => false]);

    $this->get(route('exports.index'))
        ->assertOk()
        ->assertViewHas('rowCount', 4);

    $this->get(route('exports.index', ['filters' => ['status' => 'active']]))
        ->assertOk()
        ->assertViewHas('rowCount', 3);
});

it('produce un csv con BOM, separatore e una riga per organizzazione', function () {
    exportTestOrganizationType();

    Organization::factory()->count(2)->create();

    $response = $this->post(route('exports.store'), [
        'profile' => 'organizations',
        'format' => 'csv',
    ]);

    $response->assertOk();

    $content = $response->streamedContent();

    expect(str_starts_with($content, CsvWriter::BOM))->toBeTrue();

    $lines = exportTestCsvLines($content);

    expect($lines)->toHaveCount(3)
        ->and($lines[0])->toContain('Denominazione')
        ->and($lines[0])->toContain(CsvWriter::DELIMITER);
});

it('rispetta le colonne scelte e le riporta nell ordine di dichiarazione', function () {
    exportTestOrganizationType();

    Organization::factory()->create();

    $response = $this->post(route('exports.store'), [
        'profile' => 'organizations',
        'format' => 'csv',
        // Chieste al contrario: nel file devono uscire nell'ordine del config.
        'columns' => ['vat_number', 'name'],
    ]);

    $response->assertOk();

    $lines = exportTestCsvLines($response->streamedContent());

    expect($lines[0])->toBe('Denominazione'.CsvWriter::DELIMITER.'P.IVA');
});

it('registra l esportazione nel registro senza conservare il file', function () {
    exportTestOrganizationType();

    Organization::factory()->count(2)->create();

    $this->post(route('exports.store'), [
        'profile' => 'organizations',
        'format' => 'csv',
    ])->assertOk();

    $run = ExportRun::query()->sole();

    expect($run->profile)->toBe('organizations')
        ->and($run->format)->toBe('csv')
        ->and($run->row_count)->toBe(2)
        ->and($run->user_id)->not->toBeNull()
        ->and($run->file_name)->toEndWith('.csv')
        ->and($run->columns_json)->toContain('name');

    expect(ActivityLog::query()->where('activity_type', 'data_exported')->count())->toBe(1);
});

it('conserva i filtri applicati per poter rigenerare l esportazione', function () {
    exportTestOrganizationType();

    Organization::factory()->create(['is_active' => true]);
    Organization::factory()->create(['is_active' => false]);

    $this->post(route('exports.store'), [
        'profile' => 'organizations',
        'format' => 'csv',
        'filters' => ['status' => 'active', 'search' => ''],
    ])->assertOk();

    $run = ExportRun::query()->sole();

    // Il filtro vuoto non viene registrato: nello storico e nel foglio
    // Informazioni deve comparire solo cio che ha davvero ristretto.
    expect($run->filters_json)->toBe(['status' => 'active'])
        ->and($run->row_count)->toBe(1)
        ->and($run->filter_summary)->toBe(['Stato' => 'Attive']);
});

it('produce un xlsx', function () {
    exportTestOrganizationType();

    Organization::factory()->create();

    $response = $this->post(route('exports.store'), [
        'profile' => 'organizations',
        'format' => 'xlsx',
    ]);

    $response->assertOk();

    expect($response->headers->get('content-type'))->toContain('spreadsheetml')
        ->and(strlen($response->streamedContent()))->toBeGreaterThan(0);
});

it('rifiuta un formato non previsto dal profilo', function () {
    exportTestOrganizationType();

    Organization::factory()->create();

    $this->post(route('exports.store'), [
        'profile' => 'organizations',
        'format' => 'pdf',
    ])->assertStatus(422);

    expect(ExportRun::count())->toBe(0);
});

it('mostra lo storico in una pagina sua', function () {
    exportTestOrganizationType();

    Organization::factory()->create();

    $this->post(route('exports.store'), [
        'profile' => 'organizations',
        'format' => 'csv',
        'filters' => ['status' => 'active'],
    ])->assertOk();

    $this->get(route('exports.history'))
        ->assertOk()
        ->assertSee('Organizzazioni')
        ->assertSee('Rigenera');

    // La pagina del form non porta piu lo storico con se.
    $this->get(route('exports.index'))
        ->assertOk()
        ->assertViewMissing('runs');
});

it('rifiuta un profilo inesistente', function () {
    $this->post(route('exports.store'), [
        'profile' => 'non-esiste',
        'format' => 'csv',
    ])->assertStatus(404);
});
