<?php

namespace Policy;

use App\Policies\ActivityPolicy;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ActivityPolicyTest extends TestCase
{
    private ActivityPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new ActivityPolicy();
    }

    #[Test]
    public function it_allows_list_when_authenticated(): void
    {
        $user = $this->authenticatedUser();
        $this->actingAs($user);

        $this->assertTrue($this->policy->list());
    }

    #[Test]
    public function it_denies_list_when_not_authenticated(): void
    {
        $this->assertFalse($this->policy->list());
    }
}
