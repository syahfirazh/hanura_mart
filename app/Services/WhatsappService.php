<?php

namespace App\Services;

use App\Jobs\SendWhatsappRecipient;
use App\Models\Customer;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\User;
use App\Models\WhatsappMessage;
use App\Models\WhatsappRecipient;
use App\Support\Fmt;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * WhatsApp Business Cloud API (resmi Meta) dengan antrean, jeda antar pesan,
 * batas harian, retry, dan penghormatan terhadap opt-in / opt-out.
 */
class WhatsappService
{
    public function isLive(): bool
    {
        return config('hanura.whatsapp_api.driver') === 'cloud';
    }

    // ---------------------------------------------------------------
    //  Audiens (hanya yang sudah memberi persetujuan promosi)
    // ---------------------------------------------------------------
    /**
     * @param array $f target: all|customers|pacs, district_id, dapil_id, from, to, min_orders, customer_ids[], pac_ids[]
     * @return Collection<int,array{name:string,phone:string,customer_id:?int,user_id:?int,kind:string}>
     */
    public function audience(array $f): Collection
    {
        $target = $f['target'] ?? 'all';
        $out = collect();
        $from = !empty($f['from']) ? \Carbon\Carbon::parse($f['from'])->startOfDay() : null;
        $to   = !empty($f['to']) ? \Carbon\Carbon::parse($f['to'])->endOfDay() : null;
        $minOrders = (int) ($f['min_orders'] ?? 0);
        $hasRegion = !empty($f['district_id']) || !empty($f['dapil_id']);

        // Pelanggan umum (tanpa wilayah). Filter wilayah hanya relevan untuk PAC.
        if (in_array($target, ['all', 'customers'], true)) {
            $q = Customer::query()->where('wa_consent', true);
            if (!empty($f['customer_ids'])) {
                $q->whereIn('id', (array) $f['customer_ids']);
            }
            if ($from || $to || $minOrders > 0) {
                $q->whereHas('orders', function ($o) use ($from, $to) {
                    $o->where('payment_status', 'paid');
                    if ($from) { $o->where('paid_at', '>=', $from); }
                    if ($to)   { $o->where('paid_at', '<=', $to); }
                });
                if ($minOrders > 0) {
                    $q->withCount(['orders as paid_orders_count' => fn ($o) => $o->where('payment_status', 'paid')]);
                }
            }
            if (!$hasRegion || $target === 'customers') {
                foreach ($q->get() as $c) {
                    if ($minOrders > 0 && ($c->paid_orders_count ?? 0) < $minOrders) {
                        continue;
                    }
                    $out->push(['name' => $c->name, 'phone' => Fmt::normalizePhone($c->phone), 'customer_id' => $c->id, 'user_id' => null, 'kind' => 'customer']);
                }
            }
        }

        // PAC
        if (in_array($target, ['all', 'pacs'], true)) {
            $q = User::query()->whereHas('role', fn ($r) => $r->where('name', 'pac'))
                ->where('is_active', true)
                ->whereHas('pacProfile', function ($p) use ($f) {
                    $p->where('wa_consent', true);
                    if (!empty($f['district_id'])) { $p->where('district_id', $f['district_id']); }
                    if (!empty($f['dapil_id']))    { $p->where('dapil_id', $f['dapil_id']); }
                })->with('pacProfile');
            if (!empty($f['pac_ids'])) {
                $q->whereIn('id', (array) $f['pac_ids']);
            }
            if ($from || $to) {
                $q->whereHas('orders' , function ($o) use ($from, $to) {
                    $o->where('payment_status', 'paid');
                    if ($from) { $o->where('paid_at', '>=', $from); }
                    if ($to)   { $o->where('paid_at', '<=', $to); }
                });
            }
            foreach ($q->get() as $u) {
                $out->push(['name' => $u->pacProfile->coordinator_name, 'phone' => Fmt::normalizePhone($u->pacProfile->phone), 'customer_id' => null, 'user_id' => $u->id, 'kind' => 'pac']);
            }
        }

        return $out->unique('phone')->values();
    }

    // ---------------------------------------------------------------
    //  Antrean broadcast
    // ---------------------------------------------------------------
    public function queue(User $admin, array $data, Collection $audience, ?UploadedFile $image = null): WhatsappMessage
    {
        if ($audience->isEmpty()) {
            throw new \DomainException('Tidak ada penerima yang memenuhi syarat (pastikan sudah memberi persetujuan promosi).');
        }
        $body = trim((string) ($data['body'] ?? ''));
        $path = $image ? $image->store('wa', 'public') : null;
        if ($body === '' && !$path) {
            throw new \DomainException('Isi pesan atau unggah gambar terlebih dahulu.');
        }

        $message = DB::transaction(function () use ($admin, $body, $path, $audience, $data) {
            $m = WhatsappMessage::create([
                'user_id'  => $admin->id,
                'kind'     => $body !== '' && $path ? 'both' : ($path ? 'image' : 'text'),
                'body'     => $body,
                'image_path' => $path,
                'audience' => Str::limit((string) ($data['audience_label'] ?? 'Kustom'), 180, ''),
                'status'   => 'queued',
                'total'    => $audience->count(),
            ]);
            foreach ($audience as $a) {
                $m->recipients()->create([
                    'customer_id' => $a['customer_id'],
                    'user_id'     => $a['user_id'],
                    'name'        => $a['name'],
                    'phone'       => $a['phone'],
                    'status'      => 'queued',
                ]);
            }
            return $m;
        });

        $gap = max(0, (int) config('hanura.whatsapp_api.gap_seconds', 2));
        foreach ($message->recipients()->orderBy('id')->get() as $i => $r) {
            SendWhatsappRecipient::dispatch($r->id)->delay(now()->addSeconds($i * $gap));
        }
        return $message;
    }

