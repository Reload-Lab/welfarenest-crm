<?php

namespace App\Http\Controllers;

use App\Models\ExportRun;
use App\Services\Export\ExportProfile;
use App\Services\Export\ExportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sezione Esportazioni.
 *
 * Tre azioni: la pagina con il conteggio, la generazione del file e lo
 * storico. Il file non viene conservato — si rigenera dai parametri salvati
 * in export_runs, che e anche il motivo per cui lo storico e rilanciabile.
 */
class ExportController extends Controller
{
    private const PER_PAGE_OPTIONS = [10, 20, 50, 100];

    public function __construct(private readonly ExportService $exports) {}

    public function index(Request $request): View
    {
        $profile = ExportProfile::exists($request->input('profile'))
            ? ExportProfile::find((string) $request->input('profile'))
            : ExportProfile::first();

        $filters = $this->filterValues($request, $profile);
        $columns = $profile->resolveColumnKeys($this->requestedColumns($request));

        $format = $profile->supportsFormat($request->input('format'))
            ? (string) $request->input('format')
            : $profile->defaultFormat();

        return view('exports.index', [
            'profiles' => ExportProfile::all(),
            'profile' => $profile,
            'filters' => $filters,
            'selectedColumns' => $columns,
            'format' => $format,
            'rowCount' => $this->exports->count($profile, $filters),
        ]);
    }

    /**
     * Lo storico ha una pagina sua, come i Registri: cresce, vuole la
     * paginazione, e la pagina principale deve restare un form e un numero.
     */
    public function history(Request $request): View
    {
        $perPage = (int) $request->input('per_page', 20);

        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 20;
        }

        return view('exports.history', [
            'runs' => ExportRun::query()
                ->with('user')
                ->orderByDesc('id')
                ->paginate($perPage)
                ->withQueryString(),
            'perPage' => $perPage,
        ]);
    }

    public function store(Request $request): StreamedResponse
    {
        $request->validate([
            'profile' => ['required', 'string'],
            'format' => ['required', 'string'],
            'columns' => ['nullable', 'array'],
            'columns.*' => ['string'],
            'filters' => ['nullable', 'array'],
        ]);

        abort_unless(ExportProfile::exists($request->input('profile')), 404);

        $profile = ExportProfile::find((string) $request->input('profile'));

        abort_unless($profile->supportsFormat($request->input('format')), 422, 'Formato non previsto per questo profilo.');

        return $this->exports->download(
            $profile,
            $this->filterValues($request, $profile),
            $this->requestedColumns($request),
            (string) $request->input('format')
        );
    }

    /**
     * Solo i filtri dichiarati dal profilo, solo se valorizzati: un filtro
     * vuoto non deve comparire nel foglio Informazioni ne nello storico.
     *
     * @return array<string, mixed>
     */
    private function filterValues(Request $request, ExportProfile $profile): array
    {
        $values = [];

        foreach (array_keys($profile->filterDefinitions()) as $key) {
            $value = $request->input("filters.{$key}");

            if (is_string($value)) {
                $value = trim($value);
            }

            if ($value !== null && $value !== '') {
                $values[$key] = $value;
            }
        }

        return $values;
    }

    /**
     * @return array<int, string>|null
     */
    private function requestedColumns(Request $request): ?array
    {
        $columns = $request->input('columns');

        return is_array($columns) ? array_values(array_filter($columns, 'is_string')) : null;
    }
}
