<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('community_email_notifications')->default(true);
        });

        Schema::create('community_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description', 500);
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('admin_only_posting')->default(false);
            $table->timestamps();
        });

        Schema::create('community_threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('community_categories');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->string('title', 160);
            $table->string('slug')->unique();
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->unsignedBigInteger('accepted_reply_id')->nullable()->index();
            $table->timestamp('last_activity_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category_id', 'is_pinned', 'last_activity_at']);
        });

        Schema::create('community_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('community_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->text('body');
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['thread_id', 'created_at']);
        });

        Schema::create('community_images', function (Blueprint $table): void {
            $table->id();
            $table->string('imageable_type');
            $table->unsignedBigInteger('imageable_id');
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->timestamps();
            $table->index(['imageable_type', 'imageable_id']);
        });

        Schema::create('community_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->string('reportable_type');
            $table->unsignedBigInteger('reportable_id');
            $table->string('reason', 40);
            $table->text('explanation')->nullable();
            $table->string('status', 20)->default('open');
            $table->string('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['reportable_type', 'reportable_id']);
            $table->index(['status', 'created_at']);
            $table->unique(
                ['reporter_id', 'reportable_type', 'reportable_id'],
                'community_reports_reporter_target_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_reports');
        Schema::dropIfExists('community_images');
        Schema::dropIfExists('community_replies');
        Schema::dropIfExists('community_threads');
        Schema::dropIfExists('community_categories');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('community_email_notifications');
        });
    }
};
