<?php

namespace App\Support;

use App\Mail\CommunityActivityMail;
use App\Models\CommunityReply;
use App\Models\CommunityReport;
use App\Models\CommunityThread;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class CommunityNotifier
{
    public function newThread(CommunityThread $thread): void
    {
        if ($thread->is_admin) {
            return;
        }

        $this->toAdmins([
            'subject' => 'New community thread: '.$thread->title,
            'heading' => 'A student started a new discussion',
            'intro' => $thread->authorLabel().' posted in '.$thread->category->name.'.',
            'excerpt' => Str::limit(strip_tags($thread->body), 260),
            'url' => route('community.threads.show', $thread),
            'action' => 'Review discussion',
        ]);
    }

    public function newReply(CommunityReply $reply): void
    {
        $thread = $reply->thread()->with('user')->first();
        $recipient = $thread?->user;

        if (! $thread || ! $recipient || ! $recipient->community_email_notifications) {
            return;
        }

        if (! $reply->is_admin && $reply->user_id === $recipient->id) {
            return;
        }

        $this->send([$recipient->email], [
            'subject' => 'New reply: '.$thread->title,
            'heading' => $reply->authorLabel().' replied to your discussion',
            'intro' => 'There is a new response waiting in the CreativeQuad Community.',
            'excerpt' => Str::limit(strip_tags($reply->body), 260),
            'url' => route('community.threads.show', $thread).'#reply-'.$reply->id,
            'action' => 'Read the reply',
        ]);
    }

    public function newReport(CommunityReport $report): void
    {
        $this->toAdmins([
            'subject' => 'Community report needs review',
            'heading' => 'A community post was reported',
            'intro' => 'Reason: '.Str::headline($report->reason),
            'excerpt' => Str::limit((string) $report->explanation, 260),
            'url' => route('admin.community.index', ['status' => 'open']),
            'action' => 'Open moderation queue',
        ]);
    }

    private function toAdmins(array $details): void
    {
        $emails = collect(config('admin.emails', []))
            ->filter(fn ($email): bool => is_string($email) && $email !== '')
            ->values()
            ->all();

        $this->send($emails, $details);
    }

    private function send(array $emails, array $details): void
    {
        if ($emails === []) {
            return;
        }

        try {
            Mail::to($emails)->send(new CommunityActivityMail($details));
        } catch (Throwable $exception) {
            Log::warning('CreativeQuad community email could not be sent.', [
                'subject' => $details['subject'] ?? null,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
