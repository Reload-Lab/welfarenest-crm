<?php

namespace App\Http\Controllers;

use App\Models\ContactPoint;
use App\Models\ContactType;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStatus;
use App\Models\Organization;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $statusId = $request->input('lead_status_id');
        $sourceId = $request->input('lead_source_id');
        $showClosed = $request->boolean('show_closed');
        $sort = $request->input('sort', 'company_name');
        $direction = $request->input('direction', 'asc');
        $perPage = (int) $request->input('per_page', 20);

        $allowedSorts = ['company_name', 'last_name', 'created_at'];

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'company_name';
        }

        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        if (! in_array($perPage, [10, 20, 50], true)) {
            $perPage = 20;
        }

        $leads = Lead::query()
            ->with(['status', 'source', 'organization', 'person', 'contactPoints.contactType'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('company_name', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        // Email e telefono vivono nei contact point, non sul lead.
                        ->orWhereHas('contactPoints', fn ($cp) => $cp->where('value', 'like', "%{$search}%"));
                });
            })
            ->when(filled($statusId), fn ($query) => $query->where('lead_status_id', $statusId))
            ->when(filled($sourceId), fn ($query) => $query->where('lead_source_id', $sourceId))
            // La pipeline mostra il lavoro in corso: convertiti e persi
            // restano consultabili ma non ingombrano l'elenco. Un filtro per
            // stato esplicito ha sempre la precedenza.
            ->when(! $showClosed && blank($statusId), fn ($query) => $query->open())
            ->orderBy($sort, $direction)
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('leads.index', [
            'leads' => $leads,
            'search' => $search,
            'statusId' => $statusId,
            'sourceId' => $sourceId,
            'showClosed' => $showClosed,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'statuses' => $this->activeStatuses(),
            'sources' => $this->activeSources(),
        ]);
    }

    public function create()
    {
        return view('leads.create', [
            'statuses' => $this->activeStatuses(),
            'sources' => $this->activeSources(),
            'organizationNames' => $this->organizationNames(),
            'defaultStatusId' => $this->defaultStatusId(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        $lead = DB::transaction(function () use ($validated) {
            $lead = new Lead($this->leadAttributes($validated));
            $this->applyStatusSideEffects($lead);
            $lead->save();

            $this->syncContactPoint($lead, 'email', $validated['email'] ?? null);
            $this->syncContactPoint($lead, 'phone', $validated['phone'] ?? null);

            return $lead;
        });

        return redirect()
            ->route('leads.show', $lead)
            ->with('success', 'Lead creato con successo.');
    }

    public function show(Lead $lead)
    {
        $lead->load([
            'status',
            'source',
            'convertedByUser',
            'organization',
            'person',
            'contactPoints.contactType',
        ]);

        return view('leads.show', compact('lead'));
    }

    public function edit(Lead $lead)
    {
        $lead->load('contactPoints.contactType');

        return view('leads.edit', [
            'lead' => $lead,
            'statuses' => $this->activeStatuses($lead->lead_status_id),
            'sources' => $this->activeSources($lead->lead_source_id),
            'organizationNames' => $this->organizationNames(),
        ]);
    }

    public function update(Request $request, Lead $lead)
    {
        $validated = $this->validated($request);

        DB::transaction(function () use ($lead, $validated) {
            $lead->fill($this->leadAttributes($validated));
            $this->applyStatusSideEffects($lead);
            $lead->save();

            $this->syncContactPoint($lead, 'email', $validated['email'] ?? null);
            $this->syncContactPoint($lead, 'phone', $validated['phone'] ?? null);
        });

        return redirect()
            ->route('leads.show', $lead)
            ->with('success', 'Lead aggiornato con successo.');
    }

    public function destroy(Lead $lead)
    {
        // Un lead convertito è la traccia di come è nata un'anagrafica:
        // eliminarlo fa perdere quel collegamento in modo irreversibile.
        if ($lead->isConverted()) {
            return back()->with(
                'error',
                'Questo lead è stato convertito in anagrafica e non può essere eliminato. Disattivalo, se necessario.'
            );
        }

        DB::transaction(function () use ($lead) {
            // I contact point del lead non hanno foreign key verso `leads`
            // (owner polimorfico): vanno rimossi esplicitamente, altrimenti
            // restano orfani.
            $lead->contactPoints()->delete();
            $lead->delete();
        });

        return redirect()
            ->route('leads.index')
            ->with('success', 'Lead eliminato con successo.');
    }

    protected function validated(Request $request): array
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            // Permissiva di proposito: prefissi internazionali, spazi e
            // separatori sono normali in un recapito telefonico.
            'phone' => ['nullable', 'string', 'max:255', 'regex:/^[0-9+\s\/().-]+$/'],
            'lead_status_id' => ['required', 'integer', 'exists:lead_statuses,id'],
            'lead_source_id' => ['nullable', 'integer', 'exists:lead_sources,id'],
            'lost_reason' => ['nullable', 'string', 'max:255'],
        ], [
            'phone.regex' => 'Il telefono può contenere solo cifre e i separatori + ( ) / - e spazi.',
        ], [
            'company_name' => 'azienda',
            'first_name' => 'nome',
            'last_name' => 'cognome',
            'phone' => 'telefono',
            'lead_status_id' => 'stato',
            'lead_source_id' => 'origine',
            'lost_reason' => 'motivo della perdita',
        ]);

        return $validated;
    }

    /**
     * `leads.name` è NOT NULL a schema ma non è un campo del form: il
     * prototipo non lo prevede. Viene tenuto allineato all'azienda, così
     * resta valorizzato senza chiedere nulla all'operatore.
     */
    protected function leadAttributes(array $validated): array
    {
        return [
            'name' => $validated['company_name'],
            'company_name' => $validated['company_name'],
            'first_name' => $validated['first_name'] ?? null,
            'last_name' => $validated['last_name'] ?? null,
            'lead_status_id' => $validated['lead_status_id'],
            'lead_source_id' => $validated['lead_source_id'] ?? null,
            'lost_reason' => $validated['lost_reason'] ?? null,
            // Un lead non ha bisogno di un interruttore "attivo": a dire che
            // non è più in lavorazione ci pensano gli stati Convertito e Perso.
            'is_active' => true,
        ];
    }

    /**
     * Crea, aggiorna o rimuove il recapito del lead per un dato tipo.
     *
     * Non passa dal ContactPointController di proposito: quello, per gli
     * owner di tipo persona con recapito email, avvia in automatico una
     * ConsentRequest. Sui lead l'invio dell'informativa deve restare
     * un'azione esplicita dell'operatore.
     */
    protected function syncContactPoint(Lead $lead, string $typeCode, ?string $value): void
    {
        $type = ContactType::query()->where('code', $typeCode)->first();

        if (! $type) {
            return;
        }

        $value = trim((string) $value);

        $existing = ContactPoint::query()
            ->where('owner_type', 'lead')
            ->where('owner_id', $lead->id)
            ->where('contact_type_id', $type->id)
            ->orderBy('id')
            ->first();

        if ($value === '') {
            $existing?->delete();

            return;
        }

        if ($existing) {
            $existing->update(['value' => $value]);

            return;
        }

        ContactPoint::create([
            'owner_type' => 'lead',
            'owner_id' => $lead->id,
            'contact_type_id' => $type->id,
            'contact_usage_id' => null,
            'value' => $value,
            'label' => null,
            'is_primary' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Allinea le date di chiusura allo stato scelto. Il motivo della perdita
     * ha senso solo su uno stato perso: se il lead torna in lavorazione,
     * chiusura e motivo vengono azzerati invece di restare come residuo.
     */
    protected function applyStatusSideEffects(Lead $lead): void
    {
        $status = LeadStatus::find($lead->lead_status_id);

        if (! $status) {
            return;
        }

        if ($status->is_final) {
            $lead->closed_at = $lead->closed_at ?? now();

            if (! $status->is_lost) {
                $lead->lost_reason = null;
            }

            return;
        }

        $lead->closed_at = null;
        $lead->lost_reason = null;
    }

    /**
     * Gli stati disattivati restano visibili solo se già assegnati al lead
     * che si sta modificando, per non falsare il valore salvato.
     */
    protected function activeStatuses(?int $keepId = null)
    {
        return LeadStatus::query()
            ->where(fn ($query) => $query->where('is_active', true)->when($keepId, fn ($q) => $q->orWhere('id', $keepId)))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    protected function activeSources(?int $keepId = null)
    {
        return LeadSource::query()
            ->where(fn ($query) => $query->where('is_active', true)->when($keepId, fn ($q) => $q->orWhere('id', $keepId)))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Nomi delle organizzazioni già in anagrafica, per il suggerimento sul
     * campo Azienda. Il campo resta testo libero: il collegamento vero
     * all'organizzazione avviene in conversione.
     */
    protected function organizationNames()
    {
        return Organization::query()
            ->orderByRaw('COALESCE(name, legal_name)')
            ->get(['name', 'legal_name'])
            ->map(fn (Organization $organization) => $organization->name ?: $organization->legal_name)
            ->filter()
            ->unique()
            ->values();
    }

    protected function defaultStatusId(): ?int
    {
        return LeadStatus::query()
            ->where('is_active', true)
            ->open()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->value('id');
    }
}
