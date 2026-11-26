<div class="page-heading">
	<div>
		<h1>Course registration</h1>
		<p class="subtitle">
			<?php echo html_escape($current_user->full_name); ?> ·
			<?php echo html_escape($current_user->student_number); ?> ·
			Batch <?php echo (int) $current_user->batch_year; ?>
		</p>
	</div>
	<span class="badge <?php echo strtolower(html_escape($current_user->academic_status)); ?>">
		<?php echo html_escape($current_user->academic_status); ?>
	</span>
</div>

<div class="notice card">
	Registration is available only during each offering's published opening and closing dates. Before opening, an offering is not selectable;
	after closing, new registrations are blocked. Only Active students can register. Pending applications reserve a seat and require department approval.
</div>

<section class="card">
	<div class="section-title"><h2>Eligible course offerings</h2><span class="muted"><?php echo count($offerings); ?> available</span></div>
	<div class="table-wrap">
	<table>
		<thead><tr><th>Session / semester</th><th>Course</th><th>Type</th><th>Credits</th><th>Prerequisites</th><th>Seats</th><th>Action</th></tr></thead>
		<tbody>
		<?php foreach ($offerings as $offering): ?>
			<tr>
				<td><?php echo html_escape($offering->session_name.' / '.$offering->semester_name); ?><br><span class="muted">Section <?php echo html_escape($offering->section); ?></span></td>
				<td><strong><?php echo html_escape($offering->course_code); ?></strong><br><?php echo html_escape($offering->course_title); ?><br><span class="muted"><?php echo html_escape(ucfirst(strtolower($offering->category))); ?></span></td>
				<td><?php echo html_escape(str_replace('_', ' ', $offering->course_type)); ?></td>
				<td><?php echo html_escape($offering->credits); ?></td>
				<td><?php echo $offering->prerequisite_codes ? html_escape($offering->prerequisite_codes) : '<span class="muted">None</span>'; ?></td>
				<td><?php echo (int) $offering->seats_remaining; ?> / <?php echo (int) $offering->capacity; ?></td>
				<td>
					<?php echo form_open('registration/register/'.$offering->id); ?>
						<button class="button" type="submit">Register</button>
					<?php echo form_close(); ?>
				</td>
			</tr>
		<?php endforeach; ?>
		<?php if (empty($offerings)): ?>
			<tr><td colspan="7" class="muted">No offerings currently meet your eligibility. Check your academic status, curriculum mapping, prerequisite history and registration dates.</td></tr>
		<?php endif; ?>
		</tbody>
	</table>
	</div>
</section>

<section class="card">
	<div class="section-title"><h2>My registrations</h2><span class="muted"><?php echo count($registrations); ?> records</span></div>
	<div class="table-wrap">
	<table>
		<thead><tr><th>Course</th><th>Session / semester</th><th>Status</th><th>Decision remarks</th><th>Change / withdrawal</th></tr></thead>
		<tbody>
		<?php foreach ($registrations as $registration): ?>
			<tr>
				<td><strong><?php echo html_escape($registration->course_code); ?></strong><br><?php echo html_escape($registration->course_title); ?><br><span class="muted">Section <?php echo html_escape($registration->section); ?> · <?php echo html_escape($registration->credits); ?> credits</span></td>
				<td><?php echo html_escape($registration->session_name.' / '.$registration->semester_name); ?><br><span class="muted">Submitted <?php echo html_escape($registration->submitted_at); ?></span></td>
				<td><span class="badge <?php echo strtolower(html_escape($registration->status)); ?>"><?php echo html_escape($registration->status); ?></span>
					<?php if ($registration->pending_request_id): ?><br><span class="badge pending"><?php echo html_escape($registration->pending_request_type); ?> REQUEST PENDING</span><?php endif; ?>
				</td>
				<td><?php echo $registration->remarks ? html_escape($registration->remarks) : '<span class="muted">—</span>'; ?></td>
				<td>
					<?php if (in_array($registration->status, array('PENDING', 'APPROVED'), TRUE) && ! $registration->pending_request_id
						&& strtotime($registration->change_deadline) >= time()): ?>
						<?php echo form_open('registration/request_change/'.$registration->id); ?>
							<div class="field"><label>Request type</label>
								<select name="request_type" required>
									<option value="WITHDRAW">Withdraw course</option>
									<option value="CHANGE">Change course</option>
								</select>
							</div>
							<?php if ( ! empty($change_targets[$registration->id])): ?>
								<div class="field"><label>Replacement (for change)</label>
									<select name="target_offering_id">
										<option value="">Select eligible course</option>
										<?php foreach ($change_targets[$registration->id] as $target): ?>
											<option value="<?php echo (int) $target->id; ?>"><?php echo html_escape($target->course_code.' · '.$target->course_title.' · Section '.$target->section.' · '.$target->seats_remaining.' seats left'); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							<?php endif; ?>
							<div class="field"><label>Reason</label><textarea name="reason" minlength="5" maxlength="1000" required></textarea></div>
							<button class="button secondary" type="submit">Send request</button>
						<?php echo form_close(); ?>
					<?php elseif ($registration->pending_request_id): ?>
						<span class="muted">Awaiting approver decision.</span>
					<?php else: ?>
						<span class="muted">Change deadline passed or registration is final.</span>
					<?php endif; ?>
					<details><summary>Audit history</summary>
						<?php $audit = $audit_history[$registration->id]; ?>
						<?php if ($audit): ?><ul><?php foreach ($audit as $event): ?>
							<li><?php echo html_escape($event->created_at.' · '.$event->action.' · '.($event->username ? $event->username : 'System')); ?><?php if ($event->remarks): ?> — <?php echo html_escape($event->remarks); ?><?php endif; ?></li>
						<?php endforeach; ?></ul><?php else: ?><span class="muted">No audit entries.</span><?php endif; ?>
					</details>
				</td>
			</tr>
		<?php endforeach; ?>
		<?php if (empty($registrations)): ?><tr><td colspan="5" class="muted">You have not submitted any registrations yet.</td></tr><?php endif; ?>
		</tbody>
	</table>
	</div>
</section>
