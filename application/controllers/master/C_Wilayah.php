<?php
defined('BASEPATH') or exit('No direct script access allowed');

class C_Wilayah extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('logged_in')) { redirect('Auth'); exit; }
        $username = strtolower(trim((string)$this->session->userdata('username')));
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        if ($username !== 'superadmin' && $jobdesk !== 'SUPERADMIN') {
            show_error('Konfigurasi wilayah hanya dapat diakses oleh Superadmin.', 403);
            exit;
        }
        $this->load->model('master/M_Wilayah', 'wilayahModel');
    }

    public function index()
    {
        if (!$this->session->userdata('wilayah_action_token')) {
            $this->session->set_userdata('wilayah_action_token', bin2hex(random_bytes(32)));
        }
        $data = [
            'page_title' => 'Konfigurasi Wilayah',
            'wilayah' => $this->wilayahModel->all(),
            'supervisors' => $this->wilayahModel->supervisors(),
            'checkers' => $this->wilayahModel->checkers(),
            'action_token' => $this->session->userdata('wilayah_action_token'),
            'checker_draft' => $this->session->flashdata('checker_draft') ?: [],
        ];
        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/master/wilayah/index.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    private function valid_post()
    {
        if (strtoupper($this->input->method(true)) !== 'POST') {
            show_error('Gunakan metode POST.', 405); return false;
        }
        $token = (string)$this->session->userdata('wilayah_action_token');
        $postedToken = $this->input->post('action_token');
        if ($token === '' || !is_string($postedToken) || !hash_equals($token, $postedToken)) {
            show_error('Token formulir tidak valid. Muat ulang halaman.', 403); return false;
        }
        return true;
    }

    public function save()
    {
        if (!$this->valid_post()) return;
        $id = trim((string)$this->input->post('id'));
        $name = trim((string)$this->input->post('nama_wilayah'));
        $error = $this->wilayahModel->save($id, $name);
        $this->session->set_flashdata($error ? 'wilayah_error' : 'wilayah_success', $error ?: 'Wilayah berhasil disimpan.');
        redirect('master/wilayah');
    }

    public function save_supervisor()
    {
        if (!$this->valid_post()) return;
        $error = $this->wilayahModel->save_supervisor(
            $this->input->post('supervisor_id'),
            $this->input->post('wilayah_ids'),
            $this->input->post('original_coverage')
        );
        $this->session->set_flashdata($error ? 'wilayah_error' : 'wilayah_success', $error ?: 'Cakupan wilayah supervisor berhasil disimpan.');
        redirect('master/wilayah#cakupan-supervisor');
    }

    public function save_checker()
    {
        if (!$this->valid_post()) return;
        $error = $this->wilayahModel->save_checker(
            $this->input->post('checker_id'),
            $this->input->post('tim'),
            $this->input->post('wilayah'),
            $this->input->post('original_tim'),
            $this->input->post('original_wilayah')
        );
        $this->session->set_flashdata($error ? 'wilayah_error' : 'wilayah_success', $error ?: 'Penugasan checker berhasil disimpan. Checker perlu logout dan login ulang.');
        redirect('master/wilayah#penugasan-checker');
    }

    public function create_checker()
    {
        if (!$this->valid_post()) return;
        $input = [];
        foreach (['nm_karyawan', 'username', 'tim', 'wilayah'] as $key) {
            $value = $this->input->post($key);
            $input[$key] = is_scalar($value) ? (string)$value : '';
        }
        $result = $this->wilayahModel->create_checker($input);
        if ($result['error']) {
            $this->session->set_flashdata('checker_draft', $input);
            $this->session->set_flashdata('wilayah_error', $result['error']);
        } else {
            $this->session->set_flashdata('wilayah_success', 'Akun checker ' . $result['username'] . ' berhasil dibuat. Password awal: 1234.');
        }
        redirect('master/wilayah#penugasan-checker');
    }
}
