<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Newsletter;
use App\Models\Tenant;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserProfileControllerTest extends TestCase
{
    private array $headers = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private function profile(User $viewer, int $id)
    {
        return $this->actingAs($viewer)->getJson("/api/users/profile/{$id}", $this->headers);
    }

    #[Test]
    public function it_returns_only_public_fields_with_instructor_courses_and_newsletters()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();
        $course = Course::factory()->create(['instructor_id' => $target->id, 'is_active' => true]);
        Newsletter::factory()->create(['user_id' => $target->id, 'is_active' => true]);

        $response = $this->profile($viewer, $target->id);

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'professional_register',
                'phone',
                'email',
                'courses' => [['id', 'name', 'price', 'training', 'entity']],
                'newsletters' => [['id', 'title', 'content', 'media_path', 'created_at', 'updated_at']],
                'courses_total',
                'newsletters_total',
            ],
        ]);
        $response->assertJsonPath('data.id', $target->id);
        $response->assertJsonPath('data.courses.0.id', $course->id);
        $this->assertEqualsCanonicalizing(
            ['id', 'name', 'professional_register', 'phone', 'email', 'courses', 'newsletters', 'courses_total', 'newsletters_total'],
            array_keys($response->json('data'))
        );
    }

    #[Test]
    public function it_does_not_expose_sensitive_user_data()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create(['is_contact_public' => true]);

        $data = $this->profile($viewer, $target->id)->assertOk()->json('data');

        foreach (['user_doc', 'voucher', 'password', 'roles', 'groups', 'customer', 'customer_id', 'tenant', 'tenant_id', 'created_at', 'updated_at', 'deleted_at'] as $field) {
            $this->assertArrayNotHasKey($field, $data);
        }
    }

    #[Test]
    public function it_returns_contact_only_when_user_made_it_public()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $public = User::factory()->create(['is_contact_public' => true]);
        $private = User::factory()->create(['is_contact_public' => false]);

        $publicData = $this->profile($viewer, $public->id)->assertOk()->json('data');
        $privateData = $this->profile($viewer, $private->id)->assertOk()->json('data');

        $this->assertSame($public->email, $publicData['email']);
        $this->assertSame($public->phone, $publicData['phone']);
        $this->assertNull($privateData['email']);
        $this->assertNull($privateData['phone']);
    }

    #[Test]
    public function it_limits_to_the_20_most_recent_and_returns_totals()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();

        $courses = collect(range(1, 25))->map(fn ($i) => Course::factory()->create([
            'instructor_id' => $target->id,
            'is_active' => true,
            'created_at' => now()->subMinutes(100 - $i),
        ]));
        $newsletters = collect(range(1, 25))->map(fn ($i) => Newsletter::factory()->create([
            'user_id' => $target->id,
            'is_active' => true,
            'created_at' => now()->subMinutes(100 - $i),
        ]));
        Course::factory()->create(['instructor_id' => $target->id, 'is_active' => false]);
        Newsletter::factory()->create(['user_id' => $target->id, 'is_active' => false]);

        $response = $this->profile($viewer, $target->id)->assertOk();

        $response->assertJsonCount(20, 'data.courses');
        $response->assertJsonCount(20, 'data.newsletters');
        $response->assertJsonPath('data.courses_total', 25);
        $response->assertJsonPath('data.newsletters_total', 25);
        $this->assertSame(
            $courses->reverse()->take(20)->pluck('id')->all(),
            array_column($response->json('data.courses'), 'id')
        );
        $this->assertSame(
            $newsletters->reverse()->take(20)->pluck('id')->all(),
            array_column($response->json('data.newsletters'), 'id')
        );
    }

    #[Test]
    public function it_does_not_list_courses_where_user_is_only_enrolled()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();
        $enrolled = Course::factory()->create();
        $target->courses()->sync([$enrolled->id => ['completed_at' => null]]);

        $response = $this->profile($viewer, $target->id);

        $response->assertOk();
        $this->assertSame([], $response->json('data.courses'));
    }

    #[Test]
    public function it_does_not_list_inactive_courses_nor_inactive_newsletters()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();
        $activeCourse = Course::factory()->create(['instructor_id' => $target->id, 'is_active' => true]);
        Course::factory()->create(['instructor_id' => $target->id, 'is_active' => false]);
        $activeNewsletter = Newsletter::factory()->create(['user_id' => $target->id, 'is_active' => true]);
        Newsletter::factory()->create(['user_id' => $target->id, 'is_active' => false]);

        $response = $this->profile($viewer, $target->id);

        $response->assertOk();
        $this->assertSame([$activeCourse->id], array_column($response->json('data.courses'), 'id'));
        $this->assertSame([$activeNewsletter->id], array_column($response->json('data.newsletters'), 'id'));
    }

    #[Test]
    public function it_returns_empty_lists_when_user_has_no_courses_or_newsletters()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();

        $response = $this->profile($viewer, $target->id);

        $response->assertOk();
        $this->assertSame([], $response->json('data.courses'));
        $this->assertSame([], $response->json('data.newsletters'));
    }

    #[Test]
    public function it_builds_public_blob_url_for_newsletter_media()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();
        $container = config('filesystems.disks.azure_public.container');
        $account = config('filesystems.disks.azure_public.name');
        Newsletter::factory()->create([
            'user_id' => $target->id,
            'is_active' => true,
            'media_path' => "/blobServices/default/containers/{$container}/blobs/newsletters/1/media.png",
        ]);

        $response = $this->profile($viewer, $target->id);

        $response->assertJsonPath(
            'data.newsletters.0.media_path',
            "https://{$account}.blob.core.windows.net/{$container}/newsletters/1/media.png"
        );
    }

    #[Test]
    public function it_returns_null_media_path_when_newsletter_has_no_media()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();
        Newsletter::factory()->create(['user_id' => $target->id, 'is_active' => true, 'media_path' => null]);

        $this->profile($viewer, $target->id)->assertJsonPath('data.newsletters.0.media_path', null);
    }

    #[Test]
    public function it_returns_null_media_path_when_stored_path_is_outside_public_container()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();
        Newsletter::factory()->create([
            'user_id' => $target->id,
            'is_active' => true,
            'media_path' => '/blobServices/default/containers/private-container/blobs/newsletters/1/media.png',
        ]);

        $this->profile($viewer, $target->id)->assertJsonPath('data.newsletters.0.media_path', null);
    }

    #[Test]
    public function it_returns_404_when_user_does_not_exist()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->profile($viewer, 999999)->assertNotFound();
    }

    #[Test]
    public function it_returns_401_when_unauthenticated()
    {
        $target = User::factory()->create();

        $this->getJson("/api/users/profile/{$target->id}", ['Accept' => 'application/json'])
            ->assertUnauthorized();
    }

    #[Test]
    public function student_can_see_public_data_of_user_in_same_scope()
    {
        $customer = Customer::factory()->create();
        $viewer = $this->authenticatedUser(RoleNames::STUDENT->value);
        $viewer->update(['tenant_id' => $customer->tenant_id, 'customer_id' => $customer->id]);
        $target = User::factory()->create(['tenant_id' => $customer->tenant_id, 'customer_id' => $customer->id]);

        $this->profile($viewer->fresh(), $target->id)->assertOk();
    }

    #[Test]
    public function student_gets_403_for_user_in_other_customer()
    {
        $viewer = $this->authenticatedUser(RoleNames::STUDENT->value);
        $viewer->update(['customer_id' => Customer::factory()->create()->id]);
        $target = User::factory()->create(['customer_id' => Customer::factory()->create()->id]);

        $this->profile($viewer->fresh(), $target->id)->assertForbidden();
    }

    #[Test]
    public function director_gets_403_for_user_in_other_tenant()
    {
        $viewer = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $target = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        $this->profile($viewer, $target->id)->assertForbidden();
    }

    #[Test]
    public function manager_gets_403_for_user_in_other_customer()
    {
        $viewer = $this->authenticatedUser(RoleNames::MANAGER->value);
        $target = User::factory()->create(['customer_id' => Customer::factory()->create()->id]);

        $this->profile($viewer, $target->id)->assertForbidden();
    }
}
