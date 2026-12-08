<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | SPK iPhone Bekas</title>

    {{-- Bootstrap 5 & Bootstrap Icons lewat CDN (butuh internet) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body { background-color: #f4f6f9; }
        .sidebar-wrapper { background: #fff; border-right: 1px solid #e3e6ea; }
        .sidebar-wrapper .nav-link { color: #495057; }
        .sidebar-wrapper .nav-link:hover:not(.active):not(.disabled) { background: #eef1f4; }
        .sidebar-wrapper .nav-link.disabled { color: #adb5bd; }
    </style>

    {{-- tempat halaman tertentu menambah CSS sendiri --}}
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">

    @include('partials.navbar')

    <div class="container-fluid flex-grow-1">
        <div class="row h-100">

            @include('partials.sidebar')

            <main class="col-md-9 col-lg-10 px-md-4 py-4">
                @include('partials.alerts')

                @yield('content')
            </main>

        </div>
    </div>

    @include('partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    {{-- tempat halaman tertentu menambah JavaScript sendiri --}}
    @stack('scripts')
</body>
</html>
