<?php
defined('BASEPATH') or exit('No direct script access allowed');

class M_Stockopname_qty_zero extends CI_Model
{
    private $table = 'stockopname_master_qty_zero';

    public function ready()
    {
        return $this->db->table_exists($this->table);
    }

    public function rows($search = '', $limit = null, $offset = 0)
    {
        if (!$this->ready()) { return []; }
        $this->db->from($this->table);
        if ($search !== '') {
            $this->db->group_start()->like('kode_barang', $search)->or_like('nama_barang', $search)->or_like('expired_date', $search)->group_end();
        }
        $this->db->order_by('nama_barang')->order_by('kode_barang')->order_by('expired_date');
        if ($limit !== null) { $this->db->limit($limit, $offset); }
        return $this->db->get()->result_array();
    }

    public function expired_options($code)
    {
        if (!$this->ready()) { return []; }
        $rows = $this->db->where('kode_barang', $code)->order_by('expired_date')->get($this->table)->result_array();
        $options = [];
        foreach ($rows as $row) {
            $options[] = ['id'=>$row['expired_date'],'expired_date'=>$row['expired_date'],'no_lot'=>'-','dimensi'=>(int)$row['p']*(int)$row['l']*(int)$row['t']];
        }
        return $options;
    }

    public function item($code, $date)
    {
        if (!$this->ready()) { return null; }
        $row = $this->db->where('kode_barang', $code)->where('expired_date', $date)->get($this->table)->row_array();
        if (!$row) { return null; }
        $row['dimensi'] = (int)$row['p'] * (int)$row['l'] * (int)$row['t'];
        // IDs in this table must never reference the primary opname master.
        $row['id'] = 0;
        $row['no_lot'] = '-';
        $row['qty'] = $row['qty_box'] = $row['qty_pcs'] = 0;
        return $row;
    }

    public function import_rows(array $rows, $actor)
    {
        if (!$this->ready()) { return false; }
        $this->db->trans_begin();
        foreach ($rows as $row) {
            $now = date('Y-m-d H:i:s');
            $sql = 'INSERT INTO '.$this->table.' (kode_barang,nama_barang,expired_date,qty_lot,p,l,t,created_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE nama_barang=VALUES(nama_barang),qty_lot=VALUES(qty_lot),p=VALUES(p),l=VALUES(l),t=VALUES(t),updated_at=VALUES(updated_at)';
            if (!$this->db->query($sql, [$row['kode_barang'],$row['nama_barang'],$row['expired_date'],0,$row['p'],$row['l'],$row['t'],$actor,$now,$now])) {
                $this->db->trans_rollback(); return false;
            }
        }
        if (!$this->db->trans_status()) { $this->db->trans_rollback(); return false; }
        return $this->db->trans_commit();
    }
}
