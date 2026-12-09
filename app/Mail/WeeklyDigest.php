<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Carries plain figures rather than models, so what the queue worker renders
 * is exactly what the command counted, however long the job waits.
 */
class WeeklyDigest extends Mailable implements ShouldQueue
{
    /**
     * @param  list<array{path: string, views: int}>  $searchPages
     * @param  list<array{host: string, views: int}>  $referrals
     */
    public function __construct(
        public string $period,
        public int $enquiries,
        public int $previousEnquiries,
        public int $bookings,
        public int $previousBookings,
        public int $unreadEnquiries,
        public int $searchViews,
        public int $previousSearchViews,
        public array $searchPages,
        public array $referrals,
        public int $views,
        public int $previousViews,
    ) {}

    public function isQuiet(): bool
    {
        return $this->views === 0
            && $this->enquiries === 0
            && $this->bookings === 0
            && $this->unreadEnquiries === 0;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Weekly digest: '.$this->period,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.weekly-digest',
            with: [
                'inboxUrl' => route('admin.contact-submissions.index', ['state' => 'unread']),
            ],
        );
    }
}
