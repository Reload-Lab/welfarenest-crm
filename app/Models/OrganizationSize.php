<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabella di classificazione: la dimensione, compilata solo per le organizzazioni di natura Azienda.
 *
 * Gestita dal modulo Anagrafiche (config/taxonomies.php).
 */
class OrganizationSize extends Model
{
    use HasFactory;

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
        return $this->hasMany(Organization::class, 'organization_size_id');
    }
}
