<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Registration extends MY_Controller
{
	public $registration_model;

	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('STUDENT'));
		if (empty($this->current_user->student_id))
		{
			show_error('This account is not linked to a student record.', 403);
		}
		$this->load->model('Registration_model', 'registration_model');
	}

	public function index()
	{
		$registrations = $this->registration_model->student_registrations($this->current_user->student_id);
		$targets = array();
		$audit_history = array();
		foreach ($registrations as $registration)
		{
			$targets[$registration->id] = $this->registration_model->change_targets(
				$this->current_user,
				$registration->id
			);
			$audit_history[$registration->id] = $this->registration_model->audit_history($registration->id);
		}

		$this->render('registration/dashboard', array(
			'page_title' => 'Course registration',
			'active_nav' => 'registration',
			'offerings' => $this->registration_model->eligible_offerings($this->current_user),
			'registrations' => $registrations,
			'change_targets' => $targets,
			'audit_history' => $audit_history
		));
	}

	public function register($offering_id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Method not allowed.', 405);
		}

		$result = $this->registration_model->register_for_offering(
			$this->current_user,
			(int) $offering_id,
			$this->current_user->id
		);
		$this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
		redirect('registration');
	}

	public function request_change($registration_id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Method not allowed.', 405);
		}

		$this->form_validation->set_rules('request_type', 'Request type', 'required|in_list[WITHDRAW,CHANGE]');
		$this->form_validation->set_rules('reason', 'Reason', 'required|trim|min_length[5]|max_length[1000]');
		$type = $this->input->post('request_type', TRUE);
		if ($type === 'CHANGE')
		{
			$this->form_validation->set_rules('target_offering_id', 'Replacement course', 'required|integer|greater_than[0]');
		}

		if ( ! $this->form_validation->run())
		{
			$this->session->set_flashdata('error', trim(strip_tags(validation_errors(' ', ' '))));
			redirect('registration');
		}

		$result = $this->registration_model->create_change_request(
			$this->current_user,
			(int) $registration_id,
			$type,
			($type === 'CHANGE') ? (int) $this->input->post('target_offering_id') : NULL,
			$this->input->post('reason', TRUE),
			$this->current_user->id
		);
		$this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
		redirect('registration');
	}
}
