<?php

namespace Middleware;

use App\Enums\RoleNames;
use App\Http\Middleware\ManagerRequiredDataMiddleware;
use App\Models\Customer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ManagerRequiredDataMiddlewareTest extends TestCase
{
    private function runMiddleware(?\App\Models\User $user): \Symfony\Component\HttpFoundation\Response
    {
        $request = Request::create('/test', 'GET');
        $request->setUserResolver(fn () => $user);

        return (new ManagerRequiredDataMiddleware())->handle($request, fn () => new Response('ok', 200));
    }

    #[Test]
    public function it_throws_authorization_exception_when_manager_has_no_customer()
    {
        $user = $this->authenticatedUser(RoleNames::MANAGER->value);
        $user->update(['customer_id' => null]);

        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('Manager must has Customer.');

        $this->runMiddleware($user->fresh());
    }

    #[Test]
    public function it_passes_when_manager_has_customer()
    {
        $user = $this->authenticatedUser(RoleNames::MANAGER->value);
        $user->update(['customer_id' => Customer::factory()->create()->id]);

        $response = $this->runMiddleware($user->fresh());

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('ok', $response->getContent());
    }

    #[Test]
    public function it_passes_when_non_manager_has_no_customer()
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $user->update(['customer_id' => null]);

        $response = $this->runMiddleware($user->fresh());

        $this->assertEquals(200, $response->getStatusCode());
    }

    #[Test]
    public function it_does_not_require_customer_for_director_role()
    {
        $user = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $user->update(['customer_id' => null]);

        $response = $this->runMiddleware($user->fresh());

        $this->assertEquals(200, $response->getStatusCode());
    }
}
