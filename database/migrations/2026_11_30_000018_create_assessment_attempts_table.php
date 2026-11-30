<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('assessment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_enrollment_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->decimal('score', 10, 2)->default(0);
            $table->decimal('total_marks', 10, 2)->default(0);
            $table->decimal('percentage', 5, 2)->default(0);
            $table->boolean('passed')->default(false);
            $table->string('status', 20)->default('in_progress')->index();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['assessment_id', 'course_enrollment_id', 'attempt_number'], 'assessment_attempt_number_unique');
        });
    }
    public function down(): void { Schema::dropIfExists('assessment_attempts'); }
};
