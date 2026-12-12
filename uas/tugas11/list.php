<?php
include 'db.php';
$result = $conn->query("SELECT * FROM multimedia ORDER BY uploaded_at DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar File Multimedia</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="../site_nav.css">
</head>
<body>
<?php $siteNavPrefix = '../'; include dirname(__DIR__) . DIRECTORY_SEPARATOR . 'site_nav.php'; ?>
<div class="container">
    <h2>Daftar File Multimedia</h2>
    <a class="btn" href="upload.php">+ Upload Baru</a>

    <?php while ($row = $result->fetch_assoc()) { ?>
        <div class="item">
            <h3><?php echo $row['title']; ?></h3>
            <p><?php echo $row['description']; ?></p>
            <p class="meta">
                <span class="badge"><?php echo $row['file_type']; ?></span>
                &nbsp;Upload: <?php echo $row['uploaded_at']; ?>
            </p>

            <?php
            $ext = strtolower($row['file_type']);
            if (in_array($ext, ['jpg','jpeg','png','gif'])) {
                echo "<img src='".$row['file_path']."' width='200'>";
            } elseif (in_array($ext, ['mp4','webm'])) {
                echo "<video width='320' controls><source src='".$row['file_path']."' type='video/$ext'></video>";
            } elseif (in_array($ext, ['mp3','wav'])) {
                echo "<audio controls><source src='".$row['file_path']."' type='audio/$ext'></audio>";
            } else {
                echo "<a href='".$row['file_path']."' target='_blank'>Download File</a>";
            }
            ?>

            <div class="aksi">
                <a class="btn btn-sm btn-light" href="edit.php?id=<?php echo $row['id']; ?>">Edit</a>
                <a class="btn btn-sm" href="delete.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Yakin ingin menghapus file ini?')">Delete</a>
            </div>
        </div>
    <?php } ?>
</div>
</body>
</html>
