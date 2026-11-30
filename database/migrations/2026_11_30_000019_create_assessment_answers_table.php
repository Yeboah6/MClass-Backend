<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('assessment_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_question_id')->constrained()->cascadeOnDelete();
            $table->json('answer_payload')->nullable();
            $table->decimal('awarded_marks', 8, 2)->default(0);
            $table->boolean('is_correct')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
            $table->unique(['assessment_attempt_id', 'assessment_question_id'], 'assessment_answers_attempt_question_unique');
        });
    }
    public function down(): void { Schema::dropIfExists('assessment_answers'); }
};
