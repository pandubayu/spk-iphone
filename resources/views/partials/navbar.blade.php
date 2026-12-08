<nav class="navbar navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container-fluid">

        <a class="navbar-brand fw-semibold" href="{{ route('admin.dashboard') }}">
            <i class="bi bi-phone me-1"></i> SPK iPhone Bekas
        </a>

        <div class="d-flex align-items-center gap-2">

            {{-- menu pengguna (nama admin + logout) --}}
            <div class="dropdown">
                <a class="btn btn-outline-light btn-sm dropdown-toggle" href="#" role="button"
                   data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle me-1"></i> {{ Auth::user()->name }}
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text text-muted small">{{ Auth::user()->email }}</span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right me-1"></i> Logout
                            </button>
                        </form>
                    </li>
                </ul>
            </div>

            {{-- tombol hamburger: hanya muncul di layar kecil (HP) --}}
            <button class="navbar-toggler d-md-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>

        </div>
    </div>
</nav>
