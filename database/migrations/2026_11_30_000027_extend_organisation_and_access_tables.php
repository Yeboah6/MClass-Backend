<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->string('legal_name')->nullable()->after('name');
            $table->string('country', 100)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('contact_person', 150)->nullable();
            $table->string('contact_person_email')->nullable();
            $table->string('contact_person_phone', 30)->nullable();
            $table->string('timezone', 80)->nullable();
            $table->string('onboarding_status', 30)->default('pending')->index();
            $table->timestamp('activated_at')->nullable();
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->string('branch_type', 50)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_address')->nullable();
            $table->foreignId('manager_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('opened_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 100)->nullable()->unique();
            $table->string('avatar_path')->nullable();
            $table->string('preferred_language', 10)->nullable();
            $table->string('timezone', 80)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('account_locked_until')->nullable();
            $table->boolean('must_change_password')->default(false);
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::table('user_role', function (Blueprint $table) {
            // Note: MySQL treats NULLs as distinct, so platform-level (NULL scope) duplicates
            // must also be prevented in the service layer.
            $table->unique(['user_id', 'role_id', 'institution_id', 'branch_id'], 'user_role_scope_unique');
        });
    }

    public function down(): void
    {
        Schema::table('user_role', function (Blueprint $table) {
            $table->dropUnique('user_role_scope_unique');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn(['description', 'is_active']);
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropForeign(['institution_id']);
            $table->dropColumn(['institution_id', 'is_system', 'is_active']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn([
                'username', 'avatar_path', 'preferred_language', 'timezone',
                'last_seen_at', 'account_locked_until', 'must_change_password',
            ]);
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->dropForeign(['manager_user_id']);
            $table->dropColumn([
                'branch_type', 'region', 'city', 'postal_address', 'manager_user_id', 'opened_at',
            ]);
        });

        Schema::table('institutions', function (Blueprint $table) {
            $table->dropIndex(['onboarding_status']);
            $table->dropColumn([
                'legal_name', 'country', 'region', 'city', 'address', 'contact_person',
                'contact_person_email', 'contact_person_phone', 'timezone',
                'onboarding_status', 'activated_at',
            ]);
        });
    }
};
