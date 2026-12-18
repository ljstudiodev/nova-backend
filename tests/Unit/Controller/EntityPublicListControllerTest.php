<?php

namespace Controller;

use App\Models\Entity;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EntityPublicListControllerTest extends TestCase
{
    private const URL = '/api/public/entities/list';
    private const GUEST_HEADERS = ['Accept' => 'application/json'];
    private const PUBLIC_FIELDS = ['id', 'name', 'logo_path', 'dominant_color', 'secondary_color'];

    #[Test]
    public function a_guest_without_token_receives_the_entity_list()
    {
        Entity::factory()->count(3)->create();

        $response = $this->getJson(self::URL, self::GUEST_HEADERS);

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['*' => self::PUBLIC_FIELDS], 'links', 'meta']);
        $this->assertCount(3, $response->json('data'));
    }

    #[Test]
    public function it_exposes_the_public_fields()
    {
        $entity = Entity::factory()->create();

        $item = $this->getJson(self::URL, self::GUEST_HEADERS)->json('data.0');

        $this->assertSame([
            'id' => $entity->id,
            'name' => $entity->name,
            'logo_path' => 'https://testaccount.blob.core.windows.net/test-container-public/' . ltrim(\Illuminate\Support\Str::after($entity->logo, '/test-container-public/blobs/'), '/'),
            'dominant_color' => $entity->dominant_color,
            'secondary_color' => $entity->secondary_color,
        ], \Illuminate\Support\Arr::only($item, self::PUBLIC_FIELDS));
    }

    #[Test]
    public function it_also_works_for_an_authenticated_user()
    {
        Entity::factory()->count(2)->create();

        $response = $this->actingAs($this->authenticatedUser(\App\Enums\RoleNames::STUDENT->value))
            ->getJson(self::URL, self::GUEST_HEADERS + ['Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    #[Test]
    public function it_paginates_and_supports_per_page_all()
    {
        Entity::factory()->count(5)->create();

        $paged = $this->getJson(self::URL . '?perPage=2', self::GUEST_HEADERS);
        $all = $this->getJson(self::URL . '?perPage=all', self::GUEST_HEADERS);

        $this->assertCount(2, $paged->json('data'));
        $this->assertSame(5, $paged->json('meta.total'));
        $this->assertCount(5, $all->json('data'));
    }

    #[Test]
    public function it_filters_by_name_and_orders()
    {
        Entity::factory()->create(['name' => 'Zeta Corp']);
        Entity::factory()->create(['name' => 'Alpha Corp']);
        Entity::factory()->create(['name' => 'Other']);

        $filtered = $this->getJson(self::URL . '?name=Corp&orderColumn=name&orderDirection=ASC', self::GUEST_HEADERS);

        $this->assertSame(['Alpha Corp', 'Zeta Corp'], array_column($filtered->json('data'), 'name'));
    }

    #[Test]
    public function it_rejects_invalid_params()
    {
        $this->getJson(self::URL . '?perPage=abc', self::GUEST_HEADERS)->assertStatus(422);
        $this->getJson(self::URL . '?orderColumn=password', self::GUEST_HEADERS)->assertStatus(422);
        $this->getJson(self::URL . '?orderDirection=SIDEWAYS', self::GUEST_HEADERS)->assertStatus(422);
    }

    #[Test]
    public function it_rejects_a_malformed_authorization_header()
    {
        $this->getJson(self::URL, self::GUEST_HEADERS + ['Authorization' => 'NotBearer'])->assertStatus(400);
    }

    #[Test]
    public function the_authenticated_list_still_requires_login_and_keeps_its_payload()
    {
        $entity = Entity::factory()->create();

        $this->getJson('/api/entities/list', self::GUEST_HEADERS)->assertStatus(401);

        $user = $this->authenticatedUser(\App\Enums\RoleNames::ADMIN->value);
        $response = $this->actingAs($user)->getJson('/api/entities/list', self::GUEST_HEADERS + ['Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(200);
        $this->assertArrayHasKey('created_at', $response->json('data.0'));
        $this->assertArrayHasKey('logo_path', $response->json('data.0'));
        $this->assertSame($entity->id, $response->json('data.0.id'));
    }

    #[Test]
    public function the_authenticated_show_is_still_restricted_to_admin_and_developer()
    {
        $entity = Entity::factory()->create();

        $this->getJson("/api/entities/{$entity->id}", self::GUEST_HEADERS)->assertStatus(401);
    }
}
