<?php

namespace Tests\Unit;

use App\Support\Fmt;
use App\Support\Geo;
use App\Support\SimplePdf;
use Database\Seeders\RegionSeeder;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    public function test_format_helpers(): void
    {
        $this->assertSame('Rp 1.250.000', Fmt::rp(1250000));
        $this->assertSame('6281234567890', Fmt::normalizePhone('0812-3456-7890'));
        $this->assertTrue(Fmt::validNik('3202011001900001'));
        $this->assertFalse(Fmt::validNik('320201100190000'));
        $this->assertTrue(Fmt::validPhone('081234567890'));
        $this->assertFalse(Fmt::validPhone('12345'));
        $this->assertSame('************0001', Fmt::maskNik('0001'));
        $this->assertSame('0812*****890', Fmt::maskPhone('081234567890'));
    }

    public function test_geo_parses_google_maps_links(): void
    {
        $this->assertSame([-6.92, 106.93], Geo::parseUrl('https://www.google.com/maps/place/X/@-6.92,106.93,17z'));
        $this->assertSame([null, null], Geo::parseUrl('https://example.com'));
        $this->assertStringContainsString('maps', Geo::link(-6.9, 106.9, null, null));
    }

    public function test_dapil_master_data_is_complete(): void
    {
        $this->assertCount(6, RegionSeeder::MAP);
        $all = array_merge(...array_values(RegionSeeder::MAP));
        $this->assertCount(47, $all);
        $this->assertCount(47, array_unique($all));
    }

    public function test_pdf_writer_produces_valid_structure(): void
    {
        $pdf = new SimplePdf();
        $pdf->text(40, 40, 'Halo (dunia) \\ test', 12, true);
        $pdf->addPage();
        $pdf->rect(10, 10, 100, 20, [20, 83, 45]);
        $out = $pdf->output('Uji');
        $this->assertStringStartsWith('%PDF-1.4', $out);
        $this->assertStringContainsString('/Count 2', $out);
        preg_match('/startxref\n(\d+)/', $out, $m);
        $this->assertSame('xref', substr($out, (int) $m[1], 4));   // offset xref benar
        preg_match_all('/^(\d{10}) 00000 n $/m', $out, $offs);
        foreach ($offs[1] as $i => $off) {
            $this->assertMatchesRegularExpression('/^' . ($i + 1) . ' 0 obj/', substr($out, (int) $off, 12));
        }
    }

    public function test_pdf_embeds_jpeg_logos_with_valid_xref(): void
    {
        $dir = __DIR__ . '/../../public/img/brand/';
        $pdf = new SimplePdf();
        [$w, $h] = $pdf->image($dir . 'pdf-hanura.jpg', 40, 20, 52.6, 58);
        $this->assertEquals([52.6, 58], [$w, $h]);
        $pdf->image($dir . 'pdf-gph.jpg', 120, 52, 15, 15);
        $pdf->image($dir . 'pdf-gph.jpg', 150, 52, 15, 15);      // gambar sama dipakai ulang (tidak diduplikasi)
        $this->assertSame([0, 0], $pdf->image($dir . 'tidak-ada.jpg', 0, 0, 10));
        $pdf->addPage();
        $out = $pdf->output('Logo');
        $this->assertSame(2, substr_count($out, '/Subtype /Image'));
        $this->assertStringContainsString('/XObject <<', $out);
        $this->assertStringContainsString('/Filter /DCTDecode', $out);
        preg_match('/startxref\n(\d+)/', $out, $m);
        $this->assertSame('xref', substr($out, (int) $m[1], 4));
        preg_match_all('/^(\d{10}) 00000 n $/m', $out, $offs);
        foreach ($offs[1] as $i => $off) {
            $this->assertMatchesRegularExpression('/^' . ($i + 1) . ' 0 obj/', substr($out, (int) $off, 12));
        }
        // panjang stream gambar sesuai ukuran berkas
        $this->assertStringContainsString('/Length ' . filesize($dir . 'pdf-hanura.jpg') . ' >>', $out);
    }
}
