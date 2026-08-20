<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TITLE = 'Updated: Install the Latest Codex with ChatGPT';

    public function up(): void
    {
        if (! Schema::hasTable('lessons')) {
            return;
        }

        DB::transaction(function (): void {
            $timestamp = now();

            // Keep the existing setup lesson, then place the current Codex flow right after it.
            DB::table('lessons')
                ->where('module_number', '>=', 2)
                ->increment('module_number');

            DB::table('lessons')
                ->where('module_number', '>=', 3)
                ->update([
                    'status' => 'queued',
                    'updated_at' => $timestamp,
                ]);

            DB::table('lessons')->insert([
                'module_number' => 2,
                'title' => self::TITLE,
                'description' => 'Replace the legacy setup with the latest Codex workflow connected with ChatGPT, then get ready to build with the current tools.',
                'duration' => 'Updated guide',
                'status' => 'updated',
                'video_url' => 'https://youtu.be/lEN63ugKv3w',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lessons')) {
            return;
        }

        DB::transaction(function (): void {
            DB::table('lessons')
                ->where('title', self::TITLE)
                ->delete();

            DB::table('lessons')
                ->where('module_number', '>=', 3)
                ->decrement('module_number');

            DB::table('lessons')
                ->where('module_number', 2)
                ->update(['status' => 'up_next', 'updated_at' => now()]);
        });
    }
};
