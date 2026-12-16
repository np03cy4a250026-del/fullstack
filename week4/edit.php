<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT CourseID, Title, Description, Length, LevelID
     FROM Course WHERE CourseID = :id'
);
$stmt->execute(['id' => $id]);
$course = $stmt->fetch();
if (!$course) {
    exit('Record not found.');
}

$errors = [];
$title = $course['Title'];
$description = $course['Description'];
$length = (int) $course['Length'];
$levelId = (int) $course['LevelID'];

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

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE Course SET Title = :title, Description = :description,
                    Length = :length, LevelID = :level
             WHERE CourseID = :id'
        );
        $stmt->execute([
            'title' => $title,
            'description' => $description,
            'length' => $length,
            'level' => $levelId,
            'id' => $id,
        ]);
        header('Location: index.php');
        exit;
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
	<title>Edit course</title>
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

		<h2>Edit course</h2>
		<?php if ($errors): ?>
			<ul class="errors">
			<?php foreach ($errors as $error): ?>
				<li><?= htmlspecialchars($error) ?></li>
			<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<form method="post">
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

			<button type="submit">Save changes</button>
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
