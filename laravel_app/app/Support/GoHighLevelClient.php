<?php

namespace App\Support;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoHighLevelClient
{
    public function syncUnpaidOrderContact(Order $order): bool
    {
        return $this->upsertContact([
            'firstName' => $order->first_name,
            'lastName' => $order->last_name,
            'name' => $order->display_name,
            'email' => $order->email,
            'source' => 'Creative Quad course checkout',
            'tags' => [$this->unpaidTag()],
        ], 'unpaid', [
            'order_id' => $order->id,
            'email' => $order->email,
        ]);
    }

    public function syncFailedOrderContact(Order $order): bool
    {
        return $this->upsertContact([
            'firstName' => $order->first_name,
            'lastName' => $order->last_name,
            'name' => $order->display_name,
            'email' => $order->email,
            'source' => 'Creative Quad failed checkout',
            'tags' => [$this->unpaidTag(), $this->failedTag()],
        ], 'failed checkout', [
            'order_id' => $order->id,
            'email' => $order->email,
        ]);
    }

    public function syncStudentContact(User $user, ?Order $order = null): bool
    {
        $firstName = (string) ($user->first_name ?: strtok($user->name, ' ') ?: $user->name);
        $lastName = (string) ($user->last_name ?: '');

        return $this->upsertContact([
            'firstName' => $firstName,
            'lastName' => $lastName,
            'name' => trim($user->name) !== '' ? $user->name : trim($firstName . ' ' . $lastName),
            'email' => $user->email,
            'source' => 'Creative Quad paid student',
            'tags' => [$this->studentTag()],
        ], 'student', [
            'user_id' => $user->id,
            'order_id' => $order?->id,
            'email' => $user->email,
        ]);
    }

    public function syncLeadContact(string $email, string $firstName = '', string $lastName = ''): bool
    {
        $name = trim($firstName . ' ' . $lastName);

        return $this->upsertContact([
            'firstName' => $firstName,
            'lastName' => $lastName,
            'name' => $name !== '' ? $name : strtok($email, '@'),
            'email' => $email,
            'source' => 'Creative Quad warm lead import',
            'tags' => [$this->leadTag()],
        ], 'lead', [
            'email' => $email,
        ]);
    }

    public function configured(): bool
    {
        return $this->token() !== '' && $this->locationId() !== '';
    }

    /**
     * Sends a transactional-style enrollment reminder to an existing GHL contact.
     * The contact is upserted first so the message always has a valid contact ID.
     *
     * @return array{success: bool, error?: string}
     */
    public function sendEnrollmentReminder(Order $order, string $subject, string $html, string $message): array
    {
        if (! $this->configured()) {
            return ['success' => false, 'error' => 'GoHighLevel is not configured.'];
        }

        if ($this->emailFrom() === '') {
            return ['success' => false, 'error' => 'GOHIGHLEVEL_EMAIL_FROM or MAIL_FROM_ADDRESS is not configured.'];
        }

        try {
            $contactId = $this->upsertContactId([
                'firstName' => $order->first_name,
                'lastName' => $order->last_name,
                'name' => $order->display_name,
                'email' => $order->email,
                'source' => 'Creative Quad course checkout',
                'tags' => [$this->unpaidTag()],
            ]);

            if ($contactId === null) {
                return ['success' => false, 'error' => 'GoHighLevel did not return a contact ID.'];
            }

            $response = Http::withToken($this->token())
                ->acceptJson()
                ->timeout(25)
                ->withHeaders([
                    // GHL Conversations API uses the current v3 API contract.
                    'Version' => 'v3',
                ])
                ->post($this->baseUrl() . '/conversations/messages', [
                    'type' => 'Email',
                    'contactId' => $contactId,
                    'emailFrom' => $this->emailFrom(),
                    'emailTo' => $order->email,
                    'subject' => $subject,
                    'html' => $html,
                    'message' => $message,
                    'status' => 'delivered',
                ]);

            if ($response->successful()) {
                return ['success' => true];
            }

            Log::warning('GoHighLevel enrollment reminder failed.', [
                'order_id' => $order->id,
                'email' => $order->email,
                'status' => $response->status(),
            ]);

            return ['success' => false, 'error' => 'GoHighLevel returned HTTP ' . $response->status() . '.'];
        } catch (\Throwable $exception) {
            Log::warning('GoHighLevel enrollment reminder threw an exception.', [
                'order_id' => $order->id,
                'email' => $order->email,
                'message' => $exception->getMessage(),
            ]);

            return ['success' => false, 'error' => $exception->getMessage()];
        }
    }

