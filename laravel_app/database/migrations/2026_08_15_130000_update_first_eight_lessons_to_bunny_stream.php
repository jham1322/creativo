<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Assign the supplied Bunny Stream players to the first eight lessons.
     * The order follows the curriculum's module_number sequence.
     */
    private const VIDEO_URLS = [
        'https://player.mediadelivery.net/play/728663/5cca6177-c992-4d59-a104-b4dd66b7b482',
        'https://player.mediadelivery.net/play/728663/36899af0-bd7a-46d8-8520-e0d33ab5d97a',
        'https://player.mediadelivery.net/play/728663/3aaae9a2-042a-4681-924f-82c959b25004',
        'https://player.mediadelivery.net/play/728663/9357190a-40ee-4246-b960-6a75afd8a953',
        'https://player.mediadelivery.net/play/728663/5d459347-9a47-4a69-a210-bf39bc4ff8ae',
        'https://player.mediadelivery.net/play/728663/49aee8ef-adeb-4554-aa65-769b2a487367',
        'https://player.mediadelivery.net/play/728663/bcaf3312-4929-4e7e-b353-08ac03f7a5b7',
        'https://player.mediadelivery.net/play/728663/50e958f0-9bf0-4387-8835-869fc273a0a1',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('lessons')) {
            return;
        }

        $lessons = DB::table('lessons')
            ->orderBy('module_number')
            ->orderBy('id')
            ->limit(count(self::VIDEO_URLS))
            ->get(['id']);

        foreach ($lessons as $index => $lesson) {
            DB::table('lessons')
                ->where('id', $lesson->id)
                ->update([
                    'video_url' => self::VIDEO_URLS[$index],
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Video URL changes are content configuration; preserve the current
        // lesson links rather than replacing them with unknown old values.
    }
};
