<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

$errors = [];
$title = '';
$description = '';
$length = '';
$levelId = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $length = filter_var($_POST['length'] ?? '', FILTER_VALIDATE_INT);
    $levelId = filter_var($_POST['level_id'] ?? '', FILTER_VALIDATE_INT);

    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Title is required and must be at most 100 characters.';
    }
    if ($description === '' || mb_strlen($description) > 255) {
        $errors[] = 'Description is required and must be at most 255 characters.';
    }
    if ($length === false || $length < 1) {
        $errors[] = 'Length must be a whole number of weeks, 1 or more.';
    }
    if ($levelId === false || $levelId < 1) {
        $errors[] = 'Please choose a valid level.';
    } else {
        $check = $pdo->prepare(
            'SELECT COUNT(*) FROM Level WHERE LevelID = :id'
        );
        $check->execute(['id' => $levelId]);
        if (!$check->fetchColumn()) {
            $errors[] = 'Please choose an existing level.';
        }
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $thumbnailFile = null;
    $uploadedPath = null;
    $mime = null;
    $file = $_FILES['file'] ?? null;

    // 1. Validate only. Nothing is saved yet.
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']); // the real type
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    // 2. Move the file only when every check has passed.
    if (!$errors && $mime !== null) {
        $thumbnailFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $uploadedPath = __DIR__ . '/uploads/' . $thumbnailFile;
        if (!move_uploaded_file($file['tmp_name'], $uploadedPath)) {
            $errors[] = 'The image could not be saved.';
            $thumbnailFile = null;
            $uploadedPath = null;
        }
    }

    // 3. Save to the database.
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO Course (Title, Description, Length, LevelID, ThumbnailFile)
                 VALUES (:title, :description, :length, :level, :thumbnail)'
            );
            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'length' => $length,
                'level' => $levelId,
                'thumbnail' => $thumbnailFile, // NULL when no file was chosen
            ]);
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($uploadedPath !== null && is_file($uploadedPath)) {
                unlink($uploadedPath); // remove the unused new upload
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}

// The levels for the dropdown
$levels = $pdo->query(
    'SELECT LevelID, LevelName FROM Level ORDER BY LevelID'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Add course</title>
	<link rel="stylesheet" href="style.css">
</head>
<body>

	<header class="site-header">
		<div class="header-text">
			<h1>Online 3rd Semester Study platform</h1>
			<p>Personal quick-reference notes for Full Stack, Networking, and Security</p>
		</div>

		<nav class="site-nav">
			<a href="index.php#courses">Courses</a>
			<a href="index.php#fullstack">Full Stack</a>
			<a href="index.php#networking">Networking</a>
			<a href="index.php#security">Security</a>
			<a href="index.php#media">Media</a>
			<a href="add.php">Add course</a>
		</nav>
	</header>

	<main class="content-area">

		<h2>Add course</h2>
		<?php if ($errors): ?>
			<ul class="errors">
			<?php foreach ($errors as $error): ?>
				<li><?= htmlspecialchars($error) ?></li>
			<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<form method="post" enctype="multipart/form-data">
			<label for="title">Title</label>
			<input type="text" id="title" name="title"
			       value="<?= htmlspecialchars($title) ?>">

			<label for="description">Description</label>
			<input type="text" id="description" name="description"
			       value="<?= htmlspecialchars($description) ?>">

			<label for="length">Length (weeks)</label>
			<input type="number" id="length" name="length" min="1"
			       value="<?= htmlspecialchars((string) $length) ?>">

			<label for="level_id">Level</label>
			<select id="level_id" name="level_id">
				<option value="">-- Choose a level --</option>
				<?php foreach ($levels as $l): ?>
					<option value="<?= (int) $l['LevelID'] ?>"
						<?= (int) $l['LevelID'] === $levelId ? 'selected' : '' ?>>
						<?= htmlspecialchars($l['LevelName']) ?>
					</option>
				<?php endforeach; ?>
			</select>

			<label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
			<input type="file" id="file" name="file"
			       accept="image/jpeg,image/png,image/webp">

			<button type="submit">Add course</button>
		</form>

	</main>

	<footer class="site-footer">
		<p>5CS045 Full Stack Web Development — Week 4 Workshop</p>
		<div class="footer-links">
			<a href="index.php#courses">Courses</a>
			<a href="index.php#fullstack">Full Stack</a>
			<a href="index.php#networking">Networking</a>
			<a href="index.php#security">Security</a>
			<a href="index.php#media">Media</a>
		</div>
	</footer>

</body>
</html>