    /**
     * Fetches contacts that have a specific GoHighLevel tag. The pagination
     * keeps campaign audiences complete without exposing API credentials in the UI.
     *
     * @return array<int, array<string, mixed>>
     */
    public function contactsWithTag(string $tag): array
    {
        if (! $this->configured()) {
            return [];
        }

        $contacts = [];
        $cursor = null;
        $seenCursors = [];

        try {
            for ($page = 0; $page < 100; $page++) {
                $query = [
                    'locationId' => $this->locationId(),
                    'limit' => 100,
                    // GoHighLevel's list response omits tags, but its query filter
                    // narrows candidates before we fetch the authoritative record.
                    'query' => $tag,
                ];

                if ($cursor !== null) {
                    $query['startAfterId'] = $cursor;
                }

                $response = Http::withToken($this->token())
                    ->acceptJson()
                    ->timeout(25)
                    ->withHeaders([
                        'Version' => $this->version(),
                    ])
                    ->get($this->baseUrl() . '/contacts/', $query);

                if (! $response->successful()) {
                    Log::warning('GoHighLevel contact audience lookup failed.', [
                        'status' => $response->status(),
                    ]);

                    break;
                }

                $body = $response->json();
                $pageContacts = data_get($body, 'contacts', []);

                if (! is_array($pageContacts) || $pageContacts === []) {
                    break;
                }

                foreach ($pageContacts as $contact) {
                    $contactId = trim((string) data_get($contact, 'id'));

                    if ($contactId === '') {
                        continue;
                    }

                    $details = $this->contactDetails($contactId);

                    if ($details !== null && $this->hasContactTag($details, $tag)) {
                        $contacts[] = $details;
                    }
                }

                $nextCursor = data_get($body, 'meta.startAfterId')
                    ?? data_get($body, 'meta.nextPage')
                    ?? data_get($body, 'startAfterId');

                if (! is_string($nextCursor) || $nextCursor === '' || isset($seenCursors[$nextCursor])) {
                    break;
                }

                $seenCursors[$nextCursor] = true;
                $cursor = $nextCursor;
            }
        } catch (\Throwable $exception) {
            Log::warning('GoHighLevel contact audience lookup threw an exception.', [
                'message' => $exception->getMessage(),
            ]);
        }

        return $contacts;
    }

