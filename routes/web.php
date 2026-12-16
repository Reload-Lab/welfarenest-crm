<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\ConsentRegisterController;
use App\Http\Controllers\ConsentRequestController;
use App\Http\Controllers\ContactPointController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadConversionController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\PersonOrganizationRelationController;
use App\Http\Controllers\TaxonomyController;
use App\Http\Controllers\WnPlusAccountController;
use App\Http\Controllers\WnPlusAuthController;
use App\Http\Controllers\WnPlusInvitationController;
use App\Http\Controllers\WnPlusOidcController;
use App\Http\Controllers\WnPlusPortalController;
use App\Http\Controllers\WnPlusPortalUserController;
use App\Models\Person;
use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::middleware('auth')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/clients', [OrganizationController::class, 'clients'])->name('clients.index');
    Route::get('/clients/{organization}', [OrganizationController::class, 'show'])->name('clients.show');

    Route::get('/suppliers', [OrganizationController::class, 'suppliers'])->name('suppliers.index');
    Route::get('/suppliers/{organization}', [OrganizationController::class, 'show'])->name('suppliers.show');

    Route::get('/institutions', [OrganizationController::class, 'institutions'])->name('institutions.index');
    Route::get('/institutions/{organization}', [OrganizationController::class, 'show'])->name('institutions.show');

    Route::get('organizations/search', [OrganizationController::class, 'search'])->name('organizations.search');
    Route::resource('organizations', OrganizationController::class);
    Route::get('people/search', [PersonController::class, 'search'])->name('people.search');
    // Route::resource('people', PersonController::class)->except(['destroy']);
    Route::resource('people', PersonController::class);

    Route::resource('leads', LeadController::class);

    Route::get('leads/{lead}/convert', [LeadConversionController::class, 'create'])->name('leads.convert.create');
    Route::post('leads/{lead}/convert', [LeadConversionController::class, 'store'])->name('leads.convert.store');

    Route::post('people/{person}/relations', [PersonOrganizationRelationController::class, 'store'])->name('people.relations.store');
    Route::post('organizations/{organization}/relations', [PersonOrganizationRelationController::class, 'storeFromOrganization'])->name('organizations.relations.store');
    Route::put('people/{person}/relations/{relation}', [PersonOrganizationRelationController::class, 'update'])->name('people.relations.update');
    Route::put('organizations/{organization}/relations/{relation}', [PersonOrganizationRelationController::class, 'updateFromOrganization'])->name('organizations.relations.update');

    Route::delete(
        'organizations/{organization}/relations/{relation}',
        [PersonOrganizationRelationController::class, 'destroyFromOrganization']
    )->name('organizations.relations.destroy');

    Route::delete(
        'people/{person}/relations/{relation}',
        [PersonOrganizationRelationController::class, 'destroy']
    )->name('people.relations.destroy');

    Route::post('organizations/{organization}/contact-points', [ContactPointController::class, 'storeForOrganization'])->name('organizations.contact-points.store');
    Route::post('people/{person}/contact-points', [ContactPointController::class, 'storeForPerson'])->name('people.contact-points.store');
    Route::delete('contact-points/{contactPoint}', [ContactPointController::class, 'destroy'])->name('contact-points.destroy');

    Route::put('contact-points/{contactPoint}', [ContactPointController::class, 'update'])->name('contact-points.update');

    Route::post(
        'people/{person}/relations/{relation}/contact-points',
        [ContactPointController::class, 'storeForRelation']
    )->name('people.relations.contact-points.store');

    Route::post(
        'organizations/{organization}/relations/{relation}/contact-points',
        [ContactPointController::class, 'storeForRelationFromOrganization']
    )->name('organizations.relations.contact-points.store');

    Route::post(
        'contact-points/{contactPoint}/consent-requests',
        [ConsentRequestController::class, 'store']
    )->name('contact-points.consent-requests.store');

    Route::post(
        'people/{person}/consent-requests',
        [ConsentRequestController::class, 'storeForPerson']
    )->name('people.consent-requests.store');

    // Registro dei consensi: sola lettura, limitato a owner_type = 'person'.
    Route::get('/consents', [ConsentRegisterController::class, 'index'])
        ->name('consents.index');

    Route::get('/consents/requests', [ConsentRegisterController::class, 'requests'])
        ->name('consents.requests');

    Route::post('/organizations/{organization}/addresses', [AddressController::class, 'storeForOrganization'])
        ->name('organizations.addresses.store');

    Route::put('/organizations/{organization}/addresses/{address}', [AddressController::class, 'updateForOrganization'])
        ->name('organizations.addresses.update');

    Route::delete('/organizations/{organization}/addresses/{address}', [AddressController::class, 'destroyForOrganization'])
        ->name('organizations.addresses.destroy');

    Route::post('/organizations/{organization}/notes', [NoteController::class, 'store'])
        ->name('organizations.notes.store');

    Route::patch('/notes/{note}/archive', [NoteController::class, 'archive'])
        ->name('notes.archive');

    Route::patch('/notes/{note}/restore', [NoteController::class, 'restore'])
        ->name('notes.restore');

    Route::patch('/notes/{note}/toggle-pinned', [NoteController::class, 'togglePinned'])
        ->name('notes.toggle-pinned');

    Route::delete('/notes/{note}', [NoteController::class, 'destroy'])
        ->name('notes.destroy');

    Route::resource('wn-plus/accounts', WnPlusAccountController::class)
        ->names('wn-plus.accounts');

    Route::get('/wn-plus/accounts/{account}/users/create', [WnPlusAccountController::class, 'createUser'])
        ->name('wn-plus.accounts.users.create');

    Route::post('/wn-plus/accounts/{account}/users', [WnPlusAccountController::class, 'storeUser'])
        ->name('wn-plus.accounts.users.store');

    Route::post('/wn-plus/accounts/{account}/invite', [WnPlusAccountController::class, 'sendInvitation'])
        ->name('wn-plus.accounts.invite');

    Route::post('/wn-plus/accounts/{account}/suspend', [WnPlusAccountController::class, 'suspend'])
        ->name('wn-plus.accounts.suspend');

    Route::post('/wn-plus/accounts/{account}/reactivate', [WnPlusAccountController::class, 'reactivate'])
        ->name('wn-plus.accounts.reactivate');

    Route::post('/wn-plus/accounts/{account}/disable', [WnPlusAccountController::class, 'disable'])
        ->name('wn-plus.accounts.disable');

    Route::prefix('anagrafiche')->name('taxonomies.')->group(function () {
        Route::get('/', [TaxonomyController::class, 'home'])->name('home');
        Route::get('/{type}', [TaxonomyController::class, 'index'])->name('index');
        Route::post('/{type}', [TaxonomyController::class, 'store'])->name('store');
        Route::put('/{type}/{id}', [TaxonomyController::class, 'update'])->name('update');
        Route::patch('/{type}/{id}/toggle-active', [TaxonomyController::class, 'toggleActive'])->name('toggle-active');
        Route::delete('/{type}/{id}', [TaxonomyController::class, 'destroy'])->name('destroy');
    });

    /*
     | Registri (audit / attivita / accessi). Sola lettura.
     | Il Gate 'view-logs' oggi lascia passare ogni utente autenticato: e il
     | punto unico in cui innestare i ruoli quando saranno pronti.
     */
    Route::prefix('registri')->name('logs.')->middleware('can:view-logs')->group(function () {
        Route::get('/', [LogController::class, 'audit'])->name('audit');
        Route::get('/modifiche/{auditLog}', [LogController::class, 'show'])->name('audit.show');
        Route::get('/attivita', [LogController::class, 'activity'])->name('activity');
        Route::get('/accessi', [LogController::class, 'access'])->name('access');
    });

    /*
     | Esportazioni di organizzazioni e persone.
     | Il Gate 'export-data' oggi lascia passare ogni utente autenticato, come
     | 'view-logs': e il punto unico in cui innestare i ruoli quando saranno
     | pronti. Qui il delta non e la lettura — chi entra vede gia tutto
     | dall'interfaccia — ma la portabilita: i dati escono dal CRM.
     */
    Route::prefix('esportazioni')->name('exports.')->middleware('can:export-data')->group(function () {
        Route::get('/', [ExportController::class, 'index'])->name('index');
        Route::get('/storico', [ExportController::class, 'history'])->name('history');
        Route::post('/', [ExportController::class, 'store'])->name('store');
    });

    /*
     | Cambio password dell'utente collegato. Il salvataggio lo fa Fortify
     | (PUT /user/password, rotta 'user-password.update', feature
     | updatePasswords): qui serve solo la pagina che ospita il form.
     */
    Route::view('/profilo/password', 'profile.password')->name('profile.password');

});

