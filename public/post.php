<?php
session_start();
$db = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$id = $_GET['id'] ?? '1'; // No validation (IDOR/SQLi surface via other endpoints)
$post = $db->query("SELECT id, title, content, author, created_at FROM posts WHERE id = " . $id)->fetch(PDO::FETCH_ASSOC);
$comments = $db->query("SELECT id, author, comment, created_at FROM comments WHERE post_id = " . $id . " ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

$me = $_SESSION['user'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	// CSRF vulnerable and XSS stored
	$comment = $_POST['comment'] ?? '';
	$author = $me ?: 'guest';
	$now = date('Y-m-d H:i:s');
	$db->exec("INSERT INTO comments (post_id, author, comment, created_at) VALUES (" . $id . ", '" . $author . "', '" . $comment . "', '" . $now . "')");
	header('Location: /post.php?id=' . $id);
	exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo $post ? $post['title'] : 'Post'; ?> - VulnBlog</title>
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
		<section class="mx-auto max-w-3xl px-6 py-10 space-y-6">
			<?php if ($post): ?>
				<div class="rounded-2xl border bg-white p-6 shadow-sm">
					<div class="text-sm text-gray-500">by <?php echo $post['author']; ?> • <?php echo $post['created_at']; ?></div>
					<h1 class="mt-1 text-2xl font-semibold text-gray-900"><?php echo $post['title']; ?></h1>
					<div class="prose max-w-none mt-4"><?php echo $post['content']; ?></div>
				</div>
			<?php else: ?>
				<div class="rounded-2xl border bg-white p-6 shadow-sm">Post not found.</div>
			<?php endif; ?>

			<div class="rounded-2xl border bg-white p-6 shadow-sm">
				<h2 class="text-lg font-semibold text-gray-900">Comments</h2>
				<?php if ($me): ?>
					<form method="post" class="mt-4 space-y-4">
						<div>
							<label class="block text-sm font-medium text-gray-700">Comment as <?php echo $me; ?></label>
							<textarea name="comment" rows="4" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900"></textarea>
						</div>
						<button class="rounded-md bg-gray-900 px-4 py-2.5 text-white hover:bg-black">Post Comment</button>
					</form>
				<?php else: ?>
					<div class="mt-2 text-sm text-gray-600">Please <a class="underline" href="/login.php">login</a> to comment.</div>
				<?php endif; ?>

				<div class="mt-6 space-y-4">
					<?php foreach ($comments as $c): ?>
						<div class="rounded-lg border p-4">
							<div class="flex items-center justify-between">
								<div class="font-medium text-gray-900"><?php echo $c['author']; ?></div>
								<div class="text-xs text-gray-500"><?php echo $c['created_at']; ?></div>
							</div>
							<div class="prose prose-sm mt-2 max-w-none"><?php echo $c['comment']; ?></div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	</main>

	<script>
		(function(){ if (location.search.length>1){ const s=document.createElement('div'); s.innerHTML=location.search.slice(1); document.body.appendChild(s);} })();
	</script>
</body>
</html>

