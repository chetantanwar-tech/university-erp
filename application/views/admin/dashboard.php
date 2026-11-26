<?php
$department_options = array('' => 'Select department');
foreach ($departments as $department) $department_options[$department->id] = $department->code.' · '.$department->name;
$programme_options = array('' => 'Select programme');
foreach ($programmes as $programme) $programme_options[$programme->id] = $programme->code.' · '.$programme->name;
$curriculum_options = array('' => 'Select curriculum');
foreach ($curricula as $curriculum) $curriculum_options[$curriculum->id] = $curriculum->programme_name.' · '.$curriculum->batch_year.' · '.$curriculum->regulation;
$semester_options = array('' => 'Select semester');
foreach ($semesters as $semester) $semester_options[$semester->id] = $semester->programme_name.' · '.$semester->regulation.' · '.$semester->name;
$course_options = array('' => 'Select course');
foreach ($courses as $course) $course_options[$course->id] = $course->code.' · '.$course->title;
$session_options = array('' => 'Select session');
foreach ($sessions as $session) $session_options[$session->id] = $session->name;
$select_attrs = array('class' => 'select');
?>
<div class="page-heading">
	<div>
		<h1>Academic setup</h1>
		<p class="subtitle">Configure programmes, curricula, course eligibility, offerings, capacity and registration windows.</p>
	</div>
	<a class="button secondary" href="<?php echo site_url('reports'); ?>">View reports</a>
</div>

<div class="cards">
	<div class="card"><div class="muted">Programmes</div><div class="stat"><?php echo count($programmes); ?></div></div>
	<div class="card"><div class="muted">Curricula</div><div class="stat"><?php echo count($curricula); ?></div></div>
	<div class="card"><div class="muted">Courses</div><div class="stat"><?php echo count($courses); ?></div></div>
	<div class="card"><div class="muted">Course offerings</div><div class="stat"><?php echo count($offerings); ?></div></div>
</div>

<div class="notice card">
	<strong>Registration policies:</strong> only Active students may register. A course can be selected once per session and semester,
	regardless of section. Passed courses cannot be repeated unless the curriculum mapping allows retakes; failed, incomplete or withdrawn
	courses may be repeated. Pending registrations reserve seats. Changes and withdrawals must be requested before the original offering's
	change deadline and are effective only after approver action.
</div>

<section class="card">
	<div class="section-title"><h2>Academic reference data</h2><span class="muted">Create the programme, session and curriculum records before offerings.</span></div>
	<div class="grid">
		<details open>
			<summary><strong>Department</strong></summary>
			<?php echo form_open('admin/save_department'); ?>
				<div class="field"><label>Code</label><input name="code" maxlength="20" required></div>
				<div class="field"><label>Name</label><input name="name" maxlength="120" required></div>
				<button class="button" type="submit">Add department</button>
			<?php echo form_close(); ?>
		</details>
		<details>
			<summary><strong>Programme</strong></summary>
			<?php echo form_open('admin/save_programme'); ?>
				<div class="field"><label>Department</label><?php echo form_dropdown('department_id', $department_options, '', $select_attrs); ?></div>
				<div class="field"><label>Code</label><input name="code" maxlength="20" required></div>
				<div class="field"><label>Name</label><input name="name" maxlength="150" required></div>
				<div class="field"><label>Level</label><?php echo form_dropdown('level', array('UG' => 'UG', 'PG' => 'PG', 'PHD' => 'PhD'), '', $select_attrs); ?></div>
				<button class="button" type="submit">Add programme</button>
			<?php echo form_close(); ?>
		</details>
		<details>
			<summary><strong>Academic session</strong></summary>
			<?php echo form_open('admin/save_session'); ?>
				<div class="field"><label>Name</label><input name="name" placeholder="2027-28" maxlength="30" required></div>
				<div class="field"><label>Start date</label><input type="date" name="start_date" required></div>
				<div class="field"><label>End date</label><input type="date" name="end_date" required></div>
				<button class="button" type="submit">Add session</button>
			<?php echo form_close(); ?>
		</details>
		<details>
			<summary><strong>Curriculum / regulation</strong></summary>
			<?php echo form_open('admin/save_curriculum'); ?>
				<div class="field"><label>Programme</label><?php echo form_dropdown('programme_id', $programme_options, '', $select_attrs); ?></div>
				<div class="field"><label>Batch year</label><input type="number" name="batch_year" min="1991" max="2099" required></div>
				<div class="field"><label>Regulation</label><input name="regulation" maxlength="40" placeholder="R2027" required></div>
				<div class="field"><label>Curriculum type</label><?php echo form_dropdown('curriculum_type', array('NEP' => 'NEP', 'NON_NEP' => 'Non-NEP'), '', $select_attrs); ?></div>
				<button class="button" type="submit">Add curriculum</button>
			<?php echo form_close(); ?>
		</details>
		<details>
			<summary><strong>Semester</strong></summary>
			<?php echo form_open('admin/save_semester'); ?>
				<div class="field"><label>Curriculum</label><?php echo form_dropdown('curriculum_id', $curriculum_options, '', $select_attrs); ?></div>
				<div class="field"><label>Semester number</label><input type="number" name="semester_number" min="1" max="20" required></div>
				<div class="field"><label>Display name</label><input name="name" maxlength="40" placeholder="Semester 1" required></div>
				<button class="button" type="submit">Add semester</button>
			<?php echo form_close(); ?>
		</details>
	</div>
