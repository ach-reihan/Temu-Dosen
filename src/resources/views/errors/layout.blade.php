<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — @yield('title') | TemuDosen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #F8F9FA;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .td-error-card {
            max-width: 520px;
            width: 100%;
            border: 0;
            border-top: 5px solid #1B365D;
        }
        .td-error-code {
            color: #1B365D;
            font-size: 4rem;
            font-weight: 800;
            line-height: 1;
        }
        .td-btn-navy {
            background-color: #1B365D;
            border-color: #1B365D;
            color: #fff;
        }
        .td-btn-navy:hover,
        .td-btn-navy:focus {
            background-color: #132744;
            border-color: #132744;
            color: #fff;
        }
    </style>
</head>
<body class="p-3">
    <div class="card shadow-sm td-error-card">
        <div class="card-body p-4 p-md-5 text-center">
            <div class="td-error-code mb-2">@yield('code')</div>
            <h1 class="h4 fw-bold text-dark mb-3">@yield('title')</h1>
            <p class="text-muted mb-4">@yield('message')</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="/" class="btn td-btn-navy px-4">Kembali ke Beranda</a>
                <a href="javascript:history.back()" class="btn btn-outline-secondary px-4">Halaman Sebelumnya</a>
            </div>
            <hr class="my-4">
            <p class="small text-muted mb-0">TemuDosen &mdash; Prodi Teknologi Informasi, Universitas Lambung Mangkurat</p>
        </div>
    </div>
</body>
</html>
