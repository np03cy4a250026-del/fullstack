<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

$search = trim($_GET['q'] ?? '');
$levelId = filter_var(
    $_GET['level'] ?? '',
    FILTER_VALIDATE_INT
);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'c.Title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($levelId !== false && $levelId > 0) {
    $where[] = 'c.LevelID = :level';
    $params['level'] = $levelId;
}

// $where holds only fixed SQL text; every user value is bound below.
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$fromSql = ' FROM Course c
             INNER JOIN Level l ON c.LevelID = l.LevelID';

// Count with the SAME FROM, JOIN and WHERE.
$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $perPage));

// Fix an out-of-range page before working out the offset.
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT c.CourseID, c.Title, c.Description, c.Image, c.Alt, c.Length,
               c.ThumbnailFile, l.LevelName AS Level'
     . $fromSql . $whereSql
     . ' ORDER BY c.CourseID'
     . ' LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$featuredCourses = $stmt->fetchAll();

// The levels for the filter dropdown
$levels = $pdo->query(
    'SELECT LevelID, LevelName FROM Level ORDER BY LevelID'
)->fetchAll();

$stmt = $pdo->prepare(
    'SELECT c.CourseID, c.Title, c.Description, c.Image, c.Alt, c.Length,
            c.ThumbnailFile, l.LevelName AS Level
     FROM Course c
     INNER JOIN Level l ON c.LevelID = l.LevelID
     WHERE l.LevelName = :level
     ORDER BY c.CourseID'
);
$stmt->execute(['level' => 'Beginner']);
$beginnerCourses = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT SUM(Length) FROM Course');
$stmt->execute();
$totalWeeks = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT Title, Length FROM Course ORDER BY CourseID');
$stmt->execute();
$courseSummaries = getCourseSummaries($stmt->fetchAll());
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Semester online Study Sheet — 5CS045 &amp; Core Modules</title>
	<link rel="stylesheet" href="style.css">
