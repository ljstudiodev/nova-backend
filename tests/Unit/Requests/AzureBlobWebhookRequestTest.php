<?php

namespace Tests\Unit\Requests;

use App\Enums\AzureBlobEventType;
use App\Http\Requests\AzureBlobWebhook\AzureBlobWebhookRequest;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobWebhookRequestTest extends TestCase
{
    private string $secret = 'test-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.azure.webhook_secret' => $this->secret]);
    }

    private function request(array $payload = [], ?string $secret = null): AzureBlobWebhookRequest
    {
        $secret ??= $this->secret;

        $request = AzureBlobWebhookRequest::create("/api/webhooks/azure-blob/{$secret}", 'POST', $payload);
        $request->setRouteResolver(function () use ($request, $secret) {
            $route = new Route('POST', 'api/webhooks/azure-blob/{secret}', []);
            $route->bind($request);
            $route->setParameter('secret', $secret);

            return $route;
        });

        return $request;
    }

    private function validate(array $payload): \Illuminate\Validation\Validator
    {
        return Validator::make($payload, $this->request($payload)->rules());
    }

    private function blobEvent(array $overrides = []): array
    {
        return array_replace_recursive([
            'eventType' => AzureBlobEventType::BLOB_CREATED->value,
            'subject'   => '/blobServices/default/containers/c/blobs/lessons/1/video2024-01-01.mp4',
            'data'      => ['contentType' => 'video/mp4', 'contentLength' => 1024],
        ], $overrides);
    }

    private function handshakeEvent(array $overrides = []): array
    {
        return array_replace_recursive([
            'eventType' => AzureBlobEventType::BLOB_HANDSHAKE->value,
            'subject'   => '',
            'data'      => [
                'validationCode' => '512d38b6-c7b8-40c8-89fe-f46f9e9622b6',
                'validationUrl'  => 'https://rp-eastus2.eventgrid.azure.net:553/eventsubscriptions/x/validate?id=1',
            ],
        ], $overrides);
    }

    // ------------------------------------------------------------------
    // authorize
    // ------------------------------------------------------------------

    #[Test]
    public function it_authorizes_when_the_route_secret_matches_the_config(): void
    {
        $this->assertTrue($this->request()->authorize());
    }

    #[Test]
    public function it_denies_when_the_route_secret_is_wrong(): void
    {
        $this->assertFalse($this->request([], 'wrong-secret')->authorize());
    }

    #[Test]
    public function it_denies_when_the_config_secret_differs(): void
    {
        config(['services.azure.webhook_secret' => 'another-secret']);

        $this->assertFalse($this->request()->authorize());
    }

    // ------------------------------------------------------------------
    // rules — blob events
    // ------------------------------------------------------------------

    #[Test]
    public function it_uses_the_blob_rules_for_a_blob_created_list(): void
    {
        $rules = $this->request([$this->blobEvent()])->rules();

        $this->assertArrayHasKey('*.data.contentType', $rules);
        $this->assertArrayNotHasKey('*.data.validationCode', $rules);
    }

    #[Test]
    public function it_passes_a_valid_blob_created_list(): void
    {
        $this->assertTrue($this->validate([$this->blobEvent()])->passes());
    }

    #[Test]
    public function it_passes_a_valid_blob_deleted_list_without_content_length(): void
    {
        $event = $this->blobEvent(['eventType' => AzureBlobEventType::BLOB_DELETED->value]);
        unset($event['data']['contentLength']);

        $this->assertTrue($this->validate([$event])->passes());
    }

    #[Test]
    public function it_passes_a_batch_of_valid_events(): void
    {
        $this->assertTrue($this->validate([$this->blobEvent(), $this->blobEvent()])->passes());
    }

    #[Test]
    public function it_fails_when_the_body_is_a_single_object_instead_of_a_list(): void
    {
        $this->assertTrue($this->validate($this->blobEvent())->fails());
    }

    #[Test]
    public function it_fails_for_an_unknown_event_type(): void
    {
        $validator = $this->validate([$this->blobEvent(['eventType' => 'Microsoft.Storage.BlobTierChanged'])]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('0.eventType', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_subject_is_missing_on_a_blob_event(): void
    {
        $event = $this->blobEvent();
        unset($event['subject']);

        $this->assertArrayHasKey('0.subject', $this->validate([$event])->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_content_type_is_missing_on_a_blob_event(): void
    {
        $event = $this->blobEvent();
        unset($event['data']['contentType']);

        $this->assertArrayHasKey('0.data.contentType', $this->validate([$event])->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_content_type_is_not_an_allowed_mime(): void
    {
        $validator = $this->validate([$this->blobEvent(['data' => ['contentType' => 'text/plain']])]);

        $this->assertArrayHasKey('0.data.contentType', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_when_content_length_is_not_an_integer(): void
    {
        $validator = $this->validate([$this->blobEvent(['data' => ['contentLength' => 'big']])]);

        $this->assertArrayHasKey('0.data.contentLength', $validator->errors()->toArray());
    }

    #[Test]
    public function it_accepts_content_length_at_the_limit_and_rejects_above_it(): void
    {
        $this->assertTrue($this->validate([$this->blobEvent(['data' => ['contentLength' => 1610612736]])])->passes());
        $this->assertTrue($this->validate([$this->blobEvent(['data' => ['contentLength' => 1610612737]])])->fails());
    }

    #[Test]
    public function it_reports_the_index_of_the_invalid_event_in_a_batch(): void
    {
        $invalid = $this->blobEvent();
        unset($invalid['subject']);

        $errors = $this->validate([$this->blobEvent(), $invalid])->errors()->toArray();

        $this->assertArrayHasKey('1.subject', $errors);
        $this->assertArrayNotHasKey('0.subject', $errors);
    }

    // ------------------------------------------------------------------
    // rules — handshake
    // ------------------------------------------------------------------

    #[Test]
    public function it_uses_the_handshake_rules_when_the_first_event_is_the_validation_event(): void
    {
        $rules = $this->request([$this->handshakeEvent()])->rules();

        $this->assertArrayHasKey('*.data.validationCode', $rules);
        $this->assertArrayNotHasKey('*.data.contentType', $rules);
    }

    #[Test]
    public function it_passes_a_valid_handshake_even_with_empty_subject_and_no_content_type(): void
    {
        $this->assertTrue($this->validate([$this->handshakeEvent()])->passes());
    }

    #[Test]
    public function it_passes_a_handshake_with_null_subject(): void
    {
        $this->assertTrue($this->validate([$this->handshakeEvent(['subject' => null])])->passes());
    }

    #[Test]
    public function it_passes_a_handshake_without_validation_url(): void
    {
        $event = $this->handshakeEvent();
        unset($event['data']['validationUrl']);

        $this->assertTrue($this->validate([$event])->passes());
    }

    #[Test]
    public function it_fails_a_handshake_without_validation_code(): void
    {
        $event = $this->handshakeEvent();
        unset($event['data']['validationCode']);

        $this->assertArrayHasKey('0.data.validationCode', $this->validate([$event])->errors()->toArray());
    }

    #[Test]
    public function it_fails_a_handshake_with_an_invalid_validation_url(): void
    {
        $validator = $this->validate([$this->handshakeEvent(['data' => ['validationUrl' => 'not-a-url']])]);

        $this->assertArrayHasKey('0.data.validationUrl', $validator->errors()->toArray());
    }

    #[Test]
    public function it_fails_a_handshake_without_data(): void
    {
        $event = $this->handshakeEvent();
        unset($event['data']);

        $this->assertArrayHasKey('0.data', $this->validate([$event])->errors()->toArray());
    }

    #[Test]
    public function it_only_picks_the_handshake_rules_by_the_first_event(): void
    {
        $rules = $this->request([$this->blobEvent(), $this->handshakeEvent()])->rules();

        $this->assertArrayHasKey('*.data.contentType', $rules);
    }
}
