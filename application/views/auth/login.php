<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Sign in | University ERP</title>
	<style>
		*{box-sizing:border-box}body{margin:0;background:#f2f5fa;color:#17243a;font:15px/1.5 "Segoe UI",Arial,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px}
		.panel{width:min(440px,100%);background:#fff;border:1px solid #e1e7f0;border-radius:14px;padding:32px;box-shadow:0 12px 40px #17243a12}
		h1{font-size:25px;margin:0 0 5px}.muted{color:#66758a;margin:0 0 25px}.field{margin-bottom:16px}label{display:block;font-weight:650;font-size:13px;margin-bottom:5px}
		input{width:100%;padding:11px;border:1px solid #cbd4e1;border-radius:7px;font:inherit}button{width:100%;border:0;border-radius:7px;padding:11px;background:#2456a6;color:#fff;font:inherit;font-weight:700;cursor:pointer;margin-top:4px}
		.error{background:#fff0f0;color:#8e2229;border:1px solid #f0c4c6;padding:10px;border-radius:7px;margin-bottom:15px}.demo{border-top:1px solid #e4e9f0;margin-top:22px;padding-top:16px;color:#66758a;font-size:12px}
		code{color:#243a5a}
	</style>
</head>
<body>
<section class="panel">
	<h1>University ERP</h1>
	<p class="muted">Sign in to manage course registration</p>
	<?php if (validation_errors()): ?><div class="error"><?php echo validation_errors(); ?></div><?php endif; ?>
	<?php if ($error): ?><div class="error"><?php echo html_escape($error); ?></div><?php endif; ?>
	<?php echo form_open('auth/login'); ?>
		<div class="field">
			<label for="username">Username</label>
			<input id="username" name="username" value="<?php echo set_value('username'); ?>" autocomplete="username" required>
		</div>
		<div class="field">
			<label for="password">Password</label>
			<input id="password" name="password" type="password" autocomplete="current-password" required>
		</div>
		<button type="submit">Sign in</button>
	<?php echo form_close(); ?>
	<div class="demo">
		Demo accounts (after importing <code>database/schema.sql</code>):<br>
		Admin: <code>admin / Admin@123</code> · Approver: <code>hod.cse / Hod@123</code><br>
		Student: <code>student1 / Student@123</code>
	</div>
</section>
</body>
</html>
