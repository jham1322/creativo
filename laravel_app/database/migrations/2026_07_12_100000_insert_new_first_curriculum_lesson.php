<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NEW_TITLE = 'Getting Started Before Laravel Installation';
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
                ->where('title', self::NEW_TITLE)
                ->delete();

            DB::table('lessons')
                ->where('module_number', '>=', 1)
                ->increment('module_number');

            DB::table('lessons')->insert([
                'module_number' => 1,
                'title' => self::NEW_TITLE,
                'description' => 'Start here before the Laravel installation so you understand the setup flow and the tools you will use in the course.',
                'duration' => 'Module 01',
                'status' => 'playing_now',
                'video_url' => 'https://youtu.be/ulW-AYmf1-E',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

            DB::table('lessons')
                ->where('title', self::CODEX_TITLE)
                ->update([
                    'module_number' => 2,
                    'duration' => 'Updated guide',
                    'status' => 'updated',
                    'video_url' => 'https://youtu.be/lEN63ugKv3w',
                    'updated_at' => $timestamp,
                ]);

            DB::table('lessons')
                ->where('title', self::LARAVEL_TITLE)
                ->update([
                    'module_number' => 3,
                    'duration' => 'Module 03',
                    'status' => 'up_next',
                    'updated_at' => $timestamp,
                ]);

            DB::table('lessons')
                ->where('module_number', '>=', 4)
                ->orderBy('module_number')
                ->get(['id', 'module_number'])
                ->each(function (object $lesson) use ($timestamp): void {
                    DB::table('lessons')
                        ->where('id', $lesson->id)
                        ->update([
                            'duration' => 'Module ' . str_pad((string) $lesson->module_number, 2, '0', STR_PAD_LEFT),
                            'updated_at' => $timestamp,
                        ]);
                });
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lessons')) {
            return;
        }

        DB::transaction(function (): void {
            $timestamp = now();

            DB::table('lessons')
                ->where('title', self::NEW_TITLE)
                ->delete();

            DB::table('lessons')
                ->where('module_number', '>', 1)
                ->decrement('module_number');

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
};
