<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin extends MY_Controller
{
	public $admin_model;

	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('ADMIN'));
		$this->load->model('Admin_model', 'admin_model');
	}

	public function index()
	{
		$data = $this->admin_model->setup_data();
		$data['page_title'] = 'Academic setup';
		$data['active_nav'] = 'admin';
		$this->render('admin/dashboard', $data);
	}

	public function save_department()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'code', 'label' => 'Department code', 'rules' => 'required|trim|max_length[20]'),
			array('field' => 'name', 'label' => 'Department name', 'rules' => 'required|trim|max_length[120]')
		))) return;
		$this->finish_save($this->admin_model->create_department(array(
			'code' => strtoupper($this->input->post('code', TRUE)),
			'name' => $this->input->post('name', TRUE)
		)));
	}

	public function save_programme()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'department_id', 'label' => 'Department', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'code', 'label' => 'Programme code', 'rules' => 'required|trim|max_length[20]'),
			array('field' => 'name', 'label' => 'Programme name', 'rules' => 'required|trim|max_length[150]'),
			array('field' => 'level', 'label' => 'Level', 'rules' => 'required|in_list[UG,PG,PHD]')
		))) return;
		$this->finish_save($this->admin_model->create_programme(array(
			'department_id' => (int) $this->input->post('department_id'),
			'code' => strtoupper($this->input->post('code', TRUE)),
			'name' => $this->input->post('name', TRUE),
			'level' => $this->input->post('level', TRUE),
			'is_active' => 1
		)));
	}

	public function save_session()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'name', 'label' => 'Session name', 'rules' => 'required|trim|max_length[30]'),
			array('field' => 'start_date', 'label' => 'Start date', 'rules' => 'required|callback_valid_date'),
			array('field' => 'end_date', 'label' => 'End date', 'rules' => 'required|callback_valid_date')
		))) return;
		$start = $this->input->post('start_date', TRUE);
		$end = $this->input->post('end_date', TRUE);
		if ($end < $start)
		{
			$this->session->set_flashdata('error', 'The academic session end date must be on or after its start date.');
			redirect('admin');
		}
		$this->finish_save($this->admin_model->create_session(array(
			'name' => $this->input->post('name', TRUE),
			'start_date' => $start,
			'end_date' => $end,
			'is_active' => 1
		)));
	}

	public function save_curriculum()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'programme_id', 'label' => 'Programme', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'batch_year', 'label' => 'Batch year', 'rules' => 'required|integer|greater_than[1990]|less_than[2100]'),
			array('field' => 'regulation', 'label' => 'Regulation', 'rules' => 'required|trim|max_length[40]'),
			array('field' => 'curriculum_type', 'label' => 'Curriculum type', 'rules' => 'required|in_list[NEP,NON_NEP]')
		))) return;
		$this->finish_save($this->admin_model->create_curriculum(array(
			'programme_id' => (int) $this->input->post('programme_id'),
			'batch_year' => (int) $this->input->post('batch_year'),
			'regulation' => $this->input->post('regulation', TRUE),
			'curriculum_type' => $this->input->post('curriculum_type', TRUE),
			'is_active' => 1
		)));
	}

	public function save_semester()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'curriculum_id', 'label' => 'Curriculum', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'semester_number', 'label' => 'Semester number', 'rules' => 'required|integer|greater_than[0]|less_than[21]'),
			array('field' => 'name', 'label' => 'Semester name', 'rules' => 'required|trim|max_length[40]')
		))) return;
		$this->finish_save($this->admin_model->create_semester(array(
			'curriculum_id' => (int) $this->input->post('curriculum_id'),
			'semester_number' => (int) $this->input->post('semester_number'),
			'name' => $this->input->post('name', TRUE)
		)));
	}

	public function save_course()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'code', 'label' => 'Course code', 'rules' => 'required|trim|max_length[30]'),
			array('field' => 'title', 'label' => 'Course title', 'rules' => 'required|trim|max_length[180]'),
			array('field' => 'category', 'label' => 'Course category', 'rules' => 'required|in_list[THEORY,PRACTICAL,LABORATORY,PROJECT]'),
			array('field' => 'credits', 'label' => 'Credits', 'rules' => 'required|numeric|greater_than[0]|less_than[100]')
		))) return;
		$this->finish_save($this->admin_model->create_course(array(
			'code' => strtoupper($this->input->post('code', TRUE)),
			'title' => $this->input->post('title', TRUE),
			'category' => $this->input->post('category', TRUE),
			'credits' => (float) $this->input->post('credits'),
			'is_active' => 1
		)));
	}

	public function save_mapping()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'curriculum_id', 'label' => 'Curriculum', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'semester_id', 'label' => 'Semester', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'course_id', 'label' => 'Course', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'course_type', 'label' => 'Course type', 'rules' => 'required|in_list[CORE,ELECTIVE,OPEN_ELECTIVE,ADDITIONAL]'),
			array('field' => 'elective_group', 'label' => 'Elective group', 'rules' => 'trim|max_length[60]'),
			array('field' => 'max_group_selections', 'label' => 'Maximum group selections', 'rules' => 'required|integer|greater_than[0]|less_than[20]')
		))) return;
		$group = trim($this->input->post('elective_group', TRUE));
		$this->finish_save($this->admin_model->create_curriculum_course(array(
			'curriculum_id' => (int) $this->input->post('curriculum_id'),
			'semester_id' => (int) $this->input->post('semester_id'),
			'course_id' => (int) $this->input->post('course_id'),
			'course_type' => $this->input->post('course_type', TRUE),
			'elective_group' => ($group === '') ? NULL : $group,
			'max_group_selections' => (int) $this->input->post('max_group_selections'),
			'allow_retake' => (int) ($this->input->post('allow_retake') === '1')
		)));
	}

	public function save_prerequisite()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'course_id', 'label' => 'Course', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'prerequisite_course_id', 'label' => 'Prerequisite course', 'rules' => 'required|integer|greater_than[0]')
		))) return;
		$this->finish_save($this->admin_model->create_prerequisite(
			(int) $this->input->post('course_id'),
			(int) $this->input->post('prerequisite_course_id')
		));
	}

	public function save_offering()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'curriculum_id', 'label' => 'Curriculum', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'session_id', 'label' => 'Academic session', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'semester_id', 'label' => 'Semester', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'course_id', 'label' => 'Course', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'section', 'label' => 'Section', 'rules' => 'required|trim|max_length[30]'),
			array('field' => 'capacity', 'label' => 'Capacity', 'rules' => 'required|integer|greater_than[0]|less_than[10000]'),
			array('field' => 'registration_open_at', 'label' => 'Registration opens', 'rules' => 'required|callback_valid_datetime'),
			array('field' => 'registration_close_at', 'label' => 'Registration closes', 'rules' => 'required|callback_valid_datetime'),
			array('field' => 'change_deadline', 'label' => 'Change deadline', 'rules' => 'required|callback_valid_datetime'),
			array('field' => 'status', 'label' => 'Status', 'rules' => 'required|in_list[DRAFT,OPEN,CLOSED,CANCELLED]')
		))) return;

		$open = $this->normalize_datetime($this->input->post('registration_open_at', TRUE));
		$close = $this->normalize_datetime($this->input->post('registration_close_at', TRUE));
		$deadline = $this->normalize_datetime($this->input->post('change_deadline', TRUE));
		if ($open >= $close || $deadline < $close)
		{
			$this->session->set_flashdata('error', 'Registration must close after it opens, and the change deadline must not precede registration close.');
			redirect('admin');
		}

		$this->finish_save($this->admin_model->create_offering(array(
			'curriculum_id' => (int) $this->input->post('curriculum_id'),
			'session_id' => (int) $this->input->post('session_id'),
			'semester_id' => (int) $this->input->post('semester_id'),
			'course_id' => (int) $this->input->post('course_id'),
			'section' => $this->input->post('section', TRUE),
			'capacity' => (int) $this->input->post('capacity'),
			'registration_open_at' => $open,
			'registration_close_at' => $close,
			'change_deadline' => $deadline,
			'status' => $this->input->post('status', TRUE)
		)));
	}

	public function save_student()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'username', 'label' => 'Username', 'rules' => 'required|trim|alpha_dash|min_length[4]|max_length[80]'),
			array('field' => 'password', 'label' => 'Password', 'rules' => 'required|min_length[10]|max_length[100]'),
			array('field' => 'student_number', 'label' => 'Student number', 'rules' => 'required|trim|max_length[40]'),
			array('field' => 'full_name', 'label' => 'Full name', 'rules' => 'required|trim|max_length[160]'),
			array('field' => 'department_id', 'label' => 'Department', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'programme_id', 'label' => 'Programme', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'curriculum_id', 'label' => 'Curriculum', 'rules' => 'required|integer|greater_than[0]'),
			array('field' => 'batch_year', 'label' => 'Batch year', 'rules' => 'required|integer|greater_than[1990]|less_than[2100]')
		))) return;

		$this->finish_save($this->admin_model->create_student(
			array(
				'username' => $this->input->post('username', TRUE),
				'password_hash' => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
				'role' => 'STUDENT',
				'department_id' => (int) $this->input->post('department_id'),
				'is_active' => 1
			),
			array(
				'student_number' => $this->input->post('student_number', TRUE),
				'full_name' => $this->input->post('full_name', TRUE),
				'department_id' => (int) $this->input->post('department_id'),
				'programme_id' => (int) $this->input->post('programme_id'),
				'curriculum_id' => (int) $this->input->post('curriculum_id'),
				'batch_year' => (int) $this->input->post('batch_year'),
				'academic_status' => 'ACTIVE'
			)
		));
	}

	public function save_approver()
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'username', 'label' => 'Username', 'rules' => 'required|trim|alpha_dash|min_length[4]|max_length[80]'),
			array('field' => 'password', 'label' => 'Password', 'rules' => 'required|min_length[10]|max_length[100]'),
			array('field' => 'department_id', 'label' => 'Department', 'rules' => 'required|integer|greater_than[0]')
		))) return;
		$this->finish_save($this->admin_model->create_approver(array(
			'username' => $this->input->post('username', TRUE),
			'password_hash' => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
			'department_id' => (int) $this->input->post('department_id'),
			'is_active' => 1
		)));
	}

	public function update_offering($offering_id = 0)
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'capacity', 'label' => 'Capacity', 'rules' => 'required|integer|greater_than[0]|less_than[10000]'),
			array('field' => 'registration_open_at', 'label' => 'Registration opens', 'rules' => 'required|callback_valid_datetime'),
			array('field' => 'registration_close_at', 'label' => 'Registration closes', 'rules' => 'required|callback_valid_datetime'),
			array('field' => 'change_deadline', 'label' => 'Change deadline', 'rules' => 'required|callback_valid_datetime'),
			array('field' => 'status', 'label' => 'Status', 'rules' => 'required|in_list[DRAFT,OPEN,CLOSED,CANCELLED]')
		))) return;

		$open = $this->normalize_datetime($this->input->post('registration_open_at', TRUE));
		$close = $this->normalize_datetime($this->input->post('registration_close_at', TRUE));
		$deadline = $this->normalize_datetime($this->input->post('change_deadline', TRUE));
		if ($open >= $close || $deadline < $close)
		{
			$this->session->set_flashdata('error', 'Registration must close after it opens, and the change deadline must not precede registration close.');
			redirect('admin');
		}

		$this->finish_save($this->admin_model->update_offering((int) $offering_id, array(
			'capacity' => (int) $this->input->post('capacity'),
			'registration_open_at' => $open,
			'registration_close_at' => $close,
			'change_deadline' => $deadline,
			'status' => $this->input->post('status', TRUE)
		)));
	}

	public function update_student_status($student_id = 0)
	{
		if ( ! $this->post_with_rules(array(
			array('field' => 'academic_status', 'label' => 'Academic status', 'rules' => 'required|in_list[ACTIVE,INACTIVE,SUSPENDED,GRADUATED,WITHDRAWN]')
		))) return;

		$this->finish_save($this->admin_model->update_student_status(
			(int) $student_id,
			$this->input->post('academic_status', TRUE)
		));
	}

	public function valid_date($value)
	{
		return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
			&& date('Y-m-d', strtotime($value)) === $value;
	}

	public function valid_datetime($value)
	{
		return $this->normalize_datetime($value) !== FALSE;
	}

	private function post_with_rules($rules)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Method not allowed.', 405);
		}
		$this->form_validation->set_rules($rules);
		if ($this->form_validation->run())
		{
			return TRUE;
		}

		$this->session->set_flashdata('error', trim(strip_tags(validation_errors(' ', ' '))));
		redirect('admin');
		return FALSE;
	}

	private function normalize_datetime($value)
	{
		$date = DateTime::createFromFormat('Y-m-d\TH:i', $value);
		if ( ! $date)
		{
			return FALSE;
		}
		$errors = DateTime::getLastErrors();
		if ($errors && ($errors['warning_count'] || $errors['error_count']))
		{
			return FALSE;
		}
		return $date->format('Y-m-d H:i:s');
	}

	private function finish_save($saved)
	{
		$this->session->set_flashdata(
			$saved ? 'success' : 'error',
			$saved ? 'Academic data was saved.' : 'The record was not saved. Check for duplicate values and verify the selected records belong together.'
		);
		redirect('admin');
	}
}
