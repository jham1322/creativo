<?php

use App\Models\Order;
use App\Models\User;
use App\Models\Lesson;
use App\Services\BunnyStreamService;
use App\Support\GoHighLevelClient;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Command\Command;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bunny:sync-lessons {--dry-run : Show title matches without updating lessons}', function (BunnyStreamService $bunny): int {
    if (! $bunny->configured()) {
        $this->error('Bunny Stream is not configured. Add BUNNY_STREAM_API_KEY and BUNNY_STREAM_LIBRARY_ID first.');

        return Command::FAILURE;
    }

    try {
        $videos = collect($bunny->listVideos());
    } catch (Throwable $exception) {
        $this->error('Bunny Stream request failed: ' . $exception->getMessage());

        return Command::FAILURE;
    }

    $normalize = static fn (string $value): string => (string) Str::of($value)
        ->lower()
        ->replaceMatches('/[^a-z0-9]+/', ' ')
        ->squish();

    $videosByTitle = $videos
        ->filter(fn (array $video): bool => filled($video['guid'] ?? null) && filled($video['title'] ?? null))
        ->keyBy(fn (array $video): string => $normalize((string) $video['title']));

    $matched = 0;
    $unmatched = 0;

    Lesson::query()->orderBy('module_number')->each(function (Lesson $lesson) use ($bunny, $videosByTitle, $normalize, &$matched, &$unmatched): void {
        $video = $videosByTitle->get($normalize($lesson->title));

        if (! $video) {
            $unmatched++;
            $this->line('No Bunny match: ' . $lesson->title);

            return;
        }

        $matched++;
        $this->info(($this->option('dry-run') ? 'Would sync: ' : 'Synced: ') . $lesson->title . ' <- ' . $video['title']);

        if (! $this->option('dry-run')) {
            $lesson->forceFill([
                'bunny_video_id' => $video['guid'],
                'bunny_video_title' => $video['title'],
                'video_url' => $bunny->embedUrl($video['guid']),
            ])->save();
        }
    });

    $this->newLine();
    $this->info(($this->option('dry-run') ? 'Ready to sync ' : 'Synced ') . $matched . ' lesson(s).');
    $this->line('Unmatched lessons: ' . $unmatched);

    return Command::SUCCESS;
})->purpose('Match Bunny Stream videos to LMS lessons by title and update their embed URLs');

Artisan::command('ghl:sync-unpaid-orders {--dry-run : List the contacts without sending them to GoHighLevel}', function (GoHighLevelClient $client): int {
    $orders = Order::query()
        ->with('user')
        ->where('status', 'pending')
        ->whereHas('user', function ($query): void {
            $query->whereNull('purchased_at');
        })
        ->latest()
        ->get()
        ->unique(fn (Order $order): string => mb_strtolower($order->email));

    if ($orders->isEmpty()) {
        $this->info('No unpaid registered orders found.');

        return Command::SUCCESS;
    }

    if ($this->option('dry-run')) {
        $orders->each(function (Order $order): void {
            $this->line($order->email . ' - ' . $order->display_name . ' - ' . $order->payment_method);
        });

        return Command::SUCCESS;
    }

    if (! $client->configured()) {
        $this->error('GoHighLevel is not configured. Add GOHIGHLEVEL_API_TOKEN and GOHIGHLEVEL_LOCATION_ID first.');

        return Command::FAILURE;
    }

    $synced = 0;

    $orders->each(function (Order $order) use ($client, &$synced): void {
        if ($client->syncUnpaidOrderContact($order)) {
            $synced++;
            $this->line('Synced ' . $order->email);

            return;
        }

        $this->warn('Skipped ' . $order->email);
    });

    $this->info('Synced ' . $synced . ' of ' . $orders->count() . ' unpaid contacts.');

    return Command::SUCCESS;
})->purpose('Sync registered unpaid checkout contacts to GoHighLevel');