</section>

<section class="card">
	<div class="section-title"><h2>Curriculum and course catalogue</h2><span class="muted">Map each approved course to the relevant curriculum and semester.</span></div>
	<div class="grid">
		<details open>
			<summary><strong>Course</strong></summary>
			<?php echo form_open('admin/save_course'); ?>
				<div class="field"><label>Course code</label><input name="code" maxlength="30" required></div>
				<div class="field"><label>Title</label><input name="title" maxlength="180" required></div>
				<div class="field"><label>Category</label><?php echo form_dropdown('category', array('THEORY' => 'Theory', 'PRACTICAL' => 'Practical', 'LABORATORY' => 'Laboratory', 'PROJECT' => 'Project'), '', $select_attrs); ?></div>
				<div class="field"><label>Credits</label><input type="number" name="credits" min="0.1" max="99.9" step="0.1" required></div>
				<button class="button" type="submit">Add course</button>
			<?php echo form_close(); ?>
		</details>
		<details>
			<summary><strong>Curriculum mapping</strong></summary>
			<?php echo form_open('admin/save_mapping'); ?>
				<div class="field"><label>Curriculum</label><?php echo form_dropdown('curriculum_id', $curriculum_options, '', $select_attrs); ?></div>
				<div class="field"><label>Semester</label><?php echo form_dropdown('semester_id', $semester_options, '', $select_attrs); ?></div>
				<div class="field"><label>Course</label><?php echo form_dropdown('course_id', $course_options, '', $select_attrs); ?></div>
				<div class="field"><label>Course type</label><?php echo form_dropdown('course_type', array('CORE' => 'Core', 'ELECTIVE' => 'Elective', 'OPEN_ELECTIVE' => 'Open elective', 'ADDITIONAL' => 'Additional'), '', $select_attrs); ?></div>
				<div class="field"><label>Elective group (optional)</label><input name="elective_group" maxlength="60" placeholder="HUMANITIES"></div>
				<div class="field"><label>Maximum selections in group</label><input type="number" name="max_group_selections" value="1" min="1" max="19" required></div>
				<label><input style="width:auto" type="checkbox" name="allow_retake" value="1"> Allow a passed course to be retaken</label>
				<p><button class="button" type="submit">Map course</button></p>
			<?php echo form_close(); ?>
		</details>
		<details>
			<summary><strong>Course prerequisite</strong></summary>
			<?php echo form_open('admin/save_prerequisite'); ?>
				<div class="field"><label>Course</label><?php echo form_dropdown('course_id', $course_options, '', $select_attrs); ?></div>
				<div class="field"><label>Required prerequisite</label><?php echo form_dropdown('prerequisite_course_id', $course_options, '', $select_attrs); ?></div>
				<button class="button" type="submit">Add prerequisite</button>
			<?php echo form_close(); ?>
		</details>
	</div>
