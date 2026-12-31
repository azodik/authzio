<?php

namespace Tests\Unit;

use App\Support\OpenApi\ApiExampleValues;
use App\Support\OpenApi\ApiRequestExamples;
use App\Support\OpenApi\ApiResponseExamples;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ApiDocumentationExamplesTest extends TestCase
{
    #[Test]
    public function request_examples_cover_core_api_operations(): void
    {
        $examples = (new ApiRequestExamples)->requestExamples();

        $this->assertIsArray($examples['auth.register']);
        $this->assertSame('ada@example.com', $examples['auth.register']['email']);
        $this->assertSame('acme', $examples['organizations.store']['slug']);
        $this->assertArrayHasKey('applications.store', $examples);
        $this->assertArrayHasKey('member.invite', $examples);
        $this->assertArrayHasKey('endUser.store', $examples);
        $this->assertArrayHasKey('endUser.import', $examples);
        $this->assertArrayHasKey('endUser.password', $examples);
        $this->assertArrayHasKey('auth.changePassword', $examples);
        $this->assertSame('read_write', $examples['apiKey.store']['access']);
    }

    #[Test]
    public function response_examples_use_shared_example_identifiers(): void
    {
        $examples = (new ApiResponseExamples)->responseExamples();

        $this->assertSame('ada@example.com', $examples['auth.login']['user']['email']);
        $this->assertSame(ApiExampleValues::ORG_ID, $examples['organizations.index']['data'][0]['id']);
        $this->assertSame(ApiExampleValues::CLIENT_ID, $examples['applications.index']['data'][0]['id']);
        $this->assertSame(ApiExampleValues::ROLE_ID, $examples['role.index']['data'][0]['id']);
        $this->assertArrayHasKey('usage.show', $examples);
        $this->assertArrayHasKey('usage.requests', $examples);
        $this->assertArrayHasKey('endUser.store', $examples);
        $this->assertArrayHasKey('endUser.import', $examples);
        $this->assertArrayHasKey('apiKey.rotate', $examples);
        $this->assertArrayHasKey('oAuthClient.rotateSecret', $examples);
        $this->assertSame('read_write', $examples['apiKey.index']['data'][0]['access']);
    }
}
