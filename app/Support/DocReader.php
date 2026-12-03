<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use ZipArchive;

/**
 * Pembaca berkas tabel tanpa library tambahan (ZipArchive + XML bawaan PHP).
 * Mengembalikan array baris -> array sel (string).
 *   - .xlsx  : lembar pertama
 *   - .docx  : tabel Word (atau baris paragraf bertanda | ; , tab)
 *   - .csv   : pemisah , atau ;
 * Format .xls lama (biner) tidak dapat dibaca tanpa library -> pesan error ramah.
 */
class DocReader
{
    private const NS_W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public static function read(string $path, string $ext): array
    {
        $ext = strtolower($ext);
        $head = (string) @file_get_contents($path, false, null, 0, 8);
        $isZip = str_starts_with($head, "PK");
        $isOle = str_starts_with($head, "\xD0\xCF\x11\xE0");

        if ($ext === 'csv') {
            return self::csv($path);
        }
        if ($isOle) {
            throw new \RuntimeException('Format Excel lama (.xls biner) belum dapat dibaca otomatis. Buka di Excel lalu "Simpan Sebagai" .xlsx, atau gunakan template yang disediakan.');
        }
        if (!$isZip) {
            throw new \RuntimeException('Isi berkas tidak sesuai dengan ekstensinya. Gunakan file Excel (.xlsx) atau Word (.docx) yang asli.');
        }
        return match ($ext) {
            'xlsx', 'xls' => self::xlsx($path),
            'docx'        => self::docx($path),
            default       => throw new \RuntimeException('Format berkas tidak didukung. Gunakan .xlsx, .docx, atau .csv.'),
        };
    }

    public static function xlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('File Excel tidak dapat dibuka. Pastikan file tidak rusak.');
        }
        try {
            $shared = [];
            $ss = $zip->getFromName('xl/sharedStrings.xml');
            if ($ss !== false) {
                $x = simplexml_load_string($ss, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
                if ($x !== false) {
                    foreach ($x->si as $si) {
                        $t = isset($si->t) ? (string) $si->t : '';
                        foreach ($si->r as $r) {
                            $t .= (string) $r->t;
                        }
                        $shared[] = $t;
                    }
                }
            }

            $sheetPath = self::firstSheetPath($zip);
            $xml = $zip->getFromName($sheetPath);
            if ($xml === false) {
                throw new \RuntimeException('Lembar kerja pertama tidak ditemukan di file Excel.');
            }
            $sx = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            if ($sx === false) {
                throw new \RuntimeException('Isi lembar kerja Excel tidak dapat dibaca.');
            }

            $max = (int) config('hanura.import.max_rows', 2000) + 10;
            $rows = [];
            foreach ($sx->sheetData->row as $row) {
                $cells = [];
                $maxCol = -1;
                foreach ($row->c as $c) {
                    $ci = self::colIndex((string) $c['r']);
                    $type = (string) $c['t'];
                    if ($type === 's') {
                        $val = $shared[(int) $c->v] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $val = isset($c->is->t) ? (string) $c->is->t : '';
                        foreach ($c->is->r as $r) {
                            $val .= (string) $r->t;
                        }
                    } else {
                        $val = (string) $c->v;
                        if (preg_match('/^-?\d+(\.\d+)?E\+?\d+$/i', $val)) {
                            $val = sprintf('%.0f', (float) $val);
                        }
                    }
                    $cells[$ci] = trim($val);
                    $maxCol = max($maxCol, $ci);
                }
                $line = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $line[] = $cells[$i] ?? '';
                }
                $rows[] = $line;
                if (count($rows) >= $max) {
                    break;
                }
            }
            return self::dropEmpty($rows);
        } finally {
            $zip->close();
        }
    }

    protected static function firstSheetPath(ZipArchive $zip): string
    {
        $fallback = 'xl/worksheets/sheet1.xml';
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb === false || $rels === false) {
            return $fallback;
        }
        $wx = @simplexml_load_string($wb, 'SimpleXMLElement', LIBXML_NONET);
        $rx = @simplexml_load_string($rels, 'SimpleXMLElement', LIBXML_NONET);
        if (!$wx || !$rx || !isset($wx->sheets->sheet[0])) {
            return $fallback;
        }
        $rid = (string) $wx->sheets->sheet[0]->attributes(self::NS_R)['id'];
        foreach ($rx->Relationship as $rel) {
            if ((string) $rel['Id'] === $rid) {
                $t = (string) $rel['Target'];
                return ltrim(str_starts_with($t, '/') ? $t : 'xl/' . $t, '/');
            }
        }
        return $fallback;
    }

    protected static function colIndex(string $ref): int
    {
        preg_match('/^[A-Z]+/i', $ref, $m);
        $letters = strtoupper($m[0] ?? 'A');
        $n = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $n = $n * 26 + (ord($letters[$i]) - 64);
        }
        return $n - 1;
    }

    public static function docx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('File Word tidak dapat dibuka. Pastikan file tidak rusak.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            throw new \RuntimeException('Berkas bukan dokumen Word (.docx) yang valid.');
        }
        $dom = new DOMDocument();
        if (!@$dom->loadXML($xml, LIBXML_NONET)) {
            throw new \RuntimeException('Isi dokumen Word tidak dapat dibaca.');
        }
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', self::NS_W);

        $rows = [];
        foreach ($xp->query('//w:tbl/w:tr') as $tr) {
            $cells = [];
            foreach ($xp->query('./w:tc', $tr) as $tc) {
                $cells[] = trim(preg_replace('/\s+/', ' ', self::textOf($xp, $tc)));
            }
            $rows[] = $cells;
        }
        if (!$rows) {
            foreach ($xp->query('//w:body/w:p') as $p) {
                $t = trim(self::textOf($xp, $p));
                if ($t === '') {
                    continue;
                }
                if (str_contains($t, '|') || str_contains($t, "\t") || str_contains($t, ';')) {
                    $parts = preg_split('/\s*[|\t;]\s*/', $t);
                } elseif (str_contains($t, ',')) {
                    $parts = preg_split('/\s*,\s*/', $t);
                } else {
                    $parts = preg_split('/\s{2,}/', $t);
                }
                $rows[] = array_map('trim', $parts);
            }
        }
        return self::dropEmpty(array_slice($rows, 0, (int) config('hanura.import.max_rows', 2000) + 10));
    }

    protected static function textOf(DOMXPath $xp, \DOMNode $node): string
    {
        $out = '';
        foreach ($xp->query('.//w:t | .//w:tab', $node) as $n) {
            $out .= $n->localName === 'tab' ? "\t" : $n->textContent;
        }
        return $out;
    }

    public static function csv(string $path): array
    {
        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        $lines = preg_split('/\r\n|\n|\r/', $raw);
        $delim = substr_count($raw, ';') > substr_count($raw, ',') ? ';' : ',';
        $rows = [];
        foreach ($lines as $l) {
            if (trim($l) === '') {
                continue;
            }
            $rows[] = array_map('trim', str_getcsv($l, $delim));
        }
        return self::dropEmpty(array_slice($rows, 0, (int) config('hanura.import.max_rows', 2000) + 10));
    }

    protected static function dropEmpty(array $rows): array
    {
        return array_values(array_filter($rows, fn ($r) => count(array_filter($r, fn ($c) => trim((string) $c) !== '')) > 0));
    }
}