Route::get('/wn-plus/invitations/{token}', [WnPlusInvitationController::class, 'accept'])
    ->name('wn-plus.invitations.accept');

Route::get('/wn-plus/invitations/{token}/informativa', [WnPlusInvitationController::class, 'informativa'])
    ->name('wn-plus.invitations.informativa');

Route::post('/wn-plus/invitations/{token}', [WnPlusInvitationController::class, 'complete'])
    ->name('wn-plus.invitations.complete');

Route::get('/wn-plus/login', [WnPlusAuthController::class, 'showLogin'])
    ->name('wn-plus.login');

Route::post('/wn-plus/login', [WnPlusAuthController::class, 'login'])
    ->name('wn-plus.login.post');

Route::post('/wn-plus/logout', [WnPlusAuthController::class, 'logout'])
    ->name('wn-plus.logout');

Route::get('/.well-known/openid-configuration', [WnPlusOidcController::class, 'configuration'])
    ->name('wn-plus.oidc.configuration');

Route::get('/wn-plus/oidc/authorize', [WnPlusOidcController::class, 'authorize'])
    ->name('wn-plus.oidc.authorize');

Route::post('/wn-plus/oidc/token', [WnPlusOidcController::class, 'token'])
    ->name('wn-plus.oidc.token');

Route::get('/wn-plus/oidc/jwks', [WnPlusOidcController::class, 'jwks'])
    ->name('wn-plus.oidc.jwks');

