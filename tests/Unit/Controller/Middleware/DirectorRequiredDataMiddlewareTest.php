<?php

namespace Middleware;

use App\Enums\RoleNames;
use App\Http\Middleware\DirectorRequiredDataMiddleware;
use App\Models\Tenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DirectorRequiredDataMiddlewareTest extends TestCase
{
    private function runMiddleware(?\App\Models\User $user): \Symfony\Component\HttpFoundation\Response
    {
        $request = Request::create('/test', 'GET');
        $request->setUserResolver(fn () => $user);

        return (new DirectorRequiredDataMiddleware())->handle($request, fn () => new Response('ok', 200));
    }

    #[Test]
    public function it_throws_authorization_exception_when_director_has_no_tenant()
    {
        $user = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $user->update(['tenant_id' => null]);

        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('Director must has Tenant.');

        $this->runMiddleware($user->fresh());
    }

    #[Test]
    public function it_passes_when_director_has_tenant()
    {
        $user = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $user->update(['tenant_id' => Tenant::factory()->create()->id]);

        $response = $this->runMiddleware($user->fresh());

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('ok', $response->getContent());
    }

    #[Test]
    public function it_passes_when_non_director_has_no_tenant()
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $user->update(['tenant_id' => null]);

        $response = $this->runMiddleware($user->fresh());

        $this->assertEquals(200, $response->getStatusCode());
    }

    #[Test]
    public function it_does_not_require_tenant_for_manager_role()
    {
        $user = $this->authenticatedUser(RoleNames::MANAGER->value);
        $user->update(['tenant_id' => null]);

        $response = $this->runMiddleware($user->fresh());

        $this->assertEquals(200, $response->getStatusCode());
    }
}
