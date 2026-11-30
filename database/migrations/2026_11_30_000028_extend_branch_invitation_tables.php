<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branch_invitations', function (Blueprint $table) {
            $table->string('email')->nullable()->index();
            $table->string('phone', 30)->nullable();
            $table->string('invitation_type', 30)->default('single');
            $table->string('status', 30)->default('pending')->index();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('default_role_id')->nullable()->constrained('roles')->nullOnDelete();
        });

        Schema::table('branch_invitation_uses', function (Blueprint $table) {
            $table->foreignId('created_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('accepted');
        });
    }

    public function down(): void
    {
        Schema::table('branch_invitation_uses', function (Blueprint $table) {
            $table->dropForeign(['created_user_id']);
            $table->dropColumn(['created_user_id', 'status']);
        });

        Schema::table('branch_invitations', function (Blueprint $table) {
            $table->dropForeign(['default_role_id']);
            $table->dropIndex(['email']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'email', 'phone', 'invitation_type', 'status', 'accepted_at', 'default_role_id',
            ]);
        });
    }
};
