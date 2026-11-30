<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->decimal('total_marks', 10, 2)->nullable();
            $table->timestamp('available_from')->nullable();
            $table->timestamp('available_until')->nullable();
            $table->string('results_release_type', 30)->default('immediate');
            $table->boolean('show_correct_answers')->default(false);
            $table->boolean('is_required')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
        });

        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->string('question_code', 80)->nullable();
            $table->string('media_path')->nullable();
            $table->string('difficulty_level', 30)->nullable();
            $table->boolean('is_required')->default(true);
        });

        Schema::table('assessment_options', function (Blueprint $table) {
            $table->text('explanation')->nullable();
            $table->text('feedback')->nullable();
        });

        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->uuid('attempt_uuid')->nullable()->unique();
            $table->timestamp('graded_at')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('time_taken_seconds')->nullable();
            $table->text('feedback')->nullable();
            $table->string('result_status', 30)->default('pending_review')->index();
        });

        Schema::table('assessment_answers', function (Blueprint $table) {
            $table->json('selected_option_ids')->nullable();
            $table->longText('text_response')->nullable();
            $table->string('file_path')->nullable();
            $table->string('grading_status', 30)->default('pending')->index();
            $table->text('grader_feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assessment_answers', function (Blueprint $table) {
            $table->dropForeign(['graded_by']);
            $table->dropIndex(['grading_status']);
            $table->dropColumn([
                'selected_option_ids', 'text_response', 'file_path', 'grading_status',
                'grader_feedback', 'graded_by', 'graded_at',
            ]);
        });

        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->dropForeign(['graded_by']);
            $table->dropUnique(['attempt_uuid']);
            $table->dropIndex(['result_status']);
            $table->dropColumn([
                'attempt_uuid', 'graded_at', 'graded_by', 'time_taken_seconds', 'feedback', 'result_status',
            ]);
        });

        Schema::table('assessment_options', function (Blueprint $table) {
            $table->dropColumn(['explanation', 'feedback']);
        });

        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->dropColumn(['question_code', 'media_path', 'difficulty_level', 'is_required']);
        });

        Schema::table('assessments', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn([
                'description', 'total_marks', 'available_from', 'available_until', 'results_release_type',
                'show_correct_answers', 'is_required', 'created_by', 'published_at',
            ]);
        });
    }
};
