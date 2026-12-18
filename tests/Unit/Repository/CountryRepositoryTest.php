<?php

namespace Repository;

use App\DTO\Repository\CountryRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Country;
use App\Repositories\Implementation\CountryRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountryRepositoryTest extends TestCase
{
    private CountryRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(CountryRepository::class);
    }

    #[Test]
    public function it_gets_countries_by_name()
    {
        Country::factory()->create(['name' => 'Alpha Country']);
        Country::factory()->create(['name' => 'Beta Country']);
        Country::factory()->create(['name' => 'Gamma Country']);

        $dto = CountryRepositoryDTO::fromArray([
            'name' => 'Alpha Country',
        ]);

        $countries = $this->repository->getCountries($dto)->toArray();

        $this->assertCount(1, $countries['data']);
        $this->assertEquals('Alpha Country', $countries['data'][0]['name']);
    }

    #[Test]
    public function it_gets_country_by_id()
    {
        $country = Country::factory()->create(['name' => 'Specific Country']);

        $foundCountry = $this->repository->getCountryById($country->id);

        $this->assertNotNull($foundCountry);
        $this->assertEquals('Specific Country', $foundCountry->name);
        $this->assertEquals($country->id, $foundCountry->id);
    }

    #[Test]
    public function it_throws_when_country_by_id_does_not_exist()
    {
        $this->expectException(ModelNotFoundException::class);

        $this->repository->getCountryById(999999);
    }

    #[Test]
    public function it_filters_name_with_like()
    {
        Country::factory()->create(['name' => 'Brazil']);
        Country::factory()->create(['name' => 'Argentina']);

        $result = $this->repository->getCountries(CountryRepositoryDTO::fromArray(['name' => 'razi', 'perPage' => 'all']));

        $this->assertCount(1, $result);
        $this->assertEquals('Brazil', $result->first()->name);
    }

    #[Test]
    public function it_paginates_with_default_of_10()
    {
        Country::factory()->count(15)->create();

        $result = $this->repository->getCountries(CountryRepositoryDTO::fromArray([]));

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(10, $result->items());
        $this->assertEquals(15, $result->total());
    }

    #[Test]
    public function it_paginates_with_custom_per_page()
    {
        Country::factory()->count(15)->create();

        $result = $this->repository->getCountries(CountryRepositoryDTO::fromArray(['perPage' => 4]));

        $this->assertCount(4, $result->items());
    }

    #[Test]
    public function it_returns_all_without_pagination_when_per_page_is_all()
    {
        Country::factory()->count(15)->create();

        $result = $this->repository->getCountries(CountryRepositoryDTO::fromArray(['perPage' => 'all']));

        $this->assertNotInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(15, $result);
    }

    #[Test]
    public function it_orders_by_name_in_both_directions()
    {
        Country::factory()->create(['name' => 'Chile']);
        Country::factory()->create(['name' => 'Argentina']);
        Country::factory()->create(['name' => 'Brazil']);

        $asc = $this->repository->getCountries(CountryRepositoryDTO::fromArray([
            'perPage' => 'all', 'orderColumn' => 'name', 'orderDirection' => OrderDirection::ASC,
        ]));
        $desc = $this->repository->getCountries(CountryRepositoryDTO::fromArray([
            'perPage' => 'all', 'orderColumn' => 'name', 'orderDirection' => OrderDirection::DESC,
        ]));

        $this->assertEquals(['Argentina', 'Brazil', 'Chile'], $asc->pluck('name')->all());
        $this->assertEquals(['Chile', 'Brazil', 'Argentina'], $desc->pluck('name')->all());
    }

    #[Test]
    public function it_filters_by_created_at_range()
    {
        Country::factory()->create(['name' => 'Old', 'created_at' => '2024-01-10 12:00:00']);
        Country::factory()->create(['name' => 'InRange', 'created_at' => '2025-01-15 12:00:00']);
        Country::factory()->create(['name' => 'Future', 'created_at' => '2026-01-10 12:00:00']);

        $result = $this->repository->getCountries(CountryRepositoryDTO::fromArray([
            'perPage' => 'all',
            'created_at' => ['2025-01-01 00:00:00', '2025-01-31 23:59:59'],
        ]));

        $this->assertEquals(['InRange'], $result->pluck('name')->all());
    }

    #[Test]
    public function it_filters_by_updated_at_range()
    {
        Country::factory()->create(['name' => 'Old', 'updated_at' => '2024-01-10 12:00:00']);
        Country::factory()->create(['name' => 'InRange', 'updated_at' => '2025-01-15 12:00:00']);

        $result = $this->repository->getCountries(CountryRepositoryDTO::fromArray([
            'perPage' => 'all',
            'updated_at' => ['2025-01-01 00:00:00', '2025-01-31 23:59:59'],
        ]));

        $this->assertEquals(['InRange'], $result->pluck('name')->all());
    }
}
