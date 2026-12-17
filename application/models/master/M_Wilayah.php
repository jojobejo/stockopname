<?php
defined('BASEPATH') or exit('No direct script access allowed');

class M_Wilayah extends CI_Model
{
    private $supervisorRoles = ['SUPERVISIOR_OPNAME', 'SUPERVISOR_OPNAME'];

    public function create_checker($input)
    {
        $error = function($message) { return ['error' => $message]; };
        foreach (['nm_karyawan', 'username', 'tim', 'wilayah'] as $key) {
            if (!isset($input[$key]) || !is_scalar($input[$key])) return $error('Nama, username, tim dan wilayah wajib diisi.');
        }
        $name = trim((string)$input['nm_karyawan']);
        $username = strtolower(trim((string)$input['username']));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) return $error('Nama checker wajib diisi, maksimal 100 karakter.');
        if (!preg_match('/^[a-z0-9][a-z0-9_]{1,49}$/D', $username)) return $error('Username 2–50 karakter, gunakan huruf kecil, angka atau garis bawah.');
        if (!$this->valid_integer($input['tim']) || !in_array((int)$input['tim'], [1,2], true)) return $error('Pilih Tim 1 atau Tim 2.');
        if (!$this->valid_integer($input['wilayah']) || !$this->db->where('id', (int)$input['wilayah'])->count_all_results('tb_wilayah')) return $error('Pilih wilayah yang tersedia.');
        $lock = 'so-checker-' . sha1($this->db->database . ':' . $username);
        $locked = $this->db->query('SELECT GET_LOCK(?, 5) AS acquired', [$lock])->row_array();
        if ((int)$locked['acquired'] !== 1) return $error('Akun sedang diproses. Silakan coba kembali.');
        try {
            foreach (['tb_karyawan', 'tb_users'] as $table) {
                if ($this->db->table_exists($table) && $this->db->field_exists('username', $table)
                    && $this->db->where('LOWER(TRIM(username)) =', $username)->count_all_results($table)) {
                    return $error('Username sudah digunakan. Pilih username lain.');
                }
            }
            $nik = 'SO' . bin2hex(random_bytes(10));
            $ok = $this->db->insert('tb_karyawan', [
                'nik' => $nik, 'nm_karyawan' => $name, 'username' => $username,
                'password' => password_hash('1234', PASSWORD_DEFAULT), 'departemen' => 'LOGISTIK',
                'jobdesk' => 'STOCKOPNAME', 'akses_lv' => 2, 'status' => 1,
                'tim' => (int)$input['tim'], 'wilayah' => (int)$input['wilayah'],
            ]);
            return $ok ? ['error' => null, 'id' => $this->db->insert_id(), 'username' => $username] : $error('Akun checker gagal dibuat.');
        } finally { $this->db->query('SELECT RELEASE_LOCK(?)', [$lock]); }
    }

    public function checkers()
    {
        return $this->db->select('id,username,nm_karyawan,tim,wilayah')->where('jobdesk', 'STOCKOPNAME')
            ->order_by('username', 'ASC')->get('tb_karyawan')->result_array();
    }

    private function valid_integer($value, $minimum = 1)
    {
        return (is_string($value) || is_int($value)) && ctype_digit((string)$value) && (int)$value >= $minimum;
    }

    public function save_checker($id, $team, $location, $originalTeam, $originalLocation)
    {
        if (!$this->valid_integer($id)) return 'Checker tidak valid.';
        if (!$this->valid_integer($team) || !in_array((int)$team, [1, 2], true)) return 'Pilih Tim 1 atau Tim 2.';
        if (!$this->valid_integer($location)) return 'Pilih wilayah checker yang valid.';
        if (!$this->valid_integer($originalTeam, 0) || !$this->valid_integer($originalLocation, 0)) return 'Data penugasan awal tidak valid. Muat ulang halaman.';
        if (!$this->db->where('id', (int)$location)->count_all_results('tb_wilayah')) return 'Wilayah tidak ditemukan. Muat ulang halaman.';
        $user = $this->db->select('tim,wilayah')->where('id', (int)$id)->where('jobdesk', 'STOCKOPNAME')->get('tb_karyawan')->row_array();
        if (!$user) return 'Akun checker tidak ditemukan.';
        if ((int)$user['tim'] !== (int)$originalTeam || (int)$user['wilayah'] !== (int)$originalLocation) return 'Penugasan sudah berubah. Muat ulang halaman sebelum menyimpan kembali.';
        if ((int)$user['tim'] === (int)$team && (int)$user['wilayah'] === (int)$location) return null;
        $ok = $this->db->where('id', (int)$id)->where('jobdesk', 'STOCKOPNAME')
            ->where('tim', (int)$originalTeam)->where('wilayah', (int)$originalLocation)
            ->update('tb_karyawan', ['tim' => (int)$team, 'wilayah' => (int)$location]);
        if (!$ok) return 'Penugasan checker gagal disimpan.';
        return $this->db->affected_rows() === 1 ? null : 'Penugasan sudah berubah. Muat ulang halaman sebelum menyimpan kembali.';
    }

    public function supervisors()
    {
        $rows = $this->db->select('id,username,nm_karyawan,wilayah_id')->where_in('jobdesk', $this->supervisorRoles)
            ->order_by('username', 'ASC')->get('tb_karyawan')->result_array();
        foreach ($rows as &$row) {
            preg_match_all('/\d+/', (string)$row['wilayah_id'], $matches);
            $row['coverage_ids'] = array_values(array_unique(array_filter(array_map('intval', $matches[0]))));
        }
        unset($row);
        return $rows;
    }

    public function save_supervisor($id, $ids, $original)
    {
        if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1) return 'Supervisor tidak valid.';
        if (!is_string($original)) return 'Data cakupan awal tidak valid. Muat ulang halaman.';
        if (!is_array($ids) || !$ids) return 'Pilih minimal satu wilayah untuk supervisor.';
        foreach ($ids as $value) {
            if (!is_scalar($value) || !ctype_digit((string)$value) || (int)$value < 1) return 'Pilihan wilayah tidak valid.';
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids, SORT_NUMERIC);
        $coverage = implode(',', $ids);
        if (strlen($coverage) > 225) return 'Cakupan terlalu banyak untuk kapasitas penyimpanan.';
        if ($this->db->where_in('id', $ids)->count_all_results('tb_wilayah') !== count($ids)) return 'Ada wilayah yang tidak ditemukan. Muat ulang halaman.';
        $user = $this->db->select('wilayah_id')->where('id', (int)$id)->where_in('jobdesk', $this->supervisorRoles)->get('tb_karyawan')->row_array();
        if (!$user) return 'Akun supervisor tidak ditemukan.';
        if ((string)$user['wilayah_id'] !== $original) return 'Cakupan sudah berubah. Muat ulang halaman sebelum menyimpan kembali.';
        if ($coverage === $original) return null;
        $this->db->where('id', (int)$id)->where_in('jobdesk', $this->supervisorRoles);
        if ($user['wilayah_id'] === null) $this->db->where('wilayah_id IS NULL', null, false);
        else $this->db->where('wilayah_id', $original);
        if (!$this->db->update('tb_karyawan', ['wilayah_id' => $coverage])) return 'Cakupan supervisor gagal disimpan.';
        return $this->db->affected_rows() === 1 ? null : 'Cakupan sudah berubah. Muat ulang halaman sebelum menyimpan kembali.';
    }

    public function all()
    {
        $rows = $this->db->order_by('id', 'ASC')->get('tb_wilayah')->result_array();
        $users = $this->checkers();
        foreach ($rows as &$row) {
            $row['tim_1'] = []; $row['tim_2'] = [];
            foreach ($users as $user) {
                if ((int)$user['wilayah'] === (int)$row['id'] && in_array((int)$user['tim'], [1, 2], true)) {
                    $row['tim_' . (int)$user['tim']][] = $user;
                }
            }
        }
        unset($row);
        return $rows;
    }

    // Return an error message, or null on success. IDs never change on edit.
    public function save($id, $name)
    {
        if ($id !== '' && (!ctype_digit((string)$id) || (int)$id < 1)) return 'ID wilayah tidak valid.';
        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) return 'Nama lokasi wajib diisi, maksimal 100 karakter.';
        if ($id !== '' && !$this->db->where('id', (int)$id)->count_all_results('tb_wilayah')) return 'Wilayah tidak ditemukan.';
        $this->db->where('LOWER(TRIM(nama_wilayah)) =', mb_strtolower($name, 'UTF-8'));
        if ($id !== '') $this->db->where('id !=', (int)$id);
        if ($this->db->count_all_results('tb_wilayah')) return 'Nama lokasi sudah digunakan.';
        $ok = $id === '' ? $this->db->insert('tb_wilayah', ['nama_wilayah' => $name])
            : $this->db->where('id', (int)$id)->update('tb_wilayah', ['nama_wilayah' => $name]);
        return $ok ? null : 'Wilayah gagal disimpan.';
    }
}
