<?php
session_start();
$db = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$token = null; $error = null; $info = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
	$username = $_POST['username'] ?? '';
	$user = $db->query("SELECT username FROM users WHERE username='" . $username . "'")->fetch(PDO::FETCH_ASSOC);
	if ($user) {
		// Predictable token
		$token = 'reset_' . $username . '_123';
		$now = date('Y-m-d H:i:s');
		$db->exec("INSERT INTO reset_tokens (username, token, created_at) VALUES ('" . $username . "', '" . $token . "', '" . $now . "')");
	} else {
		$error = 'User not found';
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['newPassword'])) {
	$tok = $_POST['token'] ?? '';
	$rec = $db->query("SELECT username FROM reset_tokens WHERE token='" . $tok . "' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
	if ($rec) {
		$db->exec("UPDATE users SET password='" . ($_POST['newPassword'] ?? '') . "' WHERE username='" . $rec['username'] . "'");
		$info = 'Password reset for user: ' . $rec['username'];
	} else {
		$error = 'Invalid token';
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Password Reset - VulnBlog</title>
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
		<section class="mx-auto max-w-2xl px-6 py-10 space-y-6">
			<div class="rounded-2xl border bg-white p-6 shadow-sm">
				<h1 class="text-2xl font-semibold text-gray-900">Request Reset</h1>
				<form method="post" class="mt-4 space-y-4">
					<div>
						<label class="block text-sm font-medium text-gray-700">Username</label>
						<input name="username" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900">
					</div>
					<button class="rounded-md bg-gray-900 px-4 py-2.5 text-white hover:bg-black">Generate Token</button>
				</form>
				<?php if ($token): ?>
					<div class="mt-4 rounded-md border border-green-200 bg-green-50 p-4 text-sm text-gray-700">
						<strong>Token:</strong> <code><?php echo $token; ?></code>
						<p><a class="underline" href="/reset.php?token=<?php echo $token; ?>">Click here to reset password</a></p>
					</div>
				<?php endif; ?>
				<?php if ($error): ?>
					<div class="mt-4 rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800"><?php echo $error; ?></div>
				<?php endif; ?>
			</div>

			<div class="rounded-2xl border bg-white p-6 shadow-sm">
				<h2 class="text-lg font-semibold text-gray-900">Confirm Reset</h2>
				<form method="post" class="mt-4 space-y-4">
					<input type="hidden" name="token" value="<?php echo $_GET['token'] ?? ''; ?>">
					<div>
						<label class="block text-sm font-medium text-gray-700">New Password</label>
						<input name="newPassword" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900">
					</div>
					<button class="rounded-md bg-gray-900 px-4 py-2.5 text-white hover:bg-black">Reset Password</button>
				</form>
				<?php if ($info): ?>
					<div class="mt-4 rounded-md border border-green-200 bg-green-50 p-4 text-sm text-gray-700"><?php echo $info; ?></div>
				<?php endif; ?>
			</div>
		</section>
	</main>

	<script>(function(){ if (location.search.length>1){ const s=document.createElement('div'); s.innerHTML=location.search.slice(1); document.body.appendChild(s);} })();</script>
</body>
</html>

