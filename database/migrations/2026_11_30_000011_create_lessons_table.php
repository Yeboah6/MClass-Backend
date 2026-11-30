<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_module_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('lesson_type', 30)->default('video');
            $table->string('video_provider', 40)->nullable();
            $table->string('provider_asset_id')->nullable();
            $table->string('provider_playback_id')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_preview')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->unique(['course_module_id', 'sort_order']);
            $table->index(['video_provider', 'provider_asset_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('lessons'); }
};
