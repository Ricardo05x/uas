<?php
include 'db.php';
$id = $_GET['id'];
$result = $conn->query("SELECT * FROM multimedia WHERE id=$id");
$data = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit File Multimedia</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="../site_nav.css">
</head>
<body>
<?php $siteNavPrefix = '../'; include dirname(__DIR__) . DIRECTORY_SEPARATOR . 'site_nav.php'; ?>
<div class="container">
    <h2>Edit File Multimedia</h2>
    <form action="edit_process.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo $data['id']; ?>">

        <label>Judul</label>
        <input type="text" name="title" value="<?php echo $data['title']; ?>" required>

        <label>Deskripsi</label>
        <textarea name="description"><?php echo $data['description']; ?></textarea>

        <label>File Lama</label>
        <a href="<?php echo $data['file_path']; ?>" target="_blank"><?php echo $data['file_path']; ?></a>

        <label>Ganti File (Opsional)</label>
        <input type="file" name="file">

        <button type="submit">Update</button>
        <a class="btn btn-light" href="list.php">Batal</a>
    </form>
</div>
</body>
</html>
    