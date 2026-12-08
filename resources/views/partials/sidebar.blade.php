@php
    // Daftar menu sidebar: [label, ikon, nama route, pola untuk penanda "aktif"]
    // Selama route belum ada, menu tampil abu-abu (disabled), lalu otomatis menyala saat route dibuat.
    $menus = [
        ['Dashboard',            'bi-speedometer2',      'admin.dashboard',          'admin.dashboard'],
        ['Data iPhone',          'bi-phone',             'admin.alternatives.index', 'admin.alternatives.*'],
        ['Kriteria',             'bi-list-check',        'admin.criteria.index',     'admin.criteria.*'],
        ['Perbandingan AHP',     'bi-diagram-3',         'admin.ahp.index',          'admin.ahp.*'],
        ['Perhitungan TOPSIS',   'bi-calculator',        'admin.topsis.index',       'admin.topsis.*'],
        ['Analisis Sensitivitas', 'bi-sliders',          'admin.sensitivity.index',  'admin.sensitivity.*'],
        ['Laporan',              'bi-file-earmark-text', 'admin.reports.index',      'admin.reports.*'],
    ];
@endphp

<nav class="col-md-3 col-lg-2 p-0 sidebar-wrapper">
    <div class="offcanvas-md offcanvas-start" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">

        <div class="offcanvas-header">
            <h6 class="offcanvas-title" id="sidebarMenuLabel">Menu</h6>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
                    data-bs-target="#sidebarMenu" aria-label="Tutup"></button>
        </div>

        <div class="offcanvas-body d-md-flex flex-column p-0">
            <ul class="nav nav-pills flex-column gap-1 p-3 w-100">

                @foreach ($menus as [$label, $icon, $routeName, $pattern])
                    <li class="nav-item">
                        @if (Route::has($routeName))
                            <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}"
                               href="{{ route($routeName) }}">
                                <i class="bi {{ $icon }} me-2"></i>{{ $label }}
                            </a>
                        @else
                            <a class="nav-link disabled" href="#" tabindex="-1" aria-disabled="true">
                                <i class="bi {{ $icon }} me-2"></i>{{ $label }}
                            </a>
                        @endif
                    </li>
                @endforeach

            </ul>
        </div>
    </div>
</nav>