Artisan::command('ghl:send-unpaid-save200 {--send : Send the SAVE200 email instead of previewing the audience} {--limit= : Limit recipients for a controlled send}', function (GoHighLevelClient $client): int {
    $orders = Order::query()
        ->with('user')
        ->where('status', 'pending')
        ->whereHas('user', function ($query): void {
            $query->whereNull('purchased_at');
        })
        ->latest()
        ->get()
        ->unique(fn (Order $order): string => mb_strtolower(trim($order->email)))
        ->filter(fn (Order $order): bool => filter_var($order->email, FILTER_VALIDATE_EMAIL));

    if ($this->option('limit') !== null) {
        $orders = $orders->take(max(0, (int) $this->option('limit')));
    }

    if ($orders->isEmpty()) {
        $this->info('No registered pending checkout contacts are eligible for this campaign.');

        return Command::SUCCESS;
    }

    $this->info('Eligible unpaid registered contacts: ' . $orders->count());

    if (! $this->option('send')) {
        $orders->each(fn (Order $order) => $this->line($order->email));
        $this->comment('Preview only. Re-run with --send to dispatch the SAVE200 reminder.');

        return Command::SUCCESS;
    }

    if (! $client->configured()) {
        $this->error('GoHighLevel is not configured. Add GOHIGHLEVEL_API_TOKEN and GOHIGHLEVEL_LOCATION_ID first.');

        return Command::FAILURE;
    }

    $templatePath = resource_path('email-campaigns/ghl-unpaid-enrollment-save200-follow-up.html');

    if (! is_readable($templatePath)) {
        $this->error('Campaign HTML template is missing: ' . $templatePath);

        return Command::FAILURE;
    }

    $template = file_get_contents($templatePath);
    $subject = 'Save ₱200 on your Creative Quad enrollment';
    $sent = 0;
    $failed = 0;

    foreach ($orders as $order) {
        $firstName = trim((string) $order->first_name) ?: 'there';
        $html = str_replace('{{contact.first_name}}', e($firstName), (string) $template);
        $plainText = "Hi {$firstName},\n\n"
            . "Napansin namin na hindi mo pa nakukumpleto ang enrollment mo sa Creative Quad.\n\n"
            . "Good news! You can now get lifetime access for only ₱399 instead of ₱599.\n\n"
            . "Use this coupon code at checkout: SAVE200\n\n"
            . "Makakatipid ka ng ₱200, and you'll learn how to build your own web applications using AI prompts, even if you're a complete beginner.\n\n"
            . "Complete your enrollment here:\n"
            . "https://creativequad.pro/checkout?coupon_code=SAVE200&utm_source=ghl&utm_medium=email&utm_campaign=unpaid_enrollment_save200_follow_up&utm_content=save200_offer\n\n"
            . "See you inside!\n\nNiel\nCreative Quad";

        $result = $client->sendEnrollmentReminder($order, $subject, $html, $plainText);

        if ($result['success']) {
            $sent++;
            $this->line('Sent ' . $order->email);

            continue;
        }

        $failed++;
        $this->warn('Failed ' . $order->email . ': ' . ($result['error'] ?? 'Unknown error'));
    }

    $this->info("Campaign complete. Sent: {$sent}. Failed: {$failed}.");

    return $failed === 0 ? Command::SUCCESS : Command::FAILURE;
})->purpose('Send the SAVE200 follow-up to registered unpaid course checkouts');

Artisan::command('ghl:sync-students {--dry-run : List the students without sending them to GoHighLevel}', function (GoHighLevelClient $client): int {
    $students = User::query()
        ->whereNotNull('purchased_at')
        ->orderByDesc('purchased_at')
        ->get();

    if ($students->isEmpty()) {
        $this->info('No confirmed students found.');

        return Command::SUCCESS;
    }

    if ($this->option('dry-run')) {
        $students->each(function (User $student): void {
            $this->line($student->email . ' - ' . $student->name . ' - ' . optional($student->purchased_at)->toDateTimeString());
        });

        return Command::SUCCESS;
    }

    if (! $client->configured()) {
        $this->error('GoHighLevel is not configured. Add GOHIGHLEVEL_API_TOKEN and GOHIGHLEVEL_LOCATION_ID first.');

        return Command::FAILURE;
    }

    $synced = 0;

    $students->each(function (User $student) use ($client, &$synced): void {
        $order = $student->orders()
            ->whereIn('status', ['paid', 'approved'])
            ->latest()
            ->first();

        if ($client->syncStudentContact($student, $order)) {
            $synced++;
            $this->line('Synced ' . $student->email);

            return;
        }

        $this->warn('Skipped ' . $student->email);
    });

    $this->info('Synced ' . $synced . ' of ' . $students->count() . ' student contacts.');

    return Command::SUCCESS;
})->purpose('Sync confirmed paid students to GoHighLevel');

