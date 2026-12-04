<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use App\Models\OrganizationType;
use App\Models\OrganizationRole;
use App\Models\ContactPoint;
use App\Models\Address;
use App\Models\PersonOrganizationRelation;
use App\Models\Concerns\Auditable;

class Organization extends Model
{
    use HasFactory;
    use Auditable;

    protected $table = 'organizations';

    protected $fillable = [
        'name',
        'legal_name',
        'avatar_path',
        'organization_type_id',
        'organization_nature_id',
        'organization_size_id',
        'organization_sector_id',
        'vat_number',
        'tax_code',
        'sdi_code',
        'is_split_payment',
        'is_active',
    ];

    protected $casts = [
        'is_split_payment' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * La dimensione ha senso solo per le aziende.
     *
     * Il controllo vive qui e non solo nella validazione del form perche
     * l'invariante deve reggere da qualunque punto si scriva: form, comando
     * artisan, futuro importatore. Se la natura cambia da Azienda a
     * qualcos'altro, la dimensione rimasta appesa viene svuotata invece di
     * restare a descrivere un ente.
     */
    protected static function booted(): void
    {
        static::saving(function (self $organization): void {
            if ($organization->organization_size_id === null) {
                return;
            }

            if (! OrganizationNature::isCompany($organization->organization_nature_id)) {
                $organization->organization_size_id = null;
            }
        });
    }

    /**
     * Relazione con OrganizationType
     */
    public function organizationType()
    {
        return $this->belongsTo(OrganizationType::class);
    }

    /**
     * Natura del soggetto: azienda, ente, ETS, libero professionista.
     */
    public function organizationNature()
    {
        return $this->belongsTo(OrganizationNature::class);
    }

    /**
     * Dimensione. Vale solo per le organizzazioni di natura "azienda":
     * il vincolo e applicato in OrganizationController e da
     * Organization::clearSizeWhenNotCompany().
     */
    public function organizationSize()
    {
        return $this->belongsTo(OrganizationSize::class);
    }

    /**
     * Settore merceologico.
     */
    public function organizationSector()
    {
        return $this->belongsTo(OrganizationSector::class);
    }

    public function organizationRoles()
    {
        return $this->belongsToMany(
            OrganizationRole::class,
            'organization_role_assignments',
            'organization_id',
            'organization_role_id'
        );
    }

    public function personOrganizationRelations()
    {
        return $this->hasMany(PersonOrganizationRelation::class);
    }

    public function contactPoints()
    {
        return $this->hasMany(ContactPoint::class, 'owner_id')
            ->where('owner_type', 'organization');
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name ?: $this->legal_name ?: 'Organizzazione';
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar_path
            ? asset('storage/' . $this->avatar_path)
            : null;
    }

    public function addresses()
    {
        return $this->hasMany(Address::class, 'owner_id')
            ->where('owner_type', 'organization')
            ->with('addressType')
            ->orderByDesc('is_primary')
            ->orderBy('address_type_id')
            ->orderBy('city');
    }

    public function notes()
    {
        return $this->hasMany(\App\Models\Note::class, 'owner_id')
            ->where('owner_type', 'organization')
            ->latest('created_at');
    }

    public function wnPlusAccounts(): HasMany
    {
        return $this->hasMany(WnPlusAccount::class);
    }

    public function personRelations(): HasMany
    {
        return $this->hasMany(PersonOrganizationRelation::class);
    }


}

