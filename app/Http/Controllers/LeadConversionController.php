<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Lead;
use App\Models\OrganizationType;
use App\Models\Qualification;
use App\Services\LeadConversionService;
use App\Support\Matching\OrganizationMatcher;
use App\Support\Matching\PersonMatcher;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class LeadConversionController extends Controller
{
    public function __construct(
        protected OrganizationMatcher $organizationMatcher,
        protected PersonMatcher $personMatcher,
        protected LeadConversionService $conversionService,
    ) {
    }

    public function create(Lead $lead)
    {
        if ($redirect = $this->guard($lead)) {
            return $redirect;
        }

        $lead->load('contactPoints.contactType', 'status');

        return view('leads.convert', [
            'lead' => $lead,
            'organizationCandidates' => $this->organizationMatcher->candidatesFor($lead->company_name),
            'personCandidates' => $this->personMatcher->candidatesFor(
                $lead->first_name,
                $lead->last_name,
                $lead->email
            ),
            'organizationTypes' => OrganizationType::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'qualifications' => Qualification::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'departments' => Department::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request, Lead $lead)
    {
        if ($redirect = $this->guard($lead)) {
            return $redirect;
        }

        $validated = $request->validate([
            'organization_mode' => ['required', Rule::in(['existing', 'new', 'none'])],
            'organization_id' => ['nullable', 'required_if:organization_mode,existing', 'integer', 'exists:organizations,id'],
            'new_organization.name' => ['nullable', 'required_if:organization_mode,new', 'string', 'max:255'],
            'new_organization.organization_type_id' => ['nullable', 'required_if:organization_mode,new', 'integer', 'exists:organization_types,id'],
            'new_organization.vat_number' => ['nullable', 'string', 'max:255'],
            'new_organization.email' => ['nullable', 'email', 'max:255'],
            'new_organization.phone' => ['nullable', 'string', 'max:255'],

            'person_mode' => ['required', Rule::in(['existing', 'new'])],
            'person_id' => ['nullable', 'required_if:person_mode,existing', 'integer', 'exists:people,id'],
            'new_person.first_name' => ['nullable', 'string', 'max:255'],
            'new_person.last_name' => ['nullable', 'required_if:person_mode,new', 'string', 'max:255'],

            'qualification_id' => ['nullable', 'integer', 'exists:qualifications,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'job_title' => ['nullable', 'string', 'max:255'],
        ], [
            'new_person.last_name.required_if' => 'Il cognome è obbligatorio per creare una nuova persona.',
            'new_organization.name.required_if' => 'Il nome è obbligatorio per creare una nuova organizzazione.',
            'new_organization.organization_type_id.required_if' => 'La tipologia è obbligatoria per creare una nuova organizzazione.',
        ]);

        try {
            $result = $this->conversionService->convert($lead, $validated, $request->user()?->id);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages([
                'conversion' => $exception->getMessage(),
            ]);
        }

        $message = 'Lead convertito con successo.';

        if ($result['organization_created']) {
            $message .= ' L\'organizzazione è stata creata ed è da completare: trovi una nota sulla sua scheda.';
        }

        return redirect()
            ->route('people.show', $result['person'])
            ->with('success', $message);
    }

    /**
     * Un lead già convertito non si riconverte, e uno perso va prima
     * riaperto: convertire un contatto dichiarato perso è quasi sempre un
     * clic sbagliato, non una decisione.
     */
    protected function guard(Lead $lead)
    {
        if ($lead->isConverted()) {
            return redirect()
                ->route('leads.show', $lead)
                ->with('error', 'Questo lead è già stato convertito.');
        }

        if ($lead->status?->is_lost) {
            return redirect()
                ->route('leads.show', $lead)
                ->with('error', 'Questo lead è in uno stato di perdita: riportalo in lavorazione prima di convertirlo.');
        }

        return null;
    }
}