Artisan::command('ghl:sync-leads {files* : CSV files to import} {--dry-run : List uploadable leads without sending them to GoHighLevel} {--extra-email=* : Extra email to include}', function (GoHighLevelClient $client): int {
    $customerEmails = User::query()
        ->whereNotNull('purchased_at')
        ->pluck('email')
        ->map(fn (string $email): string => mb_strtolower(trim($email)))
        ->all();

    $customerEmails = array_fill_keys($customerEmails, true);
    $leads = [];
    $duplicateCount = 0;
    $customerSkipCount = 0;
    $invalidCount = 0;

    $addLead = function (string $email, string $firstName = '', string $lastName = '') use (&$leads, &$duplicateCount, &$customerSkipCount, &$invalidCount, $customerEmails): void {
        $normalizedEmail = mb_strtolower(trim($email));

        if (! filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)) {
            $invalidCount++;

            return;
        }

        if (isset($customerEmails[$normalizedEmail])) {
            $customerSkipCount++;

            return;
        }

        if (isset($leads[$normalizedEmail])) {
            $duplicateCount++;

            return;
        }

        $leads[$normalizedEmail] = [
            'email' => $normalizedEmail,
            'first_name' => trim($firstName),
            'last_name' => trim($lastName),
        ];
    };

    foreach ($this->argument('files') as $file) {
        if (! is_string($file) || ! is_readable($file)) {
            $this->warn('Skipped unreadable file: ' . (string) $file);

            continue;
        }

        $handle = fopen($file, 'r');

        if ($handle === false) {
            $this->warn('Skipped unreadable file: ' . $file);

            continue;
        }

        $headers = fgetcsv($handle, 0, ';');
        $headers = is_array($headers)
            ? array_map(fn ($header): string => mb_strtoupper(trim((string) $header)), $headers)
            : [];

        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            $record = array_combine($headers, array_pad($row, count($headers), ''));

            if (! is_array($record)) {
                $invalidCount++;

                continue;
            }

            $addLead(
                (string) ($record['EMAIL'] ?? ''),
                (string) ($record['FIRSTNAME'] ?? ''),
                (string) ($record['LASTNAME'] ?? ''),
            );
        }

        fclose($handle);
    }

    foreach ((array) $this->option('extra-email') as $email) {
        $addLead((string) $email);
    }

    if ($this->option('dry-run')) {
        foreach ($leads as $lead) {
            $this->line($lead['email'] . ' - ' . trim($lead['first_name'] . ' ' . $lead['last_name']));
        }

        $this->info('Uploadable leads: ' . count($leads));
        $this->info('Skipped customers: ' . $customerSkipCount);
        $this->info('Skipped duplicates: ' . $duplicateCount);
        $this->info('Skipped invalid rows: ' . $invalidCount);

        return Command::SUCCESS;
    }

    if (! $client->configured()) {
        $this->error('GoHighLevel is not configured. Add GOHIGHLEVEL_API_TOKEN and GOHIGHLEVEL_LOCATION_ID first.');

        return Command::FAILURE;
    }

    $synced = 0;

    foreach ($leads as $lead) {
        if ($client->syncLeadContact($lead['email'], $lead['first_name'], $lead['last_name'])) {
            $synced++;
            $this->line('Synced ' . $lead['email']);

            continue;
        }

        $this->warn('Skipped ' . $lead['email']);
    }

    $this->info('Synced ' . $synced . ' of ' . count($leads) . ' lead contacts.');
    $this->info('Skipped customers: ' . $customerSkipCount);
    $this->info('Skipped duplicates: ' . $duplicateCount);
    $this->info('Skipped invalid rows: ' . $invalidCount);

    return Command::SUCCESS;
})->purpose('Sync warm lead CSV contacts to GoHighLevel');

