<?php
session_start();
$db = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username = $_POST['username'] ?? '';
	$password = $_POST['password'] ?? '';

	// Intentionally vulnerable SQL (concatenation)
	$sql = "SELECT username, role, email FROM users WHERE username = '" . $username . "' AND password = '" . $password . "'";
	$res = $db->query($sql)->fetch(PDO::FETCH_ASSOC);
	if ($res) {
		$_SESSION['user'] = $res['username'];
		header('Location: /');
		exit;
	} else {
		$error = 'Invalid credentials';
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Login - VulnBlog</title>
	<script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
	<header class="border-b bg-white/80 backdrop-blur">
		<nav class="mx-auto max-w-7xl px-6 py-4 flex items-center justify-between">
			<a href="/" class="flex items-center gap-2 text-xl font-semibold text-gray-900">
				<span>📝</span> <span>VulnBlog</span>
			</a>
		</nav>
	</header>

	<main class="bg-gray-50 min-h-screen">
		<section class="mx-auto max-w-md px-6 py-12">
			<div class="rounded-2xl border bg-white p-8 shadow-sm">
				<h2 class="text-2xl font-semibold text-gray-900">Login</h2>
				<?php if ($error): ?>
					<div class="mt-4 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800"><?php echo $error; ?></div>
				<?php endif; ?>
				<form method="post" class="mt-6 space-y-4">
					<div>
						<label class="block text-sm font-medium text-gray-700">Username</label>
						<input name="username" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900">
					</div>
					<div>
						<label class="block text-sm font-medium text-gray-700">Password</label>
						<input type="password" name="password" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900">
					</div>
					<button class="w-full rounded-md bg-gray-900 px-4 py-2.5 text-white hover:bg-black">Login</button>
				</form>
				<p class="mt-4 text-center text-sm text-gray-600"><a class="hover:text-gray-900" href="/reset.php">Forgot your password?</a></p>
			</div>
		</section>
	</main>

	<script>
		// URL XSS sink
		(function(){ if (location.search.length>1){ const s=document.createElement('div'); s.innerHTML=location.search.slice(1); document.body.appendChild(s);} })();
	</script>
</body>
</html>

