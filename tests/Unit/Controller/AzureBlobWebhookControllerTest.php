<?php

namespace Controller;

use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;
use App\Enums\AzureBlobEventType;
use App\Jobs\AzureBlobWebhookTriggeredJob;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobWebhookControllerTest extends TestCase
{
    private string $secret    = 'test-webhook-secret';
    private string $container = 'mycontainer';
    private string $webhookUrl;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.azure.webhook_secret'     => $this->secret,
            'filesystems.disks.azure.container' => $this->container,
        ]);

        $this->webhookUrl = "/api/webhooks/azure-blob/{$this->secret}";
    }

    /**
     * Um único evento no formato do Event Grid (sem o array externo).
     */
    private function validEvent(string $eventType = 'Microsoft.Storage.BlobCreated'): array
    {
        return [
            'eventType' => $eventType,
            'subject'   => "/blobServices/default/containers/{$this->container}/blobs/lessons/42/video2024-01-15.mp4",
            'data'      => [
                'contentType'   => 'video/mp4',
                'contentLength' => 204800,
            ],
        ];
    }

    /**
     * O Event Grid sempre entrega uma lista de eventos, mesmo que seja um só.
     */
    private function validPayload(string $eventType = 'Microsoft.Storage.BlobCreated'): array
    {
        return [$this->validEvent($eventType)];
    }

    private function handshakePayload(): array
    {
        return [[
            'id'              => '2d1781af-3a4c-4d7c-bd0c-e34b19da4e66',
            'topic'           => '/subscriptions/sub/resourceGroups/rg/providers/Microsoft.Storage/storageAccounts/acc',
            'subject'         => '',
            'data'            => [
                'validationCode' => '512d38b6-c7b8-40c8-89fe-f46f9e9622b6',
                'validationUrl'  => 'https://rp-eastus2.eventgrid.azure.net:553/eventsubscriptions/x/validate?id=512d38b6',
            ],
            'eventType'       => AzureBlobEventType::BLOB_HANDSHAKE->value,
            'eventTime'       => '2018-01-25T22:12:19.4556811Z',
            'metadataVersion' => '1',
            'dataVersion'     => '2',
        ]];
    }

    /**
     * O Event Grid envia Content-Type mas não garante o header Accept.
     */
    private function validHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
        ];
    }

    #[Test]
    public function it_dispatches_job_for_valid_blob_created_event(): void
    {
        Queue::fake();

        $response = $this->postJson($this->webhookUrl, $this->validPayload(), $this->validHeaders());

        $response->assertSuccessful();
        Queue::assertPushed(AzureBlobWebhookTriggeredJob::class);
    }

    #[Test]
    public function it_dispatches_job_for_valid_blob_deleted_event(): void
    {
        Queue::fake();

        $response = $this->postJson(
            $this->webhookUrl,
            $this->validPayload(AzureBlobEventType::BLOB_DELETED->value),
            $this->validHeaders()
        );

        $response->assertSuccessful();
        Queue::assertPushed(AzureBlobWebhookTriggeredJob::class);
    }

    #[Test]
    public function it_accepts_blob_deleted_event_without_content_length(): void
    {
        Queue::fake();

        $payload = $this->validPayload(AzureBlobEventType::BLOB_DELETED->value);
        unset($payload[0]['data']['contentLength']);

        $response = $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        $response->assertSuccessful();
        Queue::assertPushed(AzureBlobWebhookTriggeredJob::class, function (AzureBlobWebhookTriggeredJob $job): bool {
            $dto = (new \ReflectionClass($job))->getProperty('dto')->getValue($job);

            return $dto instanceof AzureBlobWebhookServiceDTO && $dto->contentLength === null;
        });
    }

    #[Test]
    public function it_dispatches_job_only_once_per_event(): void
    {
        Queue::fake();

        $this->postJson($this->webhookUrl, $this->validPayload(), $this->validHeaders());

        Queue::assertPushed(AzureBlobWebhookTriggeredJob::class, 1);
    }

    #[Test]
    public function it_dispatches_one_job_per_event_in_a_batch(): void
    {
        Queue::fake();

        $payload = [
            $this->validEvent(),
            $this->validEvent(AzureBlobEventType::BLOB_DELETED->value),
        ];

        $response = $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        $response->assertSuccessful();
        Queue::assertPushed(AzureBlobWebhookTriggeredJob::class, 2);
    }

    #[Test]
    public function it_does_not_require_accept_header(): void
    {
        Queue::fake();

        $response = $this->call(
            'POST',
            $this->webhookUrl,
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($this->validPayload())
        );

        $response->assertSuccessful();
        Queue::assertPushed(AzureBlobWebhookTriggeredJob::class);
    }

    #[Test]
    public function it_dispatches_job_with_dto_parsed_from_subject(): void
    {
        Queue::fake();

        $this->postJson($this->webhookUrl, $this->validPayload(), $this->validHeaders());

        Queue::assertPushed(AzureBlobWebhookTriggeredJob::class, function (AzureBlobWebhookTriggeredJob $job): bool {
            $dto = (new \ReflectionClass($job))->getProperty('dto')->getValue($job);

            return $dto instanceof AzureBlobWebhookServiceDTO
                && $dto->origin === 'lessons'
                && $dto->origin_id === 42
                && $dto->origin_children === null
                && $dto->input_alias === 'video';
        });
    }

    #[Test]
    public function it_dispatches_job_with_origin_children_parsed_for_attachment_subject(): void
    {
        Queue::fake();

        $payload = [[
            'eventType' => 'Microsoft.Storage.BlobCreated',
            'subject'   => "/blobServices/default/containers/{$this->container}/blobs/lessons/5/lesson_attachments/attachments_2024-01-01-10-00-00.pdf",
            'data'      => [
                'contentType'   => 'application/pdf',
                'contentLength' => 204800,
            ],
        ]];

        $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        Queue::assertPushed(AzureBlobWebhookTriggeredJob::class, function (AzureBlobWebhookTriggeredJob $job): bool {
            $dto = (new \ReflectionClass($job))->getProperty('dto')->getValue($job);

            return $dto->origin === 'lessons'
                && $dto->origin_id === 5
                && $dto->origin_children === 'lesson_attachments'
                && $dto->input_alias === 'attachments';
        });
    }

    #[Test]
    public function it_responds_to_subscription_validation_handshake(): void
    {
        Queue::fake();

        $response = $this->postJson($this->webhookUrl, $this->handshakePayload(), $this->validHeaders());

        $response->assertStatus(200);
        $response->assertExactJson(['validationResponse' => '512d38b6-c7b8-40c8-89fe-f46f9e9622b6']);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_responds_to_handshake_without_validation_url(): void
    {
        Queue::fake();

        $payload = $this->handshakePayload();
        unset($payload[0]['data']['validationUrl']);

        $response = $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        $response->assertStatus(200);
        $response->assertJson(['validationResponse' => '512d38b6-c7b8-40c8-89fe-f46f9e9622b6']);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_422_when_handshake_has_no_validation_code(): void
    {
        Queue::fake();

        $payload = $this->handshakePayload();
        unset($payload[0]['data']['validationCode']);

        $response = $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        $response->assertStatus(422);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_403_for_handshake_with_wrong_secret(): void
    {
        Queue::fake();

        $response = $this->postJson(
            '/api/webhooks/azure-blob/wrong-secret',
            $this->handshakePayload(),
            $this->validHeaders()
        );

        $response->assertStatus(403);
        $response->assertJsonMissing(['validationResponse' => '512d38b6-c7b8-40c8-89fe-f46f9e9622b6']);
    }

    #[Test]
    public function it_returns_422_when_body_is_a_single_object_instead_of_a_list(): void
    {
        Queue::fake();

        $response = $this->postJson($this->webhookUrl, $this->validEvent(), $this->validHeaders());

        $response->assertStatus(422);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_400_when_body_is_an_empty_list(): void
    {
        Queue::fake();

        $response = $this->postJson($this->webhookUrl, [], $this->validHeaders());

        $response->assertStatus(400);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_403_when_secret_is_wrong(): void
    {
        Queue::fake();

        $response = $this->postJson(
            '/api/webhooks/azure-blob/wrong-secret',
            $this->validPayload(),
            $this->validHeaders()
        );

        $response->assertStatus(403);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_403_when_secret_does_not_match_config(): void
    {
        Queue::fake();

        config(['services.azure.webhook_secret' => 'different-secret']);

        $response = $this->postJson(
            $this->webhookUrl,
            $this->validPayload(),
            $this->validHeaders()
        );

        $response->assertStatus(403);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_422_when_event_type_is_invalid(): void
    {
        Queue::fake();

        $payload = $this->validPayload();
        $payload[0]['eventType'] = 'InvalidEvent';

        $response = $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        $response->assertStatus(422);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_422_when_subject_is_missing(): void
    {
        Queue::fake();

        $payload = $this->validPayload();
        unset($payload[0]['subject']);

        $response = $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        $response->assertStatus(422);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_422_when_data_is_missing(): void
    {
        Queue::fake();

        $payload = $this->validPayload();
        unset($payload[0]['data']);

        $response = $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        $response->assertStatus(422);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_422_when_data_content_type_is_missing(): void
    {
        Queue::fake();

        $payload = $this->validPayload();
        unset($payload[0]['data']['contentType']);

        $response = $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        $response->assertStatus(422);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_422_when_data_content_type_is_invalid_mime(): void
    {
        Queue::fake();

        $payload = $this->validPayload();
        $payload[0]['data']['contentType'] = 'text/plain';

        $response = $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        $response->assertStatus(422);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_422_when_data_content_length_exceeds_limit(): void
    {
        Queue::fake();

        $payload = $this->validPayload();
        $payload[0]['data']['contentLength'] = 1610612737;

        $response = $this->postJson($this->webhookUrl, $payload, $this->validHeaders());

        $response->assertStatus(422);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_returns_422_and_dispatches_nothing_when_one_event_in_batch_is_invalid(): void
    {
        Queue::fake();

        $invalid = $this->validEvent();
        unset($invalid['subject']);

        $response = $this->postJson($this->webhookUrl, [$this->validEvent(), $invalid], $this->validHeaders());

        $response->assertStatus(422);
        Queue::assertNothingPushed();
    }
}
