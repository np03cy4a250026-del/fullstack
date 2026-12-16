<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT CourseID, Title, ThumbnailFile FROM Course
     WHERE CourseID = :id'
);
$stmt->execute(['id' => $id]);
$course = $stmt->fetch();
if (!$course) {
    exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare(
            'DELETE FROM Course WHERE CourseID = :id'
        );
        $del->execute(['id' => $id]);
        if (!empty($course['ThumbnailFile'])) {
            $path = __DIR__ . '/uploads/'
                . basename($course['ThumbnailFile']);
            if (is_file($path)) {
                unlink($path);
            }
        }
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted. It may still be in use.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Delete course</title>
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

		<?php if ($error): ?>
			<p class="error"><?= htmlspecialchars($error) ?></p>
		<?php endif; ?>
		<p>Are you sure you want to delete
		   <strong><?= htmlspecialchars($course['Title']) ?></strong>?</p>
		<form method="post">
			<button type="submit">Yes, delete</button>
			<a href="index.php">Cancel</a>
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
