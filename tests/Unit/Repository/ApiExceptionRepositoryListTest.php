<?php

namespace Tests\Unit\Repository;

use App\DTO\Repository\ApiExceptionRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\ApiException;
use App\Repositories\Implementation\ApiExceptionRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiExceptionRepositoryListTest extends TestCase
{
    private ApiExceptionRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(ApiExceptionRepository::class);
    }

    private function exception(array $attributes = []): ApiException
    {
        return ApiException::create($attributes + [
            'type' => 'RuntimeException',
            'message' => 'boom',
            'method' => 'GET',
            'url' => 'http://localhost/api/x',
        ]);
    }

    private function dto(array $filters = []): ApiExceptionRepositoryDTO
    {
        return ApiExceptionRepositoryDTO::fromArray($filters);
    }

    #[Test]
    public function it_paginates_with_ten_items_by_default()
    {
        for ($i = 0; $i < 12; $i++) {
            $this->exception(['message' => "m$i"]);
        }

        $result = $this->repository->list($this->dto());

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(10, $result->items());
        $this->assertSame(12, $result->total());
    }

    #[Test]
    public function it_paginates_with_the_given_per_page()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->exception();
        }

        $result = $this->repository->list($this->dto(['perPage' => 2]));

        $this->assertCount(2, $result->items());
        $this->assertSame(3, $result->lastPage());
    }

    #[Test]
    public function it_returns_everything_when_per_page_is_all()
    {
        for ($i = 0; $i < 12; $i++) {
            $this->exception();
        }

        $result = $this->repository->list($this->dto(['perPage' => 'all']));

        $this->assertNotInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_orders_by_id_ascending_by_default()
    {
        $first = $this->exception();
        $second = $this->exception();

        $result = $this->repository->list($this->dto(['perPage' => 'all']));

        $this->assertSame([$first->id, $second->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_orders_by_the_given_column_and_direction()
    {
        $a = $this->exception(['type' => 'AAA']);
        $c = $this->exception(['type' => 'CCC']);
        $b = $this->exception(['type' => 'BBB']);

        $desc = $this->repository->list($this->dto([
            'perPage' => 'all',
            'orderColumn' => 'type',
            'orderDirection' => OrderDirection::DESC,
        ]));
        $asc = $this->repository->list($this->dto([
            'perPage' => 'all',
            'orderColumn' => 'type',
            'orderDirection' => OrderDirection::ASC,
        ]));

        $this->assertSame([$c->id, $b->id, $a->id], $desc->pluck('id')->all());
        $this->assertSame([$a->id, $b->id, $c->id], $asc->pluck('id')->all());
    }

    #[Test]
    public function it_filters_by_created_at_range()
    {
        $inside = $this->exception();
        $inside->forceFill(['created_at' => '2026-03-15 10:00:00'])->saveQuietly();
        $outside = $this->exception();
        $outside->forceFill(['created_at' => '2025-01-01 10:00:00'])->saveQuietly();

        $result = $this->repository->list($this->dto([
            'perPage' => 'all',
            'created_at' => ['2026-03-01', '2026-03-31 23:59:59'],
        ]));

        $this->assertSame([$inside->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_filters_by_updated_at_range()
    {
        $inside = $this->exception();
        $inside->forceFill(['updated_at' => '2026-06-10 10:00:00'])->saveQuietly();
        $outside = $this->exception();
        $outside->forceFill(['updated_at' => '2024-06-10 10:00:00'])->saveQuietly();

        $result = $this->repository->list($this->dto([
            'perPage' => 'all',
            'updated_at' => ['2026-06-01', '2026-06-30 23:59:59'],
        ]));

        $this->assertSame([$inside->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_combines_the_date_filters()
    {
        $match = $this->exception();
        $match->forceFill(['created_at' => '2026-03-15 10:00:00', 'updated_at' => '2026-03-16 10:00:00'])->saveQuietly();
        $onlyCreated = $this->exception();
        $onlyCreated->forceFill(['created_at' => '2026-03-15 10:00:00', 'updated_at' => '2020-01-01 10:00:00'])->saveQuietly();

        $result = $this->repository->list($this->dto([
            'perPage' => 'all',
            'created_at' => ['2026-03-01', '2026-03-31 23:59:59'],
            'updated_at' => ['2026-03-01', '2026-03-31 23:59:59'],
        ]));

        $this->assertSame([$match->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_returns_an_empty_result_when_there_are_no_exceptions()
    {
        $this->assertCount(0, $this->repository->list($this->dto(['perPage' => 'all'])));
        $this->assertSame(0, $this->repository->list($this->dto())->total());
    }

    #[Test]
    public function it_resolves_the_interface_to_the_repository()
    {
        $this->assertInstanceOf(
            ApiExceptionRepository::class,
            app(\App\Repositories\Contracts\ApiExceptionRepositoryInterface::class)
        );
    }
}