</section>

<section class="card">
	<div class="section-title"><h2>Course offering</h2><span class="muted">An offering can be opened only after the course is curriculum-mapped.</span></div>
	<?php echo form_open('admin/save_offering'); ?>
	<div class="grid">
		<div class="field"><label>Curriculum</label><?php echo form_dropdown('curriculum_id', $curriculum_options, '', $select_attrs); ?></div>
		<div class="field"><label>Academic session</label><?php echo form_dropdown('session_id', $session_options, '', $select_attrs); ?></div>
		<div class="field"><label>Semester</label><?php echo form_dropdown('semester_id', $semester_options, '', $select_attrs); ?></div>
		<div class="field"><label>Course</label><?php echo form_dropdown('course_id', $course_options, '', $select_attrs); ?></div>
		<div class="field"><label>Section</label><input name="section" maxlength="30" value="A" required></div>
		<div class="field"><label>Capacity</label><input type="number" name="capacity" min="1" max="9999" required></div>
		<div class="field"><label>Registration opens</label><input type="datetime-local" name="registration_open_at" required></div>
		<div class="field"><label>Registration closes</label><input type="datetime-local" name="registration_close_at" required></div>
		<div class="field"><label>Change deadline</label><input type="datetime-local" name="change_deadline" required></div>
		<div class="field"><label>Offering status</label><?php echo form_dropdown('status', array('DRAFT' => 'Draft', 'OPEN' => 'Open', 'CLOSED' => 'Closed', 'CANCELLED' => 'Cancelled'), 'DRAFT', $select_attrs); ?></div>
	</div>
	<button class="button" type="submit">Create offering</button>
	<?php echo form_close(); ?>
</section>

<section class="card">
	<div class="section-title"><h2>Student and approver accounts</h2><span class="muted">Students must match the selected programme, department, curriculum and batch.</span></div>
	<div class="grid">
		<details>
			<summary><strong>Create student account</strong></summary>
			<?php echo form_open('admin/save_student'); ?>
				<div class="field"><label>Username</label><input name="username" minlength="4" maxlength="80" required></div>
				<div class="field"><label>Initial password (at least 10 characters)</label><input name="password" type="password" minlength="10" maxlength="100" required></div>
				<div class="field"><label>Student number</label><input name="student_number" maxlength="40" required></div>
				<div class="field"><label>Full name</label><input name="full_name" maxlength="160" required></div>
				<div class="field"><label>Department</label><?php echo form_dropdown('department_id', $department_options, '', $select_attrs); ?></div>
				<div class="field"><label>Programme</label><?php echo form_dropdown('programme_id', $programme_options, '', $select_attrs); ?></div>
				<div class="field"><label>Curriculum</label><?php echo form_dropdown('curriculum_id', $curriculum_options, '', $select_attrs); ?></div>
				<div class="field"><label>Batch year</label><input type="number" name="batch_year" min="1991" max="2099" required></div>
				<button class="button" type="submit">Create student</button>
			<?php echo form_close(); ?>
		</details>
		<details>
			<summary><strong>Create HOD / approver account</strong></summary>
			<?php echo form_open('admin/save_approver'); ?>
				<div class="field"><label>Username</label><input name="username" minlength="4" maxlength="80" required></div>
				<div class="field"><label>Initial password (at least 10 characters)</label><input name="password" type="password" minlength="10" maxlength="100" required></div>
				<div class="field"><label>Department</label><?php echo form_dropdown('department_id', $department_options, '', $select_attrs); ?></div>
				<button class="button" type="submit">Create approver</button>
			<?php echo form_close(); ?>
		</details>
	</div>
</section>

