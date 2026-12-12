<?php
include 'db.php';

$title = $_POST['title'];
$description = $_POST['description'];

$targetDir = "uploads/";
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}

$fileName = basename($_FILES["file"]["name"]);
$targetFilePath = $targetDir . time() . "_" . $fileName;
$fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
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
    <h2>Upload File</h2>
    <div class="pesan">
    <?php
    if (move_uploaded_file($_FILES["file"]["tmp_name"], $targetFilePath)) {
        $sql = "INSERT INTO multimedia (title, description, file_path, file_type)
                VALUES ('$title', '$description', '$targetFilePath', '$fileType')";
        if ($conn->query($sql) === TRUE) {
            echo "File berhasil diupload.";
        } else {
            echo "Error: " . $conn->error;
        }
    } else {
        echo "Gagal mengupload file.";
    }
    ?>
    </div>
    <a class="btn" href="list.php">Lihat Daftar File</a>
</div>
</body>
</html>
