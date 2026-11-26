<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\WnPlusAccount;
use App\Support\AccessLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class WnPlusAuthController extends Controller
{
    public function showLogin(Request $request)
    {
        // I due parametri attraversano il form in campi nascosti: dopo il POST la
        // query string non c'e' piu', e con credenziali sbagliate si torna qui.
        return view('wn-plus.auth.login', [
            'continueUrl' => $this->sanitizedContinue($request->query('continue')),
            'redirectUrl' => $this->sanitizedRedirect($request->query('redirect')),
        ]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'continue' => ['nullable', 'string', 'max:2048'],
            'redirect' => ['nullable', 'string', 'max:2048'],
        ]);

        $account = WnPlusAccount::where('email', $validated['email'])
            ->where('status', 'active')
            ->first();

        if (! $account || ! Hash::check($validated['password'], $account->password)) {
            AccessLogger::record(AccessLog::EVENT_WN_PLUS_LOGIN_FAILED, null, [
                'email' => $validated['email'],
                'wn_plus_account_id' => $account?->id,
            ]);

            // Non si usa back(): l'URL precedente sta in sessione, cioe' proprio
            // quello di cui non ci si puo' fidare qui. Si ricostruisce la pagina di
            // login con i parametri in chiaro, cosi' un errore di battitura non fa
            // perdere la destinazione.
            return redirect()
                ->route('wn-plus.login', array_filter([
                    'continue' => $this->sanitizedContinue($validated['continue'] ?? null),
                    'redirect' => $this->sanitizedRedirect($validated['redirect'] ?? null),
                ]))
                ->withInput()
                ->withErrors([
                    'email' => 'Credenziali non valide o account non attivo.',
                ]);
        }

        session([
            'wn_plus_account_id' => $account->id,
        ]);

        $account->update([
            'last_login_at' => now(),
        ]);

        AccessLogger::record(AccessLog::EVENT_WN_PLUS_LOGIN, null, [
            'wn_plus_account_id' => $account->id,
            'email' => $account->email,
        ]);

        return redirect()->away($this->destinationAfterLogin($validated));
    }

    public function logout(Request $request)
    {
        AccessLogger::record(AccessLog::EVENT_WN_PLUS_LOGOUT, null, array_filter([
            'wn_plus_account_id' => $request->session()->get('wn_plus_account_id'),
        ]));

        $request->session()->forget('wn_plus_account_id');

        return redirect()->route('wn-plus.login');
    }

    /**
     * Dove mandare l'utente appena autenticato, in ordine di affidabilita'.
     *
     * Il parametro esplicito viene prima della sessione perche' e' l'unico che
     * sopravvive con certezza al salto da plus.welfarenest.it: il cookie di sessione
     * del CRM nasce durante una navigazione cross-site e Safari su iOS non ne
     * garantisce la continuita' fino al POST. La sessione resta come ripiego per i
     * link che non portano parametri.
     *
     * @param  array<string, mixed>  $validated
     */
    private function destinationAfterLogin(array $validated): string
    {
        $continue = $this->sanitizedContinue($validated['continue'] ?? null);

        if ($continue !== null) {
            session()->forget('wn_plus_oidc_authorize_request');

            return $continue;
        }

        $redirect = $this->sanitizedRedirect($validated['redirect'] ?? null);

        if ($redirect !== null) {
            session()->forget('wn_plus_oidc_authorize_request');

            return $redirect;
        }

        $fromSession = session()->pull('wn_plus_oidc_authorize_request');

        if (is_string($fromSession) && $fromSession !== '') {
            return $fromSession;
        }

        return route('wn-plus.portal.dashboard');
    }

    /**
     * Il parametro 'continue' puo' essere soltanto una nostra richiesta di authorize.
     *
     * Non e' una restrizione di comodo: e' cio' che tiene questo parametro fuori dal
     * rischio di open redirect. Qualunque altro indirizzo, anche interno, viene
     * scartato senza dire nulla all'utente.
     */
    private function sanitizedContinue(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $authorizeUrl = route('wn-plus.oidc.authorize');

        if ($value === $authorizeUrl || str_starts_with($value, $authorizeUrl . '?')) {
            return $value;
        }

        return null;
    }

    /**
     * Il parametro 'redirect' serve ai link che puntano dritti alla pagina di login
     * saltando il flusso OIDC. Accetta solo https e solo gli host in allowlist.
     *
     * Il confronto sull'host e' esatto. Un controllo per sottostringa su
     * "welfarenest.it" lascerebbe passare welfarenest.it.example.com, e parse_url
     * scarta da solo le forme ambigue come https://plus.welfarenest.it@example.com,
     * dove l'host vero e' l'ultimo.
     */
    private function sanitizedRedirect(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $parts = parse_url($value);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        if (strtolower($parts['scheme']) !== 'https') {
            return null;
        }

        return in_array(strtolower($parts['host']), $this->allowedRedirectHosts(), true)
            ? $value
            : null;
    }

    /**
     * Gli host nostri: quelli configurati esplicitamente piu' quelli che ricaviamo
     * dagli indirizzi del sito e dell'applicazione, gia' noti al CRM. Cosi' in un
     * ambiente nuovo non c'e' una allowlist da ricordarsi di popolare.
     *
     * @return array<int, string>
     */
    private function allowedRedirectHosts(): array
    {
        $hosts = config('services.wn_plus_site.allowed_redirect_hosts', []);

        $derived = [
            config('services.wn_plus_site.area_url'),
            config('services.wn_plus_site.after_activation_url'),
            config('app.url'),
        ];

        foreach ($derived as $url) {
            $host = is_string($url) && $url !== '' ? parse_url($url, PHP_URL_HOST) : null;

            if (is_string($host) && $host !== '') {
                $hosts[] = $host;
            }
        }

        return array_values(array_unique(array_map('strtolower', $hosts)));
    }
}
