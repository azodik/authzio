<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oauth_clients', function (Blueprint $table): void {
            $table->json('post_logout_redirect_uris')->nullable()->after('redirect_uris');
            $table->boolean('require_consent')->default(false)->after('is_first_party');
        });

        Schema::table('oauth_refresh_tokens', function (Blueprint $table): void {
            $table->string('family_id', 100)->nullable()->after('access_token_id');
            $table->index('family_id');
        });

        Schema::create('oauth_consents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('oauth_clients')->cascadeOnDelete();
            $table->json('scopes');
            $table->timestamp('granted_at');
            $table->timestamps();

            $table->unique(['user_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oauth_consents');

        Schema::table('oauth_refresh_tokens', function (Blueprint $table): void {
            $table->dropIndex(['family_id']);
            $table->dropColumn('family_id');
        });

        Schema::table('oauth_clients', function (Blueprint $table): void {
            $table->dropColumn(['post_logout_redirect_uris', 'require_consent']);
        });
    }
};