    /** @return array<string, mixed>|null */
    private function contactDetails(string $contactId): ?array
    {
        try {
            $response = Http::withToken($this->token())
                ->acceptJson()
                ->timeout(25)
                ->withHeaders([
                    'Version' => $this->version(),
                ])
                ->get($this->baseUrl() . '/contacts/' . $contactId);

            if (! $response->successful()) {
                Log::warning('GoHighLevel contact detail lookup failed.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $contact = data_get($response->json(), 'contact');

            return is_array($contact) ? $contact : null;
        } catch (\Throwable $exception) {
            Log::warning('GoHighLevel contact detail lookup threw an exception.', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Returns a contact-count summary by tag for safe campaign audience discovery.
     * Contact details are intentionally not returned from this helper.
     *
     * @return array<string, int>
     */
    public function contactTagSummary(): array
    {
        if (! $this->configured()) {
            return [];
        }

        $tags = [];

        try {
            $response = Http::withToken($this->token())
                ->acceptJson()
                ->timeout(25)
                ->withHeaders([
                    'Version' => $this->version(),
                ])
                ->get($this->baseUrl() . '/locations/' . $this->locationId() . '/tags');

            if (! $response->successful()) {
                Log::warning('GoHighLevel location tag lookup failed.', [
                    'status' => $response->status(),
                ]);

                return [];
            }

            foreach ((array) data_get($response->json(), 'tags', []) as $tag) {
                $name = trim((string) (is_array($tag) ? ($tag['name'] ?? '') : $tag));

                if ($name !== '') {
                    $tags[$name] = 0;
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('GoHighLevel contact tag summary lookup threw an exception.', [
                'message' => $exception->getMessage(),
            ]);
        }

        ksort($tags, SORT_NATURAL | SORT_FLAG_CASE);

        return $tags;
    }

    /** @param array<string, mixed> $contact */
    public function hasContactTag(array $contact, string $tag): bool
    {
        $expected = mb_strtolower(trim($tag));

        foreach ((array) ($contact['tags'] ?? []) as $contactTag) {
            $name = is_array($contactTag) ? ($contactTag['name'] ?? '') : $contactTag;

            if (mb_strtolower(trim((string) $name)) === $expected) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $contact */
    public function canReceiveEmail(array $contact): bool
    {
        $email = mb_strtolower(trim((string) ($contact['email'] ?? '')));

        return filter_var($email, FILTER_VALIDATE_EMAIL)
            && ! (bool) ($contact['dnd'] ?? false)
            && ! (bool) ($contact['emailDnd'] ?? false)
            && ! (bool) data_get($contact, 'dndSettings.email', false);
    }

    /**
     * Sends a marketing email only to an already-existing, contactable contact.
     *
     * @param array<string, mixed> $contact
     * @return array{success: bool, error?: string}
     */
    public function sendCampaignEmail(array $contact, string $subject, string $html, string $message): array
    {
        if (! $this->configured()) {
            return ['success' => false, 'error' => 'GoHighLevel is not configured.'];
        }

        if ($this->emailFrom() === '') {
            return ['success' => false, 'error' => 'GOHIGHLEVEL_EMAIL_FROM or MAIL_FROM_ADDRESS is not configured.'];
        }

        $contactId = (string) ($contact['id'] ?? '');
        $email = trim((string) ($contact['email'] ?? ''));

        if ($contactId === '' || ! $this->canReceiveEmail($contact)) {
            return ['success' => false, 'error' => 'The contact cannot receive campaign email.'];
        }

        try {
            $response = Http::withToken($this->token())
                ->acceptJson()
                ->timeout(25)
                ->withHeaders([
                    'Version' => 'v3',
                ])
                ->post($this->baseUrl() . '/conversations/messages', [
                    'type' => 'Email',
                    'contactId' => $contactId,
                    'emailFrom' => $this->emailFrom(),
                    'emailTo' => $email,
                    'subject' => $subject,
                    'html' => $html,
                    'message' => $message,
                    'status' => 'delivered',
                ]);

            if ($response->successful()) {
                return ['success' => true];
            }

            Log::warning('GoHighLevel campaign email failed.', [
                'contact_id' => $contactId,
                'status' => $response->status(),
            ]);

            return ['success' => false, 'error' => 'GoHighLevel returned HTTP ' . $response->status() . '.'];
        } catch (\Throwable $exception) {
            Log::warning('GoHighLevel campaign email threw an exception.', [
                'contact_id' => $contactId,
                'message' => $exception->getMessage(),
            ]);

            return ['success' => false, 'error' => $exception->getMessage()];
        }
    }

    public function unpaidTag(): string
    {
        return (string) config('services.gohighlevel.unpaid_tag', 'Unpaid Order - Course Checkout');
    }

    public function failedTag(): string
    {
        return (string) config('services.gohighlevel.failed_tag', 'Checkout Failed - Course');
    }

    public function studentTag(): string
    {
        return (string) config('services.gohighlevel.student_tag', 'Students');
    }

    public function leadTag(): string
    {
        return (string) config('services.gohighlevel.lead_tag', 'Leads');
    }

    private function upsertContact(array $payload, string $context, array $logContext): bool
    {
        if (! $this->configured()) {
            return false;
        }

        try {
            $response = Http::withToken($this->token())
                ->acceptJson()
                ->withHeaders([
                    'Version' => $this->version(),
                ])
                ->post($this->baseUrl() . '/contacts/upsert', [
                    ...$payload,
                    'locationId' => $this->locationId(),
                ]);

            if ($response->successful()) {
                return true;
            }

            Log::warning('GoHighLevel ' . $context . ' contact sync failed.', [
                ...$logContext,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Throwable $exception) {
            Log::warning('GoHighLevel ' . $context . ' contact sync threw an exception.', [
                ...$logContext,
                'message' => $exception->getMessage(),
            ]);
        }

        return false;
    }

    private function upsertContactId(array $payload): ?string
    {
        $response = Http::withToken($this->token())
            ->acceptJson()
            ->timeout(25)
            ->withHeaders([
                'Version' => $this->version(),
            ])
            ->post($this->baseUrl() . '/contacts/upsert', [
                ...$payload,
                'locationId' => $this->locationId(),
            ]);

        if (! $response->successful()) {
            Log::warning('GoHighLevel contact upsert failed before enrollment reminder.', [
                'email' => $payload['email'] ?? null,
                'status' => $response->status(),
            ]);

            return null;
        }

        $body = $response->json();

        foreach ([
            data_get($body, 'contact.id'),
            data_get($body, 'id'),
            data_get($body, 'contactId'),
        ] as $contactId) {
            if (is_string($contactId) && $contactId !== '') {
                return $contactId;
            }
        }

        return null;
    }

    private function token(): string
    {
        return (string) config('services.gohighlevel.token', '');
    }

    private function locationId(): string
    {
        return (string) config('services.gohighlevel.location_id', '');
    }

    private function emailFrom(): string
    {
        return (string) config('services.gohighlevel.email_from', '');
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.gohighlevel.base_url', 'https://services.leadconnectorhq.com'), '/');
    }

    private function version(): string
    {
        return (string) config('services.gohighlevel.version', '2021-07-28');
    }
}
