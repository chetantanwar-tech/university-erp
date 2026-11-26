<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller
{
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
	}

	public function index()
	{
		$this->login();
	}

	public function login()
	{
		if ($this->session->userdata('user_id'))
		{
			redirect($this->dashboard_route($this->session->userdata('role')));
		}

		$error = NULL;
		if ($this->input->method(TRUE) === 'POST')
		{
			$this->form_validation->set_rules('username', 'Username', 'required|trim|max_length[80]');
			$this->form_validation->set_rules('password', 'Password', 'required');

			if ($this->form_validation->run())
			{
				$user = $this->user_model->authenticate($this->input->post('username', TRUE));
				if ($user && $user->is_active && password_verify($this->input->post('password'), $user->password_hash))
				{
					$this->session->sess_regenerate(TRUE);
					$this->session->set_userdata(array(
						'user_id' => (int) $user->id,
						'role' => $user->role
					));
					redirect($this->dashboard_route($user->role));
				}

				$error = 'The username or password is incorrect, or the account is inactive.';
			}
		}

		$this->load->view('auth/login', array('error' => $error));
	}

	public function logout()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Method not allowed.', 405);
		}

		$this->session->sess_destroy();
		redirect('auth/login');
	}

	private function dashboard_route($role)
	{
		switch ($role)
		{
			case 'ADMIN':
				return 'admin';
			case 'APPROVER':
				return 'approvals';
			case 'STUDENT':
				return 'registration';
			default:
				return 'auth/login';
		}
	}
}
