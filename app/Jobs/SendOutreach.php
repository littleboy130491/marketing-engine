<?php

namespace App\Jobs;

use App\Models\Account;
use App\Models\Campaign;
use App\Models\Delivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendOutreach implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $id) {}

    public function handle(): void
    {
        if (! Delivery::whereKey($this->id)->where('status', 'queued')->update(['status' => 'sending'])) {
            return;
        }
        $item = Delivery::findOrFail($this->id);
        if (! Campaign::enabled() || ! Account::eligible()->whereKey($item->account_id)->where('email', $item->email)->exists()) {
            $item->update(['status' => 'skipped']);

            return;
        }
        $url = route('unsubscribe', $item->token);
        $sent = Mail::raw($item->body."\n\nUnsubscribe: ".$url, fn (Message $message) => $message->to($item->email)->subject($item->subject));
        $item->update(['status' => $sent ? 'accepted' : 'failed']);
    }

    public function failed(?Throwable $error): void
    {
        Delivery::whereKey($this->id)->whereIn('status', ['queued', 'sending'])->update(['status' => 'failed']);
    }
}
