<?php include 'db.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Upload Multimedia</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="../site_nav.css">
</head>
<body>
<?php $siteNavPrefix = '../'; include dirname(__DIR__) . DIRECTORY_SEPARATOR . 'site_nav.php'; ?>
<div class="container">
    <h2>Upload File Multimedia</h2>
    <form action="upload_process.php" method="post" enctype="multipart/form-data">
        <label>Judul</label>
        <input type="text" name="title" required>

        <label>Deskripsi</label>
        <textarea name="description"></textarea>

        <label>Pilih File</label>
        <input type="file" name="file" required>

        <button type="submit">Upload</button>
        <a class="btn btn-light" href="list.php">Batal</a>
    </form>
</div>
</body>
</html>
