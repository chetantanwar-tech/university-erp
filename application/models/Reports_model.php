<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reports_model extends CI_Model
{
	public function filter_options()
	{
		return array(
			'sessions' => $this->db->order_by('start_date', 'DESC')->get('academic_sessions')->result(),
			'programmes' => $this->db->order_by('name')->get('programmes')->result(),
			'semesters' => $this->db
				->select('s.id, s.name, s.semester_number, c.regulation, p.name AS programme_name')
				->from('semesters s')
				->join('curricula c', 'c.id = s.curriculum_id')
				->join('programmes p', 'p.id = c.programme_id')
				->order_by('p.name, s.semester_number')
				->get()->result(),
			'courses' => $this->db->order_by('code')->get('courses')->result()
		);
	}

	public function registrations($filters, $department_id = NULL)
	{
		$this->db
			->select('r.id, r.status, r.submitted_at, r.reviewed_at, r.remarks,
				st.student_number, st.full_name AS student_name, st.batch_year,
				p.name AS programme_name, d.name AS department_name,
				ses.name AS session_name, sem.name AS semester_name,
				c.code AS course_code, c.title AS course_title, c.category,
				c.credits, o.section, u.username AS reviewer')
			->from('registrations r')
			->join('students st', 'st.id = r.student_id')
			->join('programmes p', 'p.id = st.programme_id')
			->join('departments d', 'd.id = st.department_id')
			->join('course_offerings o', 'o.id = r.offering_id')
			->join('academic_sessions ses', 'ses.id = o.session_id')
			->join('semesters sem', 'sem.id = o.semester_id')
			->join('courses c', 'c.id = o.course_id')
			->join('users u', 'u.id = r.reviewed_by', 'left')
			->order_by('ses.start_date', 'DESC')
			->order_by('st.student_number')
			->order_by('c.code');

		if ($department_id !== NULL)
		{
			$this->db->where('st.department_id', (int) $department_id);
		}
		if ( ! empty($filters['session_id']))
		{
			$this->db->where('o.session_id', (int) $filters['session_id']);
		}
		if ( ! empty($filters['programme_id']))
		{
			$this->db->where('st.programme_id', (int) $filters['programme_id']);
		}
		if ( ! empty($filters['batch_year']))
		{
			$this->db->where('st.batch_year', (int) $filters['batch_year']);
		}
		if ( ! empty($filters['semester_id']))
		{
			$this->db->where('o.semester_id', (int) $filters['semester_id']);
		}
		if ( ! empty($filters['course_id']))
		{
			$this->db->where('o.course_id', (int) $filters['course_id']);
		}
		if ( ! empty($filters['section']))
		{
			$this->db->where('o.section', $filters['section']);
		}
		if ( ! empty($filters['status']))
		{
			$this->db->where('r.status', $filters['status']);
		}

		return $this->db->get()->result();
	}
}
