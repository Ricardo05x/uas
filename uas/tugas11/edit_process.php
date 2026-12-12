<?php
include 'db.php';

$id = $_POST['id'];
$title = $_POST['title'];
$description = $_POST['description'];

$result = $conn->query("SELECT * FROM multimedia WHERE id=$id");
$data = $result->fetch_assoc();
$oldFile = $data['file_path'];
$oldType = $data['file_type'];

$sql = "";
if (!empty($_FILES["file"]["name"])) {
    $targetDir = "uploads/";
    $fileName = basename($_FILES["file"]["name"]);
    $targetFilePath = $targetDir . time() . "_" . $fileName;
    $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));

    if (move_uploaded_file($_FILES["file"]["tmp_name"], $targetFilePath)) {
        if (file_exists($oldFile)) unlink($oldFile); // hapus file lama
        $sql = "UPDATE multimedia SET title='$title', description='$description', file_path='$targetFilePath', file_type='$fileType' WHERE id=$id";
    }
} else {
    $sql = "UPDATE multimedia SET title='$title', description='$description' WHERE id=$id";
}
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
    <h2>Edit File</h2>
    <div class="pesan">
    <?php
    if ($sql !== "" && $conn->query($sql) === TRUE) {
        echo "Data berhasil diupdate.";
    } else {
        echo "Error: " . $conn->error;
    }
    ?>
    </div>
    <a class="btn" href="list.php">Kembali ke Daftar</a>
</div>
</body>
</html>
