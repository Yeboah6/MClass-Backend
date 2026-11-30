<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // courses already has: code, estimated_duration_minutes, completion_threshold (95% default),
        // issues_certificate and published_at, so only the missing columns are added here.
        Schema::table('courses', function (Blueprint $table) {
            $table->string('difficulty_level', 30)->nullable();
            $table->decimal('passing_percentage', 5, 2)->nullable();
            $table->unsignedInteger('validity_period_days')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->unique(['institution_id', 'code'], 'courses_institution_code_unique');
        });

        // course_enrollments already has: assigned_by (the enrolling user), due_at, completed_at and status.
        Schema::table('course_enrollments', function (Blueprint $table) {
            $table->foreignId('course_assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->decimal('progress_percentage', 5, 2)->default(0);
            $table->timestamp('completion_eligible_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('course_enrollments', function (Blueprint $table) {
            $table->dropForeign(['course_assignment_id']);
            $table->dropColumn([
                'course_assignment_id', 'started_at', 'last_accessed_at',
                'progress_percentage', 'completion_eligible_at',
            ]);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropUnique('courses_institution_code_unique');
            $table->dropColumn(['difficulty_level', 'passing_percentage', 'validity_period_days', 'archived_at']);
        });
    }
};