    /** Dipanggil oleh job untuk satu penerima. Melempar exception bila perlu retry. */
    public function deliver(WhatsappRecipient $r): void
    {
        $r->refresh();
        if (in_array($r->status, ['sent', 'simulated', 'skipped'], true)) {
            return;
        }
        $m = $r->message;

        // Opt-out: cabut persetujuan setelah antre -> lewati
        $stillConsent = true;
        if ($r->customer_id) {
            $stillConsent = (bool) Customer::whereKey($r->customer_id)->value('wa_consent');
        } elseif ($r->user_id) {
            $stillConsent = (bool) \App\Models\PacProfile::where('user_id', $r->user_id)->value('wa_consent');
        }
        if (!$stillConsent) {
            $this->finish($r, 'skipped', 'Penerima mencabut persetujuan promosi (opt-out).');
            return;
        }

        // Batas harian
        $limit = (int) config('hanura.whatsapp_api.daily_limit', 500);
        $sentToday = WhatsappRecipient::whereIn('status', ['sent', 'simulated'])->whereDate('sent_at', today())->count();
        if ($sentToday >= $limit) {
            $this->finish($r, 'skipped', "Batas kirim harian ({$limit}) tercapai.");
            return;
        }

        $r->increment('attempts');
        $text = trim((string) $m->body);
        $text = trim($text . "\n\nBalas STOP untuk berhenti menerima promo.");

        if (!$this->isLive()) {
            Log::info("[WA-DEMO] ke {$r->phone}: {$text}" . ($m->image_path ? ' [+gambar]' : ''));
            $this->finish($r, 'simulated', 'Mode demo (WHATSAPP_DRIVER=log): pesan dicatat, tidak dikirim.');
            return;
        }

        $cfg = config('hanura.whatsapp_api');
        $param = Str::limit(trim(preg_replace('/\s+/', ' ', $text)), 1000, '');
        $template = [
            'name'       => $cfg['template'],
            'language'   => ['code' => $cfg['language']],
            'components' => [],
        ];
        if ($m->image_path) {
            $template['components'][] = ['type' => 'header', 'parameters' => [['type' => 'image', 'image' => ['link' => asset('storage/' . $m->image_path)]]]];
        }
        $template['components'][] = ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $param]]];

        $res = Http::withToken((string) $cfg['token'])->acceptJson()->asJson()->timeout(20)
            ->post("https://graph.facebook.com/{$cfg['version']}/{$cfg['phone_number_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to'                => $r->phone,
                'type'              => 'template',
                'template'          => $template,
            ]);
        if ($res->successful()) {
            $this->finish($r, 'sent', Str::limit($res->body(), 500, ''));
            return;
        }
        // 5xx / 429 -> coba lagi; 4xx lain -> gagal permanen
        if ($res->status() >= 500 || $res->status() === 429) {
            throw new \RuntimeException('WhatsApp API sementara bermasalah: HTTP ' . $res->status());
        }
        $this->finish($r, 'failed', Str::limit($res->body(), 500, ''));
    }

    public function markFailed(WhatsappRecipient $r, string $reason): void
    {
        $r->refresh();
        if (!in_array($r->status, ['sent', 'simulated', 'skipped', 'failed'], true)) {
            $this->finish($r, 'failed', Str::limit($reason, 500, ''));
        }
    }

    protected function finish(WhatsappRecipient $r, string $status, string $response): void
    {
        $r->update(['status' => $status, 'response' => $response, 'sent_at' => in_array($status, ['sent', 'simulated']) ? now() : null]);
        $m = $r->message;
        $m->update([
            'sent_count'    => $m->recipients()->whereIn('status', ['sent', 'simulated'])->count(),
            'failed_count'  => $m->recipients()->where('status', 'failed')->count(),
            'skipped_count' => $m->recipients()->where('status', 'skipped')->count(),
            'status'        => $m->recipients()->whereIn('status', ['queued'])->exists() ? 'processing' : 'done',
        ]);
    }

    // ---------------------------------------------------------------
    //  Pesan transaksional (OTP, notifikasi distribusi)
    // ---------------------------------------------------------------
    public function sendOtp(string $phone, string $code, string $fallbackText): void
    {
        $to = Fmt::normalizePhone($phone);
        if (!$this->isLive()) {
            Log::info("[OTP-DEMO] {$to}: {$code}");
            NotificationLog::create(['type' => 'otp', 'to' => $to, 'message' => 'OTP (demo) dibuat.', 'status' => 'simulated']);
            return;
        }
        $cfg = config('hanura.whatsapp_api');
        $res = Http::withToken((string) $cfg['token'])->acceptJson()->asJson()->timeout(20)
            ->post("https://graph.facebook.com/{$cfg['version']}/{$cfg['phone_number_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to'                => $to,
                'type'              => 'template',
                'template'          => [
                    'name'       => env('WHATSAPP_OTP_TEMPLATE', 'otp_hanura'),
                    'language'   => ['code' => $cfg['language']],
                    'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]]],
                ],
            ]);
        NotificationLog::create(['type' => 'otp', 'to' => $to, 'message' => 'OTP dikirim via WhatsApp API.', 'status' => $res->successful() ? 'sent' : 'failed']);
        if (!$res->successful()) {
            throw new \DomainException('Kode verifikasi gagal dikirim. Coba lagi beberapa saat.');
        }
    }

    /** Catatan notifikasi internal (mis. pesanan baru untuk stokis). */
    public function notify(string $type, ?string $phone, string $message): void
    {
        NotificationLog::create([
            'type' => $type, 'to' => $phone ? Fmt::normalizePhone($phone) : null,
            'message' => Str::limit($message, 500, ''), 'status' => 'logged',
        ]);
    }
}
