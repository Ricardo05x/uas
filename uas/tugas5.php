<?php
session_start();

// ===========================================================================
// 1. DAFTAR TARGET OBJEK GAME (Kata kunci AI & Label Bahasa Indonesia)
// ===========================================================================
$daftar_target = [
    'cat'                => 'Kucing',
    'dog'                => 'Anjing',
    'banana'             => 'Pisang',
    'sports car'         => 'Mobil Balap / Mobil',
    'coffee mug'         => 'Cangkir Kopi',
    'laptop'             => 'Laptop / Komputer',
    'acoustic guitar'    => 'Gitar',
    'cellular telephone' => 'Handphone / HP',
    'water bottle'       => 'Botol Minum'
];

// Logika Acak Target: Jika tombol "Ganti Misi" diklik ATAU target belum ada di session
if (isset($_GET['reset']) || !isset($_SESSION['target_key'])) {
    $random_key = array_rand($daftar_target);
    $_SESSION['target_key']   = $random_key;
    $_SESSION['target_label'] = $daftar_target[$random_key];

    // Redirect sederhana untuk membersihkan query string ?reset=1
    if (isset($_GET['reset'])) {
        header("Location: tugas5.php");
        exit;
    }
}

$target_key   = $_SESSION['target_key'];   // Keyword Bahasa Inggris untuk AI
$target_label = $_SESSION['target_label']; // Label Tampilan Bahasa Indonesia

$message = "";
$status = "";

