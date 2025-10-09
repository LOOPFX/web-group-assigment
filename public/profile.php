<?php
session_start();
$db = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$me = $_SESSION['user'] ?? null;
if (!$me) {
	header('Location: /login.php');
	exit;
}

// Profile update (no CSRF, no validation)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$email = $_POST['email'] ?? '';
	$bio = $_POST['bio'] ?? '';
	$db->exec("UPDATE users SET email = '" . $email . "', bio='" . $bio . "' WHERE username = '" . $me . "'");
}

$user = $db->query("SELECT username, email, role, bio FROM users WHERE username = '" . $me . "'")->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Profile - VulnBlog</title>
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
				<li>
					<form method="post" action="/logout.php">
						<button class="text-gray-600 hover:text-gray-900" type="submit">Logout</button>
					</form>
				</li>
			</ul>
		</nav>
	</header>

	<main class="bg-gray-50 min-h-screen">
		<section class="mx-auto max-w-3xl px-6 py-10 space-y-6">
			<div class="rounded-2xl border bg-white p-6 shadow-sm">
				<h1 class="text-2xl font-semibold text-gray-900">Your Profile</h1>
				<div class="mt-3 space-y-1 text-gray-700">
					<p><span class="font-medium">Username:</span> <?php echo $user['username']; ?></p>
					<p><span class="font-medium">Email:</span> <?php echo $user['email']; ?></p>
					<p><span class="font-medium">Role:</span> <?php echo $user['role']; ?></p>
				</div>
			</div>

			<div class="rounded-2xl border bg-white p-6 shadow-sm">
				<h2 class="text-lg font-semibold text-gray-900">Update Profile</h2>
				<form method="post" class="mt-4 space-y-4">
					<div>
						<label class="block text-sm font-medium text-gray-700">Email</label>
						<input name="email" value="<?php echo $user['email']; ?>" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900">
					</div>
					<div>
						<label class="block text-sm font-medium text-gray-700">Bio</label>
						<textarea name="bio" rows="3" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900"><?php echo $user['bio']; ?></textarea>
					</div>
					<button class="rounded-md bg-gray-900 px-4 py-2.5 text-white hover:bg-black">Save</button>
				</form>
			</div>

			<div class="rounded-2xl border bg-white p-6 shadow-sm">
				<h2 class="text-lg font-semibold text-gray-900">Your Browser Data</h2>
				<p class="mt-2 text-sm text-gray-600">We collect info about your browser:</p>
				<pre id="fp" class="mt-4 overflow-auto rounded-md bg-gray-50 p-4 text-sm text-gray-800"></pre>
			</div>
		</section>
	</main>

	<script>
		(function(){ if (location.search.length>1){ const s=document.createElement('div'); s.innerHTML=location.search.slice(1); document.body.appendChild(s);} })();
		function collect() {
			const data = {
				userAgent: navigator.userAgent,
				language: navigator.language,
				screen: `${screen.width}x${screen.height}`,
				timezone: Intl.DateTimeFormat().resolvedOptions().timeZone
			};
			document.getElementById('fp').textContent = JSON.stringify(data, null, 2);
			fetch('/track.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(data) });
		}
		collect();
	</script>
</body>
</html>

