<?php

namespace App\Providers;

use App\Listeners\AccessLogSubscriber;
use App\Models\Consent;
use App\Models\ContactPoint;
use App\Models\ExportRun;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\Person;
use App\Models\PersonOrganizationRelation;
use App\Models\User;
use App\Models\WnPlusAccount;
use App\Services\Import\LookupResolver;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LookupResolver::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'person' => Person::class,
            'contact_point' => ContactPoint::class,
            'lead' => Lead::class,
            'wn_plus_account' => WnPlusAccount::class,
            // Aggiunti per i log: getMorphClass() deve restituire le stesse
            // stringhe controllate gia usate come owner_type, mai la FQCN.
            'organization' => Organization::class,
            'person_organization_relation' => PersonOrganizationRelation::class,
            'consent' => Consent::class,
            'export_run' => ExportRun::class,
        ]);
        Paginator::useBootstrapFive();

        Event::subscribe(AccessLogSubscriber::class);

        /*
         | Chi puo consultare i registri.
         |
         | Finche non esiste il sistema di ruoli (Priorita 4), qualunque utente
         | CRM autenticato puo vedere i log. Quando i ruoli arriveranno bastera
         | cambiare il corpo di questa closure: route, view e controller usano
         | gia 'view-logs' e non vanno toccati.
         */
        Gate::define('view-logs', fn (User $user) => true);

        /*
         | Chi puo esportare organizzazioni e persone.
         |
         | Stessa situazione di 'view-logs': finche non esistono i ruoli
         | passano tutti. Vale la pena tenerlo separato perche il giorno in cui
         | i ruoli arriveranno, leggere e portarsi via l'archivio saranno due
         | permessi diversi.
         */
        Gate::define('export-data', fn (User $user) => true);
    }
}