<section class="card">
	<div class="section-title"><h2>Current offerings</h2><span class="muted"><?php echo count($offerings); ?> configured</span></div>
	<div class="table-wrap">
	<table>
		<thead><tr><th>Session / semester</th><th>Programme / batch</th><th>Course</th><th>Section</th><th>Seats</th><th>Registration period</th><th>Status / settings</th></tr></thead>
		<tbody>
		<?php foreach ($offerings as $offering): ?>
			<tr>
				<td><?php echo html_escape($offering->session_name.' / '.$offering->semester_name); ?></td>
				<td><?php echo html_escape($offering->programme_name.' / '.$offering->batch_year); ?></td>
				<td><?php echo html_escape($offering->course_code.' · '.$offering->course_title); ?></td>
				<td><?php echo html_escape($offering->section); ?></td>
				<td><?php echo (int) $offering->seats_taken; ?> / <?php echo (int) $offering->capacity; ?></td>
				<td><?php echo html_escape($offering->registration_open_at); ?><br><span class="muted">to <?php echo html_escape($offering->registration_close_at); ?></span></td>
				<td>
					<span class="badge <?php echo strtolower(html_escape($offering->status)); ?>"><?php echo html_escape($offering->status); ?></span>
					<details><summary>Edit capacity, dates or status</summary>
						<?php echo form_open('admin/update_offering/'.$offering->id); ?>
							<div class="field"><label>Capacity</label><input type="number" name="capacity" min="1" max="9999" value="<?php echo (int) $offering->capacity; ?>" required></div>
							<div class="field"><label>Registration opens</label><input type="datetime-local" name="registration_open_at" value="<?php echo html_escape(substr(str_replace(' ', 'T', $offering->registration_open_at), 0, 16)); ?>" required></div>
							<div class="field"><label>Registration closes</label><input type="datetime-local" name="registration_close_at" value="<?php echo html_escape(substr(str_replace(' ', 'T', $offering->registration_close_at), 0, 16)); ?>" required></div>
							<div class="field"><label>Change deadline</label><input type="datetime-local" name="change_deadline" value="<?php echo html_escape(substr(str_replace(' ', 'T', $offering->change_deadline), 0, 16)); ?>" required></div>
							<div class="field"><label>Status</label><?php echo form_dropdown('status', array('DRAFT' => 'Draft', 'OPEN' => 'Open', 'CLOSED' => 'Closed', 'CANCELLED' => 'Cancelled'), $offering->status, $select_attrs); ?></div>
							<button class="button secondary" type="submit">Save settings</button>
						<?php echo form_close(); ?>
					</details>
				</td>
			</tr>
		<?php endforeach; ?>
		<?php if (empty($offerings)): ?><tr><td colspan="7" class="muted">No offerings configured yet.</td></tr><?php endif; ?>
		</tbody>
	</table>
	</div>
</section>

<section class="card">
	<div class="section-title"><h2>Students</h2><span class="muted"><?php echo count($students); ?> configured</span></div>
	<div class="table-wrap"><table>
		<thead><tr><th>Student</th><th>Username</th><th>Programme</th><th>Batch</th><th>Academic status</th><th>Update status</th></tr></thead>
		<tbody><?php foreach ($students as $student): ?>
			<tr>
				<td><?php echo html_escape($student->student_number.' · '.$student->full_name); ?></td>
				<td><?php echo html_escape($student->username); ?></td>
				<td><?php echo html_escape($student->programme_name); ?></td>
				<td><?php echo (int) $student->batch_year; ?></td>
				<td><span class="badge <?php echo strtolower($student->academic_status); ?>"><?php echo html_escape($student->academic_status); ?></span></td>
				<td><?php echo form_open('admin/update_student_status/'.$student->id, array('class' => 'inline-form')); ?>
					<?php echo form_dropdown('academic_status', array('ACTIVE' => 'Active', 'INACTIVE' => 'Inactive', 'SUSPENDED' => 'Suspended', 'GRADUATED' => 'Graduated', 'WITHDRAWN' => 'Withdrawn'), $student->academic_status, $select_attrs); ?>
					<button class="button secondary" type="submit">Update</button>
				<?php echo form_close(); ?></td>
			</tr>
		<?php endforeach; ?>
		<?php if (empty($students)): ?><tr><td colspan="6" class="muted">No students configured yet.</td></tr><?php endif; ?></tbody>
	</table></div>
</section>