// ===========================================================================
// 2. LOGIKA VALIDASI GAME PADA BACKEND PHP
// ===========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ai_label'])) {
    $detected_label = strtolower(trim($_POST['ai_label']));
    $confidence = isset($_POST['ai_confidence']) ? $_POST['ai_confidence'] : '0';

    if (!empty($detected_label)) {
        // Pengecekan kecocokan keyword target pada hasil AI
        if (stripos($detected_label, $target_key) !== false || stripos($detected_label, explode(' ', $target_key)[0]) !== false) {
            $status = "success";
            $message = "🎉 BERHASIL! AI mendeteksi " . strtoupper($detected_label) . " dengan keyakinan " . $confidence . "%!";

            // Otomatis acak target baru untuk ronde berikutnya setelah berhasil
            $random_key = array_rand($daftar_target);
            $_SESSION['target_key']   = $random_key;
            $_SESSION['target_label'] = $daftar_target[$random_key];
        } else {
            $status = "danger";
            $message = "❌ SALAH! Gambar terdeteksi sebagai '" . strtoupper($detected_label) . "', padahal targetnya adalah " . strtoupper($target_label) . ". Coba lagi!";
        }
    } else {
        $status = "warning";
        $message = "AI tidak menemukan objek yang dikenali pada gambar.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game AI Vision Multi-Target - PHP & TF.js</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@1/css/pico.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="site_nav.css">

    <!-- Pustaka AI TensorFlow.js & MobileNet -->
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/mobilenet"></script>

    <style>
        :root {
            color-scheme: light;
            --pico-font-family: Inter, Arial, sans-serif;
            --pico-primary: #318bc9;
            --pico-primary-hover: #2478b3;
            --pico-primary-focus: rgba(49, 139, 201, .2);
            --pico-form-element-border-color: #d3e4f1;
            --pico-form-element-active-border-color: #63a9dc;
        }
        body {
            min-height: 100vh;
            margin: 0;
            padding: 42px 18px;
            background:
                radial-gradient(circle at 8% 8%, rgba(181, 223, 251, .45), transparent 28%),
                linear-gradient(135deg, #f8fbff, #eaf5ff);
            color: #263b50;
        }
        .game-shell {
            width: min(100%, 850px);
            margin: 0 auto;
            padding: 34px;
            border: 1px solid #e0edf7;
            border-radius: 24px;
            background: #fff;
            box-shadow: 0 22px 60px rgba(49, 99, 139, .13);
        }
        .page-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 28px;
            padding-bottom: 24px;
            border-bottom: 1px solid #e8f0f7;
        }
        .brand-mark {
            display: grid;
            width: 58px;
            height: 58px;
            flex: 0 0 58px;
            place-items: center;
            border-radius: 18px;
            background: #eaf5ff;
            font-size: 28px;
        }
        .eyebrow {
            margin: 0 0 5px;
            color: #3181b8;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.4px;
            text-transform: uppercase;
        }
        .page-header h1 { margin: 0; color: #20364d; font-size: clamp(23px, 4vw, 31px); }
        .subtitle { margin: 6px 0 0; color: #718398; font-size: 14px; }
        .target-box {
            margin-bottom: 22px;
            padding: 22px;
            border: 1px solid #cfe5f6;
            border-radius: 17px;
            background: linear-gradient(135deg, #eff8ff, #f8fcff);
        }
        .target-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .target-kicker {
            margin: 0;
            color: #597b97;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .8px;
            text-transform: uppercase;
        }
        .target-label {
            margin: 13px 0 8px;
            color: #2679b4;
            font-size: clamp(24px, 5vw, 34px);
            font-weight: 800;
            letter-spacing: .3px;
        }
        .target-hint { margin: 0; color: #718398; font-size: 13px; }
        .target-hint code { padding: 3px 8px; border: 1px solid #d5e8f6; border-radius: 6px; background: #fff; color: #397da9; }
        .btn-reset {
            display: inline-flex;
            width: auto;
            align-items: center;
            gap: 7px;
            margin: 0;
            padding: 9px 13px;
            border: 1px solid #c9e1f3;
            border-radius: 9px;
            background: #fff;
            color: #347eaf;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: background .2s ease, border-color .2s ease;
        }
        .btn-reset:hover { border-color: #8fc2e6; background: #f6fbff; }
        .upload-card {
            margin: 0;
            padding: 23px;
            border: 1px solid #e1edf6;
            border-radius: 17px;
            background: #fff;
        }
        .upload-card h2 { margin: 0 0 6px; color: #263b50; font-size: 18px; }
        .upload-card > p { margin: 0 0 17px; color: #718398; font-size: 13px; }
        .upload-card label { margin-bottom: 8px; color: #3a526a; font-size: 13px; font-weight: 700; }
        input[type="file"] { padding: 10px; border-radius: 10px; background: #f8fbfe; }
        input[type="file"]::file-selector-button {
            margin-right: 12px;
            padding: 8px 12px;
            border: 0;
            border-radius: 7px;
            background: #e6f3fd;
            color: #337eaf;
            font-weight: 700;
            cursor: pointer;
        }
        #preview {
            display: none;
            max-width: 100%;
            max-height: 320px;
            margin: 18px auto;
            border: 1px solid #dceaf5;
            border-radius: 13px;
            box-shadow: 0 8px 22px rgba(44, 91, 128, .12);
        }
        #loading_status { display: none; color: #377fae; font-size: 14px; font-weight: 700; }
        #submit_btn { margin: 8px 0 0; border-radius: 10px; font-weight: 700; }
        #submit_btn:disabled { opacity: .55; cursor: not-allowed; }
        .result-card { margin-top: 20px; padding: 18px 20px; border: 1px solid; border-radius: 14px; text-align: left; }
        .result-card h4 { margin: 0 0 6px; font-size: 15px; }
        .result-card p { margin: 0; font-size: 14px; line-height: 1.6; }
        .success { border-color: #bee7d0; background: #effaf4; color: #246846; }
        .danger { border-color: #f0caca; background: #fff4f4; color: #963f48; }
        .warning { border-color: #f2dfb6; background: #fff9eb; color: #87601f; }
        @media (max-width: 600px) {
            body { padding: 18px 12px; }
            .game-shell { padding: 22px 16px; border-radius: 19px; }
            .page-header { align-items: flex-start; gap: 12px; margin-bottom: 22px; padding-bottom: 18px; }
            .brand-mark { width: 46px; height: 46px; flex-basis: 46px; border-radius: 14px; font-size: 23px; }
            .subtitle { font-size: 12px; line-height: 1.5; }
            .target-box, .upload-card { padding: 18px; }
            .target-heading { align-items: flex-start; }
            .btn-reset { padding: 8px 9px; font-size: 11px; }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . DIRECTORY_SEPARATOR . 'site_nav.php'; ?>

    <main class="container game-shell">
        <header class="page-header">
            <div class="brand-mark" aria-hidden="true">🎮</div>
            <div>
                <p class="eyebrow">Praktikum Minggu ke-5</p>
                <h1>Game Vision AI</h1>
                <p class="subtitle">Tantang AI untuk mengenali objek dari foto yang kamu pilih.</p>
            </div>
        </header>

        <!-- Box Target Misi Acak -->
        <section class="target-box" aria-label="Misi saat ini">
            <div class="target-heading">
                <p class="target-kicker">Misi saat ini</p>
                <a href="tugas5.php?reset=1" class="btn-reset">🔀 Ganti misi</a>
            </div>
            <p class="target-label">
                🎯 <?php echo htmlspecialchars(strtoupper($target_label), ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <p class="target-hint">Keyword AI: <code><?php echo htmlspecialchars($target_key, ENT_QUOTES, 'UTF-8'); ?></code></p>
        </section>

        <!-- Form Upload -->
        <form id="game_form" class="upload-card" action="" method="POST">
            <h2>Uji objek dengan AI</h2>
            <p>Pilih foto yang jelas dan pastikan objek target terlihat.</p>
            <label for="image_input">Pilih foto objek</label>
            <input type="file" id="image_input" accept="image/*" onchange="processImage(event)" required>

            <img id="preview" src="#" alt="Preview">

            <p id="loading_status" role="status" aria-live="polite">⏳ AI sedang membaca gambar...</p>

            <input type="hidden" name="ai_label" id="ai_label">
            <input type="hidden" name="ai_confidence" id="ai_confidence">

            <button type="submit" id="submit_btn" disabled>Periksa hasil AI <span aria-hidden="true">→</span></button>
        </form>

        <!-- Alert Hasil -->
        <?php if (!empty($message)): ?>
            <div class="result-card <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>" role="status">
                <h4>Hasil Evaluasi:</h4>
                <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        <?php endif; ?>
    </main>

    <script>
        let model = null;

        async function loadModel() {
            model = await mobilenet.load();
            console.log("Model AI MobileNet Siap!");
        }
        loadModel();

        async function processImage(event) {
            const file = event.target.files[0];
            if (!file) return;

            const preview = document.getElementById('preview');
            const loading = document.getElementById('loading_status');
            const submitBtn = document.getElementById('submit_btn');

            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';

            if (!model) {
                alert("Model AI masih dimuat, mohon tunggu sebentar...");
                return;
            }

            loading.style.display = 'block';
            submitBtn.disabled = true;

            preview.onload = async () => {
                const predictions = await model.classify(preview);
                loading.style.display = 'none';

                if (predictions.length > 0) {
                    const topPrediction = predictions[0];
                    document.getElementById('ai_label').value = topPrediction.className;
                    document.getElementById('ai_confidence').value = Math.round(topPrediction.probability * 100);

                    submitBtn.disabled = false;
                }
            };
        }
    </script>
</body>
</html>
