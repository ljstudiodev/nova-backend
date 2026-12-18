<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\NotificationActionInterface;
use App\Actions\Implementation\NotificationActions\PurchaseAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Notifications\PurchaseNotification;
use App\Validators\Actions\PurchaseValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PurchaseActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Route::shouldReceive('has')->andReturn(true)->byDefault();
    }

    #[Test]
    public function it_executes_purchase_action()
    {
        $user = User::factory()->create();

        (new PurchaseAction(new PurchaseValidator()))
            ->execute($this->makeDto($user, [
                'action_url'     => 'test.route',
                'purchase_value' => 199.99,
                'purchase_xml'   => $this->validXmlFile(),
                'danfe_binary'   => '%PDF-binary-content',
            ]));

        Notification::assertSentTo($user, PurchaseNotification::class);
    }

    #[Test]
    public function it_fails_without_purchase_value()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The purchase value field is required.');

        (new PurchaseAction(new PurchaseValidator()))
            ->execute($this->makeDto($user, [
                'action_url'   => 'test.route',
                'purchase_xml' => $this->validXmlFile(),
            ]));
    }

    #[Test]
    public function it_fails_when_purchase_value_is_not_numeric()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The purchase value field must be a number.');

        (new PurchaseAction(new PurchaseValidator()))
            ->execute($this->makeDto($user, [
                'action_url'     => 'test.route',
                'purchase_value' => 'not-a-number',
                'purchase_xml'   => $this->validXmlFile(),
            ]));
    }

    #[Test]
    public function it_fails_without_purchase_xml()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The purchase xml field is required.');

        (new PurchaseAction(new PurchaseValidator()))
            ->execute($this->makeDto($user, [
                'action_url'     => 'test.route',
                'purchase_value' => 199.99,
            ]));
    }

    #[Test]
    public function it_fails_when_purchase_xml_has_invalid_content()
    {
        $user = User::factory()->create();
        $xml  = UploadedFile::fake()->createWithContent('invoice.xml', 'this is not valid xml <<<');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('contains invalid XML');

        (new PurchaseAction(new PurchaseValidator()))
            ->execute($this->makeDto($user, [
                'action_url'     => 'test.route',
                'purchase_value' => 199.99,
                'purchase_xml'   => $xml,
            ]));
    }

    #[Test]
    public function it_fails_without_action_url()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The action url field is required.');

        (new PurchaseAction(new PurchaseValidator()))
            ->execute($this->makeDto($user, [
                'purchase_value' => 199.99,
                'purchase_xml'   => $this->validXmlFile(),
            ]));
    }

    #[Test]
    public function it_fails_when_action_url_is_not_a_valid_route()
    {
        $user = User::factory()->create();

        Route::shouldReceive('has')->with('nonexistent.route')->andReturn(false);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('action_url is not a valid route.');

        (new PurchaseAction(new PurchaseValidator()))
            ->execute($this->makeDto($user, [
                'action_url'     => 'nonexistent.route',
                'purchase_value' => 199.99,
                'purchase_xml'   => $this->validXmlFile(),
            ]));
    }

    private function validXmlFile(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'invoice.xml',
            '<?xml version="1.0"?><root><item>test</item></root>'
        );
    }

    private function makeDto(User $user, array $content): NotificationServiceDTO
    {
        return NotificationServiceDTO::fromArray([
            'userNotifiable' => $user,
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => Mockery::mock(NotificationActionInterface::class),
            'content'        => $content,
        ]);
    }
}
