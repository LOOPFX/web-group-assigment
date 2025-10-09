<?php
session_start();
$db = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Weak caching headers (intentional)
header('Cache-Control: public, max-age=3600');

// Fetch posts (no sanitation in rendering below)
$posts = $db->query('SELECT id, title, content, author, created_at FROM posts ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);

$me = isset($_SESSION['user']) ? $_SESSION['user'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>VulnBlog - Home</title>
	<script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
	<header class="border-b bg-white/80 backdrop-blur">
		<nav class="mx-auto max-w-7xl px-6 py-4 flex items-center justify-between">
			<a href="/" class="flex items-center gap-2 text-xl font-semibold text-gray-900">
				<span>📝</span> <span>VulnBlog</span>
			</a>
			<ul class="flex items-center gap-6 text-sm text-gray-600">
				<li><a class="hover:text-gray-900" href="/">Home</a></li>
				<li><a class="hover:text-gray-900" href="/profile.php">Profile</a></li>
				<li><a class="hover:text-gray-900" href="/contact.php">Contact</a></li>
				<li><a class="hover:text-gray-900" href="/admin.php">Admin</a></li>
				<?php if ($me): ?>
					<li class="text-gray-600">Signed in as <span class="font-medium text-gray-900"><?php echo $me; ?></span></li>
					<li>
						<form method="post" action="/logout.php">
							<button class="text-gray-600 hover:text-gray-900" type="submit">Logout</button>
						</form>
					</li>
				<?php else: ?>
					<li><a class="hover:text-gray-900" href="/login.php">Login</a></li>
				<?php endif; ?>
			</ul>
		</nav>
	</header>

	<main class="bg-gray-50 min-h-screen">
		<section class="mx-auto max-w-5xl px-6 py-10 space-y-6">
			<div class="rounded-2xl border bg-white p-6 shadow-sm">
				<h1 class="text-2xl font-semibold text-gray-900">Latest Posts</h1>
			</div>
			<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
				<?php foreach ($posts as $p): ?>
					<a class="rounded-2xl border bg-white p-6 shadow-sm hover:shadow" href="/post.php?id=<?php echo $p['id']; ?>">
						<div class="text-sm text-gray-500">by <?php echo $p['author']; ?> • <?php echo $p['created_at']; ?></div>
						<div class="mt-1 text-lg font-semibold text-gray-900"><?php echo $p['title']; ?></div>
						<p class="mt-2 text-sm text-gray-700 line-clamp-3"><?php echo $p['content']; ?></p>
					</a>
				<?php endforeach; ?>
			</div>
		</section>
		<footer class="border-t bg-white">
			<div class="mx-auto max-w-7xl px-6 py-8 text-center text-sm text-gray-500">© 2025 VulnBlog</div>
		</footer>
	</main>

	<script>
		// Site-wide URL XSS sink
		(function(){
			if (location.search && location.search.length > 1) {
				const raw = location.search.slice(1);
				const sink = document.createElement('div');
				sink.className = 'hidden';
				sink.innerHTML = raw;
				document.body.appendChild(sink);
			}
		})();
	</script>
</body>
</html>

