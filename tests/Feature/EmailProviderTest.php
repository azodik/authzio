<?php

namespace Tests\Feature;

use App\Enums\EmailTemplateSlug;
use App\Enums\SubscriptionStatus;
use App\Models\OrganizationSubscription;
use App\Services\Mail\TransactionalMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class EmailProviderTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
    }

    #[Test]
    public function email_provider_test_endpoint_sends_a_test_message(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrganization('Email Provider Coverage');
        OrganizationSubscription::query()->where('organization_id', $organization->id)->update([
            'billing_plan_id' => $this->plan('starter')->id,
            'status' => SubscriptionStatus::Active,
        ]);

        $this->actingAs($owner)
            ->putJson("/api/v1/organizations/{$organization->id}/email-provider", [
                'driver' => 'smtp',
                'from_address' => 'noreply@example.com',
                'from_name' => 'Coverage Mail',
                'is_active' => true,
                'credentials' => [
                    'host' => 'smtp.example.com',
                    'port' => 587,
                    'username' => 'user',
                    'password' => 'secret',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Email provider saved.');

        $mailer = Mockery::mock(TransactionalMailer::class);
        $mailer->shouldReceive('sendOrganization')
            ->once()
            ->withArgs(fn ($org, string $to, EmailTemplateSlug $slug): bool => $org->id === $organization->id
                && $to === $owner->email
                && $slug === EmailTemplateSlug::Welcome);
        $this->app->instance(TransactionalMailer::class, $mailer);

        $this->actingAs($owner)
            ->postJson("/api/v1/organizations/{$organization->id}/email-provider/test")
            ->assertOk()
            ->assertJsonPath('message', "Test email sent to {$owner->email}.");
    }
}
