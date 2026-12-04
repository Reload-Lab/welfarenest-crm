<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabella di classificazione: la natura del soggetto (azienda, ente, ETS, libero professionista).
 *
 * Gestita dal modulo Anagrafiche (config/taxonomies.php).
 */
class OrganizationNature extends Model
{
    use HasFactory;

    /**
     * La riga su cui poggia il vincolo "la dimensione vale solo per le
     * aziende". E il motivo per cui questa tabella e dichiarata locked in
     * config/taxonomies.php: se qualcuno rinominasse o cancellasse questo
     * code dalle Anagrafiche, il vincolo smetterebbe di valere in silenzio.
     */
    public const COMPANY = 'azienda';

    protected static ?int $companyId = null;

    /**
     * Id della natura "azienda", risolto una volta sola per richiesta.
     */
    public static function companyId(): ?int
    {
        if (static::$companyId === null) {
            static::$companyId = static::query()
                ->where('code', static::COMPANY)
                ->value('id');
        }

        return static::$companyId;
    }

    public static function isCompany(int|string|null $natureId): bool
    {
        if ($natureId === null) {
            return false;
        }

        $companyId = static::companyId();

        return $companyId !== null && (int) $natureId === $companyId;
    }

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function organizations(): HasMany
    {
        return $this->hasMany(Organization::class, 'organization_nature_id');
    }
}
