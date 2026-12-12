<?php
include 'db.php';
$id = $_GET['id'];

$result = $conn->query("SELECT * FROM multimedia WHERE id=$id");
$data = $result->fetch_assoc();
$file = $data['file_path'];

if ($file && file_exists($file)) {
    unlink($file); 
}

$sql = "DELETE FROM multimedia WHERE id=$id";
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hasil Proses</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="../site_nav.css">
</head>
<body>
<?php $siteNavPrefix = '../'; include dirname(__DIR__) . DIRECTORY_SEPARATOR . 'site_nav.php'; ?>
<div class="container">
    <h2>Hapus File</h2>
    <div class="pesan">
    <?php
    if ($conn->query($sql) === TRUE) {
        echo "File berhasil dihapus.";
    } else {
        echo "Error: " . $conn->error;
    }
    ?>
    </div>
    <a class="btn" href="list.php">Kembali ke Daftar</a>
</div>
</body>
</html>
