<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model
{
	public function authenticate($username)
	{
		return $this->db->get_where('users', array('username' => $username))->row();
	}

	public function get_by_id($user_id)
	{
		return $this->db
			->select('u.id, u.username, u.role, u.department_id, u.is_active,
				s.id AS student_id, s.student_number, s.full_name, s.programme_id,
				s.curriculum_id, s.batch_year, s.academic_status')
			->from('users u')
			->join('students s', 's.user_id = u.id', 'left')
			->where('u.id', (int) $user_id)
			->get()
			->row();
	}
}
