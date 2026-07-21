<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Dijalankan di background (Laravel Queue) supaya proses checkout buyer
// tidak menunggu Notification Service selesai memproses.
class SendPaymentNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public function __construct(
        protected int $userId,
        protected string $type,
        protected string $message,
    ) {}

    public function handle(): void
    {
        try {
            Http::timeout(5)->post(
                rtrim(config('services.notification_service.url'), '/').'/api/notifications',
                [
                    'user_id' => $this->userId,
                    'type' => $this->type,
                    'message' => $this->message,
                ]
            );
        } catch (\Exception $e) {
            // Notification Service down tidak boleh menggagalkan order/payment.
            Log::warning('Gagal mengirim notifikasi: '.$e->getMessage());
        }
    }
}
