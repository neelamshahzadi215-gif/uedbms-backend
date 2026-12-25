<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendFcmNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly string $fcmToken,
        public readonly string $title,
        public readonly string $body,
        public readonly ?string $deepLinkScreen = null,
        public readonly ?string $deepLinkId = null,
    ) {}

    public function handle(): void
    {
        Log::info('FCM push dispatched (privacy-safe)', [
            'token'        => $this->fcmToken,
            'notification' => ['title' => $this->title, 'body' => $this->body],
            'data'         => [
                'deep_link_screen' => $this->deepLinkScreen ?? '',
                'deep_link_id'     => $this->deepLinkId ?? '',
            ],
        ]);
    }
}
