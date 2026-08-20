<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MODULE_NUMBER = 5;

    private const VIDEO_URL = 'https://player.mediadelivery.net/play/728663/3aaae9a2-042a-4681-924f-82c959b25004';

    private const PREVIOUS_VIDEO_URL = 'https://player.mediadelivery.net/play/728663/5d459347-9a47-4a69-a210-bf39bc4ff8ae';

    public function up(): void
    {
        DB::table('lessons')
            ->where('module_number', self::MODULE_NUMBER)
            ->update([
                'video_url' => self::VIDEO_URL,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('lessons')
            ->where('module_number', self::MODULE_NUMBER)
            ->where('video_url', self::VIDEO_URL)
            ->update([
                'video_url' => self::PREVIOUS_VIDEO_URL,
                'updated_at' => now(),
            ]);
    }
};
