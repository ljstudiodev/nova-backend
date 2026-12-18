<?php

namespace Seeder;

use App\Models\Country;
use Database\Seeders\CountriesSeeder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountriesSeederTest extends TestCase
{
    #[Test]
    public function it_seeds_the_193_united_nations_member_states()
    {
        $this->seed(CountriesSeeder::class);

        $this->assertSame(193, Country::count());
    }

    #[Test]
    public function it_does_not_seed_duplicated_names()
    {
        $this->seed(CountriesSeeder::class);

        $this->assertSame(Country::count(), Country::distinct('name')->count('name'));
    }

    #[Test]
    public function it_is_idempotent()
    {
        $this->seed(CountriesSeeder::class);
        $this->seed(CountriesSeeder::class);

        $this->assertSame(193, Country::count());
    }

    #[Test]
    public function it_keeps_brazil_as_the_first_country()
    {
        $this->seed(CountriesSeeder::class);

        $this->assertSame('Brasil', Country::orderBy('id')->first()->name);
    }

    #[Test]
    public function it_preserves_countries_that_already_exist()
    {
        $existing = Country::create(['name' => 'Portugal']);

        $this->seed(CountriesSeeder::class);

        $this->assertSame(193, Country::count());
        $this->assertSame(1, Country::where('name', 'Portugal')->count());
        $this->assertSame($existing->id, Country::where('name', 'Portugal')->first()->id);
    }
}
