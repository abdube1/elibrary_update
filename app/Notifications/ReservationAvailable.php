<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReservationAvailable extends Notification
{
    use Queueable;

    public function __construct(public int $reservationId, public int $bookId, public string $bookTitle) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'reservation_id' => $this->reservationId,
            'book_id' => $this->bookId,
            'book_title' => $this->bookTitle,
            'message' => "Your reserved book, {$this->bookTitle}, is ready for library processing.",
        ];
    }
}
