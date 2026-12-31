<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'is_active']);
        });

        Schema::create('service_account_tokens', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_account_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('token_prefix', 16)->nullable();
            $table->string('token_hash', 64)->unique();
            $table->json('scopes');
            $table->unsignedInteger('rate_limit_per_minute')->default(60);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('key', 191);
            $table->string('method', 12);
            $table->string('path', 2048);
            $table->string('request_hash', 64);
            $table->unsignedInteger('response_status')->nullable();
            $table->json('response_headers')->nullable();
            $table->longText('response_body')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'key', 'method', 'path'], 'idempotency_lookup_unique');
        });

        Schema::create('import_jobs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 32)->default('organization');
            $table->string('status', 24)->default('pending');
            $table->json('options')->nullable();
            $table->json('report')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
        });

        Schema::create('oauth_par_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('request_uri')->unique();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->string('client_id');
            $table->json('params');
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('oauth_device_codes', function (Blueprint $table): void {
            $table->string('device_code', 128)->primary();
            $table->string('user_code', 16)->unique();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->string('client_id');
            $table->json('scopes');
            $table->string('status', 24)->default('pending');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('interval')->default(5);
            $table->timestamp('last_polled_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::table('oauth_clients', function (Blueprint $table): void {
            $table->json('allowed_scopes')->nullable();
            $table->json('claims')->nullable();
            $table->string('backchannel_logout_uri', 2048)->nullable();
            $table->string('frontchannel_logout_uri', 2048)->nullable();
            $table->boolean('dpop_required')->default(false);
            $table->json('jwks')->nullable();
            $table->boolean('is_dynamic')->default(false);
        });

        Schema::table('oauth_access_tokens', function (Blueprint $table): void {
            $table->string('dpop_jkt', 128)->nullable();
        });

        Schema::table('organization_sso_connections', function (Blueprint $table): void {
            $table->string('saml_entity_id', 512)->nullable();
            $table->string('saml_sso_url', 2048)->nullable();
            $table->string('saml_slo_url', 2048)->nullable();
            $table->text('saml_x509_cert')->nullable();
            $table->string('saml_metadata_url', 2048)->nullable();
            $table->json('attribute_mappings')->nullable();
            $table->json('role_mappings')->nullable();
            $table->boolean('jit_enabled')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('organization_sso_connections', function (Blueprint $table): void {
            $table->dropColumn(['saml_entity_id', 'saml_sso_url', 'saml_slo_url', 'saml_x509_cert', 'saml_metadata_url', 'attribute_mappings', 'role_mappings', 'jit_enabled']);
        });

        Schema::table('oauth_access_tokens', function (Blueprint $table): void {
            $table->dropColumn('dpop_jkt');
        });

        Schema::table('oauth_clients', function (Blueprint $table): void {
            $table->dropColumn(['allowed_scopes', 'claims', 'backchannel_logout_uri', 'frontchannel_logout_uri', 'dpop_required', 'jwks', 'is_dynamic']);
        });

        Schema::dropIfExists('oauth_device_codes');
        Schema::dropIfExists('oauth_par_requests');
        Schema::dropIfExists('import_jobs');
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('service_account_tokens');
        Schema::dropIfExists('service_accounts');
    }
};
