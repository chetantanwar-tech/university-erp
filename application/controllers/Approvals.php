<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Approvals extends MY_Controller
{
	public $registration_model;

	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('ADMIN', 'APPROVER'));
		$this->load->model('Registration_model', 'registration_model');
	}

	public function index()
	{
		$department_id = ($this->current_user->role === 'APPROVER')
			? (int) $this->current_user->department_id
			: NULL;

		$this->render('approvals/dashboard', array(
			'page_title' => 'Approvals',
			'active_nav' => 'approvals',
			'registrations' => $this->registration_model->pending_registrations($department_id),
			'requests' => $this->registration_model->pending_requests($department_id)
		));
	}

	public function review_registration($registration_id = 0)
	{
		$this->require_post();
		$this->form_validation->set_rules('decision', 'Decision', 'required|in_list[approve,reject]');
		$this->form_validation->set_rules('remarks', 'Remarks', 'trim|max_length[1000]');
		if ( ! $this->form_validation->run())
		{
			$this->fail_validation();
		}

		$decision = $this->input->post('decision', TRUE);
		$remarks = $this->input->post('remarks', TRUE);
		if ($decision === 'reject' && trim($remarks) === '')
		{
			$this->session->set_flashdata('error', 'A reason is required when rejecting a registration.');
			redirect('approvals');
		}

		$result = $this->registration_model->decide_registration(
			(int) $registration_id,
			$decision,
			$remarks,
			$this->current_user
		);
		$this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
		redirect('approvals');
	}

	public function review_request($request_id = 0)
	{
		$this->require_post();
		$this->form_validation->set_rules('decision', 'Decision', 'required|in_list[approve,reject]');
		$this->form_validation->set_rules('remarks', 'Remarks', 'trim|max_length[1000]');
		if ( ! $this->form_validation->run())
		{
			$this->fail_validation();
		}

		$decision = $this->input->post('decision', TRUE);
		$remarks = $this->input->post('remarks', TRUE);
		if ($decision === 'reject' && trim($remarks) === '')
		{
			$this->session->set_flashdata('error', 'A reason is required when rejecting a request.');
			redirect('approvals');
		}

		$result = $this->registration_model->decide_request(
			(int) $request_id,
			$decision,
			$remarks,
			$this->current_user
		);
		$this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
		redirect('approvals');
	}

	private function require_post()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Method not allowed.', 405);
		}
	}

	private function fail_validation()
	{
		$this->session->set_flashdata('error', trim(strip_tags(validation_errors(' ', ' '))));
		redirect('approvals');
	}
}
