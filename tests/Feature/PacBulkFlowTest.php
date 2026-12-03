<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Warga;
use App\Models\WargaImport;
use App\Support\SimpleXlsx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\Seeded;
use Tests\TestCase;

class PacBulkFlowTest extends TestCase
{
    use RefreshDatabase, Seeded;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        Storage::fake('local');
    }

    protected function xlsx(array $rows): UploadedFile
    {
        $path = SimpleXlsx::build('Warga', $rows, [0]);
        return new UploadedFile($path, 'warga.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    protected function docx(array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'dx');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $tr = '';
        foreach ($rows as $r) {
            $tr .= '<w:tr>';
            foreach ($r as $c) {
                $tr .= '<w:tc><w:p><w:r><w:t>' . htmlspecialchars($c) . '</w:t></w:r></w:p></w:tc>';
            }
            $tr .= '</w:tr>';
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:tbl>' . $tr . '</w:tbl></w:body></w:document>');
        $zip->close();
        return new UploadedFile($path, 'warga.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
    }

    protected function rows(): array
    {
        return [
            ['Nama', 'NIK', 'Nomor Telepon'],
            ['Siti Aminah', '3202015505920002', '081234567801'],
            ['Siti Aminah Ganda', '3202015505920002', '081234567802'],   // NIK duplikat
            ['Budi Pendek', '320201550592', '081234567803'],              // NIK 12 digit
            ['Agus Salah Telp', '3202011001900003', '12345'],             // telepon salah
            ['Dewi Lestari', '3202014408950004', '081234567805'],
        ];
    }

    public function test_excel_import_validates_detects_duplicates_and_confirms(): void
    {
        $pac = $this->u('pac@hanura.test');
        $this->actingAs($pac)->post('/pac/dokumen-warga', ['file' => $this->xlsx($this->rows())])->assertRedirect();
        $import = WargaImport::firstOrFail();
        $this->assertSame(5, $import->total_rows);
        $this->assertSame(2, $import->valid_rows);
        $this->assertSame(3, $import->invalid_rows);
        $this->assertSame('draft', $import->status);
        Storage::disk('local')->assertExists($import->stored_path);       // berkas privat

        // PAC memperbaiki baris telepon yang salah
        $row = $import->rows()->where('name', 'Agus Salah Telp')->first();
        $this->put(route('pac.warga.row.update', [$import, $row]), ['name' => 'Agus Salim', 'nik' => '3202011001900003', 'phone' => '085612345678'])->assertRedirect();
        $this->assertSame(3, $import->fresh()->valid_rows);

        $this->get(route('pac.warga.preview', $import))->assertOk()->assertSee('Siti Aminah');
        $this->post(route('pac.warga.confirm', $import))->assertRedirect(route('pac.warga'));
        $this->assertSame('confirmed', $import->fresh()->status);
        $this->assertSame(3, Warga::where('pac_user_id', $pac->id)->count());       // hanya yang valid
        $w = Warga::first();
        $this->assertNotSame('3202015505920002', $w->getRawOriginal('nik'));       // terenkripsi
        $this->assertStringStartsWith('************', $w->nik_masked);
    }

    public function test_word_import_reads_table(): void
    {
        $this->actingAs($this->u('pac@hanura.test'))->post('/pac/dokumen-warga', ['file' => $this->docx($this->rows())])->assertRedirect();
        $import = WargaImport::firstOrFail();
        $this->assertSame('docx', $import->file_type);
        $this->assertSame(2, $import->valid_rows);
    }

    public function test_bad_file_is_rejected_with_message(): void
    {
        $bad = UploadedFile::fake()->createWithContent('warga.xlsx', 'bukan file excel sungguhan');
        $this->actingAs($this->u('pac@hanura.test'))->post('/pac/dokumen-warga', ['file' => $bad])->assertSessionHas('error');
        $this->assertSame(0, WargaImport::count());
        $this->post('/pac/dokumen-warga', ['file' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('file');
    }

    public function test_template_download(): void
    {
        $this->actingAs($this->u('pac@hanura.test'))->get('/pac/dokumen-warga/template')->assertOk();
    }

    public function test_pac_checkout_requires_confirmed_document_then_pays(): void
    {
        $pac = $this->u('pac@hanura.test');
        $product = $this->pacProduct('HN-BRS-001');

        $this->actingAs($pac)->postJson('/cart/add', ['product_id' => $product->id, 'qty' => 500])->assertOk(); // PAC tidak dibatasi stok toko
        $this->get('/pac/checkout')->assertOk()->assertSee('Dokumen');
        $this->get('/checkout')->assertRedirect(route('pac.checkout'));          // PAC tidak memakai checkout umum

        // tanpa dokumen -> ditolak
        $this->post('/pac/checkout', [])->assertSessionHasErrors('warga_import_id');

        $this->post('/pac/dokumen-warga', ['file' => $this->xlsx($this->rows())]);
        $import = WargaImport::firstOrFail();
        // dokumen draft belum boleh dipakai
        $this->post('/pac/checkout', ['warga_import_id' => $import->id])->assertSessionHas('error');
        $this->post(route('pac.warga.confirm', $import));

        $this->post('/pac/checkout', ['warga_import_id' => $import->id, 'notes' => 'Antar sore'])->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame('pac', $order->channel);
        $this->assertSame($pac->id, $order->user_id);
        $this->assertSame($import->id, $order->warga_import_id);
        $stockBefore = $product->fresh()->stock;

        $this->post(route('pay.simulate', [$order->order_number, $order->access_token]))->assertRedirect();
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertStringStartsWith('INV-PAC-', $order->invoice->invoice_number);   // invoice PAC dapat dibedakan
        $this->assertSame($stockBefore, $product->fresh()->stock);                     // stok toko tidak berkurang
        $this->get(route('pac.orders.invoice', $order))->assertOk()->assertSee('BORONGAN PAC');

        // PAC lain tidak boleh membuka
        $this->actingAs($this->u('pac2@hanura.test'))->get(route('pac.orders.show', $order))->assertNotFound();
        $this->get(route('pay.show', [$order->order_number, $order->access_token]))->assertForbidden();
        $this->get(route('pac.orders.invoice', $order))->assertForbidden();
    }
}