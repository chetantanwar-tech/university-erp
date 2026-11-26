<div class="page-heading">
	<div>
		<h1>Department approvals</h1>
		<p class="subtitle">Review student registrations, course changes and withdrawal requests. Rejections require a reason.</p>
	</div>
	<a class="button secondary" href="<?php echo site_url('reports'); ?>">Registration reports</a>
</div>

<section class="card">
	<div class="section-title"><h2>Pending registrations</h2><span class="badge pending"><?php echo count($registrations); ?> pending</span></div>
	<div class="table-wrap">
	<table>
		<thead><tr><th>Student</th><th>Course</th><th>Session / semester</th><th>Submitted</th><th>Decision</th></tr></thead>
		<tbody>
		<?php foreach ($registrations as $registration): ?>
			<tr>
				<td><strong><?php echo html_escape($registration->student_number); ?></strong><br><?php echo html_escape($registration->full_name); ?></td>
				<td><?php echo html_escape($registration->course_code.' · '.$registration->course_title); ?><br><span class="muted">Section <?php echo html_escape($registration->section); ?></span></td>
				<td><?php echo html_escape($registration->session_name.' / '.$registration->semester_name); ?></td>
				<td><?php echo html_escape($registration->submitted_at); ?></td>
				<td>
					<?php echo form_open('approvals/review_registration/'.$registration->id); ?>
						<div class="field"><label for="remarks-<?php echo (int) $registration->id; ?>">Remarks (required for rejection)</label>
							<textarea id="remarks-<?php echo (int) $registration->id; ?>" name="remarks" maxlength="1000"></textarea>
						</div>
						<div class="row-actions">
							<button class="button" type="submit" name="decision" value="approve">Approve</button>
							<button class="button danger" type="submit" name="decision" value="reject">Reject</button>
						</div>
					<?php echo form_close(); ?>
				</td>
			</tr>
		<?php endforeach; ?>
		<?php if (empty($registrations)): ?><tr><td colspan="5" class="muted">There are no pending registrations.</td></tr><?php endif; ?>
		</tbody>
	</table>
	</div>
</section>

<section class="card">
	<div class="section-title"><h2>Pending change and withdrawal requests</h2><span class="badge pending"><?php echo count($requests); ?> pending</span></div>
	<div class="table-wrap">
	<table>
		<thead><tr><th>Student</th><th>Request</th><th>Reason</th><th>Requested</th><th>Decision</th></tr></thead>
		<tbody>
		<?php foreach ($requests as $request): ?>
			<tr>
				<td><strong><?php echo html_escape($request->student_number); ?></strong><br><?php echo html_escape($request->full_name); ?></td>
				<td><?php echo html_escape($request->request_type); ?><br>
					<?php echo html_escape($request->course_code.' · '.$request->course_title.' · '.$request->section); ?>
					<?php if ($request->request_type === 'CHANGE'): ?>
						<br><span class="muted">To <?php echo html_escape($request->target_course_code.' · '.$request->target_course_title.' · '.$request->target_section); ?></span>
					<?php endif; ?>
				</td>
				<td><?php echo html_escape($request->reason); ?></td>
				<td><?php echo html_escape($request->requested_at); ?></td>
				<td>
					<?php echo form_open('approvals/review_request/'.$request->request_id); ?>
						<div class="field"><label for="request-remarks-<?php echo (int) $request->request_id; ?>">Decision remarks (required for rejection)</label>
							<textarea id="request-remarks-<?php echo (int) $request->request_id; ?>" name="remarks" maxlength="1000"></textarea>
						</div>
						<div class="row-actions">
							<button class="button" type="submit" name="decision" value="approve">Approve</button>
							<button class="button danger" type="submit" name="decision" value="reject">Reject</button>
						</div>
					<?php echo form_close(); ?>
				</td>
			</tr>
		<?php endforeach; ?>
		<?php if (empty($requests)): ?><tr><td colspan="5" class="muted">There are no pending requests.</td></tr><?php endif; ?>
		</tbody>
	</table>
	</div>
</section>
