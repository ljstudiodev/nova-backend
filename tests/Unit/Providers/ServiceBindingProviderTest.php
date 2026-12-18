<?php

namespace Tests\Unit\Providers;

use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\Actions\Implementation\PaymentActions\PaymentRecordManagementAction;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ServiceBindingProviderTest extends TestCase
{
    #[Test]
    public function it_resolves_the_payment_check_action_without_mocks()
    {
        $this->assertInstanceOf(PaymentRecordManagementAction::class, app(PaymentRecordManagementActionInterface::class));
    }

    #[Test]
    public function every_contract_interface_is_bound_in_the_container()
    {
        // Interfaces com várias implementações ou usadas só como marcador/type-check: nunca vêm do container.
        $notResolvedByInterface = [
            'App\\Actions\\Contracts\\AzureBlobSasUrlGeneratorActionInterface',
            'App\\Actions\\Contracts\\ExceptionsPersistActionInterface',
            'App\\Actions\\Contracts\\NfseActionInterface',
            'App\\Actions\\Contracts\\NotificationActionInterface',
            'App\\Actions\\Contracts\\PaymentActionCancelInterface',
            'App\\Actions\\Contracts\\PaymentsActionInterface',
            'App\\Actions\\Contracts\\UserAchievementMetricCheckActionInterface',
        ];
        $base = str_replace('\\', '/', app_path()) . '/';
        $files = array_map(fn ($file) => str_replace('\\', '/', $file), glob($base . '*/Contracts/*.php'));
        $unbound = [];

        foreach ($files as $file) {
            $interface = 'App\\' . str_replace('/', '\\', substr($file, strlen($base), -4));

            if (in_array($interface, $notResolvedByInterface, true)) {
                continue;
            }

            if (interface_exists($interface) && ! app()->bound($interface)) {
                $unbound[] = $interface;
            }
        }

        $this->assertNotEmpty($files);
        $this->assertSame([], $unbound, 'Interfaces sem binding no ServiceBindingProvider: ' . implode(', ', $unbound));
    }
}
