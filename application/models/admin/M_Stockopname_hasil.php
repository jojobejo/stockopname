<?php
defined('BASEPATH') or exit('No direct script access allowed');

class M_Stockopname_hasil extends CI_Model
{
    public function ready()
    {
        foreach (['stockopname_hasil_batch', 'hasill_opname_awal', 'hasil_opname_adj'] as $table) {
            if (!$this->db->table_exists($table)) return false;
        }
        return true;
    }

    private function encode($data)
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) throw new RuntimeException('Data snapshot gagal dikodekan.');
        return $json;
    }

    public function batches()
    {
        if (!$this->ready()) return [];
        return $this->db->select('id,jenis,awal_id,nama,filename,created_by,created_at,jumlah_input,jumlah_master,jumlah_pending')
            ->order_by('id', 'DESC')->get('stockopname_hasil_batch')->result_array();
    }

    public function batch($id)
    {
        return $this->db->where('id', (int)$id)->get('stockopname_hasil_batch')->row_array();
    }

    private function insertRows($table, array $rows)
    {
        foreach (array_chunk($rows, 100) as $chunk) {
            if ($this->db->insert_batch($table, $chunk) === false) throw new RuntimeException('Gagal menyimpan baris hasil opname.');
        }
    }

    public function saveAwal($nama, $actor, $stockopname)
    {
        if (!$this->ready()) throw new RuntimeException('Tabel hasil belum tersedia. Jalankan migration hasil opname.');
        // Existing helper may perform DDL; always finish it before starting the snapshot transaction.
        $stockopname->ensure_pending_tables();
        foreach (['stockopname_master_item', 'stockopname_opname', 'stockopname_pending', 'stockopname_hasil_batch', 'hasill_opname_awal'] as $table) {
            $status = $this->db->query('SHOW TABLE STATUS WHERE Name = ?', [$table])->row_array();
            if (!$status || strcasecmp($status['Engine'], 'InnoDB') !== 0) {
                throw new RuntimeException('Snapshot memerlukan tabel InnoDB: ' . $table);
            }
        }
        $this->db->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $this->db->trans_begin();
        try {
            $this->db->insert('stockopname_hasil_batch', ['jenis'=>'awal', 'nama'=>$nama, 'created_by'=>$actor, 'created_at'=>date('Y-m-d H:i:s')]);
            $id = (int)$this->db->insert_id();
            if (!$id) throw new RuntimeException('Gagal membuat batch hasil awal.');
            $counts = [];
            foreach (['input'=>'stockopname_opname', 'master'=>'stockopname_master_item', 'pending'=>'stockopname_pending'] as $jenis=>$table) {
                $source = $this->db->get($table)->result_array();
                $counts[$jenis] = count($source);
                if ($jenis === 'master' && !$source) throw new RuntimeException('Master opname buku masih kosong.');
                foreach (array_chunk($source, 100) as $chunk) {
                    $rows = [];
                    foreach ($chunk as $row) {
                        $typed = array_intersect_key($row, array_flip(['kode_barang','nama_barang','expired_date','qty','qty_pcs','qty_box','input_by','wilayah','tim_opname']));
                        foreach (['qty','qty_pcs','qty_box'] as $field) $typed[$field] = (int)($typed[$field] ?? 0);
                        $typed['batch_id'] = $id; $typed['jenis'] = $jenis; $typed['payload'] = $this->encode($row);
                        $rows[] = $typed;
                    }
                    $this->insertRows('hasill_opname_awal', $rows);
                }
            }
            // Freeze the existing book + pending calculation to avoid counting pending twice.
            $books = $stockopname->monitoring_master_opname_expired_export_rows();
            foreach (array_chunk($books, 100) as $chunk) {
                $rows = [];
                foreach ($chunk as $book) {
                    $rows[] = ['batch_id'=>$id, 'jenis'=>'buku', 'kode_barang'=>$book['kode_barang'], 'nama_barang'=>$book['nama_barang'],
                        'expired_date'=>$book['expired_date'], 'qty'=>$book['qty_all_expired_date'], 'payload'=>$this->encode($book)];
                }
                $this->insertRows('hasill_opname_awal', $rows);
            }
            $summary = $this->calculate($id, $id, false);
            $this->db->where('id', $id)->update('stockopname_hasil_batch', ['jumlah_input'=>$counts['input'], 'jumlah_master'=>$counts['master'],
                'jumlah_pending'=>$counts['pending'], 'summary_json'=>$this->encode($summary)]);
            if (!$this->db->trans_status()) throw new RuntimeException('Transaksi hasil awal gagal.');
            $this->db->trans_commit();
            return ['id'=>$id, 'counts'=>$counts];
        } catch (Throwable $e) { $this->db->trans_rollback(); throw $e; }
    }

    public function importAdjustment($awalId, array $rows, $filename, $actor)
    {
        if (!$this->ready()) throw new RuntimeException('Tabel hasil belum tersedia. Jalankan migration hasil opname.');
        $awal = $this->batch($awalId);
        if (!$awal || $awal['jenis'] !== 'awal') throw new InvalidArgumentException('Pilih hasil awal yang valid sebagai stok buku pembanding.');
        if (!$rows) throw new InvalidArgumentException('File adjustment kosong.');
        $this->db->trans_begin();
        try {
            $this->db->insert('stockopname_hasil_batch', ['jenis'=>'adjustment', 'awal_id'=>(int)$awalId, 'nama'=>mb_substr('Adjustment - ' . $awal['nama'], 0, 150),
                'filename'=>mb_substr(basename($filename), 0, 255), 'created_by'=>$actor, 'created_at'=>date('Y-m-d H:i:s'), 'jumlah_input'=>count($rows)]);
            $id = (int)$this->db->insert_id();
            if (!$id) throw new RuntimeException('Gagal membuat batch adjustment.');
            foreach ($rows as &$row) $row['batch_id'] = $id;
            unset($row);
            $this->insertRows('hasil_opname_adj', $rows);
            $summary = $this->calculate($awalId, $id, true);
            $this->db->where('id', $id)->update('stockopname_hasil_batch', ['summary_json'=>$this->encode($summary)]);
            if (!$this->db->trans_status()) throw new RuntimeException('Transaksi adjustment gagal.');
            $this->db->trans_commit();
            return ['id'=>$id, 'jumlah_input'=>count($rows)];
        } catch (Throwable $e) { $this->db->trans_rollback(); throw $e; }
    }

    private function normalized($column)
    {
        return "TRIM(REPLACE(CONVERT($column USING utf8mb4) COLLATE utf8mb4_general_ci, '*', ''))";
    }

    private function expired($column)
    {
        return "COALESCE(DATE_FORMAT($column, '%Y-%m-%d'), DATE_FORMAT(STR_TO_DATE($column, '%d/%m/%Y'), '%Y-%m-%d'))";
    }

    public function comparison($awalId, $inputId, $adjustment)
    {
        return $this->db->query($this->comparisonSql($awalId, $inputId, $adjustment))->result_array();
    }

    private function comparisonSql($awalId, $inputId, $adjustment)
    {
        $awalId = (int)$awalId; $inputId = (int)$inputId;
        $name = $this->normalized('nama_barang'); $date = $this->expired('expired_date');
        $table = $adjustment ? 'hasil_opname_adj' : 'hasill_opname_awal';
        $kind = $adjustment ? '' : " AND jenis = 'input'";
        $book = "SELECT $name AS nama_key, $date AS exp_key, MAX(kode_barang) AS kode_barang, MAX(nama_barang) AS nama_barang, SUM(qty) AS qty_buku
            FROM hasill_opname_awal WHERE batch_id=$awalId AND jenis='buku' GROUP BY nama_key, exp_key";
        $input = "SELECT $name AS nama_key, $date AS exp_key, MAX(kode_barang) AS kode_barang, MAX(nama_barang) AS nama_barang,
            SUM(CASE WHEN tim_opname=1 THEN qty ELSE 0 END) AS qty_tim_1, SUM(CASE WHEN tim_opname=2 THEN qty ELSE 0 END) AS qty_tim_2,
            SUM(tim_opname=1) AS input_tim_1, SUM(tim_opname=2) AS input_tim_2
            FROM $table WHERE batch_id=$inputId $kind GROUP BY nama_key, exp_key";
        $sql = "SELECT b.kode_barang, b.nama_barang, b.nama_key, b.exp_key AS expired_date, b.qty_buku,
            COALESCE(o.qty_tim_1,0) AS qty_tim_1, COALESCE(o.qty_tim_2,0) AS qty_tim_2,
            COALESCE(o.input_tim_1,0) AS input_tim_1, COALESCE(o.input_tim_2,0) AS input_tim_2
            FROM ($book) b LEFT JOIN ($input) o ON b.nama_key=o.nama_key AND b.exp_key <=> o.exp_key
            UNION ALL SELECT o.kode_barang,o.nama_barang,o.nama_key,o.exp_key,0,o.qty_tim_1,o.qty_tim_2,o.input_tim_1,o.input_tim_2
            FROM ($input) o LEFT JOIN ($book) b ON b.nama_key=o.nama_key AND b.exp_key <=> o.exp_key WHERE b.nama_key IS NULL";
        return $sql;
    }

    public function calculate($awalId, $inputId, $adjustment)
    {
        $lot = $this->comparison($awalId, $inputId, $adjustment);
        // Group using the database collation, including case and accent equivalence.
        $all = $this->db->query('SELECT MAX(kode_barang) AS kode_barang, MAX(nama_barang) AS nama_barang, SUM(qty_buku) AS qty_buku,
            SUM(qty_tim_1) AS qty_tim_1, SUM(qty_tim_2) AS qty_tim_2, SUM(input_tim_1) AS input_tim_1, SUM(input_tim_2) AS input_tim_2
            FROM (' . $this->comparisonSql($awalId, $inputId, $adjustment) . ') x GROUP BY nama_key')->result_array();
        return $this->summarize($all, $lot);
    }

    public function summarize(array $all, array $lot)
    {
        $result = [];
        foreach (['compare_all'=>$all, 'compare_lot'=>$lot] as $metric=>$rows) {
            $matches = [1=>0, 2=>0]; $inputs = [1=>0, 2=>0]; $overall = 0;
            foreach ($rows as $row) {
                $any = false;
                foreach ([1,2] as $team) {
                    $present = (int)$row['input_tim_'.$team] > 0;
                    $inputs[$team] += $present ? 1 : 0;
                    $match = $present && (int)$row['qty_tim_'.$team] === (int)$row['qty_buku'];
                    $matches[$team] += $match ? 1 : 0; $any = $any || $match;
                }
                $overall += $any ? 1 : 0;
            }
            foreach ([1,2] as $team) {
                $result['team_'.$team][$metric] = $this->percentage($matches[$team], count($rows));
                if ($metric === 'compare_all') $result['team_'.$team]['progress_input'] = ['input'=>$inputs[$team], 'total'=>count($rows),
                    'persen_input'=>count($rows) ? round(100*$inputs[$team]/count($rows),2) : 0];
            }
            $result['overall'][$metric] = $this->percentage($overall, count($rows));
        }
        return $result;
    }

    private function percentage($match, $total)
    {
        return ['match'=>$match, 'not_match'=>$total-$match, 'total'=>$total, 'persen_match'=>$total ? round(100*$match/$total, 2) : 0];
    }

    public function result($id)
    {
        $batch = $this->batch($id);
        if (!$batch) throw new InvalidArgumentException('Hasil opname tidak ditemukan.');
        $batch['summary'] = json_decode($batch['summary_json'], true);
        unset($batch['summary_json']);
        return $batch;
    }

    public function datatable($id, array $post)
    {
        $batch = $this->batch($id);
        if (!$batch) throw new InvalidArgumentException('Pilih hasil opname terlebih dahulu.');
        $table = $batch['jenis'] === 'awal' ? 'hasill_opname_awal' : 'hasil_opname_adj';
        $where = 'batch_id = ' . (int)$id . ($batch['jenis'] === 'awal' ? " AND jenis='input'" : '');
        $total = (int)$this->db->query("SELECT COUNT(*) AS n FROM $table WHERE $where")->row()->n;
        $search = trim((string)($post['search']['value'] ?? ''));
        if ($search !== '') {
            $like = $this->db->escape('%'.$this->db->escape_like_str($search).'%');
            $parts = [];
            foreach (['kode_barang','nama_barang','expired_date','input_by','wilayah','tim_opname'] as $column) $parts[] = "$column LIKE $like ESCAPE '!'";
            $where .= ' AND (' . implode(' OR ', $parts) . ')';
        }
        $filtered = (int)$this->db->query("SELECT COUNT(*) AS n FROM $table WHERE $where")->row()->n;
        $columns = ['kode_barang','nama_barang','expired_date','qty','qty_pcs','qty_box','input_by','wilayah','tim_opname'];
        $column = $columns[(int)($post['order'][0]['column'] ?? 0)] ?? 'kode_barang';
        $direction = strtolower($post['order'][0]['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
        $length = min(100, max(10, (int)($post['length'] ?? 10))); $start = max(0, (int)($post['start'] ?? 0));
        $rows = $this->db->query('SELECT '.implode(',', $columns)." FROM $table WHERE $where ORDER BY $column $direction, id ASC LIMIT $start,$length")->result_array();
        return ['draw'=>(int)($post['draw'] ?? 1), 'recordsTotal'=>$total, 'recordsFiltered'=>$filtered, 'data'=>$rows];
    }
}
