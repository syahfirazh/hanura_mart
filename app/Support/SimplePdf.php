<?php

namespace App\Support;

/**
 * Penulis PDF sederhana (teks, garis, kotak, gambar) tanpa library tambahan.
 * Font bawaan PDF (Helvetica / Helvetica-Bold), ukuran A4. Koordinat Y dihitung dari ATAS halaman.
 */
class SimplePdf
{
    public const W = 595.28;
    public const H = 841.89;

    /** Lebar karakter Helvetica (ASCII 32..126) per 1000 unit. */
    private const WIDTHS = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    /** @var string[] */
    protected array $pages = [];
    protected int $cur = -1;
    /** @var array<string,array{name:string,w:int,h:int,filter:string,data:string}> gambar yang dipakai */
    protected array $images = [];

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->cur = count($this->pages) - 1;
    }

    public function pageCount(): int
    {
        return count($this->pages);
    }

    public function width(string $text, float $size, bool $bold = false): float
    {
        $text = self::latin($text);
        $w = 0;
        for ($i = 0; $i < strlen($text); $i++) {
            $c = ord($text[$i]);
            $w += ($c >= 32 && $c <= 126) ? self::WIDTHS[$c - 32] : 556;
        }
        return $w * $size / 1000 * ($bold ? 1.07 : 1);
    }

    /** Pecah teks menjadi baris sesuai lebar maksimum. */
    public function wrap(string $text, float $maxWidth, float $size, bool $bold = false): array
    {
        $lines = [];
        foreach (preg_split('/\r\n|\n|\r/', $text) as $para) {
            $words = preg_split('/\s+/', trim($para));
            $line = '';
            foreach ($words as $w) {
                $try = $line === '' ? $w : $line . ' ' . $w;
                if ($line !== '' && $this->width($try, $size, $bold) > $maxWidth) {
                    $lines[] = $line;
                    $line = $w;
                } else {
                    $line = $try;
                }
            }
            $lines[] = $line;
        }
        return $lines;
    }

    /** $align: L, R, C. Untuk R/C, $x adalah tepi kiri kotak dan $boxW lebar kotak. */
    public function text(float $x, float $yTop, string $text, float $size = 10, bool $bold = false, string $align = 'L', float $boxW = 0, array $rgb = [0, 0, 0]): void
    {
        $tw = $this->width($text, $size, $bold);
        if ($align === 'R') {
            $x = $x + $boxW - $tw;
        } elseif ($align === 'C') {
            $x = $x + ($boxW - $tw) / 2;
        }
        $y = self::H - $yTop - $size * 0.8;
        $this->add(sprintf('%.3F %.3F %.3F rg BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET',
            $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255, $bold ? 'F2' : 'F1', $size, $x, $y, self::esc($text)));
    }

    /**
     * Sisipkan gambar JPEG atau PNG. $w/$h dalam poin; bila $h kosong, dihitung dari rasio asli.
     * Mengembalikan [lebar, tinggi] yang dipakai, atau [0, 0] bila berkas tidak ada / tidak didukung.
     */
    public function image(string $path, float $x, float $yTop, float $w, ?float $h = null): array
    {
        if (!isset($this->images[$path])) {
            $info = is_file($path) ? @getimagesize($path) : false;
            $type = $info[2] ?? 0;

            if (!$info || !in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
                return [0, 0];
            }

            if ($type === IMAGETYPE_JPEG) {
                $this->images[$path] = [
                    'name'   => 'Im' . (count($this->images) + 1),
                    'w'      => (int) $info[0],
                    'h'      => (int) $info[1],
                    'filter' => 'DCTDecode',
                    'data'   => (string) file_get_contents($path),
                ];
            } else {
                if (!function_exists('imagecreatefrompng')) {
                    return [0, 0];
                }
                $src = @imagecreatefrompng($path);
                if (!$src) {
                    return [0, 0];
                }
                $pw = imagesx($src);
                $ph = imagesy($src);
                $canvas = imagecreatetruecolor($pw, $ph);
                $white = imagecolorallocate($canvas, 255, 255, 255);
                imagefilledrectangle($canvas, 0, 0, $pw, $ph, $white);
                imagecopy($canvas, $src, 0, 0, 0, 0, $pw, $ph);

                ob_start();
                imagejpeg($canvas, null, 92);
                $jpgData = (string) ob_get_clean();

                imagedestroy($src);
                imagedestroy($canvas);

                $this->images[$path] = [
                    'name'   => 'Im' . (count($this->images) + 1),
                    'w'      => $pw,
                    'h'      => $ph,
                    'filter' => 'DCTDecode',
                    'data'   => $jpgData,
                ];
            }
        }

        $img = $this->images[$path];
        $h ??= $w * $img['h'] / $img['w'];
        $y = self::H - $yTop - $h;
        $this->add(sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q', $w, $h, $x, $y, $img['name']));
        return [$w, $h];
    }

    public function rect(float $x, float $yTop, float $w, float $h, ?array $fill = null, ?array $stroke = null, float $lw = 0.5): void
    {
        $y = self::H - $yTop - $h;
        $op = '';
        if ($fill) {
            $op .= sprintf('%.3F %.3F %.3F rg ', $fill[0] / 255, $fill[1] / 255, $fill[2] / 255);
        }
        if ($stroke) {
            $op .= sprintf('%.3F %.3F %.3F RG %.2F w ', $stroke[0] / 255, $stroke[1] / 255, $stroke[2] / 255, $lw);
        }
        $paint = $fill && $stroke ? 'B' : ($fill ? 'f' : 'S');
        $this->add($op . sprintf('%.2F %.2F %.2F %.2F re %s', $x, $y, $w, $h, $paint));
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $rgb = [180, 180, 180], float $lw = 0.5): void
    {
        $this->add(sprintf('%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S',
            $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255, $lw, $x1, self::H - $y1, $x2, self::H - $y2));
    }

    protected function add(string $op): void
    {
        $this->pages[$this->cur] .= $op . "\n";
    }

    protected static function latin(string $s): string
    {
        $c = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
        return $c === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $c;
    }

    protected static function esc(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], self::latin($s));
    }

    public function output(string $title = 'Dokumen'): string
    {
        $objs = [];
        $n = count($this->pages);
        $imgs = array_values($this->images);
        $imgCount = count($imgs);
        $first = 5 + $imgCount;
        $kids = [];
        for ($i = 0; $i < $n; $i++) {
            $kids[] = ($first + $i * 2) . ' 0 R';
        }
        $xobj = '';
        foreach ($imgs as $k => $im) {
            $xobj .= '/' . $im['name'] . ' ' . (5 + $k) . ' 0 R ';
        }
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($imgs as $k => $im) {
            $objs[5 + $k] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /%s /Length %d >>\nstream\n%s\nendstream",
                $im['w'],
                $im['h'],
                $im['filter'] ?? 'DCTDecode',
                strlen($im['data']),
                $im['data']
            );
        }
        for ($i = 0; $i < $n; $i++) {
            $pageNo = $first + $i * 2;
            $contentNo = $pageNo + 1;
            $stream = $this->pages[$i];
            $res = '/Font << /F1 3 0 R /F2 4 0 R >>' . ($xobj !== '' ? ' /XObject << ' . $xobj . '>>' : '');
            $objs[$pageNo] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << %s >> /Contents %d 0 R >>',
                self::W, self::H, $res, $contentNo);
            $objs[$contentNo] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
        }
        $info = count($objs) + 1;
        $objs[$info] = '<< /Title (' . self::esc($title) . ') /Producer (Gerai Pangan Nurani) >>';
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $no => $body) {
            $offsets[$no] = strlen($out);
            $out .= $no . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($out);
        $total = count($objs) + 1;
        $out .= "xref\n0 {$total}\n0000000000 65535 f \n";
        for ($i = 1; $i < $total; $i++) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $out .= "trailer\n<< /Size {$total} /Root 1 0 R /Info {$info} 0 R >>\nstartxref\n{$xref}\n%%EOF";
        return $out;
    }
}