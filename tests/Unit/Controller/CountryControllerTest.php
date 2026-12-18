<?php

namespace Tests\Unit\Controller;

use App\DTO\Service\CountryServiceDTO;
use App\Models\Country;
use App\Services\Contracts\CountryServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountryControllerTest extends TestCase
{
    private function fetch(string $uri = '/api/countries')
    {
        return $this->getJson($uri, ['Accept' => 'application/json']);
    }

    #[Test]
    public function it_returns_paginated_countries_without_authentication()
    {
        $countries = Country::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($countries, 15, 10, 1);

        $service = Mockery::mock(CountryServiceInterface::class);
        $service->shouldReceive('getCountries')->once()->andReturn($paginated);
        $this->app->instance(CountryServiceInterface::class, $service);

        $response = $this->fetch();

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['*' => ['id', 'name', 'created_at', 'updated_at']],
            'links',
            'meta',
        ]);
        $this->assertCount(10, $response->json('data'));
        $this->assertEquals(15, $response->json('meta.total'));
    }

    #[Test]
    public function it_returns_all_countries_without_pagination_meta()
    {
        $countries = Country::factory()->count(4)->create();

        $service = Mockery::mock(CountryServiceInterface::class);
        $service->shouldReceive('getCountries')->once()->andReturn(new Collection($countries));
        $this->app->instance(CountryServiceInterface::class, $service);

        $response = $this->fetch('/api/countries?perPage=all');

        $response->assertStatus(200);
        $this->assertCount(4, $response->json('data'));
        $this->assertArrayNotHasKey('meta', $response->json());
    }

    #[Test]
    public function it_passes_query_params_to_service_dto()
    {
        $service = Mockery::mock(CountryServiceInterface::class);
        $service->shouldReceive('getCountries')
            ->once()
            ->withArgs(function (CountryServiceDTO $dto) {
                return $dto->name === 'Bra'
                    && $dto->orderColumn === 'name'
                    && $dto->orderDirection?->value === 'DESC'
                    && $dto->created_at === ['2025-01-01 00:00:00', '2025-01-31 23:59:59'];
            })
            ->andReturn(new Collection());
        $this->app->instance(CountryServiceInterface::class, $service);

        $response = $this->fetch('/api/countries?name=Bra&orderColumn=name&orderDirection=DESC&created_at[]=2025-01-01&created_at[]=2025-01-31');

        $response->assertStatus(200);
    }

    #[Test]
    public function it_returns_422_for_invalid_query_params()
    {
        $service = Mockery::mock(CountryServiceInterface::class);
        $service->shouldNotReceive('getCountries');
        $this->app->instance(CountryServiceInterface::class, $service);

        $this->fetch('/api/countries?orderColumn=id')->assertStatus(422);
        $this->fetch('/api/countries?perPage=0')->assertStatus(422);
        $this->fetch('/api/countries?orderDirection=UP')->assertStatus(422);
    }

    #[Test]
    public function it_works_end_to_end_with_real_service_and_repository()
    {
        Country::factory()->create(['name' => 'Brazil']);
        Country::factory()->create(['name' => 'Argentina']);
        Country::factory()->create(['name' => 'Chile']);

        $response = $this->fetch('/api/countries?orderColumn=name&orderDirection=ASC&perPage=all');

        $response->assertStatus(200);
        $this->assertEquals(['Argentina', 'Brazil', 'Chile'], array_column($response->json('data'), 'name'));
    }
}
