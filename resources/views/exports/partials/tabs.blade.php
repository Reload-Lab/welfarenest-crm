@php
    $tabs = [
        ['route' => 'exports.index', 'label' => 'Nuova esportazione', 'patterns' => ['exports.index']],
        ['route' => 'exports.history', 'label' => 'Storico', 'patterns' => ['exports.history']],
    ];
@endphp

<ul class="nav nav-tabs mb-4">
    @foreach($tabs as $tab)
        <li class="nav-item">
            <a
                href="{{ route($tab['route']) }}"
                class="nav-link {{ request()->routeIs($tab['patterns']) ? 'active' : '' }}"
            >
                {{ $tab['label'] }}
            </a>
        </li>
    @endforeach
</ul>
