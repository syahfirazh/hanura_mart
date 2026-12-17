<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\NotificationLog;
use App\Models\PacProfile;
use App\Models\User;
use App\Models\Warga;
use App\Models\WhatsappMessage;
use App\Models\WhatsappRecipient;
use App\Support\Fmt;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * WhatsApp Business Cloud API (resmi Meta) dengan pemrosesan antrean,
 * dukungan Warga + Pelanggan Umum + PAC + Kontak Manual, dan opt-in / opt-out.
 */
class WhatsappService
{
    public function isLive(): bool
    {
        return config('hanura.whatsapp_api.driver') === 'cloud';
    }

    /**
     * Tambah kontak WhatsApp manual (Nama + No. Telp) tanpa pembelian terlebih dahulu.
     */
    public function addManualContact(string $name, string $phone): Customer
    {
        $cleanName = trim($name);
        $normalizedPhone = Fmt::normalizePhone($phone);

        if (mb_strlen($cleanName) < 2) {
            throw new \DomainException('Nama kontak minimal 2 karakter.');
        }
        if (!Fmt::validPhone($phone) && strlen(preg_replace('/\D+/', '', $normalizedPhone)) < 9) {
            throw new \DomainException('Nomor telepon/WhatsApp tidak valid.');
        }

        $existing = Customer::where('phone', $normalizedPhone)->first();
        if ($existing) {
            $existing->update([
                'name'       => $cleanName,
                'wa_consent' => true,
            ]);
            return $existing->fresh();
        }

        $payload = [
            'name'       => $cleanName,
            'phone'      => $normalizedPhone,
            'wa_consent' => true,
        ];
        if (Schema::hasColumn('customers', 'source')) {
            $payload['source'] = 'manual_wa';
        }

        return Customer::create($payload);
    }

    /**
     * @param array $f target: all|warga|customers|pacs, district_id, dapil_id, from, to, min_orders, warga_ids[], customer_ids[], pac_ids[]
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
        $selectedWarga = !empty($f['warga_ids']) ? array_map('intval', (array) $f['warga_ids']) : [];

        // 1. Data Warga yang sudah masuk di database
        $shouldIncludeWarga = (in_array($target, ['all', 'warga'], true) && !$from && !$to && $minOrders <= 0)
            || (!empty($selectedWarga) && $target !== 'pacs');

        if ($shouldIncludeWarga) {
            $wq = Warga::query()
                ->whereNotNull('phone')
                ->where('phone', '!=', '');

            if (!empty($selectedWarga)) {
                $wq->whereIn('id', $selectedWarga);
            }

            if ($hasRegion) {
                $wq->whereHas('pac.pacProfile', function ($p) use ($f) {
                    if (!empty($f['district_id'])) {
                        $p->where('district_id', $f['district_id']);
                    }
                    if (!empty($f['dapil_id'])) {
                        $p->where('dapil_id', $f['dapil_id']);
                    }
                });
            }

            foreach ($wq->orderBy('name')->get() as $w) {
                $normPhone = Fmt::normalizePhone((string) $w->phone);
                if ($normPhone === '') {
                    continue;
                }
                $out->push([
                    'name'        => $w->name,
                    'phone'       => $normPhone,
                    'customer_id' => null,
                    'user_id'     => null,
                    'kind'        => 'warga',
                ]);
            }
        }

        // 2. Pelanggan umum & kontak manual (sudah opt-in wa_consent)
        if (in_array($target, ['all', 'customers'], true) && empty($selectedWarga)) {
            $q = Customer::query()
                ->where('wa_consent', true)
                ->whereNotNull('phone')
                ->where('phone', '!=', '');

            if (!empty($f['customer_ids'])) {
                $q->whereIn('id', (array) $f['customer_ids']);
            }
            if ($from || $to || $minOrders > 0) {
                $q->whereHas('orders', function ($o) use ($from, $to) {
                    $o->where('payment_status', 'paid');
                    if ($from) {
                        $o->where('paid_at', '>=', $from);
                    }
                    if ($to) {
                        $o->where('paid_at', '<=', $to);
                    }
                });
                if ($minOrders > 0) {
                    $q->withCount(['orders as paid_orders_count' => fn ($o) => $o->where('payment_status', 'paid')]);
                }
            }
            if (!$hasRegion || $target === 'customers') {
                foreach ($q->orderBy('name')->get() as $c) {
                    if ($minOrders > 0 && ($c->paid_orders_count ?? 0) < $minOrders) {
                        continue;
                    }
                    $normPhone = Fmt::normalizePhone((string) $c->phone);
                    if ($normPhone === '') {
                        continue;
                    }
                    $out->push([
                        'name'        => $c->name,
                        'phone'       => $normPhone,
                        'customer_id' => $c->id,
                        'user_id'     => null,
                        'kind'        => 'customer',
                    ]);
                }
            }
        }

        // 3. PAC
        if (in_array($target, ['all', 'pacs'], true) && empty($selectedWarga)) {
            $q = User::query()->whereHas('role', fn ($r) => $r->where('name', 'pac'))
                ->where('is_active', true)
                ->whereHas('pacProfile', function ($p) use ($f) {
                    $p->where('wa_consent', true);
                    if (!empty($f['district_id'])) {
                        $p->where('district_id', $f['district_id']);
                    }
                    if (!empty($f['dapil_id'])) {
                        $p->where('dapil_id', $f['dapil_id']);
                    }
                })->with('pacProfile');

            if (!empty($f['pac_ids'])) {
                $q->whereIn('id', (array) $f['pac_ids']);
            }
            if ($from || $to) {
                $q->whereHas('orders', function ($o) use ($from, $to) {
                    $o->where('payment_status', 'paid');
                    if ($from) {
                        $o->where('paid_at', '>=', $from);
                    }
                    if ($to) {
                        $o->where('paid_at', '<=', $to);
                    }
                });
            }
            foreach ($q->get() as $u) {
                $normPhone = Fmt::normalizePhone((string) ($u->pacProfile?->phone ?? ''));
                if ($normPhone === '') {
                    continue;
                }
                $out->push([
                    'name'        => $u->pacProfile?->coordinator_name ?? $u->name,
                    'phone'       => $normPhone,
                    'customer_id' => null,
                    'user_id'     => $u->id,
                    'kind'        => 'pac',
                ]);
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
            throw new \DomainException('Tidak ada penerima yang memenuhi syarat. Coba pilih target lain atau tambah kontak manual.');
        }
        $body = trim((string) ($data['body'] ?? ''));
        $path = $image ? $image->store('wa', 'public') : null;
        if ($body === '' && !$path) {
            throw new \DomainException('Isi pesan atau unggah gambar terlebih dahulu.');
        }

        if ($this->isLive()) {
            $cfg = config('hanura.whatsapp_api');
            if (empty($cfg['token']) || empty($cfg['phone_number_id']) || empty($cfg['template'])) {
                throw new \DomainException('Konfigurasi WhatsApp Cloud API belum lengkap (WHATSAPP_ACCESS_TOKEN, WHATSAPP_PHONE_NUMBER_ID, WHATSAPP_TEMPLATE).');
            }
        }

        $message = DB::transaction(function () use ($admin, $body, $path, $audience, $data) {
            $m = WhatsappMessage::create([
                'user_id'    => $admin->id,
                'kind'       => $body !== '' && $path ? 'both' : ($path ? 'image' : 'text'),
                'body'       => $body,
                'image_path' => $path,
                'audience'   => Str::limit((string) ($data['audience_label'] ?? 'Kustom'), 180, ''),
                'status'     => 'processing',
                'total'      => $audience->count(),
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

        foreach ($message->recipients()->orderBy('id')->get() as $r) {
            try {
                $this->deliver($r);
            } catch (\Throwable $e) {
                $this->markFailed($r, $e->getMessage());
            }
        }

        return $message->fresh();
    }

    /** Dipanggil oleh job atau proses langsung untuk satu penerima. */
    public function deliver(WhatsappRecipient $r): void
    {
        $r->refresh();
        if (in_array($r->status, ['sent', 'simulated', 'skipped'], true)) {
            return;
        }
        $m = $r->message;

        $stillConsent = true;
        if ($r->customer_id) {
            $stillConsent = (bool) Customer::whereKey($r->customer_id)->value('wa_consent');
        } elseif ($r->user_id) {
            $stillConsent = (bool) PacProfile::where('user_id', $r->user_id)->value('wa_consent');
        }
        if (!$stillConsent) {
            $this->finish($r, 'skipped', 'Penerima mencabut persetujuan promosi (opt-out).');
            return;
        }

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
            $this->finish($r, 'simulated', 'Mode demo (WHATSAPP_DRIVER=log): pesan dicatat dan diproses.');
            return;
        }

