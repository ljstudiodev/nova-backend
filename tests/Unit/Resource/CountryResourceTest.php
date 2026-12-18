<?php

namespace Tests\Unit\Resource;

use App\Http\Resources\CountryResource;
use App\Models\Country;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountryResourceTest extends TestCase
{
    #[Test]
    public function it_formats_country_fields()
    {
        $country = Country::factory()->create(['name' => 'Brazil']);

        $array = (new CountryResource($country))->toArray(new Request());

        $this->assertSame($country->id, $array['id']);
        $this->assertSame('Brazil', $array['name']);
        $this->assertSame($country->created_at->format('d/m/Y H:i:s'), $array['created_at']);
        $this->assertSame($country->updated_at->format('d/m/Y H:i:s'), $array['updated_at']);
        $this->assertSame(['id', 'name', 'created_at', 'updated_at'], array_keys($array));
    }
}