Artisan::command('ghl:send-lead-one-vibe200 {--send : Dispatch the campaign instead of previewing the audience} {--limit= : Maximum number of eligible contacts to send to} {--tag=lead 1 : GoHighLevel tag for the campaign audience}', function (GoHighLevelClient $client): int {
    if (! $client->configured()) {
        $this->error('GoHighLevel is not configured. Add GOHIGHLEVEL_API_TOKEN and GOHIGHLEVEL_LOCATION_ID first.');

        return Command::FAILURE;
    }

    $templatePath = resource_path('email-campaigns/ghl-lead-one-vibe200-today-only.html');

    if (! is_readable($templatePath)) {
        $this->error('Campaign HTML template is missing: ' . $templatePath);

        return Command::FAILURE;
    }

    $audienceTag = trim((string) $this->option('tag')) ?: 'lead 1';
    $contacts = $client->contactsWithTag($audienceTag);
    $eligible = [];
    $skippedStudents = 0;
    $skippedOptOut = 0;
    $skippedDuplicates = 0;
    $seenEmails = [];

    foreach ($contacts as $contact) {
        $email = mb_strtolower(trim((string) ($contact['email'] ?? '')));

        if ($client->hasContactTag($contact, $client->studentTag())) {
            $skippedStudents++;

            continue;
        }

        if (! $client->canReceiveEmail($contact)) {
            $skippedOptOut++;

            continue;
        }

        if (isset($seenEmails[$email])) {
            $skippedDuplicates++;

            continue;
        }

        $seenEmails[$email] = true;
        $eligible[] = $contact;
    }

    $limit = max(0, (int) $this->option('limit'));

    if ($limit > 0) {
        $eligible = array_slice($eligible, 0, $limit);
    }

    $this->info("Audience tag: {$audienceTag}");
    $this->info('Lead 1 contacts found: ' . count($contacts));
    $this->info('Eligible campaign recipients: ' . count($eligible));
    $this->info('Excluded paid students: ' . $skippedStudents);
    $this->info('Excluded opt-out/invalid contacts: ' . $skippedOptOut);
    $this->info('Excluded duplicate emails: ' . $skippedDuplicates);

    if (! $this->option('send')) {
        $this->comment('Preview only. Add --send to dispatch the campaign.');

        return Command::SUCCESS;
    }

    if ($eligible === []) {
        $this->warn('No eligible Lead 1 contacts to send to.');

        return Command::SUCCESS;
    }

    $template = (string) file_get_contents($templatePath);
    $subject = 'Today only: save ₱200 on Creative Quad';
    $sent = 0;
    $failed = 0;

    foreach ($eligible as $index => $contact) {
        $firstName = trim((string) ($contact['firstName'] ?? $contact['first_name'] ?? '')) ?: 'there';
        $html = str_replace('{{contact.first_name}}', e($firstName), $template);
        $plainText = "Hi {$firstName},\n\n"
            . "You signed up because you're interested in learning how to build real web applications using AI.\n\n"
            . "Today is the best time to start!\n\n"
            . "For TODAY ONLY, you can enroll in Creative Quad for just ₱399 instead of ₱599.\n\n"
            . "That's ₱200 OFF plus lifetime access to the course.\n\n"
            . "Use coupon code: VIBE200\n\n"
            . "Inside Creative Quad, you'll learn how to build websites and web applications using AI prompts, even if you have no coding experience.\n\n"
            . "But hurry! This special discount ends tonight at 11:59 PM.\n\n"
            . "Grab the ₱200 discount here:\n"
            . "https://creativequad.pro/checkout?coupon_code=VIBE200&utm_source=ghl&utm_medium=email&utm_campaign=lead_1_vibe200_today_only&utm_content=save200_offer\n\n"
            . "Don't miss this opportunity. Enroll today for only ₱399 and start building your first web application!\n\n"
            . "See you inside!\n\nNiel\nCreative Quad";

        $result = $client->sendCampaignEmail($contact, $subject, $html, $plainText);

        if ($result['success']) {
            $sent++;
        } else {
            $failed++;
        }

        if (($index + 1) % 25 === 0 || $index + 1 === count($eligible)) {
            $this->line('Processed ' . ($index + 1) . ' of ' . count($eligible) . ' recipients.');
        }

        // Pace sends conservatively to avoid provider rate limits.
        usleep(200000);
    }

    $this->info("Campaign complete. Sent: {$sent}. Failed: {$failed}.");

    return $failed === 0 ? Command::SUCCESS : Command::FAILURE;
})->purpose('Send the VIBE200 ₱399 offer to Lead 1 contacts, excluding paid students');

Artisan::command('ghl:campaign-tag-summary', function (GoHighLevelClient $client): int {
    if (! $client->configured()) {
        $this->error('GoHighLevel is not configured.');

        return Command::FAILURE;
    }

    $tags = $client->contactTagSummary();

    foreach ($tags as $tag => $count) {
        if (str_contains(mb_strtolower($tag), 'lead')) {
            $this->line("{$tag}: {$count}");
        }
    }

    return Command::SUCCESS;
})->purpose('List GoHighLevel lead tag names and counts without exposing contacts');
