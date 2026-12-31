<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_request_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable()->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('oauth_client_id')->nullable()->constrained('oauth_clients')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('personal_access_token_id')->nullable();
            $table->string('request_id', 64)->nullable();
            $table->string('method', 10);
            $table->string('path', 2048);
            $table->string('route_name')->nullable();
            $table->unsignedSmallInteger('status_code');
            $table->unsignedInteger('latency_ms')->default(0);
            $table->unsignedInteger('response_bytes')->default(0);
            $table->boolean('billable')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->date('occurred_on');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['organization_id', 'created_at']);
            $table->index(['organization_id', 'occurred_on']);
            $table->index(['organization_id', 'status_code', 'created_at']);
            $table->index(['organization_id', 'path', 'created_at']);
            $table->index(['organization_id', 'oauth_client_id', 'created_at'], 'api_request_logs_org_client_created');
            $table->index(['oauth_client_id', 'created_at']);
            $table->index(['personal_access_token_id', 'created_at'], 'api_request_logs_token_created');
            $table->index('request_id');
        });

        Schema::table('usage_monthly_summaries', function (Blueprint $table): void {
            $table->unsignedBigInteger('api_request_count')->default(0);
            $table->unsignedBigInteger('billable_api_request_count')->default(0);
            $table->unsignedBigInteger('error_request_count')->default(0);
            $table->unsignedInteger('avg_latency_ms')->default(0);
        });

        Schema::table('application_users', function (Blueprint $table): void {
            $table->index(['organization_id', 'oauth_client_id', 'last_seen_at'], 'application_users_org_client_seen');
        });
    }

    public function down(): void
    {
        Schema::table('application_users', function (Blueprint $table): void {
            $table->dropIndex('application_users_org_client_seen');
        });

        Schema::table('usage_monthly_summaries', function (Blueprint $table): void {
            $table->dropColumn([
                'api_request_count',
                'billable_api_request_count',
                'error_request_count',
                'avg_latency_ms',
            ]);
        });

        Schema::dropIfExists('api_request_logs');
    }
};
