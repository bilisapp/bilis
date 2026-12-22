<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A status page's own domain stopped working because its DNS records are gone.
 */
class StatusPageDomainSwitchedOff extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $host,
        public readonly int $pageId,
        public readonly string $pageName,
        public readonly string $teamSlug,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__(':host no longer shows your status page', ['host' => $this->host]))
            ->line(__('The DNS records for :host are missing or have changed, so we switched the domain off for the ":page" status page.', ['host' => $this->host, 'page' => $this->pageName]))
            ->line(__('The page still works at its Bilis address. To use the domain again, restore the records and press "Check again".'))
            ->action(__('Open status page settings'), route('status-pages.edit', ['current_team' => $this->teamSlug, 'statusPage' => $this->pageId]));
    }
}
