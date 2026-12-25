<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Carbon\Carbon;

class TalkAssignment extends Notification
{
    use Queueable;

    private $talk;

    private $meeting;

    private $recipient;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($talk, $recipient)
    {
        $this->talk = $talk;
        $this->meeting = Carbon::parse($talk->meeting->date);
        $this->recipient = $recipient;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)->subject(__('ui.mail.subject'))->markdown('mail.talk.assigned', [ 'talk' => $this->talk, 'meeting' => $this->meeting, 'recipient' => $this->recipient]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }
}
