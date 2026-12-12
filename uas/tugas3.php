<?php
// Inisialisasi variabel hasil
$result = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetUrl = trim($_POST['url'] ?? '');

    // Validasi URL sederhana
    if (!preg_match("~^(?:f|ht)tps?://~i", $targetUrl)) {
        $targetUrl = "https://" . $targetUrl;
    }

    $parsedUrl = parse_url($targetUrl);
    $domain = $parsedUrl['host'] ?? '';

    if ($domain) {
        // --- 1. DETEKSI JARINGAN (IP & Latensi) ---
        $ip = gethostbyname($domain);

        // Ukur latensi menggunakan fsockopen ke port 80/443
        $startTime = microtime(true);
        $port = ($parsedUrl['scheme'] === 'https') ? 443 : 80;
        $connection = @fsockopen($domain, $port, $errno, $errstr, 2);
        $latency = 0;

        if ($connection) {
            $latency = round((microtime(true) - $startTime) * 1000, 2); // dalam milidetik (ms)
            fclose($connection);
        } else {
            $latency = -1; // Timeout / Gagal terhubung
        }

        // --- 2. DETEKSI HARDWARE & SERVER (Header Fingerprinting) ---
        $ch = curl_init($targetUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_NOBODY, true); // Hanya ambil header agar cepat
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $headersResponse = curl_exec($ch);
        $curlInfo = curl_getinfo($ch);
        curl_close($ch);

        $serverHeader = $curlInfo['primary_ip'] ?? $ip;
        $httpCode = $curlInfo['http_code'] ?? 0;

        // Ekstrak Server Software dari Header
        preg_match('/Server: (.*)/i', $headersResponse, $matches);
        $serverSoftware = $matches[1] ?? 'Unknown / Hidden';

        // --- 3. LOGIKA "AI" / RULE-BASED ESTIMATOR HARDWARE & JARINGAN ---
        // Karena kita tidak bisa membobol hardware asli, AI sederhana menebak berdasarkan Latensi & Server Header
        $aiScore = 100;
        $predictedHardware = "Standard Cloud Instance (2 vCPU, 4GB RAM)";
        $networkQuality = "Excellent";

        if ($latency > 300 || $latency == -1) {
            $aiScore -= 40;
            $networkQuality = "Poor / High Congestion";
        } elseif ($latency > 150) {
            $aiScore -= 20;
            $networkQuality = "Moderate / Average";
        }

        // Prediksi hardware berdasarkan jenis web server / response time
        if (stripos($serverSoftware, 'cloudflare') !== false) {
            $predictedHardware = "Edge CDN Network (Distributed Proxy)";
        } elseif (stripos($serverSoftware, 'nginx') !== false && $latency < 50) {
            $predictedHardware = "High-Performance Dedicated Server (SSD, Optimized RAM)";
        } elseif ($httpCode >= 400) {
            $aiScore -= 30;
            $predictedHardware = "Server Down / Restricted Access";
        }

        $result = [
            'domain' => $domain,
            'ip' => $ip,
            'latency' => $latency,
            'http_code' => $httpCode,
            'server_software' => trim($serverSoftware),
            'ai_score' => $aiScore,
            'network_quality' => $networkQuality,
            'predicted_hardware' => $predictedHardware
        ];
    } else {
        $error = "Domain tidak valid. Silakan masukkan URL yang benar.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Web Network & Server Scanner</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="site_nav.css">
    <style>
        body { font-family: Inter, Arial, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-blue-100 px-4 py-10 text-slate-800 sm:px-6">
    <?php include __DIR__ . DIRECTORY_SEPARATOR . 'site_nav.php'; ?>
    <main class="mx-auto max-w-5xl">
        <header class="mb-8 flex items-center gap-4">
            <div class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-sky-100 text-2xl shadow-sm" aria-hidden="true">🌐</div>
            <div>
                <p class="mb-1 text-xs font-bold uppercase tracking-[0.18em] text-sky-700">Praktikum Jaringan Cerdas Multimedia</p>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-800 sm:text-3xl">AI Network &amp; Server Scanner</h1>
                <p class="mt-1 text-sm text-slate-500">Ringkasan koneksi dan informasi server dalam satu tampilan.</p>
            </div>
        </header>

        <section class="mb-6 rounded-3xl border border-sky-100 bg-white p-5 shadow-[0_18px_55px_rgba(54,111,157,0.10)] sm:p-7">
            <div class="mb-5">
                <h2 class="text-lg font-bold text-slate-800">Mulai analisis</h2>
                <p class="mt-1 text-sm text-slate-500">Masukkan alamat situs yang ingin diperiksa.</p>
            </div>
            <form method="POST" class="flex flex-col gap-3 sm:flex-row">
                <label for="url" class="sr-only">Alamat situs</label>
                <input type="text" id="url" name="url" placeholder="Contoh: example.com" required
                       class="min-w-0 flex-1 rounded-xl border border-sky-100 bg-slate-50 px-4 py-3 text-slate-800 placeholder:text-slate-400 focus:border-sky-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                <button type="submit" class="rounded-xl bg-sky-600 px-6 py-3 font-semibold text-white shadow-md shadow-sky-200 transition hover:-translate-y-0.5 hover:bg-sky-700 focus:outline-none focus:ring-4 focus:ring-sky-200">
                    Scan Situs <span aria-hidden="true">→</span>
                </button>
            </form>
        </section>

        <?php if ($error): ?>
            <div role="alert" class="mb-6 rounded-2xl border border-rose-200 bg-white p-4 text-sm font-medium text-rose-700 shadow-sm">
                <span class="mr-2" aria-hidden="true">!</span><?= $error ?>
            </div>
        <?php endif; ?>

        <?php if ($result): ?>
            <section class="overflow-hidden rounded-3xl border border-sky-100 bg-white shadow-[0_18px_55px_rgba(54,111,157,0.10)]">
                <div class="flex flex-col gap-3 border-b border-sky-100 bg-gradient-to-r from-sky-50 to-white p-5 sm:flex-row sm:items-center sm:justify-between sm:p-7">
                    <div>
                        <p class="mb-1 text-xs font-bold uppercase tracking-wider text-sky-700">Hasil analisis</p>
                        <h2 class="text-xl font-bold text-slate-800"><?= htmlspecialchars($result['domain']) ?></h2>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs font-semibold">
                        <span class="rounded-full border border-sky-100 bg-white px-3 py-2 text-slate-600">IP: <?= $result['ip'] ?></span>
                        <span class="rounded-full border border-sky-100 bg-white px-3 py-2 text-slate-600">HTTP <?= $result['http_code'] ?></span>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3 sm:p-7">
                    <article class="rounded-2xl border border-sky-100 bg-sky-50/70 p-5">
                        <p class="text-sm font-medium text-slate-500">Latensi jaringan</p>
                        <p class="mt-2 text-2xl font-extrabold text-sky-700"><?= $result['latency'] === -1 ? 'Timeout' : $result['latency'] . ' ms' ?></p>
                    </article>
                    <article class="rounded-2xl border border-sky-100 bg-white p-5">
                        <p class="text-sm font-medium text-slate-500">Kualitas jaringan</p>
                        <p class="mt-2 text-lg font-bold text-blue-700"><?= $result['network_quality'] ?></p>
                    </article>
                    <article class="rounded-2xl border border-sky-100 bg-sky-50/70 p-5">
                        <p class="text-sm font-medium text-slate-500">Skor kesehatan</p>
                        <p class="mt-2 text-2xl font-extrabold text-sky-700"><?= $result['ai_score'] ?><span class="text-base font-semibold text-slate-400"> / 100</span></p>
                    </article>
                </div>

                <div class="mx-5 mb-5 rounded-2xl border border-sky-100 bg-slate-50/70 p-5 sm:mx-7 sm:mb-7 sm:p-6">
                    <h3 class="mb-4 font-bold text-slate-800">Estimasi server &amp; hardware</h3>
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Web server signature</dt>
                            <dd class="mt-1 break-words text-sm font-medium text-slate-800"><?= htmlspecialchars($result['server_software']) ?></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Prediksi kapasitas hardware</dt>
                            <dd class="mt-1 text-sm font-medium leading-6 text-slate-800"><?= $result['predicted_hardware'] ?></dd>
                        </div>
                    </dl>
                    <p class="mt-4 border-t border-sky-100 pt-3 text-xs leading-5 text-slate-500">Estimasi hardware dihitung berdasarkan indikator jaringan dan header server yang tersedia.</p>
                </div>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>