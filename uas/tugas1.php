<?php
$message = null;
$databaseError = null;
$assets = [];
$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
$allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp3', 'wav', 'ogg'];
$maxFileSize = 5 * 1024 * 1024;

if (!is_file(__DIR__ . DIRECTORY_SEPARATOR . 'koneksi.php')) {
    $databaseError = 'File koneksi.php belum tersedia. Tambahkan koneksi database PDO agar fitur upload dapat digunakan.';
} else {
    try {
        require_once __DIR__ . DIRECTORY_SEPARATOR . 'koneksi.php';
    } catch (PDOException $exception) {
        $databaseError = 'Koneksi database gagal. Periksa pengaturan di koneksi.php.';
    }

    if ($databaseError === null && (!isset($pdo) || !($pdo instanceof PDO))) {
        $databaseError = 'Koneksi database tidak valid. Pastikan koneksi.php menyediakan variabel PDO $pdo.';
    }

    if ($databaseError === null) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $file = $_FILES['media_file'] ?? null;

            if ($title === '') {
                $message = ['type' => 'error', 'text' => 'Judul aset wajib diisi.'];
            } elseif ($file === null || !isset($file['error'], $file['name'], $file['size'], $file['tmp_name'])) {
                $message = ['type' => 'error', 'text' => 'Silakan pilih file yang akan diunggah.'];
            } elseif ($file['error'] !== UPLOAD_ERR_OK) {
                $message = ['type' => 'error', 'text' => 'Upload gagal. Silakan coba lagi.'];
            } else {
                $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                if (!in_array($extension, $allowedTypes, true)) {
                    $message = ['type' => 'error', 'text' => 'Format tidak didukung. Gunakan gambar JPG, PNG, GIF, WEBP atau audio MP3, WAV, OGG.'];
                } elseif ($file['size'] > $maxFileSize) {
                    $message = ['type' => 'error', 'text' => 'Ukuran file maksimal 5 MB.'];
                } elseif (!is_uploaded_file($file['tmp_name'])) {
                    $message = ['type' => 'error', 'text' => 'File yang dipilih tidak valid. Silakan coba lagi.'];
                } else {
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                        $message = ['type' => 'error', 'text' => 'Folder upload tidak dapat dibuat. Periksa izin folder aplikasi.'];
                    } else {
                        $newFileName = bin2hex(random_bytes(16)) . '.' . $extension;
                        $destination = $uploadDir . DIRECTORY_SEPARATOR . $newFileName;

                        if (!move_uploaded_file($file['tmp_name'], $destination)) {
                            $message = ['type' => 'error', 'text' => 'File gagal disimpan. Periksa izin folder upload.'];
                        } else {
                            try {
                                $stmt = $pdo->prepare(
                                    'INSERT INTO assets (title, file_name, file_type, file_size) VALUES (?, ?, ?, ?)'
                                );
                                $stmt->execute([$title, $newFileName, $extension, $file['size']]);
                                $message = ['type' => 'success', 'text' => 'Aset multimedia berhasil diunggah.'];
                            } catch (PDOException $exception) {
                                if (is_file($destination)) {
                                    unlink($destination);
                                }
                                $message = ['type' => 'error', 'text' => 'Data aset gagal disimpan ke database. Periksa tabel assets dan koneksi database.'];
                            }
                        }
                    }
                }
            }
        }

        try {
            $stmt = $pdo->query('SELECT * FROM assets ORDER BY id DESC');
            $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            $databaseError = 'Data aset tidak dapat dimuat. Pastikan tabel assets sudah tersedia di database.';
        }
    }
}

