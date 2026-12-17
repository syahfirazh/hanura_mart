<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Dapil;
use App\Models\District;
use App\Models\User;
use App\Models\Warga;
use App\Models\WhatsappMessage;
use App\Services\WhatsappService;
use App\Support\Audit;
use Illuminate\Http\Request;

class WhatsappController extends Controller
{
    public function __construct(protected WhatsappService $wa)
    {
    }

    protected function routePrefix(Request $request): string
    {
        return $request->routeIs('owner.*') ? 'owner.whatsapp' : 'admin.whatsapp';
    }

    protected function filters(Request $r): array
    {
        return $r->validate([
            'target'         => ['required', 'in:all,warga,customers,pacs'],
            'district_id'    => ['nullable', 'integer'],
            'dapil_id'       => ['nullable', 'integer'],
            'from'           => ['nullable', 'date'],
            'to'             => ['nullable', 'date'],
            'min_orders'     => ['nullable', 'integer', 'min:0', 'max:1000'],
            'warga_ids'      => ['nullable', 'array'],
            'warga_ids.*'    => ['integer'],
            'customer_ids'   => ['nullable', 'array'],
            'customer_ids.*' => ['integer'],
            'pac_ids'        => ['nullable', 'array'],
            'pac_ids.*'      => ['integer'],
        ]);
    }

    public function index(Request $request)
    {
        $prefix = $this->routePrefix($request);

        $contactsQuery = Customer::query()
            ->where('wa_consent', true)
            ->whereNotNull('phone')
            ->where('phone', '!=', '');

        $manualContacts = (clone $contactsQuery)
            ->orderByDesc('id')
            ->limit(25)
            ->get(['id', 'name', 'phone', 'wa_consent']);

        $wargas = Warga::query()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        return view('whatsapp.index', [
            'routePrefix'    => $prefix,
            'messages'       => WhatsappMessage::with('user')->latest('id')->paginate(8),
            'dapils'         => Dapil::orderBy('number')->get(),
            'districts'      => District::orderBy('name')->get(),
            'wargas'         => $wargas,
            'customers'      => (clone $contactsQuery)->orderBy('name')->get(['id', 'name', 'phone']),
            'manualContacts' => $manualContacts,
            'pacs'           => User::whereHas('role', fn ($r) => $r->where('name', 'pac'))->with('pacProfile')->get(),
            'live'           => $this->wa->isLive(),
            'consented'      => (clone $contactsQuery)->count(),
            'total'          => Customer::count(),
            'wargaCount'     => $wargas->count(),
            'manualCount'    => (clone $contactsQuery)->count(),
        ]);
    }

    public function storeContact(Request $request)
    {
        $prefix = $this->routePrefix($request);
        $data = $request->validate([
            'contact_name'  => ['required', 'string', 'min:2', 'max:120'],
            'contact_phone' => ['required', 'string', 'min:8', 'max:25'],
        ], [
            'contact_name.required'  => 'Nama kontak wajib diisi.',
            'contact_phone.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        try {
            $customer = $this->wa->addManualContact($data['contact_name'], $data['contact_phone']);
        } catch (\DomainException $e) {
            return redirect()->route($prefix . '.index')->with('error', $e->getMessage());
        }

        Audit::record('WA_CONTACT_ADD', "Tambah kontak WA manual: {$customer->name} ({$customer->phone}).", 'customer', $customer->id);

        return redirect()->route($prefix . '.index')
            ->with('success', "Kontak {$customer->name} ({$customer->phone}) berhasil ditambahkan ke daftar penerima WhatsApp.");
    }

    /** Pratinjau jumlah penerima (AJAX). */
    public function preview(Request $request)
    {
        $aud = $this->wa->audience($this->filters($request));
        return response()->json([
            'count'  => $aud->count(),
            'sample' => $aud->take(8)->map(fn ($a) => $a['name'] . ' (' . $a['phone'] . ')')->values(),
        ]);
    }

    public function send(Request $request)
    {
        $prefix = $this->routePrefix($request);
        $f = $this->filters($request);
        $data = $request->validate([
            'body'  => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
        ]);

        $aud = $this->wa->audience($f);
        $targetNames = [
            'all'       => 'Semua (Warga + Pelanggan + PAC)',
            'warga'     => 'Data Warga',
            'customers' => 'Pelanggan Umum',
            'pacs'      => 'PAC',
        ];
        $label = ($targetNames[$f['target']] ?? 'Kustom')
            . (!empty($f['dapil_id']) ? ' • Dapil' : '')
            . (!empty($f['district_id']) ? ' • Kecamatan' : '');

        try {
            $m = $this->wa->queue(
                $request->user(),
                ['body' => $data['body'] ?? '', 'audience_label' => $label],
                $aud,
                $request->file('image')
            );
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        Audit::record('WA_BROADCAST', "Broadcast WhatsApp ke {$m->total} penerima diproses.", 'whatsapp', $m->id);

        return redirect()->route($prefix . '.show', $m)
            ->with('success', "{$m->total} pesan berhasil diproses" . ($this->wa->isLive() ? '.' : ' (mode demo: tercatat & diproses).'));
    }

    public function show(Request $request, WhatsappMessage $message)
    {
        $message->load('user');
        return view('admin.whatsapp-show', [
            'routePrefix' => $this->routePrefix($request),
            'm'           => $message,
            'recipients'  => $message->recipients()->orderBy('id')->paginate(25),
        ]);
    }
}   