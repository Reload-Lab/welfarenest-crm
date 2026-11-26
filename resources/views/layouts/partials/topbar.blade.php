@php
    $resolvedTitle = $crmPage['title'] ?? null;
    $resolvedBreadcrumbs = $crmPage['breadcrumbs'] ?? [];

    // yieldContent() restituisce gia' testo con l'escape HTML applicato (sia per il
    // contenuto della sezione sia per il valore di default). Per questo i due valori
    // qui sotto vengono stampati con {!! !!}: con {{ }} un nome come "50&Più Enasco"
    // verrebbe escapato due volte e mostrato come "50&amp;Più Enasco".
    // Il titolo risolto da CrmPage (che arriva "grezzo") va invece escapato a mano.
    $sectionTitle = trim($__env->yieldContent('topbar_title'));
    $topbarTitleHtml = $sectionTitle !== '' ? $sectionTitle : e($resolvedTitle ?: 'Dashboard');
    $topbarSubtitleHtml = trim($__env->yieldContent('topbar_subtitle'));
@endphp

<header class="crm-topbar">
    <div class="crm-topbar-left">
        <button type="button" class="crm-topbar-menu-btn d-lg-none" id="sidebarToggleMobile" aria-label="Apri menu">
            <x-icon group="navigation" name="menu" />
        </button>

        <div class="crm-topbar-heading">
            <h1 class="crm-topbar-title">{!! $topbarTitleHtml !!}</h1>

            @if(! empty($resolvedBreadcrumbs))
                <nav class="crm-breadcrumb" aria-label="Breadcrumb">
                    <ol class="crm-breadcrumb__list">
                        @foreach($resolvedBreadcrumbs as $crumb)
                            <li class="crm-breadcrumb__item">
                                @if(! empty($crumb['url']) && ! $loop->last)
                                    <a href="{{ $crumb['url'] }}" class="crm-breadcrumb__link">
                                        @if(! empty($crumb['icon']))
                                            <x-icon
                                                :group="$crumb['icon']['group']"
                                                :name="$crumb['icon']['name']"
                                                class="icon-sm"
                                            />
                                        @endif

                                        <span>{{ $crumb['label'] }}</span>
                                    </a>
                                @else
                                    <span class="crm-breadcrumb__current">
                                        @if(! empty($crumb['icon']))
                                            <x-icon
                                                :group="$crumb['icon']['group']"
                                                :name="$crumb['icon']['name']"
                                                class="icon-sm"
                                            />
                                        @endif

                                        <span>{{ $crumb['label'] }}</span>
                                    </span>
                                @endif

                                @unless($loop->last)
                                    <span class="crm-breadcrumb__separator" aria-hidden="true">›</span>
                                @endunless
                            </li>
                        @endforeach
                    </ol>
                </nav>
            @elseif($topbarSubtitleHtml !== '')
                <p class="crm-topbar-subtitle">{!! $topbarSubtitleHtml !!}</p>
            @endif
        </div>
    </div>

    <div class="crm-topbar-right">
        <div class="dropdown">
            <button
                class="crm-topbar-user dropdown-toggle"
                type="button"
                id="topbarUserMenu"
                data-bs-toggle="dropdown"
                aria-expanded="false"
            >
                <span class="crm-topbar-user-avatar">
                    <x-icon group="entities" name="person" />
                </span>

                <span class="crm-topbar-user-text">
                    {{ auth()->user()->name ?? 'Amministratore' }}
                </span>
            </button>

            <ul class="dropdown-menu dropdown-menu-end crm-topbar-dropdown shadow-sm border-0" aria-labelledby="topbarUserMenu">
                <li>
                    {{-- Era una voce "Profilo" con href="#", che non portava da
                         nessuna parte: finche' non c'e' una vera scheda profilo,
                         il posto serve al cambio password. --}}
                    <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('profile.password') }}">
                        <x-icon group="entities" name="settings" class="icon-sm" />
                        <span>Cambia password</span>
                    </a>
                </li>

                <li><hr class="dropdown-divider"></li>

                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-danger">
                            <x-icon group="actions" name="logout" class="icon-sm" />
                            <span>Logout</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>