<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_model extends CI_Model
{
	public function setup_data()
	{
		return array(
			'departments' => $this->db->order_by('name')->get('departments')->result(),
			'programmes' => $this->db
				->select('p.*, d.name AS department_name')
				->from('programmes p')
				->join('departments d', 'd.id = p.department_id')
				->order_by('p.name')
				->get()->result(),
			'sessions' => $this->db->order_by('start_date', 'DESC')->get('academic_sessions')->result(),
			'curricula' => $this->db
				->select('c.*, p.name AS programme_name')
				->from('curricula c')
				->join('programmes p', 'p.id = c.programme_id')
				->order_by('c.batch_year', 'DESC')
				->get()->result(),
			'semesters' => $this->db
				->select('s.*, c.regulation, c.batch_year, p.name AS programme_name')
				->from('semesters s')
				->join('curricula c', 'c.id = s.curriculum_id')
				->join('programmes p', 'p.id = c.programme_id')
				->order_by('p.name, c.batch_year, s.semester_number')
				->get()->result(),
			'courses' => $this->db->order_by('code')->get('courses')->result(),
			'offerings' => $this->db
				->select('o.*, c.code AS course_code, c.title AS course_title,
					s.name AS session_name, sem.name AS semester_name,
					p.name AS programme_name, cu.batch_year,
					(SELECT COUNT(*) FROM registrations r
					 WHERE r.offering_id = o.id AND r.status IN (\'PENDING\', \'APPROVED\')) AS seats_taken')
				->from('course_offerings o')
				->join('courses c', 'c.id = o.course_id')
				->join('academic_sessions s', 's.id = o.session_id')
				->join('semesters sem', 'sem.id = o.semester_id')
				->join('curricula cu', 'cu.id = o.curriculum_id')
				->join('programmes p', 'p.id = cu.programme_id')
				->order_by('s.start_date', 'DESC')
				->order_by('sem.semester_number')
				->get()->result(),
			'students' => $this->db
				->select('s.id, s.student_number, s.full_name, s.academic_status, u.username,
					p.name AS programme_name, s.batch_year')
				->from('students s')
				->join('users u', 'u.id = s.user_id')
				->join('programmes p', 'p.id = s.programme_id')
				->order_by('s.student_number')
				->get()->result()
		);
	}

	public function create_department($data)
	{
		return $this->insert_unique('departments', 'code', $data['code'], $data);
	}

	public function create_programme($data)
	{
		return $this->insert_unique('programmes', 'code', $data['code'], $data);
	}

	public function create_session($data)
	{
		return $this->insert_unique('academic_sessions', 'name', $data['name'], $data);
	}

	public function create_curriculum($data)
	{
		$exists = $this->db->where(array(
			'programme_id' => $data['programme_id'],
			'batch_year' => $data['batch_year'],
			'regulation' => $data['regulation']
		))->count_all_results('curricula');

		return ($exists === 0) ? $this->db->insert('curricula', $data) : FALSE;
	}

	public function create_semester($data)
	{
		$exists = $this->db->where(array(
			'curriculum_id' => $data['curriculum_id'],
			'semester_number' => $data['semester_number']
		))->count_all_results('semesters');

		return ($exists === 0) ? $this->db->insert('semesters', $data) : FALSE;
	}

	public function create_course($data)
	{
		return $this->insert_unique('courses', 'code', $data['code'], $data);
	}

	public function create_curriculum_course($data)
	{
		$curriculum = $this->db->get_where('curricula', array(
			'id' => (int) $data['curriculum_id'],
			'is_active' => 1
		))->row();
		$semester = $this->db->get_where('semesters', array(
			'id' => $data['semester_id'],
			'curriculum_id' => $data['curriculum_id']
		))->row();
		$course = $this->db->get_where('courses', array(
			'id' => (int) $data['course_id'],
			'is_active' => 1
		))->row();
		if ( ! $curriculum || ! $semester || ! $course)
		{
			return FALSE;
		}

		$exists = $this->db->where(array(
			'curriculum_id' => $data['curriculum_id'],
			'semester_id' => $data['semester_id'],
			'course_id' => $data['course_id']
		))->count_all_results('curriculum_courses');

		return ($exists === 0) ? $this->db->insert('curriculum_courses', $data) : FALSE;
	}

	public function create_prerequisite($course_id, $prerequisite_course_id)
	{
		if ((int) $course_id === (int) $prerequisite_course_id)
		{
			return FALSE;
		}

		$exists = $this->db->where(array(
			'course_id' => (int) $course_id,
			'prerequisite_course_id' => (int) $prerequisite_course_id
		))->count_all_results('course_prerequisites');

		return ($exists === 0) && $this->db->insert('course_prerequisites', array(
			'course_id' => (int) $course_id,
			'prerequisite_course_id' => (int) $prerequisite_course_id
		));
	}

	public function create_offering($data)
	{
		$curriculum = $this->db->get_where('curricula', array(
			'id' => (int) $data['curriculum_id'],
			'is_active' => 1
		))->row();
		$session = $this->db->get_where('academic_sessions', array(
			'id' => (int) $data['session_id'],
			'is_active' => 1
		))->row();
		$semester = $this->db->get_where('semesters', array(
			'id' => (int) $data['semester_id'],
			'curriculum_id' => (int) $data['curriculum_id']
		))->row();
		$course = $this->db->get_where('courses', array(
			'id' => (int) $data['course_id'],
			'is_active' => 1
		))->row();
		$mapping = $this->db->get_where('curriculum_courses', array(
			'curriculum_id' => $data['curriculum_id'],
			'semester_id' => $data['semester_id'],
			'course_id' => $data['course_id']
		))->row();
		if ( ! $curriculum || ! $session || ! $semester || ! $course || ! $mapping)
		{
			return FALSE;
		}

		$exists = $this->db->where(array(
			'session_id' => $data['session_id'],
			'curriculum_id' => $data['curriculum_id'],
			'semester_id' => $data['semester_id'],
			'course_id' => $data['course_id'],
			'section' => $data['section']
		))->count_all_results('course_offerings');

		return ($exists === 0) ? $this->db->insert('course_offerings', $data) : FALSE;
	}

	public function update_offering($offering_id, $data)
	{
		$this->db->trans_begin();
		$offering = $this->db->query(
			'SELECT id FROM course_offerings WHERE id = ? FOR UPDATE',
			array((int) $offering_id)
		)->row();
		if ( ! $offering)
		{
			$this->db->trans_rollback();
			return FALSE;
		}

		$occupied = $this->db
			->where('offering_id', (int) $offering_id)
			->where_in('status', array('PENDING', 'APPROVED'))
			->count_all_results('registrations');
		if ((int) $data['capacity'] < $occupied)
		{
			$this->db->trans_rollback();
			return FALSE;
		}

		$this->db->where('id', (int) $offering_id)->update('course_offerings', $data);
		if ($this->db->trans_status() === FALSE)
		{
			$this->db->trans_rollback();
			return FALSE;
		}

		$this->db->trans_commit();
		return TRUE;
	}

	public function update_student_status($student_id, $status)
	{
		if ( ! $this->db->get_where('students', array('id' => (int) $student_id))->row())
		{
			return FALSE;
		}

		return $this->db->where('id', (int) $student_id)->update('students', array(
			'academic_status' => $status
		));
	}

	public function create_student($user_data, $student_data)
	{
		$programme = $this->db->get_where('programmes', array(
			'id' => (int) $student_data['programme_id'],
			'department_id' => (int) $student_data['department_id'],
			'is_active' => 1
		))->row();
		$curriculum = $this->db->get_where('curricula', array(
			'id' => (int) $student_data['curriculum_id'],
			'programme_id' => (int) $student_data['programme_id'],
			'batch_year' => (int) $student_data['batch_year'],
			'is_active' => 1
		))->row();
		if ( ! $programme || ! $curriculum)
		{
			return FALSE;
		}

		if ($this->db->where('username', $user_data['username'])->count_all_results('users') > 0
			|| $this->db->where('student_number', $student_data['student_number'])->count_all_results('students') > 0)
		{
			return FALSE;
		}

		$this->db->trans_begin();
		$this->db->insert('users', $user_data);
		if ($this->db->trans_status() === FALSE)
		{
			$this->db->trans_rollback();
			return FALSE;
		}

		$student_data['user_id'] = $this->db->insert_id();
		$this->db->insert('students', $student_data);
		if ($this->db->trans_status() === FALSE)
		{
			$this->db->trans_rollback();
			return FALSE;
		}

		$this->db->trans_commit();
		return TRUE;
	}

	public function create_approver($data)
	{
		if ( ! $this->db->get_where('departments', array('id' => (int) $data['department_id']))->row())
		{
			return FALSE;
		}

		if ($this->db->where('username', $data['username'])->count_all_results('users') > 0)
		{
			return FALSE;
		}

		$data['role'] = 'APPROVER';
		return $this->db->insert('users', $data);
	}

	private function insert_unique($table, $key, $value, $data)
	{
		$exists = $this->db->where($key, $value)->count_all_results($table);
		return ($exists === 0) ? $this->db->insert($table, $data) : FALSE;
	}
}
