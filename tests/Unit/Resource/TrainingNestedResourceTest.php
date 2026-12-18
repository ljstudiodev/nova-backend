<?php

namespace Resource;

use App\Http\Resources\Nested\TrainingNestedResource;
use App\Models\Entity;
use App\Models\Training;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrainingNestedResourceTest extends TestCase
{
    private function resolve(Training $training): array
    {
        return (new TrainingNestedResource($training))->resolve(Request::create('/'));
    }

    #[Test]
    public function it_returns_the_entity_when_relation_is_loaded()
    {
        $entity = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id])->load('entity');

        $data = $this->resolve($training);

        $this->assertSame($entity->id, $data['entity_id']);
        $this->assertEquals([
            'id' => $entity->id,
            'name' => $entity->name,
            'logo_path' => 'https://testaccount.blob.core.windows.net/test-container-public/' . ltrim(\Illuminate\Support\Str::after($entity->logo, '/test-container-public/blobs/'), '/'),
            'dominant_color' => $entity->dominant_color,
            'secondary_color' => $entity->secondary_color,
        ], Arr::only($data['entity']->resolve(Request::create('/')), [
            'id', 'name', 'logo_path', 'dominant_color', 'secondary_color',
        ]));
    }

    #[Test]
    public function it_does_not_load_entity_when_relation_is_not_loaded()
    {
        $training = Training::factory()->create();
        $training = Training::findOrFail($training->id);

        DB::enableQueryLog();
        $data = $this->resolve($training);
        $queries = DB::getQueryLog();

        $this->assertArrayNotHasKey('entity', $data);
        $this->assertArrayHasKey('entity_id', $data);
        $this->assertCount(0, $queries);
    }

    #[Test]
    public function it_returns_null_entity_when_loaded_relation_is_empty()
    {
        $training = Training::factory()->create();
        $training->setRelation('entity', null);

        $data = $this->resolve($training);

        $this->assertArrayHasKey('entity', $data);
        $this->assertNull($data['entity']);
    }
}
