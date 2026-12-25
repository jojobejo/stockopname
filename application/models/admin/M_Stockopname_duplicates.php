<?php
defined('BASEPATH') or exit('No direct script access allowed');

class M_Stockopname_duplicates extends CI_Model
{
    private $table = 'stockopname_master_item';

    public function bulk_plan($lock = false)
    {
        $query = $this->db->query("SELECT id, nama_barang, qty, expired_date FROM {$this->table} ORDER BY id" . ($lock ? ' FOR UPDATE' : ''));
        if (!$query) { return false; }
        $rows = $query->result_array();
        $seen = []; $keepers = []; $deleteIds = [];
        foreach ($rows as $row) {
            $key = serialize([$row['nama_barang'], (string)$row['qty'], $row['expired_date']]);
            if (isset($seen[$key])) {
                $deleteIds[] = (int)$row['id'];
                $keepers[$seen[$key]] = true;
            } else {
                $seen[$key] = (int)$row['id'];
            }
        }
        return ['fingerprint' => hash('sha256', serialize($rows)), 'groups' => count($keepers),
            'deleted' => count($deleteIds), 'delete_ids' => $deleteIds, 'total' => count($rows)];
    }

    public function resolve_all($fingerprint, $actor)
    {
        if (!$this->db->trans_begin()) {
            return ['status' => false, 'message' => 'Transaksi tidak dapat dimulai. Tidak ada data yang dihapus.'];
        }
        $plan = $this->bulk_plan(true);
        if (!$plan || !hash_equals($plan['fingerprint'], (string)$fingerprint)) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Data master berubah. Klik Hapus Semua Duplikasi untuk memeriksa jumlah terbaru.'];
        }
        if (!$plan['deleted']) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Tidak ada duplikasi yang perlu dihapus.'];
        }
        $deleted = 0;
        foreach (array_chunk($plan['delete_ids'], 500) as $ids) {
            $ok = $this->db->where_in('id', $ids)->delete($this->table);
            $deleted += (int)$this->db->affected_rows();
            if (!$ok || !$this->db->trans_status()) { break; }
        }
        $remaining = $this->bulk_plan(true);
        if (!$this->db->trans_status() || $deleted !== $plan['deleted'] || !$remaining || $remaining['deleted'] !== 0
            || $remaining['total'] !== $plan['total'] - $deleted) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Penghapusan gagal. Seluruh perubahan dibatalkan.'];
        }
        if (!$this->db->trans_commit()) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Transaksi gagal disimpan. Muat ulang untuk memeriksa hasil.'];
        }
        log_message('info', 'Master opname bulk deduplicate: ' . json_encode(['actor' => $actor,
            'groups' => $plan['groups'], 'deleted_ids' => $plan['delete_ids']]));
        return ['status' => true, 'message' => $deleted . ' data duplikasi dihapus dari ' . $plan['groups'] . ' kelompok. Setiap kelompok tersisa 1 data (ID terkecil).',
            'data' => ['deleted' => $deleted, 'groups' => $plan['groups']]];
    }

    public function listing($page = 1)
    {
        $page = max(1, (int)$page);
        $groupSql = "SELECT MIN(id) AS anchor_id, COUNT(*) AS copies FROM {$this->table}
            GROUP BY BINARY nama_barang, qty, expired_date HAVING COUNT(*) > 1";
        $total = (int)$this->db->query("SELECT COUNT(*) AS total FROM ($groupSql) g")->row()->total;
        $page = min($page, max(1, (int)ceil($total / 10)));
        $offset = ($page - 1) * 10;
        $groups = $this->db->query("SELECT m.*, g.copies FROM ($groupSql) g
            JOIN {$this->table} m ON m.id = g.anchor_id ORDER BY m.id LIMIT 10 OFFSET $offset")->result_array();
        foreach ($groups as &$group) {
            $group['members'] = $this->members($group);
        }
        unset($group);
        return ['groups' => $groups, 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / 10))];
    }

    private function members(array $row, $lock = false)
    {
        return $this->db->query("SELECT * FROM {$this->table}
            WHERE BINARY nama_barang = BINARY ? AND qty <=> ? AND expired_date <=> ?
            ORDER BY id" . ($lock ? ' FOR UPDATE' : ''),
            [$row['nama_barang'], $row['qty'], $row['expired_date']])->result_array();
    }

    public function resolve($keepId, array $expectedIds, $actor)
    {
        $expectedIds = array_values(array_unique(array_map('intval', $expectedIds)));
        sort($expectedIds);
        if ((int)$keepId <= 0 || count($expectedIds) < 2 || !in_array((int)$keepId, $expectedIds, true)) {
            return ['status' => false, 'message' => 'Pilihan data duplikasi tidak valid.'];
        }
        $this->db->trans_begin();
        $row = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$keepId])->row_array();
        $members = $row ? $this->members($row, true) : [];
        $actualIds = array_map('intval', array_column($members, 'id'));
        sort($actualIds);
        if ($actualIds !== $expectedIds) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Data berubah atau sudah diproses. Muat ulang daftar sebelum menghapus.'];
        }
        $deleteIds = array_values(array_diff($actualIds, [(int)$keepId]));
        $this->db->where_in('id', $deleteIds)->delete($this->table);
        if (!$this->db->trans_status() || $this->db->affected_rows() !== count($deleteIds) || count($this->members($row)) !== 1) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Penghapusan gagal. Seluruh perubahan dibatalkan.'];
        }
        $this->db->trans_commit();
        log_message('info', 'Master opname deduplicate: ' . json_encode(['actor' => $actor, 'keep_id' => (int)$keepId, 'deleted_ids' => $deleteIds]));
        return ['status' => true, 'message' => count($deleteIds) . ' data duplikasi dihapus. Tersisa ID ' . (int)$keepId . '.',
            'data' => ['keep_id' => (int)$keepId, 'deleted' => count($deleteIds)]];
    }
}
