<?php

namespace App\Notifications;

use App\Models\ContactInquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewContactInquiry extends Notification
{
    use Queueable;

    public function __construct(public ContactInquiry $inquiry) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inquiry = $this->inquiry;

        return (new MailMessage)
            ->subject('Novi upit sa sajta / New website inquiry')
            ->line('Ime / Name: '.$inquiry->name)
            ->line('E-mail: '.$inquiry->email)
            ->line('Telefon / Phone: '.($inquiry->phone ?? '—'))
            ->line('Firma / Company: '.($inquiry->company ?? '—'))
            ->line('Jezik / Locale: '.$inquiry->locale)
            ->line('Poruka / Message:')
            ->line($inquiry->message);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return $this->inquiry->only(['name', 'email', 'phone', 'company', 'message', 'locale']);
    }
}
