<div class="page-heading">
	<div>
		<h1>Registration reports</h1>
		<p class="subtitle">Filter registration records by session, programme, batch, semester, course, section and status.</p>
	</div>
	<a class="button secondary" href="<?php echo site_url('reports/csv').'?'.html_escape(http_build_query($filters)); ?>">Export CSV</a>
</div>

<section class="cards">
	<div class="card"><div class="muted">Pending</div><div class="stat"><?php echo (int) $counts['PENDING']; ?></div></div>
	<div class="card"><div class="muted">Approved</div><div class="stat"><?php echo (int) $counts['APPROVED']; ?></div></div>
	<div class="card"><div class="muted">Rejected</div><div class="stat"><?php echo (int) $counts['REJECTED']; ?></div></div>
	<div class="card"><div class="muted">Withdrawn</div><div class="stat"><?php echo (int) $counts['WITHDRAWN']; ?></div></div>
</section>

<section class="card">
	<h2>Report filters</h2>
	<form method="get" action="<?php echo site_url('reports'); ?>">
		<div class="grid">
			<div class="field"><label for="session_id">Academic session</label>
				<select id="session_id" name="session_id">
					<option value="">All sessions</option>
					<?php foreach ($filter_options['sessions'] as $option): ?>
						<option value="<?php echo (int) $option->id; ?>" <?php echo (int) $filters['session_id'] === (int) $option->id ? 'selected' : ''; ?>><?php echo html_escape($option->name); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field"><label for="programme_id">Programme</label>
				<select id="programme_id" name="programme_id">
					<option value="">All programmes</option>
					<?php foreach ($filter_options['programmes'] as $option): ?>
						<option value="<?php echo (int) $option->id; ?>" <?php echo (int) $filters['programme_id'] === (int) $option->id ? 'selected' : ''; ?>><?php echo html_escape($option->code.' · '.$option->name); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field"><label for="batch_year">Batch year</label><input id="batch_year" type="number" name="batch_year" min="1991" max="2099" value="<?php echo $filters['batch_year'] ? (int) $filters['batch_year'] : ''; ?>"></div>
			<div class="field"><label for="semester_id">Semester</label>
				<select id="semester_id" name="semester_id">
					<option value="">All semesters</option>
					<?php foreach ($filter_options['semesters'] as $option): ?>
						<option value="<?php echo (int) $option->id; ?>" <?php echo (int) $filters['semester_id'] === (int) $option->id ? 'selected' : ''; ?>><?php echo html_escape($option->programme_name.' · '.$option->regulation.' · '.$option->name); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field"><label for="course_id">Course</label>
				<select id="course_id" name="course_id">
					<option value="">All courses</option>
					<?php foreach ($filter_options['courses'] as $option): ?>
						<option value="<?php echo (int) $option->id; ?>" <?php echo (int) $filters['course_id'] === (int) $option->id ? 'selected' : ''; ?>><?php echo html_escape($option->code.' · '.$option->title); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field"><label for="section">Section</label><input id="section" name="section" maxlength="30" value="<?php echo html_escape($filters['section']); ?>"></div>
			<div class="field"><label for="status">Registration status</label>
				<select id="status" name="status">
					<option value="">All statuses</option>
					<?php foreach (array('PENDING', 'APPROVED', 'REJECTED', 'WITHDRAWN') as $status): ?>
						<option value="<?php echo $status; ?>" <?php echo $filters['status'] === $status ? 'selected' : ''; ?>><?php echo $status; ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<div class="row-actions"><button class="button" type="submit">Apply filters</button><a class="button secondary" href="<?php echo site_url('reports'); ?>">Clear</a></div>
	</form>
</section>

<section class="card">
	<div class="section-title"><h2>Registration details</h2><span class="muted"><?php echo count($rows); ?> matching records</span></div>
	<div class="table-wrap">
	<table>
		<thead><tr><th>Student</th><th>Programme / batch</th><th>Session / semester</th><th>Course</th><th>Section</th><th>Status</th><th>Submitted / reviewed</th><th>Remarks</th></tr></thead>
		<tbody>
		<?php foreach ($rows as $row): ?>
			<tr>
				<td><strong><?php echo html_escape($row->student_number); ?></strong><br><?php echo html_escape($row->student_name); ?></td>
				<td><?php echo html_escape($row->programme_name); ?><br><span class="muted"><?php echo (int) $row->batch_year; ?> · <?php echo html_escape($row->department_name); ?></span></td>
				<td><?php echo html_escape($row->session_name.' / '.$row->semester_name); ?></td>
				<td><?php echo html_escape($row->course_code.' · '.$row->course_title); ?><br><span class="muted"><?php echo html_escape($row->category); ?> · <?php echo html_escape($row->credits); ?> credits</span></td>
				<td><?php echo html_escape($row->section); ?></td>
				<td><span class="badge <?php echo strtolower(html_escape($row->status)); ?>"><?php echo html_escape($row->status); ?></span></td>
				<td><?php echo html_escape($row->submitted_at); ?><br><span class="muted"><?php echo $row->reviewed_at ? html_escape($row->reviewed_at.' · '.$row->reviewer) : 'Not reviewed'; ?></span></td>
				<td><?php echo $row->remarks ? html_escape($row->remarks) : '<span class="muted">—</span>'; ?></td>
			</tr>
		<?php endforeach; ?>
		<?php if (empty($rows)): ?><tr><td colspan="8" class="muted">No registrations match the selected filters.</td></tr><?php endif; ?>
		</tbody>
	</table>
	</div>
</section>
