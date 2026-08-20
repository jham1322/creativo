<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_TITLE = 'Setting Up Codex, Laravel, and Your Workspace';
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
                ->where('title', self::LEGACY_TITLE)
                ->delete();

            DB::table('lessons')
                ->where('title', self::CODEX_TITLE)
                ->update([
                    'module_number' => 1,
                    'duration' => 'Updated guide',
                    'status' => 'updated',
                    'updated_at' => $timestamp,
                ]);

            DB::table('lessons')->updateOrInsert(
                ['title' => self::LARAVEL_TITLE],
                [
                    'module_number' => 2,
                    'description' => 'Install Laravel correctly and prepare the framework you will use to build your web application.',
                    'duration' => 'Module 02',
                    'status' => 'up_next',
                    'video_url' => 'https://youtu.be/B3XHA-ruCgg',
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ],
            );

            DB::table('lessons')
                ->where('module_number', '>=', 3)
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
                ->where('title', self::LARAVEL_TITLE)
                ->delete();

            DB::table('lessons')
                ->where('title', self::CODEX_TITLE)
                ->update([
                    'module_number' => 2,
                    'updated_at' => $timestamp,
                ]);

            DB::table('lessons')->updateOrInsert(
                ['module_number' => 1],
                [
                    'title' => self::LEGACY_TITLE,
                    'description' => 'Prepare your environment and install everything needed for the project build.',
                    'duration' => 'Module 01',
                    'status' => 'playing_now',
                    'video_url' => 'https://youtu.be/B06i_Nq4Tds',
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ],
            );
        });
    }
};
