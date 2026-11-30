<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_learning_link_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_invitation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 80)->index();
            $table->string('status', 30)->default('successful')->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('accessed_at')->useCurrent()->index();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['institution_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_access_logs');
    }
};
