<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing columns already cover: started_at, last_seen_at (heartbeat), last_position_seconds,
        // maximum_position_seconds and status.
        Schema::table('video_playback_sessions', function (Blueprint $table) {
            $table->uuid('session_uuid')->nullable()->unique();
            $table->string('provider', 50)->nullable();
            $table->string('provider_asset_id')->nullable();
            $table->unsignedInteger('watched_seconds')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
        });

        // Existing columns already cover: started_at (first access), watched_seconds,
        // completion_percentage and completed_at.
        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->timestamp('last_accessed_at')->nullable();
            $table->unsignedInteger('required_watch_seconds')->default(0);
            $table->string('completion_method', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->dropColumn(['last_accessed_at', 'required_watch_seconds', 'completion_method']);
        });

        Schema::table('video_playback_sessions', function (Blueprint $table) {
            $table->dropUnique(['session_uuid']);
            $table->dropColumn([
                'session_uuid', 'provider', 'provider_asset_id', 'watched_seconds',
                'completed_at', 'ip_address', 'user_agent',
            ]);
        });
    }
};
