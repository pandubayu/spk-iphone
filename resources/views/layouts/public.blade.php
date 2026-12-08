<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Rekomendasi iPhone Bekas') | SPK iPhone Bekas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <nav class="navbar navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ route('home') }}">
                <i class="bi bi-phone me-1"></i> SPK iPhone Bekas
            </a>

            @auth
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-light btn-sm">Dashboard Admin</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm">Login Admin</a>
            @endauth
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
        @include('partials.alerts')

        @yield('content')
    </main>

    @include('partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