Route::get('/wn-plus/oidc/logout', [WnPlusOidcController::class, 'logout'])
    ->name('wn-plus.oidc.logout');

Route::get('/wn-plus/oidc/userinfo', [WnPlusOidcController::class, 'userinfo'])
    ->name('wn-plus.oidc.userinfo');

Route::get('/consent-requests/{token}', [ConsentRequestController::class, 'show'])
    ->name('consent-requests.show');

Route::post('/consent-requests/{token}', [ConsentRequestController::class, 'complete'])
    ->name('consent-requests.complete');

Route::get('/consent-requests/{token}/document/{consentVersionId}', [ConsentRequestController::class, 'document'])
    ->name('consent-requests.document');

Route::middleware('wn-plus.account')->prefix('wn-plus/portal')->name('wn-plus.portal.')->group(function () {
    Route::get('/', [WnPlusPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [WnPlusPortalController::class, 'profile'])->name('profile');
    Route::put('/profile/password', [WnPlusPortalController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profile/consents', [WnPlusPortalController::class, 'updateConsents'])->name('profile.consents');
    Route::get('/informativa', [WnPlusPortalController::class, 'informativa'])->name('informativa');

    // Gestione dei componenti della propria organizzazione. Solo per i referenti:
    // il controllo e' dentro il controller, su ogni azione.
    Route::get('/users', [WnPlusPortalUserController::class, 'index'])->name('users.index');
    Route::post('/users', [WnPlusPortalUserController::class, 'store'])->name('users.store');
    Route::post('/users/{user}/resend', [WnPlusPortalUserController::class, 'resend'])->name('users.resend');
});

// DEV
Route::middleware(['auth'])->get('/dev/icons', function () {
    $icons = config('icons');

    return view('dev.icons.index', compact('icons'));
})->name('dev.icons');
