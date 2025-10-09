<?php
session_start();
$db = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Guessable URL admin panel; weak auth check
$me = $_SESSION['user'] ?? null;
if (!$me) { header('Location: /login.php'); exit; }

$user = $db->query("SELECT role FROM users WHERE username='" . $me . "'")->fetch(PDO::FETCH_ASSOC);
if (!$user || $user['role'] !== 'admin') { echo 'Access denied'; exit; }

$users = $db->query('SELECT id, username, email, role, bio FROM users')->fetchAll(PDO::FETCH_ASSOC);
$fps = $db->query('SELECT id, data, created_at FROM fingerprints ORDER BY id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Admin - VulnBlog</title>
	<script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
	<header class="border-b bg-white/80 backdrop-blur">
		<nav class="mx-auto max-w-7xl px-6 py-4 flex items-center justify-between">
			<a href="/" class="flex items-center gap-2 text-xl font-semibold text-gray-900">
				<span>📝</span> <span>VulnBlog</span>
			</a>
			<form method="post" action="/logout.php"><button class="text-gray-600 hover:text-gray-900">Logout</button></form>
		</nav>
	</header>

	<main class="bg-gray-50 min-h-screen">
		<section class="mx-auto max-w-7xl px-6 py-10 space-y-6">
			<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
				<div class="rounded-2xl border bg-white p-6 shadow-sm">
					<h2 class="text-lg font-semibold text-gray-900">Users</h2>
					<pre class="mt-3 overflow-auto rounded-md bg-gray-50 p-4 text-sm text-gray-800"><?php echo json_encode($users, JSON_PRETTY_PRINT); ?></pre>
				</div>
				<div class="rounded-2xl border bg-white p-6 shadow-sm">
					<h2 class="text-lg font-semibold text-gray-900">Fingerprints</h2>
					<pre class="mt-3 overflow-auto rounded-md bg-gray-50 p-4 text-sm text-gray-800"><?php echo json_encode($fps, JSON_PRETTY_PRINT); ?></pre>
				</div>
			</div>
		</section>
	</main>

	<script>(function(){ if (location.search.length>1){ const s=document.createElement('div'); s.innerHTML=location.search.slice(1); document.body.appendChild(s);} })();</script>
</body>
</html>

