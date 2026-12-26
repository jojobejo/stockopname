<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'controllers/admin/C_Stockopname.php';

class C_Stockopname_hasil extends C_Stockopname
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->is_superadmin()) { show_error('Modul hasil dan adjustment opname khusus Superadmin.', 403); exit; }
        $this->load->model('admin/M_Stockopname_hasil', 'hasil');
    }

    private function respond($status, $message, $data = [])
    {
        return $this->output->set_content_type('application/json')->set_output(json_encode(['status'=>$status, 'message'=>$message, 'data'=>$data,
            'csrf'=>$this->config->item('csrf_protection') ? ['name'=>$this->security->get_csrf_token_name(), 'hash'=>$this->security->get_csrf_hash()] : null]));
    }

    private function mutationAllowed()
    {
        $token = (string)$this->session->userdata('hasil_action_token');
        if (strtoupper($this->input->method(true)) !== 'POST' || $token === '' || !hash_equals($token, (string)$this->input->post('action_token'))) {
            $this->output->set_status_header(403);
            $this->respond(false, 'Sesi tindakan tidak valid. Muat ulang halaman.');
            return false;
        }
        return true;
    }

    private function run($callback)
    {
        $debug = $this->db->db_debug; $this->db->db_debug = false;
        try {
            if (!$this->hasil->ready()) throw new RuntimeException('Tabel hasil belum tersedia. Jalankan database/sql/20261226_hasil_opname.sql.');
            return $callback();
        } catch (InvalidArgumentException $e) { return $this->respond(false, $e->getMessage()); }
        catch (Throwable $e) {
            log_message('error', 'Hasil opname: '.$e->getMessage());
            return $this->respond(false, $e instanceof RuntimeException ? $e->getMessage() : 'Pemrosesan hasil gagal. Periksa log aplikasi.');
        } finally { $this->db->db_debug = $debug; }
    }

    public function index()
    {
        $data = ['page_title'=>'KARISMA ERP - Adjustment Opname'];
        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/admin/stockopname_adjustment.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function batches()
    {
        return $this->run(function () { return $this->respond(true, 'Daftar hasil opname.', $this->hasil->batches()); });
    }

    public function result()
    {
        return $this->run(function () { return $this->respond(true, 'Result hasil opname.', $this->hasil->result((int)$this->input->get('id'))); });
    }

    public function rows()
    {
        return $this->run(function () {
            return $this->output->set_content_type('application/json')->set_output(json_encode(
                $this->hasil->datatable((int)$this->input->get('id'), $this->input->get(null, true) ?: [])));
        });
    }

    public function save()
    {
        if (!$this->mutationAllowed()) return;
        $name = trim((string)$this->input->post('nama', true));
        if ($name === '' || mb_strlen($name) > 150) return $this->respond(false, 'Nama hasil wajib diisi, maksimal 150 karakter.');
        return $this->run(function () use ($name) {
            $data = $this->hasil->saveAwal($name, (string)$this->session->userdata('username'), $this->stockopname);
            return $this->respond(true, 'Hasil awal tersimpan: input opname, master buku, dan master pending.', $data);
        });
    }

    public function import()
    {
        if (!$this->mutationAllowed()) return;
        return $this->run(function () {
            $file = $_FILES['file'] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) ||
                strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'xlsx' || $file['size'] > 5 * 1024 * 1024) {
                throw new InvalidArgumentException('Unggah file .xlsx yang valid, maksimal 5 MB.');
            }
            $this->load->library('Stockopname_adjustment_excel');
            $rows = $this->stockopname_adjustment_excel->parse($file['tmp_name']);
            $data = $this->hasil->importAdjustment((int)$this->input->post('awal_id'), $rows, $file['name'], (string)$this->session->userdata('username'));
            return $this->respond(true, 'Import adjustment berhasil: '.count($rows).' baris. Result menggunakan stok buku hasil awal yang dipilih.', $data);
        });
    }

    public function template()
    {
        $this->load->library('Stockopname_adjustment_excel');
        $this->load->library('Stockopname_qty_zero_excel');
        $path = $this->stockopname_qty_zero_excel->create($this->stockopname_adjustment_excel->headers, [], 'Adjustment Opname', true);
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template-adjustment-opname.xlsx"');
        header('Content-Length: '.filesize($path));
        try { readfile($path); } finally { unlink($path); }
        exit;
    }
}
