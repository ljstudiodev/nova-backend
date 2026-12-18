<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Country\CountryListRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountryListRequestTest extends TestCase
{
    private function validate(array $data)
    {
        return Validator::make($data, (new CountryListRequest())->rules());
    }

    #[Test]
    public function it_is_authorized_for_anyone()
    {
        $this->assertTrue((new CountryListRequest())->authorize());
    }

    #[Test]
    public function it_passes_with_no_params()
    {
        $this->assertTrue($this->validate([])->passes());
    }

    #[Test]
    public function it_passes_with_all_valid_params()
    {
        $validator = $this->validate([
            'name' => 'Brazil',
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2025-01-01', '2025-01-31'],
            'updated_at' => ['2025-01-01', '2025-01-31'],
        ]);

        $this->assertTrue($validator->passes());
    }

    #[Test]
    #[DataProvider('validPerPage')]
    public function it_accepts_valid_per_page(int|string $perPage)
    {
        $this->assertTrue($this->validate(['perPage' => $perPage])->passes());
    }

    public static function validPerPage(): array
    {
        return ['all' => ['all'], 'integer' => [10], 'numeric string' => ['10']];
    }

    #[Test]
    #[DataProvider('invalidPerPage')]
    public function it_rejects_invalid_per_page(int|string $perPage)
    {
        $validator = $this->validate(['perPage' => $perPage]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('perPage', $validator->errors()->toArray());
    }

    public static function invalidPerPage(): array
    {
        return ['zero' => [0], 'negative' => [-1], 'text' => ['abc']];
    }

    #[Test]
    public function it_rejects_invalid_order_column()
    {
        $validator = $this->validate(['orderColumn' => 'id']);

        $this->assertArrayHasKey('orderColumn', $validator->errors()->toArray());
    }

    #[Test]
    public function it_rejects_invalid_order_direction()
    {
        $validator = $this->validate(['orderDirection' => 'UP']);

        $this->assertArrayHasKey('orderDirection', $validator->errors()->toArray());
    }

    #[Test]
    public function it_rejects_invalid_dates_in_ranges()
    {
        $validator = $this->validate([
            'created_at' => ['not-a-date', '2025-01-31'],
            'updated_at' => ['2025-01-01', 'nope'],
        ]);

        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('created_at.0', $errors);
        $this->assertArrayHasKey('updated_at.1', $errors);
    }

    #[Test]
    public function it_rejects_date_range_that_is_not_an_array()
    {
        $validator = $this->validate(['created_at' => '2025-01-01']);

        $this->assertArrayHasKey('created_at', $validator->errors()->toArray());
    }
}
