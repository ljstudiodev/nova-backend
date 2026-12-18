<?php

namespace Tests\Unit\Requests;

use App\Enums\RoleNames;
use App\Http\Requests\ApiException\ApiExceptionListRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiExceptionListRequestTest extends TestCase
{
    private function request(?string $role = null, array $query = []): ApiExceptionListRequest
    {
        $request = ApiExceptionListRequest::create('/api/api-exceptions', 'GET', $query);
        if ($role !== null) {
            $request->setUserResolver(fn () => $this->authenticatedUser($role));
        }

        return $request;
    }

    private function validate(array $payload): \Illuminate\Validation\Validator
    {
        return Validator::make($payload, $this->request()->rules());
    }

    // ------------------------------------------------------------------
    // authorize
    // ------------------------------------------------------------------

    #[Test]
    public function it_authorizes_the_developer()
    {
        $this->assertTrue($this->request(RoleNames::DEVELOPER->value)->authorize());
    }

    #[Test]
    #[DataProvider('otherRoles')]
    public function it_denies_every_other_role(string $role)
    {
        $this->assertFalse($this->request($role)->authorize());
    }

    public static function otherRoles(): array
    {
        return [
            'admin' => [RoleNames::ADMIN->value],
            'trainer' => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager' => [RoleNames::MANAGER->value],
            'student' => [RoleNames::STUDENT->value],
        ];
    }

    // ------------------------------------------------------------------
    // rules
    // ------------------------------------------------------------------

    #[Test]
    public function it_accepts_an_empty_query()
    {
        $this->assertTrue($this->validate([])->passes());
    }

    #[Test]
    public function it_accepts_a_full_query()
    {
        $validator = $this->validate([
            'perPage' => '25',
            'orderColumn' => 'message',
            'orderDirection' => 'DESC',
            'created_at' => ['2026-01-01', '2026-12-31'],
            'updated_at' => ['2026-01-01', '2026-12-31'],
        ]);

        $this->assertTrue($validator->passes(), json_encode($validator->errors()->toArray()));
    }

    #[Test]
    #[DataProvider('validPerPage')]
    public function it_accepts_a_positive_integer_or_all_as_per_page(string|int $perPage)
    {
        $this->assertTrue($this->validate(['perPage' => $perPage])->passes());
    }

    public static function validPerPage(): array
    {
        return ['one' => [1], 'text number' => ['30'], 'all' => ['all']];
    }

    #[Test]
    #[DataProvider('invalidPerPage')]
    public function it_rejects_an_invalid_per_page(string|int $perPage)
    {
        $validator = $this->validate(['perPage' => $perPage]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('perPage', $validator->errors()->toArray());
    }

    public static function invalidPerPage(): array
    {
        return ['zero' => [0], 'negative' => [-1], 'text' => ['everything'], 'decimal' => ['2.5']];
    }

    #[Test]
    #[DataProvider('orderColumns')]
    public function it_accepts_the_allowed_order_columns(string $column)
    {
        $this->assertTrue($this->validate(['orderColumn' => $column])->passes());
    }

    public static function orderColumns(): array
    {
        return array_map(
            fn ($c) => [$c],
            ['user_id', 'ip', 'type', 'message', 'error', 'trace', 'file', 'line', 'url', 'method', 'request']
        );
    }

    #[Test]
    public function it_rejects_an_unknown_order_column()
    {
        $this->assertArrayHasKey('orderColumn', $this->validate(['orderColumn' => 'password'])->errors()->toArray());
    }

    #[Test]
    public function it_rejects_an_invalid_order_direction()
    {
        $this->assertArrayHasKey('orderDirection', $this->validate(['orderDirection' => 'sideways'])->errors()->toArray());
    }

    #[Test]
    public function it_accepts_both_order_directions()
    {
        $this->assertTrue($this->validate(['orderDirection' => 'ASC'])->passes());
        $this->assertTrue($this->validate(['orderDirection' => 'DESC'])->passes());
    }

    #[Test]
    public function it_rejects_malformed_date_ranges()
    {
        $this->assertArrayHasKey('created_at', $this->validate(['created_at' => ['2026-01-01']])->errors()->toArray());
        $this->assertArrayHasKey('updated_at', $this->validate(['updated_at' => ['2026-01-01', '2026-02-01', '2026-03-01']])->errors()->toArray());
        $this->assertArrayHasKey('created_at.1', $this->validate(['created_at' => ['2026-01-01', 'nope']])->errors()->toArray());
    }
}
