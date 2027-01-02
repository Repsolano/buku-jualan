<?php
namespace App\Services;

use RuntimeException;
use ZipArchive;

/** Membaca baris dari CSV atau lembar pertama file Excel (.xlsx), tanpa paket tambahan. */
class Spreadsheet
{
    public function read(string $path, string $ext): array
    {
        return strtolower($ext) === 'xlsx' ? $this->xlsx($path) : $this->csv($path);
    }

    private function csv(string $path): array
    {
        $f = fopen($path, 'r');
        $first = (string) fgets($f);
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($f);
        $rows = [];
        while (($v = fgetcsv($f, null, $sep, '"', '')) !== false) {
            $rows[] = $v === [null] ? [] : array_map(fn ($c) => trim((string) $c, " \t\r\n\u{FEFF}"), $v);
        }
        fclose($f);
        return $rows;
    }

    private function xlsx(string $path): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" belum aktif. Aktifkan di php.ini atau unggah CSV.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) throw new RuntimeException('File Excel tidak bisa dibuka.');

        $xml = function (string $name) use ($zip) {
            $stat = $zip->statName($name);
            if (!$stat) return null;
            if ($stat['size'] > 30 * 1024 * 1024) throw new RuntimeException('File Excel terlalu besar.');
            $x = simplexml_load_string($zip->getFromName($name));
            if ($x === false) throw new RuntimeException('File Excel rusak.');
            return $x;
        };
        $text = function ($node) {
            $out = (string) $node->t;
            foreach ($node->r as $run) $out .= (string) $run->t;
            return $out;
        };

        $shared = [];
        foreach ($xml('xl/sharedStrings.xml')?->si ?? [] as $si) $shared[] = $text($si);

        // cari lembar pertama sesuai urutan di workbook
        $sheet = 'xl/worksheets/sheet1.xml';
        $book = $xml('xl/workbook.xml');
        if ($book && isset($book->sheets->sheet[0])) {
            $rid = (string) $book->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            foreach ($xml('xl/_rels/workbook.xml.rels')?->Relationship ?? [] as $rel) {
                if ((string) $rel['Id'] === $rid) {
                    $target = (string) $rel['Target'];
                    $sheet = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
                }
            }
        }
        $data = $xml($sheet) ?? throw new RuntimeException('Lembar kerja tidak ditemukan.');

        $rows = [];
        foreach ($data->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $col = 0;
                foreach (str_split(preg_replace('/\d/', '', (string) $c['r'])) as $h) $col = $col * 26 + ord($h) - 64;
                $cells[$col ? $col - 1 : count($cells)] = trim(match ((string) $c['t']) {
                    's' => $shared[(int) $c->v] ?? '',
                    'inlineStr' => $text($c->is),
                    default => (string) $c->v,
                });
            }
            $full = [];
            if (implode('', $cells) !== '') {
                for ($i = 0; $i <= max(array_keys($cells)); $i++) $full[] = $cells[$i] ?? '';
            }
            $rows[] = $full;
        }
        $zip->close();
        return $rows;
    }
}