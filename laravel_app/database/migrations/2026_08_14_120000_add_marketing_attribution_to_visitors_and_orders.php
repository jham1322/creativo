<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TOUCH_COLUMNS = [
        'source', 'medium', 'campaign', 'content', 'term', 'click_id', 'referrer', 'landing_url',
    ];

    public function up(): void
    {
        Schema::table('analytics_visitors', function (Blueprint $table): void {
            foreach (['first', 'last'] as $touch) {
                $table->string("{$touch}_source", 120)->nullable()->index();
                $table->string("{$touch}_medium", 120)->nullable();
                $table->string("{$touch}_campaign")->nullable()->index();
                $table->string("{$touch}_content")->nullable();
                $table->string("{$touch}_term")->nullable();
                $table->string("{$touch}_click_id", 500)->nullable();
                $table->text("{$touch}_referrer")->nullable();
                $table->text("{$touch}_landing_url")->nullable();
            }
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->uuid('visitor_key')->nullable()->index();

            foreach (['first', 'last'] as $touch) {
                $table->string("{$touch}_source", 120)->nullable()->index();
                $table->string("{$touch}_medium", 120)->nullable();
                $table->string("{$touch}_campaign")->nullable()->index();
                $table->string("{$touch}_content")->nullable();
                $table->string("{$touch}_term")->nullable();
                $table->string("{$touch}_click_id", 500)->nullable();
                $table->text("{$touch}_referrer")->nullable();
                $table->text("{$touch}_landing_url")->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(array_merge(['visitor_key'], $this->touchColumnNames()));
        });

        Schema::table('analytics_visitors', function (Blueprint $table): void {
            $table->dropColumn($this->touchColumnNames());
        });
    }

    private function touchColumnNames(): array
    {
        $columns = [];

        foreach (['first', 'last'] as $touch) {
            foreach (self::TOUCH_COLUMNS as $column) {
                $columns[] = "{$touch}_{$column}";
            }
        }

        return $columns;
    }
};
