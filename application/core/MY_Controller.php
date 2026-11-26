<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller
{
	public $current_user;
	public $db;
	public $session;
	public $form_validation;
	public $user_model;

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->load->library(array('session', 'form_validation'));
		$this->load->helper(array('url', 'form'));
		$this->load->model('User_model', 'user_model');

		$user_id = $this->session->userdata('user_id');
		if (empty($user_id))
		{
			redirect('auth/login');
		}

		$this->current_user = $this->user_model->get_by_id($user_id);
		if (empty($this->current_user) || ! $this->current_user->is_active)
		{
			$this->session->sess_destroy();
			redirect('auth/login');
		}
	}

	protected function require_role($roles)
	{
		if ( ! in_array($this->current_user->role, $roles, TRUE))
		{
			show_error('You are not authorized to access this page.', 403);
		}
	}

	protected function render($view, $data = array())
	{
		$data['current_user'] = $this->current_user;
		$data['flash_success'] = $this->session->flashdata('success');
		$data['flash_error'] = $this->session->flashdata('error');
		$data['flash_warning'] = $this->session->flashdata('warning');
		$this->load->view('layouts/header', $data);
		$this->load->view($view, $data);
		$this->load->view('layouts/footer');
	}
}
