<?php

namespace Tests\Unit\Service;

use App\DTO\Repository\CountryRepositoryDTO;
use App\DTO\Service\CountryServiceDTO;
use App\Enums\OrderDirection;
use App\Models\Country;
use App\Repositories\Contracts\CountryRepositoryInterface;
use App\Services\Implementation\CountryService;
use App\Validators\CountryValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountryServiceTest extends TestCase
{
    #[Test]
    public function it_returns_paginated_countries_from_repository()
    {
        $countries = Country::factory()->count(5)->create();
        $paginated = new LengthAwarePaginator($countries, 5, 10, 1);

        $repository = Mockery::mock(CountryRepositoryInterface::class);
        $repository->shouldReceive('getCountries')->once()->andReturn($paginated);

        $service = new CountryService($repository, new CountryValidator());
        $result = $service->getCountries(CountryServiceDTO::fromArray([]));

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(5, $result->items());
    }

    #[Test]
    public function it_returns_collection_when_per_page_is_all()
    {
        $countries = Country::factory()->count(3)->create();

        $repository = Mockery::mock(CountryRepositoryInterface::class);
        $repository->shouldReceive('getCountries')->once()->andReturn(new Collection($countries));

        $service = new CountryService($repository, new CountryValidator());
        $result = $service->getCountries(CountryServiceDTO::fromArray(['perPage' => 'all']));

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(3, $result);
    }

    #[Test]
    public function it_forwards_filters_to_repository_dto()
    {
        $repository = Mockery::mock(CountryRepositoryInterface::class);
        $repository->shouldReceive('getCountries')
            ->once()
            ->withArgs(function (CountryRepositoryDTO $dto) {
                return $dto->name === 'Bra'
                    && $dto->perPage === 5
                    && $dto->orderColumn === 'name'
                    && $dto->orderDirection === OrderDirection::DESC
                    && $dto->created_at === ['2025-01-01 00:00:00', '2025-01-31 23:59:59'];
            })
            ->andReturn(new Collection());

        $service = new CountryService($repository, new CountryValidator());
        $service->getCountries(CountryServiceDTO::fromArray([
            'name' => 'Bra',
            'perPage' => 5,
            'orderColumn' => 'name',
            'orderDirection' => 'DESC',
            'created_at' => ['2025-01-01', '2025-01-31'],
        ]));

        $this->assertTrue(true);
    }

    #[Test]
    public function it_throws_validation_exception_and_does_not_hit_repository_on_invalid_filters()
    {
        $repository = Mockery::mock(CountryRepositoryInterface::class);
        $repository->shouldNotReceive('getCountries');

        $service = new CountryService($repository, new CountryValidator());

        $this->expectException(ValidationException::class);
        $service->getCountries(CountryServiceDTO::fromArray(['orderColumn' => 'id']));
    }
}
