<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Stockopname_pending_excel
{
    public $headers = ['kd_faktur', 'tgl_transksi', 'kode_barang', 'nama barang', 'expired date', 'qty', 'qty_pcs', 'qty_box'];

    private function xml($content)
    {
        if ($content === false || stripos($content, '<!DOCTYPE') !== false || stripos($content, '<!ENTITY') !== false) {
            throw new InvalidArgumentException('Struktur Excel tidak valid.');
        }
        $previous = libxml_use_internal_errors(true);
        try { $xml = simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NONET); }
        finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
        if ($xml === false) { throw new InvalidArgumentException('XML Excel tidak valid.'); }
        return $xml;
    }

    public function parse($path)
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) { throw new InvalidArgumentException('File harus berupa Excel .xlsx yang valid.'); }
        try {
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $total += $stat['size'];
                if ($total > 32 * 1024 * 1024 || $zip->numFiles > 1000) {
                    throw new InvalidArgumentException('Isi Excel terlalu besar. Maksimal 32 MB setelah dibuka.');
                }
            }
            $workbook = $this->xml($zip->getFromName('xl/workbook.xml'));
            $sheets = $workbook->xpath('//*[local-name()="sheet"]');
            if (!$sheets) { throw new InvalidArgumentException('Sheet Excel tidak ditemukan.'); }
            $rid = (string)$sheets[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')->id;
            $relations = $this->xml($zip->getFromName('xl/_rels/workbook.xml.rels'));
            $sheetPath = '';
            foreach ($relations->xpath('//*[local-name()="Relationship"]') as $relation) {
                if ((string)$relation['Id'] !== $rid || isset($relation['TargetMode'])) { continue; }
                $target = (string)$relation['Target'];
                $sheetPath = substr($target, 0, 1) === '/' ? ltrim($target, '/') : 'xl/' . $target;
            }
            if ($sheetPath === '' || strpos($sheetPath, '..') !== false) { throw new InvalidArgumentException('Sheet pertama tidak valid.'); }
            $shared = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $strings = $this->xml($zip->getFromName('xl/sharedStrings.xml'));
                foreach ($strings->xpath('//*[local-name()="si"]') as $item) {
                    $text = '';
                    foreach ($item->xpath('.//*[local-name()="t"]') as $part) { $text .= (string)$part; }
                    $shared[] = $text;
                }
            }
            $sheet = $this->xml($zip->getFromName($sheetPath));
            $rows = []; $headerFound = false;
            foreach ($sheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
                $line = (int)$row['r'];
                if ($line < 1 || $line > 5001) { throw new InvalidArgumentException('Maksimal 5.000 baris data, mulai baris 2.'); }
                $values = array_fill(0, 8, '');
                foreach ($row->xpath('./*[local-name()="c"]') as $cell) {
                    if (!preg_match('/^([A-Z]+)[0-9]+$/', (string)$cell['r'], $match)) { throw new InvalidArgumentException('Alamat sel tidak valid.'); }
                    $column = 0;
                    foreach (str_split($match[1]) as $letter) { $column = $column * 26 + ord($letter) - 64; }
                    if ($cell->xpath('./*[local-name()="f"]')) { throw new InvalidArgumentException('Baris ' . $line . ': formula tidak diizinkan; tempel sebagai nilai.'); }
                    $value = '';
                    if ((string)$cell['t'] === 'inlineStr') {
                        foreach ($cell->xpath('.//*[local-name()="t"]') as $part) { $value .= (string)$part; }
                    } else {
                        $v = $cell->xpath('./*[local-name()="v"]');
                        $value = $v ? (string)$v[0] : '';
                        if ((string)$cell['t'] === 's') {
                            if (!ctype_digit($value) || !array_key_exists((int)$value, $shared)) { throw new InvalidArgumentException('Referensi teks Excel tidak valid.'); }
                            $value = $shared[(int)$value];
                        }
                    }
                    $value = trim($value);
                    if ($column > 8) {
                        if ($value !== '') { throw new InvalidArgumentException('Baris ' . $line . ': hanya delapan kolom template yang diperbolehkan.'); }
                        continue;
                    }
                    $values[$column - 1] = $value;
                }
                if ($line === 1) {
                    $normalized = array_map(function ($v) { return str_replace(' ', '_', strtolower(trim($v))); }, $values);
                    if ($normalized[1] === 'tgl_transaksi') { $normalized[1] = 'tgl_transksi'; }
                    $expected = array_map(function ($v) { return str_replace(' ', '_', $v); }, $this->headers);
                    if ($normalized !== $expected && $normalized !== array_merge(array_slice($expected, 0, 6), ['', ''])) { throw new InvalidArgumentException('Header tidak sesuai. Gunakan enam kolom utama template, dengan qty_pcs/qty_box opsional di akhir.'); }
                    $headerFound = true; continue;
                }
                if (implode('', $values) === '') { continue; }
                if (!$headerFound) { throw new InvalidArgumentException('Header wajib ada di baris 1.'); }
                $data = $this->validate($values, $line, in_array((string)($workbook->workbookPr['date1904'] ?? '0'), ['1', 'true'], true));
                $rows[] = $data;
            }
            if (!$headerFound || !$rows) { throw new InvalidArgumentException('Excel belum berisi data impor.'); }
            return $rows;
        } finally { $zip->close(); }
    }

    private function dateValue($value, $line, $date1904)
    {
        if (is_numeric($value) && (float)$value >= 1 && (float)$value <= 2958465) {
            $days = (int)floor((float)$value);
            if (!$date1904 && $days === 60) { throw new InvalidArgumentException('Baris ' . $line . ': tanggal Excel tidak valid.'); }
            $base = new DateTimeImmutable($date1904 ? '1904-01-01' : ($days < 60 ? '1899-12-31' : '1899-12-30'));
            $value = $base->modify('+' . $days . ' days')->format('Y-m-d');
        }
        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
            if ($date && $date->format($format) === $value && (int)$date->format('Y') >= 1000 && (int)$date->format('Y') <= 9999) { return $date->format('Y-m-d'); }
        }
        throw new InvalidArgumentException('Baris ' . $line . ': tanggal harus valid (YYYY-MM-DD atau DD/MM/YYYY).');
    }

    private function validate(array $v, $line, $date1904)
    {
        foreach ([0 => 100, 3 => 20000] as $column => $limit) {
            if ($v[$column] === '' || mb_strlen($v[$column], 'UTF-8') > $limit) { throw new InvalidArgumentException('Baris ' . $line . ': ' . $this->headers[$column] . ' wajib diisi, maksimal ' . $limit . ' karakter.'); }
        }
        if (mb_strlen($v[2], 'UTF-8') > 50) { throw new InvalidArgumentException('Baris ' . $line . ': kode_barang maksimal 50 karakter.'); }
        foreach ([5] as $column) {
            if (!preg_match('/^[0-9]+$/D', $v[$column]) || (float)$v[$column] > 2147483647) { throw new InvalidArgumentException('Baris ' . $line . ': ' . $this->headers[$column] . ' harus bilangan bulat 0–2147483647.'); }
        }
        if ((int)$v[5] <= 0) { throw new InvalidArgumentException('Baris ' . $line . ': qty harus positif.'); }
        return ['source_row' => $line, 'kd_do' => $v[0], 'tgl_transaksi' => $this->dateValue($v[1], $line, $date1904), 'kode_barang' => $v[2], 'nama_barang' => $v[3], 'expired_date' => $this->dateValue($v[4], $line, $date1904), 'qty' => (int)$v[5]];
    }
}