</head>
<body>

	<header class="site-header">
		<div class="header-text">
			<h1>Online 3rd Semester Study platform</h1>
			<p>Personal quick-reference notes for Full Stack, Networking, and Security</p>
		</div>

		<nav class="site-nav">
			<a href="#courses">Courses</a>
			<a href="#fullstack">Full Stack</a>
			<a href="#networking">Networking</a>
			<a href="#security">Security</a>
			<a href="#media">Media</a>
			<a href="add.php">Add course</a>
		</nav>
	</header>

	<div class="page-wrapper">
		<main class="content-area">

			<section id="courses" class="study-block">
				<h2>Featured Courses</h2>
				<p>Courses and modules covered on this platform.</p>

				<form method="get" action="index.php">
					<input type="search" name="q" placeholder="Search courses"
					       value="<?= htmlspecialchars($search) ?>">

					<select name="level">
						<option value="">All levels</option>
						<?php foreach ($levels as $l): ?>
							<option value="<?= (int) $l['LevelID'] ?>"
								<?= (int) $l['LevelID'] === $levelId ? 'selected' : '' ?>>
								<?= htmlspecialchars($l['LevelName']) ?>
							</option>
						<?php endforeach; ?>
					</select>

					<button type="submit">Search</button>
					<a href="index.php">Reset</a>
				</form>

				<div class="course-grid">
					<?php if (!$featuredCourses): ?>
						<p>No records found.</p>
					<?php endif; ?>
					<?php foreach ($featuredCourses as $course): ?>
						<article class="course-card">
							<?php if (!empty($course['ThumbnailFile'])): ?>
								<img src="uploads/<?= rawurlencode($course['ThumbnailFile']) ?>" alt="<?= htmlspecialchars($course['Title']) ?>">
							<?php elseif (!empty($course['Image'])): ?>
								<img src="<?= htmlspecialchars($course['Image']) ?>" alt="<?= htmlspecialchars($course['Alt'] ?? $course['Title']) ?>">
							<?php else: ?>
								<img src="images/placeholder.png" alt="">
							<?php endif; ?>
							<h3><?= htmlspecialchars($course['Title']) ?></h3>
							<p><?= htmlspecialchars($course['Description'] ?? '') ?></p>
							<div class="course-tags">
								<span><?= htmlspecialchars($course['Level']) ?></span>
								<span><?= formatDuration($course['Length']) ?></span>
							</div>
							<a href="edit.php?id=<?= (int) $course['CourseID'] ?>">Edit</a>
							<a href="delete.php?id=<?= (int) $course['CourseID'] ?>">Delete</a>
						</article>
					<?php endforeach; ?>
				</div>

				<?php
				// Keep the search and filter values in every page link.
				for ($i = 1; $i <= $totalPages; $i++) {
					$linkParams = ['page' => $i];
					if ($search !== '') {
						$linkParams['q'] = $search;
					}
					if ($levelId !== false && $levelId > 0) {
						$linkParams['level'] = $levelId;
					}
					$url = 'index.php?' . http_build_query($linkParams);
					echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
				}
				?>
			</section>

			<section id="beginner" class="study-block">
				<h2>Beginner Courses</h2>
				<p>Courses with no prior experience needed.</p>

				<div class="course-grid">
					<?php if (!$beginnerCourses): ?>
						<p>No records found.</p>
					<?php endif; ?>
					<?php foreach ($beginnerCourses as $course): ?>
						<article class="course-card">
							<?php if (!empty($course['ThumbnailFile'])): ?>
								<img src="uploads/<?= rawurlencode($course['ThumbnailFile']) ?>" alt="<?= htmlspecialchars($course['Title']) ?>">
							<?php elseif (!empty($course['Image'])): ?>
								<img src="<?= htmlspecialchars($course['Image']) ?>" alt="<?= htmlspecialchars($course['Alt'] ?? $course['Title']) ?>">
							<?php else: ?>
								<img src="images/placeholder.png" alt="">
							<?php endif; ?>
							<h3><?= htmlspecialchars($course['Title']) ?></h3>
							<p><?= htmlspecialchars($course['Description'] ?? '') ?></p>
							<div class="course-tags">
								<span><?= htmlspecialchars($course['Level']) ?></span>
								<span><?= formatDuration($course['Length']) ?></span>
							</div>
							<a href="edit.php?id=<?= (int) $course['CourseID'] ?>">Edit</a>
							<a href="delete.php?id=<?= (int) $course['CourseID'] ?>">Delete</a>
						</article>
					<?php endforeach; ?>
				</div>
			</section>

			<section id="fullstack" class="study-block">
				<h2>Full Stack Web Development</h2>
				<p>Core reminders on how the browser, server, and database fit together, plus the layout rules from Week 1.</p>

				<figure>
					<img src="medias/fullstack.png" alt="Diagram showing browser, PHP server, and MySQL database flow">
					<figcaption>Figure 0: Client request flow through PHP backend logic and MySQL storage.</figcaption>
				</figure>


				<article class="note-item">
					<h3>Client, Server, and Database Flow</h3>
					<p>The browser sends an HTTP request, PHP runs the server logic, and MySQL stores or returns structured records.</p>
					<ul>
						<li>Frontend: HTML for structure, CSS for layout and responsiveness, JavaScript for browser behavior</li>
						<li>Backend: PHP scripts running on the server</li>
						<li>Database: MySQL tables and queries</li>
					</ul>
				</article>

				<article class="note-item">
					<h3>Semantic HTML &amp; CSS Layout Rules</h3>
					<p>Use semantic tags when a block has meaning, and keep <code>div</code> only for styling or layout grouping.</p>
					<ul>
						<li>Landmarks: <code>header</code>, <code>nav</code>, <code>main</code>, <code>aside</code>, <code>footer</code></li>
						<li>Flexbox: layout in one direction (row or column), such as the navbar</li>
						<li>CSS Grid: layout in two directions (rows and columns), such as the page layout or card grid</li>
						<li>Responsive widths: test at 375px (phone), 768px (tablet), and 1200px (desktop)</li>
					</ul>
				</article>
			</section>

			<section id="networking" class="study-block">
				<h2>Computer Networking</h2>
				<p>Reference notes for addressing, packet movement, and basic network troubleshooting.</p>

				<figure>
					<img src="medias/computer_networking.png" alt="Diagram showing client request passing through router and DNS to a server">
					<figcaption>Figure 1: Basic path of a request across local addressing, DNS resolution, and routing.</figcaption>
				</figure>

				<article class="note-item">
					<h3>Layers, Addressing &amp; Ports</h3>
					<ul>
						<li>OSI and TCP/IP models: how data moves from physical frames up to application protocols</li>
						<li>IPv4 and CIDR: network vs. host bits and subnet masks</li>
						<li>Core services: DNS (53), HTTP (80), HTTPS (443), SSH (22), ICMP for reachability checks</li>
					</ul>
				</article>
			</section>

			<section id="security" class="study-block">
				<h2>Cyber Security Architecture &amp; Operations</h2>
				<p>Key points on structuring systems safely and monitoring day-to-day operations.</p>

				<figure>
					<img src="medias/CSA.png" alt="Diagram illustrating separated network zones and monitoring logs">
					<figcaption>Figure 2: Separating network zones and reviewing logs to spot unusual activity.</figcaption>
				</figure>

				<article class="note-item">
					<h3>Architecture &amp; Operations Basics</h3>
					<ul>
						<li>Architecture: network segmentation, least privilege, and reducing exposed services</li>
						<li>Operations: reading system/network logs, tracking baseline traffic, and applying updates</li>
						<li>Web awareness: validating inputs and protecting sessions and credentials</li>
					</ul>
				</article>
			</section>

			<section id="media" class="study-block">
				<h2>Lab Video &amp; Audio Notes</h2>
				<p>Short media clips saved for quick revision.</p>

				<div class="media-list">
					<article class="note-item">
						<h3>Lab Walkthrough Clip</h3>
						<video controls>
							<source src="medias/study.mp4" type="video/mp4">
							Your browser does not support the video tag.
						</video>
						<p>Short walkthrough recording from lab practice.</p>
					</article>

					<article class="note-item">
						<h3>Quick Audio Summary</h3>
						<p>Spoken recap of key exam and lab points.</p>
						<audio controls>
							<source src="medias/music.mp3" type="audio/mpeg">
							Your browser does not support the audio tag.
						</audio>
					</article>
				</div>
			</section>

		</main>

		<aside class="sidebar-area">
			<section class="side-block">
				<h2>Course at a glance</h2>
				<ul>
					<?php foreach ($courseSummaries as $summary): ?>
						<li><?= htmlspecialchars($summary) ?></li>
					<?php endforeach; ?>
				</ul>
				<?php echo "<p>Total study time: " . $totalWeeks . " weeks</p>"; ?>
			</section>

			<section class="side-block">
				<h2>Reference Docs</h2>
				<ul>
					<li><a href="https://www.w3schools.com/" target="_blank">W3Schools HTML &amp; CSS</a></li>
					<li><a href="https://www.php.net/docs.php" target="_blank">PHP Documentation</a></li>
					<li><a href="https://developer.mozilla.org/" target="_blank">MDN Web Docs</a></li>
				</ul>
			</section>

			<section class="side-block">
				<h2>Popular youtube channels</h2>
				<ul>
					<li><a href="https://www.youtube.com/@TraversyMedia" target="_blank">Fullstack = Traversy media </a></li>
					<li><a href="https://www.youtube.com/@NetworkChuck" target="_blank">Networking = networkChuck </a></li>
					<li><a href="https://www.youtube.com/@_JohnHammond" target="_blank">cyber security architecture and operations = John Hammond </a></li>
				</ul>
			</section>
		</aside>
	</div>

	<footer class="site-footer">
		<p>5CS045 Full Stack Web Development — Week 4 Workshop</p>
		<div class="footer-links">
			<a href="#courses">Courses</a>
			<a href="#fullstack">Full Stack</a>
			<a href="#networking">Networking</a>
			<a href="#security">Security</a>
			<a href="#media">Media</a>
		</div>
	</footer>

</body>
</html>
