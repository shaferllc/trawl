<?php

namespace App\Notifications;

use App\Models\OrganizationInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emailed to an invited address when someone is invited to an organization.
 * Sent on-demand (the invitee may not yet have an account), carrying the
 * tokenised accept link.
 */
class OrganizationInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly OrganizationInvitation $invitation,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $organization = $this->invitation->organization;
        $acceptUrl = route('invitations.accept', $this->invitation->token);

        return (new MailMessage)
            ->subject("You're invited to {$organization->name} on Trawl")
            ->line("You've been invited to join \"{$organization->name}\" on Trawl as a {$this->invitation->role}.")
            ->action('Accept invitation', $acceptUrl)
            ->line('This invitation expires in 7 days. If you weren\'t expecting it, you can ignore this email.');
    }
}
