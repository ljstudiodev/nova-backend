<?php

namespace Tests\Unit\Service;

use App\DTO\Repository\ApiExceptionRepositoryDTO;
use App\DTO\Service\ApiExceptionServiceDTO;
use App\Enums\OrderDirection;
use App\Models\ApiException;
use App\Repositories\Contracts\ApiExceptionRepositoryInterface;
use App\Services\Implementation\ApiExceptionService;
use App\Validators\ApiExceptionValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiExceptionServiceTest extends TestCase
{
    private function service(?ApiExceptionRepositoryInterface $repository = null): ApiExceptionService
    {
        return new ApiExceptionService(
            $repository ?? app()->make(ApiExceptionRepositoryInterface::class),
            new ApiExceptionValidator()
        );
    }

    #[Test]
    public function it_lists_through_the_repository_with_the_dto_converted()
    {
        $paginator = new LengthAwarePaginator([], 0, 10);
        $repository = Mockery::mock(ApiExceptionRepositoryInterface::class);
        $repository->shouldReceive('list')
            ->once()
            ->withArgs(function (ApiExceptionRepositoryDTO $dto) {
                return $dto->perPage === 5
                    && $dto->orderColumn === 'type'
                    && $dto->orderDirection === OrderDirection::DESC;
            })
            ->andReturn($paginator);

        $result = $this->service($repository)->list(ApiExceptionServiceDTO::fromArray([
            'perPage' => 5,
            'orderColumn' => 'type',
            'orderDirection' => 'DESC',
        ]));

        $this->assertSame($paginator, $result);
    }

    #[Test]
    public function it_lists_real_records()
    {
        ApiException::create(['type' => 'A', 'message' => 'one']);
        ApiException::create(['type' => 'B', 'message' => 'two']);

        $result = $this->service()->list(ApiExceptionServiceDTO::fromArray(['perPage' => 'all']));

        $this->assertCount(2, $result);
    }

    #[Test]
    public function it_validates_before_hitting_the_repository()
    {
        $repository = Mockery::mock(ApiExceptionRepositoryInterface::class);
        $repository->shouldNotReceive('list');

        try {
            $this->service($repository)->list(ApiExceptionServiceDTO::fromArray(['orderColumn' => 'password']));
            $this->fail('Esperado ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('orderColumn', $e->errors());
        }
    }

    #[Test]
    public function it_rejects_an_invalid_per_page()
    {
        $this->expectException(ValidationException::class);

        $this->service()->list(ApiExceptionServiceDTO::fromArray(['perPage' => 0]));
    }
}
