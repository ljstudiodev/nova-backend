<?php

namespace Tests\Unit\Enums;

use App\Enums\AzureBlobEventType;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobEventTypeTest extends TestCase
{
    #[Test]
    public function it_has_the_event_grid_event_type_values(): void
    {
        $this->assertSame('Microsoft.Storage.BlobCreated', AzureBlobEventType::BLOB_CREATED->value);
        $this->assertSame('Microsoft.Storage.BlobDeleted', AzureBlobEventType::BLOB_DELETED->value);
        $this->assertSame('Microsoft.EventGrid.SubscriptionValidationEvent', AzureBlobEventType::BLOB_HANDSHAKE->value);
    }

    #[Test]
    public function it_has_exactly_the_three_expected_cases(): void
    {
        $this->assertCount(3, AzureBlobEventType::cases());
    }

    #[Test]
    public function it_resolves_the_handshake_from_its_string_value(): void
    {
        $this->assertSame(
            AzureBlobEventType::BLOB_HANDSHAKE,
            AzureBlobEventType::tryFrom('Microsoft.EventGrid.SubscriptionValidationEvent')
        );
    }

    #[Test]
    public function it_returns_null_for_an_unknown_event_type(): void
    {
        $this->assertNull(AzureBlobEventType::tryFrom('Microsoft.Storage.BlobTierChanged'));
    }
}