        $cfg = config('hanura.whatsapp_api');
        $version = $cfg['version'] ?? 'v21.0';
        $phoneNumberId = $cfg['phone_number_id'];
        $param = Str::limit(trim(preg_replace('/\s+/', ' ', $text)), 1000, '');

        $template = [
            'name'       => $cfg['template'],
            'language'   => ['code' => $cfg['language'] ?? 'id'],
            'components' => [],
        ];
        if ($m->image_path) {
            $template['components'][] = [
                'type'       => 'header',
                'parameters' => [[
                    'type'  => 'image',
                    'image' => ['link' => asset('storage/' . $m->image_path)],
                ]],
            ];
        }
        $template['components'][] = [
            'type'       => 'body',
            'parameters' => [[
                'type' => 'text',
                'text' => $param,
            ]],
        ];

        $res = Http::withToken((string) $cfg['token'])
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'recipient_type'    => 'individual',
                'to'                => $r->phone,
                'type'              => 'template',
                'template'          => $template,
            ]);

        if ($res->successful()) {
            $this->finish($r, 'sent', Str::limit($res->body(), 500, ''));
            return;
        }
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

    public function sendOtp(string $phone, string $code, string $fallbackText): void
    {
        $to = Fmt::normalizePhone($phone);
        if (!$this->isLive()) {
            Log::info("[OTP-DEMO] {$to}: {$code}");
            NotificationLog::create(['type' => 'otp', 'to' => $to, 'message' => 'OTP (demo) dibuat.', 'status' => 'simulated']);
            return;
        }
        $cfg = config('hanura.whatsapp_api');
        $version = $cfg['version'] ?? 'v21.0';
        $phoneNumberId = $cfg['phone_number_id'];
        $res = Http::withToken((string) $cfg['token'])
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'recipient_type'    => 'individual',
                'to'                => $to,
                'type'              => 'template',
                'template'          => [
                    'name'       => env('WHATSAPP_OTP_TEMPLATE', 'otp_gpn'),
                    'language'   => ['code' => $cfg['language'] ?? 'id'],
                    'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]]],
                ],
            ]);
        NotificationLog::create(['type' => 'otp', 'to' => $to, 'message' => 'OTP dikirim via WhatsApp API.', 'status' => $res->successful() ? 'sent' : 'failed']);
        if (!$res->successful()) {
            throw new \DomainException('Kode verifikasi gagal dikirim. Coba lagi beberapa saat.');
        }
    }

    public function notify(string $type, ?string $phone, string $message): void
    {
        NotificationLog::create([
            'type' => $type, 'to' => $phone ? Fmt::normalizePhone($phone) : null,
            'message' => Str::limit($message, 500, ''), 'status' => 'logged',
        ]);
    }
}