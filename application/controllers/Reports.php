<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reports extends MY_Controller
{
	public $reports_model;

	public function __construct()
	{
		parent::__construct();
		$this->require_role(array('ADMIN', 'APPROVER'));
		$this->load->model('Reports_model', 'reports_model');
	}

	public function index()
	{
		$filters = $this->read_filters();
		$department_id = ($this->current_user->role === 'APPROVER')
			? (int) $this->current_user->department_id
			: NULL;
		$rows = $this->reports_model->registrations($filters, $department_id);
		$counts = array('PENDING' => 0, 'APPROVED' => 0, 'REJECTED' => 0, 'WITHDRAWN' => 0);
		foreach ($rows as $row)
		{
			$counts[$row->status]++;
		}

		$this->render('reports/dashboard', array(
			'page_title' => 'Registration reports',
			'active_nav' => 'reports',
			'filters' => $filters,
			'filter_options' => $this->reports_model->filter_options(),
			'rows' => $rows,
			'counts' => $counts
		));
	}

	public function csv()
	{
		$filters = $this->read_filters();
		$department_id = ($this->current_user->role === 'APPROVER')
			? (int) $this->current_user->department_id
			: NULL;
		$rows = $this->reports_model->registrations($filters, $department_id);

		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename="course-registrations.csv"');
		$stream = fopen('php://output', 'w');
		if ($stream === FALSE)
		{
			show_error('Unable to generate the report file.', 500);
		}

		fputcsv($stream, array(
			'Student number', 'Student name', 'Department', 'Programme', 'Batch',
			'Session', 'Semester', 'Course code', 'Course title', 'Category',
			'Credits', 'Section', 'Status', 'Submitted at', 'Reviewed at',
			'Reviewer', 'Remarks'
		));
		foreach ($rows as $row)
		{
			fputcsv($stream, array_map(array($this, 'safe_csv_value'), array(
				$row->student_number, $row->student_name, $row->department_name,
				$row->programme_name, $row->batch_year, $row->session_name,
				$row->semester_name, $row->course_code, $row->course_title,
				$row->category, $row->credits, $row->section, $row->status,
				$row->submitted_at, $row->reviewed_at, $row->reviewer, $row->remarks
			)));
		}
		fclose($stream);
		exit;
	}

	private function read_filters()
	{
		$filters = array();
		foreach (array('session_id', 'programme_id', 'batch_year', 'semester_id', 'course_id') as $key)
		{
			$value = $this->input->get($key, TRUE);
			$filters[$key] = ($value !== NULL && ctype_digit((string) $value)) ? (int) $value : 0;
		}

		$status = $this->input->get('status', TRUE);
		$allowed_statuses = array('PENDING', 'APPROVED', 'REJECTED', 'WITHDRAWN');
		$filters['status'] = in_array($status, $allowed_statuses, TRUE) ? $status : '';
		$section = trim((string) $this->input->get('section', TRUE));
		$filters['section'] = (strlen($section) <= 30) ? $section : '';
		return $filters;
	}

	public function safe_csv_value($value)
	{
		$value = (string) $value;
		return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) ? "'".$value : $value;
	}
}
