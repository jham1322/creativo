<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_TITLE = 'Getting Started Before Laravel Installation';
    private const NEW_TITLE = 'Vibe Coding Intro and Course Goals';

    public function up(): void
    {
        if (! Schema::hasTable('lessons')) {
            return;
        }

        DB::table('lessons')
            ->where('title', self::OLD_TITLE)
            ->update([
                'title' => self::NEW_TITLE,
                'description' => 'Start here for the course introduction, the project goal, and the full Vibe Coding workflow before you move into the technical setup.',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('lessons')) {
            return;
        }

        DB::table('lessons')
            ->where('title', self::NEW_TITLE)
            ->update([
                'title' => self::OLD_TITLE,
                'description' => 'Start here before the Laravel installation so you understand the setup flow and the tools you will use in the course.',
                'updated_at' => now(),
            ]);
    }
};
