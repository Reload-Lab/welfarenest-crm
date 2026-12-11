<?php

namespace App\Models;

use App\Services\Export\ExportProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

/**
 * Una esportazione eseguita: chi, quando, quale profilo, quali filtri,
 * quante righe. Non il file.
 *
 * Non usa il trait Auditable: questo e gia un registro, e registrare le
 * modifiche di un registro che non si modifica non aggiunge nulla.
 */
class ExportRun extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'profile',
        'format',
        'filters_json',
        'columns_json',
        'row_count',
        'file_name',
    ];

    protected $casts = [
        'filters_json' => 'array',
        'columns_json' => 'array',
        'row_count' => 'integer',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getProfileLabelAttribute(): string
    {
        return ExportProfile::labelFor($this->profile);
    }

    public function getActorLabelAttribute(): string
    {
        return $this->user?->name ?? 'Sistema';
    }

    /**
     * I filtri in forma leggibile. Il profilo potrebbe nel frattempo essere
     * cambiato o sparito dal config: in quel caso si mostra il dato grezzo
     * invece di far fallire la pagina dello storico.
     *
     * @return array<string, string>
     */
    public function getFilterSummaryAttribute(): array
    {
        $values = $this->filters_json ?? [];

        if ($values === []) {
            return [];
        }

        try {
            return ExportProfile::find($this->profile)->describeFilters($values);
        } catch (Throwable) {
            return array_map(fn ($value) => (string) $value, $values);
        }
    }
}
