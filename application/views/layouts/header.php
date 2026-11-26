<?php
$current_user = isset($current_user) ? $current_user : NULL;
$page_title = isset($page_title) ? $page_title : 'University ERP';
$active_nav = isset($active_nav) ? $active_nav : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo html_escape($page_title); ?> | University ERP</title>
	<style>
		:root{--ink:#17243a;--muted:#66758a;--line:#e4e9f0;--paper:#f5f7fb;--blue:#2456a6;--blue-dark:#183f7f;--green:#16744a;--amber:#9a5a00;--red:#a12e35;--white:#fff}
		*{box-sizing:border-box}
		body{margin:0;background:var(--paper);color:var(--ink);font:15px/1.5 "Segoe UI",Arial,sans-serif}
		a{color:var(--blue);text-decoration:none}
		a:hover{text-decoration:underline}
		.topbar{background:#10233f;color:#fff;box-shadow:0 2px 8px #13213a22}
		.nav{max-width:1220px;margin:auto;padding:0 24px;min-height:68px;display:flex;align-items:center;gap:26px}
		.brand{font-weight:750;letter-spacing:.02em;color:#fff;font-size:17px;margin-right:auto}
		.nav a{color:#d8e4f7;font-size:14px}
		.nav a.active{color:#fff;font-weight:700}
		.nav form{margin:0}
		.nav button{border:1px solid #7184a1;background:transparent;color:#fff;padding:7px 12px;border-radius:7px;cursor:pointer}
		.user-chip{color:#c6d3e6;font-size:13px}
		.container{max-width:1220px;margin:32px auto;padding:0 24px 48px}
		.page-heading{display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:22px;gap:14px}
		h1{font-size:27px;line-height:1.2;margin:0 0 5px}
		h2{font-size:18px;margin:0 0 14px}
		h3{font-size:15px;margin:0 0 8px}
		.subtitle{color:var(--muted);margin:0}
		.card{background:var(--white);border:1px solid var(--line);border-radius:12px;padding:22px;margin-bottom:18px;box-shadow:0 2px 7px #182b4410}
		.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px}
		.stat{font-size:27px;font-weight:750;color:var(--blue);margin-top:4px}
		.muted,.help{color:var(--muted);font-size:13px}
		.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(245px,1fr));gap:15px}
		label{display:block;font-size:13px;font-weight:650;margin-bottom:5px}
		input,select,textarea{width:100%;border:1px solid #cbd4e1;border-radius:7px;padding:10px 11px;background:#fff;color:var(--ink);font:inherit}
		textarea{min-height:78px;resize:vertical}
		input:focus,select:focus,textarea:focus{outline:2px solid #b7cff5;border-color:var(--blue)}
		.field{margin-bottom:13px}
		.button,button.button{display:inline-block;border:0;border-radius:7px;padding:10px 15px;background:var(--blue);color:#fff;font:inherit;font-weight:650;cursor:pointer}
		.button:hover,button.button:hover{background:var(--blue-dark);text-decoration:none}
		.button.secondary{background:#e8eef8;color:var(--blue-dark)}
		.button.danger{background:var(--red)}
		.inline-form{display:inline-flex;align-items:center;gap:7px;margin:0}
		.inline-form input{min-width:145px}
		.table-wrap{overflow-x:auto}
		table{border-collapse:collapse;width:100%;font-size:14px}
		th,td{text-align:left;padding:11px 10px;border-bottom:1px solid var(--line);vertical-align:top}
		th{font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);background:#fafbfd}
		.badge{display:inline-block;border-radius:999px;padding:3px 9px;font-size:11px;font-weight:750;letter-spacing:.03em;background:#edf1f7;color:#526174;white-space:nowrap}
		.badge.pending,.badge.open{background:#fff2d6;color:var(--amber)}
		.badge.approved,.badge.active{background:#e2f5e9;color:var(--green)}
		.badge.rejected,.badge.withdrawn,.badge.cancelled{background:#fde8e8;color:var(--red)}
		.flash{padding:12px 15px;border-radius:8px;margin:0 0 18px;border:1px solid #b7d8c5;background:#e8f6ed;color:#145d39}
		.flash.error{border-color:#f0c4c6;background:#fff0f0;color:#8e2229}
		.flash.warning{border-color:#f2d89b;background:#fff8e6;color:#805000}
		.row-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
		.row-actions form{margin:0}
		.section-title{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
		.section-title h2{margin:0}
		.notice{padding:14px 16px;border-left:4px solid #6386be;background:#edf3fc;border-radius:5px;color:#314a70}
		.footer{max-width:1220px;margin:auto;padding:16px 24px 28px;color:var(--muted);font-size:12px}
		@media(max-width:760px){.nav{padding:12px 18px;gap:12px;flex-wrap:wrap}.brand{width:100%}.container{padding:0 16px 36px;margin-top:22px}.page-heading{align-items:flex-start;flex-direction:column}.card{padding:17px}table{min-width:700px}}
	</style>
</head>
<body>
<header class="topbar">
	<nav class="nav" aria-label="Main navigation">
		<a class="brand" href="<?php echo site_url(); ?>">University ERP</a>
		<?php if ($current_user): ?>
			<?php if ($current_user->role === 'STUDENT'): ?>
				<a class="<?php echo $active_nav === 'registration' ? 'active' : ''; ?>" href="<?php echo site_url('registration'); ?>">Course registration</a>
			<?php elseif ($current_user->role === 'APPROVER'): ?>
				<a class="<?php echo $active_nav === 'approvals' ? 'active' : ''; ?>" href="<?php echo site_url('approvals'); ?>">Approvals</a>
				<a class="<?php echo $active_nav === 'reports' ? 'active' : ''; ?>" href="<?php echo site_url('reports'); ?>">Reports</a>
			<?php elseif ($current_user->role === 'ADMIN'): ?>
				<a class="<?php echo $active_nav === 'admin' ? 'active' : ''; ?>" href="<?php echo site_url('admin'); ?>">Academic setup</a>
				<a class="<?php echo $active_nav === 'reports' ? 'active' : ''; ?>" href="<?php echo site_url('reports'); ?>">Reports</a>
				<a class="<?php echo $active_nav === 'approvals' ? 'active' : ''; ?>" href="<?php echo site_url('approvals'); ?>">Approvals</a>
			<?php endif; ?>
			<span class="user-chip"><?php echo html_escape($current_user->username); ?> · <?php echo html_escape($current_user->role); ?></span>
			<?php echo form_open('auth/logout', array('class' => 'inline-form')); ?>
				<button type="submit">Sign out</button>
			<?php echo form_close(); ?>
		<?php endif; ?>
	</nav>
</header>
<main class="container">
	<?php if ( ! empty($flash_success)): ?>
		<div class="flash"><?php echo html_escape($flash_success); ?></div>
	<?php endif; ?>
	<?php if ( ! empty($flash_error)): ?>
		<div class="flash error"><?php echo html_escape($flash_error); ?></div>
	<?php endif; ?>
	<?php if ( ! empty($flash_warning)): ?>
		<div class="flash warning"><?php echo html_escape($flash_warning); ?></div>
	<?php endif; ?>
