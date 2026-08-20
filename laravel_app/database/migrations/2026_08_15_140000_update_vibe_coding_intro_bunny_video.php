<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LESSON_TITLE = 'Vibe Coding Intro and Course Goals';

    private const VIDEO_URL = 'https://player.mediadelivery.net/play/728663/46ad4907-9b59-4765-850b-1990737b0473';

    private const PREVIOUS_VIDEO_URL = 'https://player.mediadelivery.net/play/728663/5cca6177-c992-4d59-a104-b4dd66b7b482';

    public function up(): void
    {
        DB::table('lessons')
            ->where('title', self::LESSON_TITLE)
            ->update([
                'video_url' => self::VIDEO_URL,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('lessons')
            ->where('title', self::LESSON_TITLE)
            ->where('video_url', self::VIDEO_URL)
            ->update([
                'video_url' => self::PREVIOUS_VIDEO_URL,
                'updated_at' => now(),
            ]);
    }
};
