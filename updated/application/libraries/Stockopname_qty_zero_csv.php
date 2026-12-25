<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Stockopname_qty_zero_csv
{
    public $headers = ['kode_barang','nama_barang','expired_date','qty_lot','p','l','t'];

    public function parse($handle)
    {
        $first = fgets($handle);
        $delimiter = null;
        foreach ([',',';',"\t"] as $candidate) {
            $header = str_getcsv(preg_replace('/^\xEF\xBB\xBF/', '', (string)$first), $candidate);
            if (array_map('trim', $header) === $this->headers) { $delimiter = $candidate; break; }
        }
        if ($delimiter === null) { throw new InvalidArgumentException('Header harus: '.implode(', ', $this->headers)); }
        $rows = []; $keys = []; $line = 1;
        while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;
            if (count($values) === 1 && trim((string)$values[0]) === '') { continue; }
            if (count($values) !== 7) { throw new InvalidArgumentException('Baris '.$line.': harus memiliki 7 kolom.'); }
            $row = array_combine($this->headers, array_map('trim', $values));
            if ($row['kode_barang'] === '' || $row['nama_barang'] === '' || !preg_match('//u', implode('', $values)) || mb_strlen($row['kode_barang']) > 50 || mb_strlen($row['nama_barang']) > 255) {
                throw new InvalidArgumentException('Baris '.$line.': kode/nama wajib diisi, UTF-8, maksimal 50/255 karakter.');
            }
            $date = null;
            foreach (['Y-m-d','d/m/Y','d-m-Y'] as $format) {
                $parsed = DateTime::createFromFormat('!'.$format, $row['expired_date']);
                if ($parsed && $parsed->format($format) === $row['expired_date'] && (int)$parsed->format('Y') >= 1000) { $date = $parsed->format('Y-m-d'); break; }
            }
            if (!$date) { throw new InvalidArgumentException('Baris '.$line.': expired_date tidak valid (YYYY-MM-DD atau DD/MM/YYYY).'); }
            $row['expired_date'] = $date;
            foreach (['qty_lot','p','l','t'] as $field) {
                if (!ctype_digit($row[$field]) || (float)$row[$field] > 2147483647) { throw new InvalidArgumentException('Baris '.$line.': '.$field.' harus bilangan bulat 0..2147483647.'); }
                $row[$field] = (int)$row[$field];
            }
            if ($row['qty_lot'] !== 0 || (float)$row['p']*$row['l']*$row['t'] > 2147483647) { throw new InvalidArgumentException('Baris '.$line.': qty_lot wajib 0 dan p x l x t maksimal 2147483647.'); }
            $key = strtolower($row['kode_barang']).'|'.$date;
            if (isset($keys[$key])) { throw new InvalidArgumentException('Baris '.$line.': kode dan expired date duplikat dalam CSV.'); }
            $keys[$key] = true; $rows[] = $row;
            if (count($rows) > 20000) { throw new InvalidArgumentException('Maksimal 20.000 baris per impor.'); }
        }
        if (!$rows) { throw new InvalidArgumentException('CSV tidak memiliki data.'); }
        return $rows;
    }
}
