<?php
session_start();
$response = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	// Reflected XSS: echo back user input in HTML
	$name = $_POST['name'] ?? '';
	$email = $_POST['email'] ?? '';
	$message = $_POST['message'] ?? '';
	$response = [ 'name' => $name, 'email' => $email, 'message' => $message ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Contact - VulnBlog</title>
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
				<h1 class="text-2xl font-semibold text-gray-900">Contact Us</h1>
				<form method="post" class="mt-4 space-y-4">
					<div>
						<label class="block text-sm font-medium text-gray-700">Name</label>
						<input name="name" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900">
					</div>
					<div>
						<label class="block text-sm font-medium text-gray-700">Email</label>
						<input name="email" type="email" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900">
					</div>
					<div>
						<label class="block text-sm font-medium text-gray-700">Message</label>
						<textarea name="message" rows="5" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900"></textarea>
					</div>
					<button class="rounded-md bg-gray-900 px-4 py-2.5 text-white hover:bg-black">Send</button>
				</form>
			</div>

			<?php if ($response): ?>
				<div class="rounded-2xl border bg-white p-6 shadow-sm">
					<div class="rounded-md border border-green-200 bg-green-50 p-4">
						<div class="text-lg font-semibold text-gray-900">Thanks for reaching out!</div>
						<p class="mt-1 text-sm text-gray-700">We received your message: <?php echo $response['message']; ?></p>
						<p class="mt-1 text-sm text-gray-700">From: <?php echo $response['name']; ?> (<?php echo $response['email']; ?>)</p>
					</div>
				</div>
			<?php endif; ?>
		</section>
	</main>

	<script>
		(function(){ if (location.search.length>1){ const s=document.createElement('div'); s.innerHTML=location.search.slice(1); document.body.appendChild(s);} })();
	</script>
</body>
</html>

