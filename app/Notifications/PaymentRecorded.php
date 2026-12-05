<?php

namespace App\Notifications;

/** To the student: their payment for a lesson was recorded; the receipt is ready. */
class PaymentRecorded extends LessonNotification
{
    public function title(): string
    {
        return 'Payment received';
    }

    public function message(): string
    {
        $amount = number_format($this->lesson->price).' '.config('driving.currency');
        $method = $this->lesson->payment_method?->label();

        return "We received {$amount}".($method ? " ({$method})" : '')." for your {$this->what()} lesson on {$this->when()}. Your receipt {$this->lesson->receiptNumber()} is ready.";
    }

    public function icon(): string
    {
        return 'wallet';
    }

    public function tone(): string
    {
        return 'mint';
    }
}
