<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Dapil;
use App\Models\District;
use App\Models\User;
use App\Models\WhatsappMessage;
use App\Services\WhatsappService;
use App\Support\Audit;
use Illuminate\Http\Request;

class WhatsappController extends Controller
{
    public function __construct(protected WhatsappService $wa)
    {
    }

    protected function filters(Request $r): array
    {
        return $r->validate([
            'target'       => ['required', 'in:all,customers,pacs'],
            'district_id'  => ['nullable', 'integer'],
            'dapil_id'     => ['nullable', 'integer'],
            'from'         => ['nullable', 'date'],
            'to'           => ['nullable', 'date'],
            'min_orders'   => ['nullable', 'integer', 'min:0', 'max:1000'],
            'customer_ids' => ['nullable', 'array'],
            'customer_ids.*' => ['integer'],
            'pac_ids'      => ['nullable', 'array'],
            'pac_ids.*'    => ['integer'],
        ]);
    }

    public function index()
    {
        return view('admin.whatsapp', [
            'messages'  => WhatsappMessage::with('user')->latest('id')->paginate(8),
            'dapils'    => Dapil::orderBy('number')->get(),
            'districts' => District::orderBy('name')->get(),
            'customers' => Customer::where('wa_consent', true)->orderBy('name')->get(['id', 'name']),
            'pacs'      => User::whereHas('role', fn ($r) => $r->where('name', 'pac'))->with('pacProfile')->get(),
            'live'      => $this->wa->isLive(),
            'consented' => Customer::where('wa_consent', true)->count(),
            'total'     => Customer::count(),
        ]);
    }

    /** Pratinjau jumlah penerima (AJAX). */
    public function preview(Request $request)
    {
        $aud = $this->wa->audience($this->filters($request));
        return response()->json(['count' => $aud->count(), 'sample' => $aud->take(5)->map(fn ($a) => $a['name'])->values()]);
    }

    public function send(Request $request)
    {
        $f = $this->filters($request);
        $data = $request->validate([
            'body'  => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
        ]);
        $aud = $this->wa->audience($f);
        $label = ['all' => 'Semua penerima', 'customers' => 'Pelanggan umum', 'pacs' => 'PAC'][$f['target']]
            . (!empty($f['dapil_id']) ? ' • Dapil' : '') . (!empty($f['district_id']) ? ' • Kecamatan' : '')
            . (!empty($f['from']) ? ' • Periode ' . $f['from'] . '..' . ($f['to'] ?? '') : '');
        try {
            $m = $this->wa->queue($request->user(), ['body' => $data['body'] ?? '', 'audience_label' => $label], $aud, $request->file('image'));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
        Audit::record('WA_BROADCAST', "Broadcast WhatsApp ke {$m->total} penerima dimasukkan antrean.", 'whatsapp', $m->id);
        return redirect()->route('admin.whatsapp.show', $m)->with('success', "{$m->total} pesan masuk antrean" . ($this->wa->isLive() ? '.' : ' (mode demo: dicatat, tidak benar-benar dikirim).'));
    }

    public function show(WhatsappMessage $message)
    {
        $message->load('user');
        return view('admin.whatsapp-show', ['m' => $message, 'recipients' => $message->recipients()->orderBy('id')->paginate(25)]);
    }
}
