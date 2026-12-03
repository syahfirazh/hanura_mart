<?php

namespace App\Jobs;

use App\Models\WhatsappRecipient;
use App\Services\WhatsappService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsappRecipient implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $recipientId)
    {
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(WhatsappService $wa): void
    {
        $r = WhatsappRecipient::with('message')->find($this->recipientId);
        if ($r) {
            $wa->deliver($r);
        }
    }

    public function failed(\Throwable $e): void
    {
        $r = WhatsappRecipient::with('message')->find($this->recipientId);
        if ($r) {
            app(WhatsappService::class)->markFailed($r, $e->getMessage());
        }
    }
}
