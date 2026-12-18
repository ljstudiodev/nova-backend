<?php

namespace Provider;

use App\Events\ActivityStoreEvent;
use App\Listeners\ActivityStoreListener;
use App\Models\Lesson;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\AzureBlobStorage\AzureBlobStorageAdapter;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AppServiceProviderTest extends TestCase
{
    private const FAKE_ACCOUNT_NAME = 'testaccount';
    private const FAKE_ACCOUNT_KEY  = 'YWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYQ==';
    private const FAKE_CONTAINER    = 'test-container';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.disks.azure.driver'    => 'azure',
            'filesystems.disks.azure.name'      => self::FAKE_ACCOUNT_NAME,
            'filesystems.disks.azure.key'       => self::FAKE_ACCOUNT_KEY,
            'filesystems.disks.azure.container' => self::FAKE_CONTAINER,
        ]);

        Storage::purge('azure');
    }

    protected function tearDown(): void
    {
        // o callback de lazy loading e estatico: sem isso vazaria para os outros testes
        Model::handleLazyLoadingViolationUsing(null);

        parent::tearDown();
    }

    #[Test]
    public function it_throws_on_lazy_loading_violation_outside_production(): void
    {
        // O Eloquent so marca o model para bloquear lazy loading quando a consulta traz mais de um registro (N+1).
        Lesson::factory()->count(2)->create();
        $lessons = Lesson::all();

        $this->expectException(LazyLoadingViolationException::class);

        $lessons->first()->node;
    }

    #[Test]
    public function it_only_logs_a_warning_on_lazy_loading_violation_in_production(): void
    {
        Lesson::factory()->count(2)->create();

        $this->app['env'] = 'production';
        (new AppServiceProvider($this->app))->boot();

        Log::shouldReceive('warning')
            ->once()
            ->with(Mockery::on(fn (string $message) => str_contains($message, 'N+1 detectado')
                && str_contains($message, '[node]')
                && str_contains($message, Lesson::class)));

        $lessons = Lesson::all();

        // em producao nao lanca excecao: so registra o aviso
        $this->assertNotNull($lessons->first()->node);
    }

    #[Test]
    public function it_registers_activity_store_listener_for_activity_store_event(): void
    {
        $rawListeners = $this->app['events']->getRawListeners();

        $this->assertArrayHasKey(ActivityStoreEvent::class, $rawListeners);
    }

    #[Test]
    public function it_maps_activity_store_event_to_activity_store_listener(): void
    {
        $rawListeners = $this->app['events']->getRawListeners();

        $this->assertContains(
            ActivityStoreListener::class . '@handle',
            $rawListeners[ActivityStoreEvent::class]
        );
    }

    #[Test]
    public function it_registers_activity_store_listener_only_once(): void
    {
        $this->assertCount(1, $this->app['events']->getListeners(ActivityStoreEvent::class));
    }

    #[Test]
    public function it_registers_azure_storage_driver_and_returns_filesystem_adapter(): void
    {
        $disk = Storage::disk('azure');

        $this->assertInstanceOf(FilesystemAdapter::class, $disk);
    }

    #[Test]
    public function it_azure_disk_wraps_azure_blob_storage_adapter(): void
    {
        $disk = Storage::disk('azure');

        $reflection    = new \ReflectionClass($disk);
        $adapterProp   = $reflection->getProperty('adapter');
        $adapterProp->setAccessible(true);

        $this->assertInstanceOf(
            AzureBlobStorageAdapter::class,
            $adapterProp->getValue($disk)
        );
    }

    #[Test]
    public function it_azure_disk_uses_correct_container_from_config(): void
    {
        $disk = Storage::disk('azure');

        $diskReflection  = new \ReflectionClass($disk);
        $adapterProp     = $diskReflection->getProperty('adapter');
        $adapterProp->setAccessible(true);
        $adapter = $adapterProp->getValue($disk);

        $adapterReflection = new \ReflectionClass($adapter);
        $containerProp     = $adapterReflection->getProperty('container');
        $containerProp->setAccessible(true);

        $this->assertEquals(self::FAKE_CONTAINER, $containerProp->getValue($adapter));
    }

    #[Test]
    public function it_azure_disk_uses_empty_string_as_default_prefix_when_not_configured(): void
    {
        Storage::purge('azure');

        $disk = Storage::disk('azure');

        $this->assertEquals('', $this->getPrefixFromDisk($disk));
    }

    #[Test]
    public function it_azure_disk_uses_configured_prefix(): void
    {
        config(['filesystems.disks.azure.prefix' => 'uploads/']);
        Storage::purge('azure');

        $disk = Storage::disk('azure');

        $this->assertEquals('uploads/', $this->getPrefixFromDisk($disk));
    }

    /**
     * Resolves the path prefix stored inside the Azure adapter via reflection.
     *
     * Chain: FilesystemAdapter.$adapter  (AzureBlobStorageAdapter)
     *          -> AzureBlobStorageAdapter.$prefixer  (PathPrefixer)
     *             -> PathPrefixer.$prefix  (string)
     */
    private function getPrefixFromDisk(FilesystemAdapter $disk): string
    {
        $diskRef    = new \ReflectionClass($disk);
        $adapterProp = $diskRef->getProperty('adapter');
        $adapterProp->setAccessible(true);
        $adapter = $adapterProp->getValue($disk);

        $adapterRef   = new \ReflectionClass($adapter);
        $prefixerProp = $adapterRef->getProperty('prefixer');
        $prefixerProp->setAccessible(true);
        $prefixer = $prefixerProp->getValue($adapter);

        $prefixerRef = new \ReflectionClass($prefixer);
        $prefixProp  = $prefixerRef->getProperty('prefix');
        $prefixProp->setAccessible(true);

        return $prefixProp->getValue($prefixer);
    }
}
