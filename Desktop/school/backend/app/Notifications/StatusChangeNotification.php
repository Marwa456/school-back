<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class StatusChangeNotification extends Notification
{
    use Queueable;

    protected $situation;

    public function __construct($situation)
    {
        $this->situation = $situation;
    }

    public function via($notifiable)
    {
        return ['database', 'mail', 'webpush'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
                    ->subject('Mise à jour de votre situation')
                    ->line('Le statut de votre dossier a été mis à jour : ' . $this->situation->status)
                    ->action('Voir le statut', url('/situation'))
                    ->line('Merci d\'utiliser notre application!');
    }

    public function toArray($notifiable)
    {
        return [
            'situation_id' => $this->situation->id,
            'status' => $this->situation->status,
            'message' => 'Le statut de votre dossier est maintenant : ' . $this->situation->status
        ];
    }
}