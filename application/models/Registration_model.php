<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Registration_model extends CI_Model
{
	public function eligible_offerings($student)
	{
		$rows = $this->db
			->select('o.id, o.section, o.capacity, o.registration_open_at, o.registration_close_at,
				o.change_deadline, o.course_id, o.session_id, o.semester_id,
				c.code AS course_code, c.title AS course_title, c.category, c.credits,
				cc.course_type, cc.elective_group, cc.max_group_selections,
				s.name AS session_name, sem.name AS semester_name,
				(SELECT COUNT(*) FROM registrations r
				 WHERE r.offering_id = o.id AND r.status IN (\'PENDING\', \'APPROVED\')) AS seats_taken,
				(SELECT GROUP_CONCAT(pc.code ORDER BY pc.code SEPARATOR \', \')
				 FROM course_prerequisites cp JOIN courses pc ON pc.id = cp.prerequisite_course_id
				 WHERE cp.course_id = o.course_id) AS prerequisite_codes')
			->from('course_offerings o')
			->join('courses c', 'c.id = o.course_id')
			->join('curriculum_courses cc', 'cc.curriculum_id = o.curriculum_id
				AND cc.semester_id = o.semester_id AND cc.course_id = o.course_id')
			->join('curricula cu', 'cu.id = o.curriculum_id AND cu.is_active = 1')
			->join('programmes p', 'p.id = cu.programme_id AND p.is_active = 1')
			->join('academic_sessions s', 's.id = o.session_id AND s.is_active = 1')
			->join('semesters sem', 'sem.id = o.semester_id AND sem.curriculum_id = o.curriculum_id')
			->where('o.curriculum_id', (int) $student->curriculum_id)
			->where('o.status', 'OPEN')
			->where('c.is_active', 1)
			->where('o.registration_open_at <= NOW()', NULL, FALSE)
			->where('o.registration_close_at >= NOW()', NULL, FALSE)
			->order_by('sem.semester_number')
			->order_by('c.code')
			->get()->result();

		$eligible = array();
		foreach ($rows as $row)
		{
			$result = $this->evaluate_offering($student, $row->id);
			if ($result['ok'])
			{
				$row->seats_remaining = max(0, (int) $row->capacity - (int) $row->seats_taken);
				$eligible[] = $row;
			}
		}

		return $eligible;
	}

	public function register_for_offering($student, $offering_id, $actor_user_id)
	{
		$this->db->trans_begin();
		$locked_student = $this->db->query(
			'SELECT id, curriculum_id, programme_id, department_id, batch_year, academic_status
			 FROM students WHERE id = ? FOR UPDATE',
			array((int) $student->student_id)
		)->row();

		if ( ! $locked_student || $locked_student->academic_status !== 'ACTIVE')
		{
			return $this->rollback_error('Only active students may register for courses.');
		}

		$eligibility = $this->evaluate_offering($locked_student, $offering_id, 0, TRUE);
		if ( ! $eligibility['ok'])
		{
			return $this->rollback_error($eligibility['message']);
		}

		$existing = $this->db->query(
			'SELECT id, status FROM registrations WHERE student_id = ? AND offering_id = ? FOR UPDATE',
			array((int) $locked_student->id, (int) $offering_id)
		)->row();

		if ($existing && in_array($existing->status, array('PENDING', 'APPROVED'), TRUE))
		{
			return $this->rollback_error('You are already registered for this course offering.');
		}

		$old_status = $existing ? $existing->status : NULL;
		if ($existing)
		{
			$this->db->where('id', $existing->id)->update('registrations', array(
				'status' => 'PENDING',
				'submitted_at' => date('Y-m-d H:i:s'),
				'reviewed_at' => NULL,
				'reviewed_by' => NULL,
				'remarks' => NULL
			));
			$registration_id = (int) $existing->id;
		}
		else
		{
			$this->db->insert('registrations', array(
				'student_id' => (int) $locked_student->id,
				'offering_id' => (int) $offering_id,
				'status' => 'PENDING'
			));
			$registration_id = (int) $this->db->insert_id();
		}

		$this->write_audit($registration_id, $actor_user_id, 'submitted', $old_status, 'PENDING', NULL);
		if ($this->db->trans_status() === FALSE)
		{
			return $this->rollback_error('The registration could not be saved. Please try again.');
		}

		$this->db->trans_commit();
		return array('ok' => TRUE, 'message' => 'Registration submitted for approval.');
	}

	public function student_registrations($student_id)
	{
		return $this->db
			->select('r.*, c.code AS course_code, c.title AS course_title, c.credits,
				o.section, sem.name AS semester_name, s.name AS session_name,
				o.registration_close_at, o.change_deadline,
				q.id AS pending_request_id, q.request_type AS pending_request_type')
			->from('registrations r')
			->join('course_offerings o', 'o.id = r.offering_id')
			->join('courses c', 'c.id = o.course_id')
			->join('semesters sem', 'sem.id = o.semester_id')
			->join('academic_sessions s', 's.id = o.session_id')
			->join('registration_requests q', 'q.registration_id = r.id AND q.status = \'PENDING\'', 'left')
			->where('r.student_id', (int) $student_id)
			->order_by('r.submitted_at', 'DESC')
			->get()->result();
	}

	public function change_targets($student, $registration_id)
	{
		$source = $this->db
			->select('r.id AS registration_id, r.status, o.session_id, o.semester_id, o.course_id')
			->from('registrations r')
			->join('course_offerings o', 'o.id = r.offering_id')
			->where('r.id', (int) $registration_id)
			->where('r.student_id', (int) $student->student_id)
			->where_in('r.status', array('PENDING', 'APPROVED'))
			->get()->row();

		if ( ! $source)
		{
			return array();
		}

		$candidates = $this->db
			->select('o.id, o.capacity, o.course_id, o.session_id, o.semester_id, o.section,
				c.code AS course_code, c.title AS course_title, c.credits,
				(SELECT COUNT(*) FROM registrations r
				 WHERE r.offering_id = o.id AND r.status IN (\'PENDING\', \'APPROVED\')) AS seats_taken')
			->from('course_offerings o')
			->join('courses c', 'c.id = o.course_id AND c.is_active = 1')
			->join('curriculum_courses cc', 'cc.curriculum_id = o.curriculum_id
				AND cc.semester_id = o.semester_id AND cc.course_id = o.course_id')
			->where('o.curriculum_id', (int) $student->curriculum_id)
			->where('o.session_id', (int) $source->session_id)
			->where('o.semester_id', (int) $source->semester_id)
			->where('o.course_id !=', (int) $source->course_id)
			->where('o.status', 'OPEN')
			->where('o.registration_open_at <= NOW()', NULL, FALSE)
			->where('o.registration_close_at >= NOW()', NULL, FALSE)
			->order_by('c.code')
			->get()->result();

		$targets = array();
		foreach ($candidates as $candidate)
		{
			$eligibility = $this->evaluate_offering($student, $candidate->id, $source->registration_id);
			if ($eligibility['ok'])
			{
				$candidate->seats_remaining = max(0, (int) $candidate->capacity - (int) $candidate->seats_taken);
				$targets[] = $candidate;
			}
		}

		return $targets;
	}

	public function create_change_request($student, $registration_id, $type, $target_offering_id, $reason, $actor_user_id)
	{
		$this->db->trans_begin();
		$registration = $this->db->query(
			'SELECT r.*, o.session_id, o.semester_id, o.course_id, o.change_deadline
			 FROM registrations r
			 JOIN course_offerings o ON o.id = r.offering_id
			 WHERE r.id = ? AND r.student_id = ? FOR UPDATE',
			array((int) $registration_id, (int) $student->student_id)
		)->row();

		if ( ! $registration || ! in_array($registration->status, array('PENDING', 'APPROVED'), TRUE))
		{
			return $this->rollback_error('Only pending or approved registrations can be changed or withdrawn.');
		}

		if ($this->db->query('SELECT NOW() <= ? AS allowed', array($registration->change_deadline))->row()->allowed != 1)
		{
			return $this->rollback_error('The permitted change deadline for this course has passed.');
		}

		$pending = $this->db->where(array(
			'registration_id' => (int) $registration_id,
			'status' => 'PENDING'
		))->count_all_results('registration_requests');
		if ($pending > 0)
		{
			return $this->rollback_error('A change or withdrawal request is already awaiting review.');
		}

		if ($type === 'CHANGE')
		{
			$eligibility = $this->evaluate_offering($student, $target_offering_id, $registration_id, TRUE);
			if ( ! $eligibility['ok'])
			{
				return $this->rollback_error($eligibility['message']);
			}

			$target = $eligibility['offering'];
			if ((int) $target->session_id !== (int) $registration->session_id
				|| (int) $target->semester_id !== (int) $registration->semester_id
				|| (int) $target->course_id === (int) $registration->course_id)
			{
				return $this->rollback_error('A course change must select a different eligible course in the same session and semester.');
			}
		}
		else
		{
			$target_offering_id = NULL;
		}

		$this->db->insert('registration_requests', array(
			'registration_id' => (int) $registration_id,
			'request_type' => $type,
			'target_offering_id' => $target_offering_id ? (int) $target_offering_id : NULL,
			'reason' => $reason,
			'status' => 'PENDING'
		));
		$this->write_audit(
			(int) $registration_id,
			$actor_user_id,
			strtolower($type).'_requested',
			$registration->status,
			$registration->status,
			$reason
		);

		if ($this->db->trans_status() === FALSE)
		{
			return $this->rollback_error('The request could not be saved. Please try again.');
		}

		$this->db->trans_commit();
		return array('ok' => TRUE, 'message' => 'Your request was sent to the department for review.');
	}

	public function pending_registrations($department_id = NULL)
	{
		$this->db
			->select('r.id, r.status, r.submitted_at, s.student_number, s.full_name,
				s.department_id, c.code AS course_code, c.title AS course_title,
				o.section, sem.name AS semester_name, ses.name AS session_name')
			->from('registrations r')
			->join('students s', 's.id = r.student_id')
			->join('course_offerings o', 'o.id = r.offering_id')
			->join('courses c', 'c.id = o.course_id')
			->join('semesters sem', 'sem.id = o.semester_id')
			->join('academic_sessions ses', 'ses.id = o.session_id')
			->where('r.status', 'PENDING');

		if ($department_id !== NULL)
		{
			$this->db->where('s.department_id', (int) $department_id);
		}

		return $this->db->order_by('r.submitted_at')->get()->result();
	}

	public function pending_requests($department_id = NULL)
	{
		$this->db
			->select('q.id AS request_id, q.registration_id, q.request_type, q.reason,
				q.requested_at, r.status AS registration_status,
				s.student_number, s.full_name, s.department_id,
				c.code AS course_code, c.title AS course_title, o.section,
				tc.code AS target_course_code, tc.title AS target_course_title, target.section AS target_section')
			->from('registration_requests q')
			->join('registrations r', 'r.id = q.registration_id')
			->join('students s', 's.id = r.student_id')
			->join('course_offerings o', 'o.id = r.offering_id')
			->join('courses c', 'c.id = o.course_id')
			->join('course_offerings target', 'target.id = q.target_offering_id', 'left')
			->join('courses tc', 'tc.id = target.course_id', 'left')
			->where('q.status', 'PENDING');

		if ($department_id !== NULL)
		{
			$this->db->where('s.department_id', (int) $department_id);
		}

		return $this->db->order_by('q.requested_at')->get()->result();
	}

	public function decide_registration($registration_id, $decision, $remarks, $actor)
	{
		$this->db->trans_begin();
		$registration = $this->db->query(
			'SELECT r.*, s.department_id, o.capacity
			 FROM registrations r
			 JOIN students s ON s.id = r.student_id
			 JOIN course_offerings o ON o.id = r.offering_id
			 WHERE r.id = ? FOR UPDATE',
			array((int) $registration_id)
		)->row();

		if ( ! $registration || $registration->status !== 'PENDING')
		{
			return $this->rollback_error('This registration is no longer pending review.');
		}
		if ($actor->role === 'APPROVER' && (int) $actor->department_id !== (int) $registration->department_id)
		{
			return $this->rollback_error('You may only review registrations from your department.');
		}

		$new_status = ($decision === 'approve') ? 'APPROVED' : 'REJECTED';
		if ($new_status === 'APPROVED')
		{
			$offering = $this->db->query(
				'SELECT id, capacity FROM course_offerings WHERE id = ? FOR UPDATE',
				array((int) $registration->offering_id)
			)->row();
			$occupied = $this->active_seat_count($registration->offering_id);
			if ($occupied > (int) $offering->capacity)
			{
				return $this->rollback_error('This offering is already over capacity and cannot be approved.');
			}
		}

		$this->db->where('id', (int) $registration_id)->update('registrations', array(
			'status' => $new_status,
			'reviewed_at' => date('Y-m-d H:i:s'),
			'reviewed_by' => (int) $actor->id,
			'remarks' => $remarks
		));
		$this->write_audit((int) $registration_id, $actor->id, strtolower($decision), 'PENDING', $new_status, $remarks);

		if ($this->db->trans_status() === FALSE)
		{
			return $this->rollback_error('The decision could not be saved. Please try again.');
		}

		$this->db->trans_commit();
		return array('ok' => TRUE, 'message' => 'Registration '.$new_status.'.');
	}

	public function decide_request($request_id, $decision, $remarks, $actor)
	{
		$this->db->trans_begin();
		$request = $this->db->query(
			'SELECT q.*, r.student_id, r.offering_id, r.status AS registration_status,
				s.id AS id, s.department_id, s.curriculum_id, s.programme_id,
				s.batch_year, s.academic_status
			 FROM registration_requests q
			 JOIN registrations r ON r.id = q.registration_id
			 JOIN students s ON s.id = r.student_id
			 WHERE q.id = ? FOR UPDATE',
			array((int) $request_id)
		)->row();

		if ( ! $request || $request->status !== 'PENDING'
			|| ! in_array($request->registration_status, array('PENDING', 'APPROVED'), TRUE))
		{
			return $this->rollback_error('This request is no longer pending review.');
		}
		$locked_student = $this->db->query(
			'SELECT id, academic_status FROM students WHERE id = ? FOR UPDATE',
			array((int) $request->student_id)
		)->row();
		if ( ! $locked_student || $locked_student->academic_status !== 'ACTIVE')
		{
			return $this->rollback_error('The student is no longer eligible for registration changes.');
		}
		if ($actor->role === 'APPROVER' && (int) $actor->department_id !== (int) $request->department_id)
		{
			return $this->rollback_error('You may only review requests from your department.');
		}

		if ($decision === 'reject')
		{
			$this->db->where('id', (int) $request_id)->update('registration_requests', array(
				'status' => 'REJECTED',
				'reviewed_at' => date('Y-m-d H:i:s'),
				'reviewed_by' => (int) $actor->id,
				'review_remarks' => $remarks
			));
			$this->write_audit(
				(int) $request->registration_id,
				$actor->id,
				'request_rejected',
				$request->registration_status,
				$request->registration_status,
				$remarks
			);
		}
		elseif ($request->request_type === 'WITHDRAW')
		{
			$this->db->where('id', (int) $request->registration_id)->update('registrations', array(
				'status' => 'WITHDRAWN',
				'reviewed_at' => date('Y-m-d H:i:s'),
				'reviewed_by' => (int) $actor->id,
				'remarks' => $remarks
			));
			$this->db->where('id', (int) $request_id)->update('registration_requests', array(
				'status' => 'APPROVED',
				'reviewed_at' => date('Y-m-d H:i:s'),
				'reviewed_by' => (int) $actor->id,
				'review_remarks' => $remarks
			));
			$this->write_audit((int) $request->registration_id, $actor->id, 'withdrawal_approved',
				$request->registration_status, 'WITHDRAWN', $remarks);
		}
		else
		{
			$eligibility = $this->evaluate_offering($request, $request->target_offering_id, $request->registration_id, TRUE);
			if ( ! $eligibility['ok'])
			{
				return $this->rollback_error('The course change cannot be approved: '.$eligibility['message']);
			}

			$old_registration = $this->db->query(
				'SELECT id, status FROM registrations WHERE id = ? FOR UPDATE',
				array((int) $request->registration_id)
			)->row();

			$this->db->where('id', (int) $request->registration_id)->update('registrations', array(
				'status' => 'WITHDRAWN',
				'reviewed_at' => date('Y-m-d H:i:s'),
				'reviewed_by' => (int) $actor->id,
				'remarks' => $remarks
			));

			$new_registration = $this->db->get_where('registrations', array(
				'student_id' => (int) $request->student_id,
				'offering_id' => (int) $request->target_offering_id
			))->row();

			if ($new_registration)
			{
				if ( ! in_array($new_registration->status, array('REJECTED', 'WITHDRAWN'), TRUE))
				{
					return $this->rollback_error('The target course already has an active registration.');
				}
				$this->db->where('id', (int) $new_registration->id)->update('registrations', array(
					'status' => 'APPROVED',
					'submitted_at' => date('Y-m-d H:i:s'),
					'reviewed_at' => date('Y-m-d H:i:s'),
					'reviewed_by' => (int) $actor->id,
					'remarks' => $remarks
				));
				$new_registration_id = (int) $new_registration->id;
				$old_new_status = $new_registration->status;
			}
			else
			{
				$this->db->insert('registrations', array(
					'student_id' => (int) $request->student_id,
					'offering_id' => (int) $request->target_offering_id,
					'status' => 'APPROVED',
					'reviewed_at' => date('Y-m-d H:i:s'),
					'reviewed_by' => (int) $actor->id,
					'remarks' => $remarks
				));
				$new_registration_id = (int) $this->db->insert_id();
				$old_new_status = NULL;
			}

			$this->db->where('id', (int) $request_id)->update('registration_requests', array(
				'status' => 'APPROVED',
				'reviewed_at' => date('Y-m-d H:i:s'),
				'reviewed_by' => (int) $actor->id,
				'review_remarks' => $remarks
			));
			$this->write_audit((int) $request->registration_id, $actor->id, 'course_change_approved',
				$old_registration->status, 'WITHDRAWN', $remarks);
			$this->write_audit($new_registration_id, $actor->id, 'course_change_enrolled',
				$old_new_status, 'APPROVED', $remarks);
		}

		if ($this->db->trans_status() === FALSE)
		{
			return $this->rollback_error('The request decision could not be saved. Please try again.');
		}

		$this->db->trans_commit();
		return array(
			'ok' => TRUE,
			'message' => ($decision === 'approve') ? 'Change request approved.' : 'Change request rejected.'
		);
	}

	public function audit_history($registration_id)
	{
		return $this->db
			->select('a.*, u.username')
			->from('registration_audit a')
			->join('users u', 'u.id = a.actor_user_id', 'left')
			->where('a.registration_id', (int) $registration_id)
			->order_by('a.created_at')
			->get()->result();
	}

	private function evaluate_offering($student, $offering_id, $exclude_registration_id = 0, $lock = FALSE)
	{
		$student_id = isset($student->student_id)
			? (int) $student->student_id
			: (int) $student->id;

		if ($lock)
		{
			$this->db->query('SELECT id FROM course_offerings WHERE id = ? FOR UPDATE', array((int) $offering_id));
		}

		$offering = $this->db
			->select('o.*, c.is_active AS course_active, c.code AS course_code, c.title AS course_title,
				cc.course_type, cc.elective_group, cc.max_group_selections, cc.allow_retake,
				cu.programme_id, cu.is_active AS curriculum_active, p.department_id AS programme_department_id,
				p.is_active AS programme_active, sem.curriculum_id AS semester_curriculum_id,
				s.is_active AS session_active')
			->from('course_offerings o')
			->join('courses c', 'c.id = o.course_id')
			->join('curriculum_courses cc', 'cc.curriculum_id = o.curriculum_id
				AND cc.semester_id = o.semester_id AND cc.course_id = o.course_id')
			->join('curricula cu', 'cu.id = o.curriculum_id')
			->join('programmes p', 'p.id = cu.programme_id')
			->join('semesters sem', 'sem.id = o.semester_id')
			->join('academic_sessions s', 's.id = o.session_id')
			->where('o.id', (int) $offering_id)
			->get()->row();

		if ( ! $offering)
		{
			return array('ok' => FALSE, 'message' => 'The selected course offering does not exist in the approved curriculum.');
		}
		if ($student->academic_status !== 'ACTIVE')
		{
			return array('ok' => FALSE, 'message' => 'Your academic status does not permit course registration.');
		}
		if ((int) $student->curriculum_id !== (int) $offering->curriculum_id
			|| (int) $student->programme_id !== (int) $offering->programme_id
			|| (int) $student->department_id !== (int) $offering->programme_department_id
			|| (int) $student->batch_year !== (int) $this->curriculum_batch($offering->curriculum_id)
			|| (int) $offering->semester_curriculum_id !== (int) $offering->curriculum_id)
		{
			return array('ok' => FALSE, 'message' => 'This offering does not match your programme, department, batch, curriculum, or semester.');
		}
		if ( ! $offering->course_active || ! $offering->curriculum_active || ! $offering->programme_active || ! $offering->session_active)
		{
			return array('ok' => FALSE, 'message' => 'The course, curriculum, programme, or academic session is inactive.');
		}
		if ($offering->status !== 'OPEN'
			|| $this->db->query('SELECT NOW() BETWEEN ? AND ? AS allowed',
				array($offering->registration_open_at, $offering->registration_close_at))->row()->allowed != 1)
		{
			return array('ok' => FALSE, 'message' => 'Registration is not currently open for this offering.');
		}

		$missing_prerequisites = $this->db->query(
			'SELECT COUNT(*) AS missing FROM course_prerequisites cp
			 WHERE cp.course_id = ? AND NOT EXISTS (
				SELECT 1 FROM course_history h
				WHERE h.student_id = ? AND h.course_id = cp.prerequisite_course_id
					AND h.outcome = \'PASSED\')',
			array((int) $offering->course_id, $student_id)
		)->row()->missing;
		if ((int) $missing_prerequisites > 0)
		{
			return array('ok' => FALSE, 'message' => 'Complete all prerequisite courses before registering.');
		}

		if ( ! $offering->allow_retake)
		{
			$passed = $this->db->where(array(
				'student_id' => $student_id,
				'course_id' => (int) $offering->course_id,
				'outcome' => 'PASSED'
			))->count_all_results('course_history');
			if ($passed > 0)
			{
				return array('ok' => FALSE, 'message' => 'You have already passed this course and may not register for it again.');
			}
		}

		$duplicate = $this->db->query(
			'SELECT r.id FROM registrations r
			 JOIN course_offerings other ON other.id = r.offering_id
			 WHERE r.student_id = ? AND r.status IN (\'PENDING\', \'APPROVED\')
				AND other.course_id = ? AND other.session_id = ? AND other.semester_id = ?
				AND r.id <> ? LIMIT 1',
			array(
				$student_id,
				(int) $offering->course_id,
				(int) $offering->session_id,
				(int) $offering->semester_id,
				(int) $exclude_registration_id
			)
		)->row();
		if ($duplicate)
		{
			return array('ok' => FALSE, 'message' => 'You may register for a course only once per session and semester, regardless of section.');
		}

		if ($offering->elective_group !== NULL && $offering->elective_group !== '')
		{
			$group_count = $this->db->query(
				'SELECT COUNT(DISTINCT r.id) AS selected FROM registrations r
				 JOIN course_offerings other ON other.id = r.offering_id
				 JOIN curriculum_courses other_cc ON other_cc.curriculum_id = other.curriculum_id
					AND other_cc.semester_id = other.semester_id AND other_cc.course_id = other.course_id
				 WHERE r.student_id = ? AND r.status IN (\'PENDING\', \'APPROVED\')
					AND other.session_id = ? AND other.semester_id = ?
					AND other_cc.curriculum_id = ? AND other_cc.elective_group = ?
					AND r.id <> ?',
				array(
					$student_id,
					(int) $offering->session_id,
					(int) $offering->semester_id,
					(int) $offering->curriculum_id,
					$offering->elective_group,
					(int) $exclude_registration_id
				)
			)->row()->selected;
			if ((int) $group_count >= (int) $offering->max_group_selections)
			{
				return array('ok' => FALSE, 'message' => 'The maximum number of selections for this elective group has been reached.');
			}
		}

		$occupied = $this->active_seat_count($offering_id);
		if ($occupied >= (int) $offering->capacity)
		{
			return array('ok' => FALSE, 'message' => 'This offering has reached its capacity.');
		}

		return array('ok' => TRUE, 'offering' => $offering, 'seats_taken' => $occupied);
	}

	private function active_seat_count($offering_id)
	{
		return (int) $this->db
			->where('offering_id', (int) $offering_id)
			->where_in('status', array('PENDING', 'APPROVED'))
			->count_all_results('registrations');
	}

	private function curriculum_batch($curriculum_id)
	{
		$row = $this->db->select('batch_year')->get_where('curricula', array('id' => (int) $curriculum_id))->row();
		return $row ? $row->batch_year : 0;
	}

	private function write_audit($registration_id, $actor_user_id, $action, $old_status, $new_status, $remarks)
	{
		$this->db->insert('registration_audit', array(
			'registration_id' => (int) $registration_id,
			'actor_user_id' => $actor_user_id ? (int) $actor_user_id : NULL,
			'action' => $action,
			'old_status' => $old_status,
			'new_status' => $new_status,
			'remarks' => $remarks
		));
	}

	private function rollback_error($message)
	{
		$this->db->trans_rollback();
		return array('ok' => FALSE, 'message' => $message);
	}
}
