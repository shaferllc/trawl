<?php

namespace App\Notifications;

use App\Models\Organization;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Slack\SlackMessage;

/**
 * Sent to an organization's owner when its credit usage crosses an alert
 * threshold (80% / 100%) for the current billing period. Email always; Slack
 * additionally on Pro+ when a Slack channel is configured and available.
 */
class UsageThresholdAlert extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Organization $organization,
        public readonly int $threshold,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['mail'];

        $slackConfigured = filled(config('services.slack.notifications.bot_user_oauth_token'));
        $slackAvailable = class_exists(SlackMessage::class);

        if ($slackConfigured && $slackAvailable && in_array($this->organization->plan, ['pro', 'scale'], true)) {
            $channels[] = 'slack';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $org = $this->organization;

        $tail = $this->threshold >= 100
            ? ($org->overageEnabled()
                ? 'Further usage this period will be billed as overage.'
                : 'Further API requests will be blocked until the period resets or you upgrade.')
            : 'Consider upgrading if you expect to exceed your plan this period.';

        return (new MailMessage)
            ->subject("Trawl usage at {$this->threshold}% — {$org->name}")
            ->line("\"{$org->name}\" has used {$this->threshold}% of its ".number_format($org->creditsIncluded()).' included credits this period.')
            ->line($tail)
            ->action('View billing', url('/billing'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'organization_id' => $this->organization->id,
            'threshold' => $this->threshold,
        ];
    }
}