function escapeHtml($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manajemen Aset Multimedia</title>
    <link rel="stylesheet" href="site_nav.css">
    <style>
        :root {
            color-scheme: light;
            --blue: #4b9fe1;
            --blue-dark: #287dbf;
            --blue-pale: #eaf5ff;
            --ink: #203348;
            --muted: #6b7d90;
            --line: #dce8f2;
            --white: #fff;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 48px 20px;
            background: linear-gradient(135deg, #f7fbff, #eaf5ff);
            color: var(--ink);
            font-family: Arial, Helvetica, sans-serif;
        }
        .container {
            width: min(100%, 980px);
            margin: 0 auto;
            padding: 34px;
            background: var(--white);
            border: 1px solid #e4eef7;
            border-radius: 18px;
            box-shadow: 0 16px 45px rgba(48, 105, 150, .12);
        }
        .eyebrow {
            margin: 0 0 8px;
            color: var(--blue-dark);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
        }
        h1 { margin: 0; font-size: clamp(25px, 4vw, 34px); }
        .intro { margin: 10px 0 28px; color: var(--muted); line-height: 1.6; }
        .notice {
            margin: 18px 0;
            padding: 13px 15px;
            border-radius: 10px;
            line-height: 1.5;
        }
        .notice.success { color: #17653c; background: #eaf8f0; border: 1px solid #ccebd8; }
        .notice.error { color: #8c3540; background: #fff0f1; border: 1px solid #f3d3d6; }
        .upload-card {
            padding: 24px;
            background: #f8fbff;
            border: 1px solid var(--line);
            border-radius: 14px;
        }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 700;
        }
        input[type="text"], input[type="file"] {
            width: 100%;
            min-height: 45px;
            padding: 11px 12px;
            color: var(--ink);
            background: var(--white);
            border: 1px solid #cbdceb;
            border-radius: 8px;
            font: inherit;
        }
        input:focus { outline: 3px solid #d5ebff; border-color: var(--blue); }
        .help { margin: 8px 0 0; color: var(--muted); font-size: 12px; }
        button, .file-link {
            display: inline-block;
            border: 0;
            border-radius: 8px;
            background: var(--blue);
            color: var(--white);
            font: inherit;
            font-weight: 700;
            text-decoration: none;
            transition: background .2s ease, transform .2s ease;
        }
        button { margin-top: 20px; padding: 12px 19px; cursor: pointer; }
        button:hover, .file-link:hover { background: var(--blue-dark); transform: translateY(-1px); }
        .section-heading { margin: 32px 0 14px; font-size: 20px; }
        .table-wrap { overflow-x: auto; border: 1px solid var(--line); border-radius: 12px; }
        table { width: 100%; border-collapse: collapse; min-width: 700px; }
        th, td { padding: 13px 14px; border-bottom: 1px solid var(--line); text-align: left; }
        th { background: var(--blue-pale); color: #315d80; font-size: 13px; }
        tbody tr:last-child td { border-bottom: 0; }
        tbody tr:hover { background: #f8fbff; }
        .preview {
            display: block;
            width: 64px;
            height: 54px;
            object-fit: cover;
            border-radius: 7px;
            background: var(--blue-pale);
        }
        audio { width: 180px; max-width: 100%; }
        .file-link { padding: 8px 11px; font-size: 13px; }
        .empty { padding: 26px; color: var(--muted); text-align: center; }
        @media (max-width: 640px) {
            body { padding: 20px 12px; }
            .container { padding: 22px 16px; }
            .upload-card { padding: 18px; }
            .form-grid { grid-template-columns: 1fr; gap: 15px; }
        }
    </style>
</head>
<body>
<?php include __DIR__ . DIRECTORY_SEPARATOR . 'site_nav.php'; ?>
<main class="container">
    <p class="eyebrow">Media library</p>
    <h1>Manajemen Aset Multimedia</h1>
    <p class="intro">Unggah dan kelola aset gambar atau audio untuk game dan web Anda.</p>

    <?php if ($databaseError !== null): ?>
        <div class="notice error" role="alert"><?= escapeHtml($databaseError) ?></div>
    <?php endif; ?>

    <?php if ($message !== null): ?>
        <div class="notice <?= escapeHtml($message['type']) ?>" role="status"><?= escapeHtml($message['text']) ?></div>
    <?php endif; ?>

    <section class="upload-card" aria-label="Formulir upload aset">
        <form action="" method="post" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label for="title">Judul / nama aset</label>
                    <input type="text" name="title" id="title" required maxlength="255"
                           placeholder="Contoh: Background Musik">
                </div>
                <div class="form-group">
                    <label for="media_file">Pilih file gambar atau audio</label>
                    <input type="file" name="media_file" id="media_file" required
                           accept=".jpg,.jpeg,.png,.gif,.webp,.mp3,.wav,.ogg">
                    <p class="help">Format JPG, PNG, GIF, WEBP, MP3, WAV, OGG. Maksimal 5 MB.</p>
                </div>
            </div>
            <button type="submit" <?= $databaseError !== null ? 'disabled' : '' ?>>Unggah aset</button>
        </form>
    </section>

    <h2 class="section-heading">Daftar aset tersimpan</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Preview / media</th>
                    <th>Judul</th>
                    <th>Tipe</th>
                    <th>Ukuran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($assets)): ?>
                    <tr><td class="empty" colspan="6">Belum ada aset yang diunggah.</td></tr>
                <?php else: ?>
                    <?php foreach ($assets as $index => $asset): ?>
                        <?php
                        $extension = strtolower((string) $asset['file_type']);
                        $filePath = 'uploads/' . rawurlencode((string) $asset['file_name']);
                        ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <?php if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)): ?>
                                    <img src="<?= escapeHtml($filePath) ?>" class="preview"
                                         alt="<?= escapeHtml($asset['title']) ?>">
                                <?php elseif (in_array($extension, ['mp3', 'wav', 'ogg'], true)): ?>
                                    <audio controls preload="none">
                                        <source src="<?= escapeHtml($filePath) ?>"
                                                type="<?= $extension === 'mp3' ? 'audio/mpeg' : 'audio/' . escapeHtml($extension) ?>">
                                        Browser Anda tidak mendukung pemutar audio.
                                    </audio>
                                <?php else: ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= escapeHtml($asset['title']) ?></td>
                            <td><?= escapeHtml(strtoupper($extension)) ?></td>
                            <td><?= number_format((float) $asset['file_size'] / 1024, 2) ?> KB</td>
                            <td><a class="file-link" href="<?= escapeHtml($filePath) ?>" target="_blank" rel="noopener">Buka file</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
