<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class GameDayReminder extends GameReminder
{
    public function toMail(object $notifiable): MailMessage
    {
        $sentence = $this->sentence();

        return (new MailMessage)
            ->subject($sentence)
            ->greeting('See you tomorrow.')
            ->line($this->whenLine())
            ->line($this->whoLine($notifiable))
            ->action('See the game', route('events.show', $this->event))
            ->salutation('See you on the pitch.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event_id' => $this->event->id,
            'message' => $this->sentence(),
        ];
    }

    public function sentence(): string
    {
        return $this->event->title.' is tomorrow. '.$this->whenLine();
    }
}
