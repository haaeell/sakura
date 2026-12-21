@php
    $pages = [
        401 => ['Akses memerlukan autentikasi', 'Silakan masuk untuk melanjutkan ke halaman ini.'],
        403 => ['Akses tidak diizinkan', 'Akun Anda belum memiliki izin untuk membuka halaman ini.'],
        404 => ['Halaman tidak ditemukan', 'Alamat yang Anda tuju mungkin salah atau halamannya sudah dipindahkan.'],
        419 => ['Sesi telah berakhir', 'Muat ulang halaman, lalu coba kirim kembali permintaan Anda.'],
        429 => ['Terlalu banyak permintaan', 'Tunggu sebentar sebelum mencoba lagi.'],
        500 => ['Terjadi kesalahan sistem', 'Kami tidak dapat memproses permintaan Anda saat ini. Silakan coba lagi nanti.'],
        503 => ['Layanan sementara tidak tersedia', 'Sistem sedang dalam pemeliharaan. Silakan kembali beberapa saat lagi.'],
    ];
    [$heading, $description] = $pages[$status] ?? ($status < 500
        ? ['Permintaan tidak dapat diproses', 'Periksa kembali permintaan Anda, lalu coba lagi.']
        : ['Layanan sedang mengalami gangguan', 'Silakan coba lagi beberapa saat lagi.']);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $status }} · {{ $heading }} · Klinik Sakura</title>
    <link rel="icon" href="/sakura.svg">
    <script>try { document.documentElement.classList.toggle('dark', localStorage.theme === 'dark'); } catch (e) {}</script>
    <link rel="stylesheet" href="/errors.css">
</head>
<body>
    <main class="error-shell">
        <a class="brand" href="/" aria-label="Klinik Sakura, beranda">
            <img src="/sakura.svg" alt="" width="36" height="36">
            <span>Sakura <small>Klinik &amp; Laboratorium</small></span>
        </a>

        <section class="error-card" aria-labelledby="error-title">
            <div class="error-art" aria-hidden="true">
                <span class="error-orbit orbit-one"></span>
                <span class="error-orbit orbit-two"></span>
                <span class="error-code">{{ $status }}</span>
            </div>
            <p class="eyebrow">KODE ERROR {{ $status }}</p>
            <h1 id="error-title">{{ $heading }}</h1>
            <p class="description">{{ $description }}</p>
            <div class="actions">
                <a class="primary-action" href="/">Kembali ke beranda <span aria-hidden="true">→</span></a>
                @if($status === 419)
                    <button type="button" class="secondary-action" onclick="location.reload()">Muat ulang</button>
                @elseif($status >= 500 || $status === 429)
                    <button type="button" class="secondary-action" onclick="location.reload()">Coba lagi</button>
                @else
                    <a class="secondary-action" href="/login">Halaman masuk</a>
                @endif
            </div>
        </section>

        <p class="error-footer">Klinik Sakura Indramayu</p>
    </main>
</body>
</html>
