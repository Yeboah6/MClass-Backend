<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->uuid('certificate_uuid')->nullable()->unique();
            // No certificate_templates table exists yet; add the foreign key when it is created.
            $table->unsignedBigInteger('certificate_template_id')->nullable()->index();
            $table->string('recipient_name')->nullable();
            $table->string('institution_name')->nullable();
            $table->string('course_title')->nullable();
            $table->decimal('completion_percentage', 5, 2)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('verification_url', 500)->nullable();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->uuid('event_uuid')->nullable()->unique();
            $table->string('severity', 20)->default('info')->index();
            $table->string('request_id', 100)->nullable()->index();
            $table->string('route')->nullable();
            $table->string('method', 10)->nullable();
            $table->json('metadata')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropUnique(['event_uuid']);
            $table->dropIndex(['severity']);
            $table->dropIndex(['request_id']);
            $table->dropColumn(['event_uuid', 'severity', 'request_id', 'route', 'method', 'metadata']);
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->dropUnique(['certificate_uuid']);
            $table->dropIndex(['certificate_template_id']);
            $table->dropColumn([
                'certificate_uuid', 'certificate_template_id', 'recipient_name', 'institution_name',
                'course_title', 'completion_percentage', 'expires_at', 'verification_url',
            ]);
        });
    }
};
