<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('video_playback_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_enrollment_id')->constrained()->cascadeOnDelete();
            $table->string('session_token_hash', 64)->unique();
            $table->unsignedInteger('last_position_seconds')->default(0);
            $table->unsignedInteger('maximum_position_seconds')->default(0);
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->dateTime('expires_at')->index();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('video_playback_sessions'); }
};
