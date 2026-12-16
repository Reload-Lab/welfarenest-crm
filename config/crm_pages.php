<?php

return [

    'dashboard' => [
        'title' => 'Dashboard',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
        ],
    ],

    'profile.password' => [
        'title' => 'Cambia password',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Cambia password',
            ],
        ],
    ],

    'organizations.index' => [
        'title' => 'Organizzazioni',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Organizzazioni',
            ],
        ],
    ],

    'organizations.create' => [
        'title' => 'Nuova organizzazione',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Organizzazioni',
                'route' => 'organizations.index',
            ],
            [
                'label' => 'Nuova',
            ],
        ],
    ],

    'organizations.show' => [
        'title' => fn (array $params) => $params['organization']->display_name,
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Organizzazioni',
                'route' => 'organizations.index',
            ],
            [
                'label' => fn (array $params) => $params['organization']->display_name,
            ],
        ],
    ],

    'organizations.edit' => [
        'title' => 'Modifica organizzazione',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Organizzazioni',
                'route' => 'organizations.index',
            ],
            [
                'label' => fn (array $params) => $params['organization']->display_name,
                'route' => fn (array $params) => route('organizations.show', $params['organization']),
            ],
            [
                'label' => 'Modifica',
            ],
        ],
    ],

    'people.index' => [
        'title' => 'Persone',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Persone',
            ],
        ],
    ],

    'people.show' => [
        'title' => 'Persone',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Persone',
                'route' => 'people.index',
            ],
            [
                'label' => fn (array $params) => $params['person']->full_name ?: 'Scheda persona',
            ],
        ],
    ],

    'people.create' => [
        'title' => 'Nuova persona',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Persone',
                'route' => 'people.index',
            ],
            [
                'label' => 'Nuova persona',
            ],
        ],
    ],

    'people.edit' => [
        'title' => 'Nuova persona',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Persone',
                'route' => 'people.index',
            ],
            [
                'label' => fn (array $params) => $params['person']->full_name ?: 'Scheda persona',
            ],
        ],
    ],

    'clients.index' => [
        'title' => 'Clienti',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Clienti',
            ],
        ],
    ],

    'clients.create' => [
        'title' => 'Nuovo cliente',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Clienti',
                'route' => 'clients.index',
            ],
            [
                'label' => 'Nuovo',
            ],
        ],
    ],

    'clients.edit' => [
        'title' => 'Modifica cliente',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Clienti',
                'route' => 'clients.index',
            ],
            [
                'label' => 'Modifica',
            ],
        ],
    ],

    'suppliers.index' => [
        'title' => 'Fornitori',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Fornitori',
            ],
        ],
    ],

    'suppliers.create' => [
        'title' => 'Nuovo fornitore',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Fornitori',
                'route' => 'suppliers.index',
            ],
            [
                'label' => 'Nuovo',
            ],
        ],
    ],

    'suppliers.edit' => [
        'title' => 'Modifica fornitore',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Fornitori',
                'route' => 'suppliers.index',
            ],
            [
                'label' => 'Modifica',
            ],
        ],
    ],

    'clients.show' => [
        'title' => fn (array $params) => $params['organization']->display_name,
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Clienti',
                'route' => 'clients.index',
            ],
            [
                'label' => fn (array $params) => $params['organization']->display_name,
            ],
        ],
    ],

    'suppliers.show' => [
        'title' => fn (array $params) => $params['organization']->display_name,
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Fornitori',
                'route' => 'suppliers.index',
            ],
            [
                'label' => fn (array $params) => $params['organization']->display_name,
            ],
        ],
    ],

    'institutions.index' => [
        'title' => 'Istituzioni',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Istituzioni',
            ],
        ],
    ],

    'institutions.show' => [
        'title' => fn (array $params) => $params['organization']->display_name,
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Istituzioni',
                'route' => 'institutions.index',
            ],
            [
                'label' => fn (array $params) => $params['organization']->display_name,
            ],
        ],
    ],

    'wn-plus.accounts.index' => [
        'title' => 'Utenti Welfare Nest Plus',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Welfare Nest Plus',
                'route' => 'wn-plus.accounts.index',
            ],
        ],
    ],
    'wn-plus.accounts.create' => [
        'title' => 'Utenti Welfare Nest Plus',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Welfare Nest Plus',
                'route' => 'wn-plus.accounts.index',
            ],
            [
                'label' => 'Nuovo utente',
            ],
        ],
    ],
    'wn-plus.accounts.edit' => [
        'title' => 'Utenti Welfare Nest Plus',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Welfare Nest Plus',
                'route' => 'wn-plus.accounts.index',
            ],
            [
                'label' => 'Modifica utente',
            ],
        ],
    ],

    'consents.index' => [
        'title' => 'Registro consensi',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Consensi',
            ],
        ],
    ],

    'consents.requests' => [
        'title' => 'Richieste di consenso',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Consensi',
                'route' => 'consents.index',
            ],
            [
                'label' => 'Richieste inviate',
            ],
        ],
    ],

    'logs.audit' => [
        'title' => 'Registro modifiche',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Registri',
            ],
        ],
    ],

    'logs.audit.show' => [
        'title' => 'Dettaglio modifica',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Registri',
                'route' => 'logs.audit',
            ],
            [
                'label' => 'Dettaglio',
            ],
        ],
    ],

    'logs.activity' => [
        'title' => 'Registro attività',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Registri',
                'route' => 'logs.audit',
            ],
            [
                'label' => 'Attività',
            ],
        ],
    ],

    'logs.access' => [
        'title' => 'Registro accessi',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Registri',
                'route' => 'logs.audit',
            ],
            [
                'label' => 'Accessi',
            ],
        ],
    ],

    'taxonomies.home' => [
        'title' => 'Anagrafiche',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Anagrafiche',
            ],
        ],
    ],

    'taxonomies.index' => [
        'title' => fn (array $params) => config('taxonomies.'.$params['type'].'.label_plural', 'Anagrafiche'),
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Anagrafiche',
                'route' => 'taxonomies.home',
            ],
            [
                'label' => fn (array $params) => config('taxonomies.'.$params['type'].'.label_plural', ''),
            ],
        ],
    ],

    'wn-plus.accounts.show' => [
        'title' => 'Welfare Nest Plus',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Welfare Nest Plus',
                'route' => 'wn-plus.accounts.index',
            ],
            [
                'label' => fn (array $params) => $params['account']->full_name,
            ],
        ],
    ],

    'leads.index' => [
        'title' => 'Lead',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Lead',
            ],
        ],
    ],

    'leads.create' => [
        'title' => 'Nuovo lead',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Lead',
                'route' => 'leads.index',
            ],
            [
                'label' => 'Nuovo lead',
            ],
        ],
    ],

    'leads.show' => [
        'title' => fn (array $params) => $params['lead']->display_name,
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Lead',
                'route' => 'leads.index',
            ],
            [
                'label' => fn (array $params) => $params['lead']->display_name,
            ],
        ],
    ],

    'leads.edit' => [
        'title' => fn (array $params) => $params['lead']->display_name,
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Lead',
                'route' => 'leads.index',
            ],
            [
                'label' => fn (array $params) => $params['lead']->display_name,
            ],
            [
                'label' => 'Modifica',
            ],
        ],
    ],

    'exports.history' => [
        'title' => 'Storico esportazioni',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Esportazioni',
                'route' => 'exports.index',
            ],
            [
                'label' => 'Storico',
            ],
        ],
    ],

    'exports.index' => [
        'title' => 'Esportazioni',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Esportazioni',
            ],
        ],
    ],

    'leads.convert.create' => [
        'title' => 'Conversione lead',
        'breadcrumbs' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => ['group' => 'navigation', 'name' => 'dashboard'],
            ],
            [
                'label' => 'Lead',
                'route' => 'leads.index',
            ],
            [
                'label' => fn (array $params) => $params['lead']->display_name,
            ],
            [
                'label' => 'Conversione',
            ],
        ],
    ],

];
