<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CODEX_TITLE = 'Updated: Install the Latest Codex with ChatGPT';
    private const LARAVEL_TITLE = 'Laravel Framework Installation';

    public function up(): void
    {
        if (! Schema::hasTable('lessons')) {
            return;
        }

        DB::transaction(function (): void {
            $timestamp = now();

            DB::table('lessons')
                ->where('title', self::CODEX_TITLE)
                ->update([
                    'module_number' => 1,
                    'duration' => 'Updated guide',
                    'status' => 'updated',
                    'video_url' => 'https://youtu.be/ulW-AYmf1-E',
                    'updated_at' => $timestamp,
                ]);

            DB::table('lessons')
                ->where('title', self::LARAVEL_TITLE)
                ->update([
                    'module_number' => 2,
                    'duration' => 'Module 02',
                    'status' => 'up_next',
                    'updated_at' => $timestamp,
                ]);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lessons')) {
            return;
        }

        DB::table('lessons')
            ->where('title', self::CODEX_TITLE)
            ->update([
                'video_url' => 'https://youtu.be/lEN63ugKv3w',
                'updated_at' => now(),
            ]);
    }
};
