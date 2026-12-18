<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Achievement\AchievementServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Models\Achievement;
use App\Models\User;
use App\Validators\Achievement\AchievementValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementValidatorTest extends TestCase
{
    private AchievementValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new AchievementValidator();
    }

    // ---- GET -----------------------------------------------------------

    #[Test]
    public function it_accepts_empty_filters_on_get()
    {
        $dto = AchievementServiceDTO::fromArray([]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_created_by_as_integer_on_get()
    {
        $dto = AchievementServiceDTO::fromArray(['created_by' => 1]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_created_by_as_array_of_integers_on_get()
    {
        $dto = AchievementServiceDTO::fromArray(['created_by' => [1, 2]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_created_by_as_array_with_invalid_member_on_get()
    {
        $dto = AchievementServiceDTO::fromArray(['created_by' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_a_valid_level_on_get()
    {
        $dto = AchievementServiceDTO::fromArray(['level' => 'gold']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_an_invalid_level_on_get()
    {
        $dto = AchievementServiceDTO::fromArray(['level' => 'not-a-level']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_a_valid_icon_key_on_get()
    {
        // Regressão: icon_key já validou contra o enum errado (AchievementLevels).
        $dto = AchievementServiceDTO::fromArray(['icon_key' => 'trophy']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_an_invalid_icon_key_on_get()
    {
        $dto = AchievementServiceDTO::fromArray(['icon_key' => 'not-an-icon']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_a_valid_background_color_on_get()
    {
        // Regressão: background_color já validou contra o enum errado (AchievementLevels).
        $dto = AchievementServiceDTO::fromArray(['background_color' => '#b91c1c']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_an_invalid_background_color_on_get()
    {
        $dto = AchievementServiceDTO::fromArray(['background_color' => '#123456']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_array_shaped_level_icon_key_and_background_color_on_get()
    {
        $dto = AchievementServiceDTO::fromArray([
            'level' => ['gold', 'bronze'],
            'icon_key' => ['trophy', 'medal'],
            'background_color' => ['#b91c1c', '#15803d'],
        ]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = AchievementServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = AchievementServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = AchievementServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_an_invalid_order_column()
    {
        $dto = AchievementServiceDTO::fromArray(['orderColumn' => 'created_by']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    // ---- CREATE ----------------------------------------------------------

    #[Test]
    public function it_accepts_a_valid_payload_on_create()
    {
        $user = User::factory()->create();

        $dto = AchievementServiceDTO::fromArray([
            'name' => 'First Achievement',
            'created_by' => $user->id,
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
            'is_active' => true,
        ]);

        $this->validator->validate(CrudRules::CREATE, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_create_without_is_active()
    {
        $user = User::factory()->create();

        $dto = AchievementServiceDTO::fromArray([
            'name' => 'First Achievement',
            'created_by' => $user->id,
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_create_without_required_fields()
    {
        $dto = AchievementServiceDTO::fromArray([]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_create_with_duplicate_name()
    {
        $user = User::factory()->create();
        Achievement::factory()->create(['name' => 'Already Taken']);

        $dto = AchievementServiceDTO::fromArray([
            'name' => 'Already Taken',
            'created_by' => $user->id,
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_create_with_nonexistent_created_by()
    {
        $dto = AchievementServiceDTO::fromArray([
            'name' => 'First Achievement',
            'created_by' => 999999,
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_create_with_invalid_background_color()
    {
        // Regressão: background_color no CREATE usava a classe do enum crua,
        // sem `new Enum(...)`, o que quebrava a validação em vez de rejeitar
        // valores inválidos com uma mensagem normal.
        $user = User::factory()->create();

        $dto = AchievementServiceDTO::fromArray([
            'name' => 'First Achievement',
            'created_by' => $user->id,
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#123456',
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_create_with_invalid_level()
    {
        $user = User::factory()->create();

        $dto = AchievementServiceDTO::fromArray([
            'name' => 'First Achievement',
            'created_by' => $user->id,
            'level' => 'not-a-level',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_create_with_invalid_icon_key()
    {
        $user = User::factory()->create();

        $dto = AchievementServiceDTO::fromArray([
            'name' => 'First Achievement',
            'created_by' => $user->id,
            'level' => 'gold',
            'icon_key' => 'not-an-icon',
            'background_color' => '#b91c1c',
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    // ---- UPDATE ------------------------------------------------------------

    #[Test]
    public function it_accepts_a_partial_valid_payload_on_update()
    {
        $achievement = Achievement::factory()->create();

        $dto = AchievementServiceDTO::fromArray(['description' => 'Updated description']);

        $this->validator->validate(CrudRules::UPDATE, $dto, $achievement->id);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_allows_keeping_the_same_name_on_update()
    {
        $achievement = Achievement::factory()->create(['name' => 'Keep Me']);

        $dto = AchievementServiceDTO::fromArray(['name' => 'Keep Me']);

        $this->validator->validate(CrudRules::UPDATE, $dto, $achievement->id);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_renaming_to_a_name_already_used_by_another_achievement()
    {
        Achievement::factory()->create(['name' => 'Taken Name']);
        $achievement = Achievement::factory()->create(['name' => 'My Name']);

        $dto = AchievementServiceDTO::fromArray(['name' => 'Taken Name']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::UPDATE, $dto, $achievement->id);
    }

    #[Test]
    public function it_rejects_update_with_invalid_background_color()
    {
        // Regressão: mesmo bug do CREATE, só que no UPDATE.
        $achievement = Achievement::factory()->create();

        $dto = AchievementServiceDTO::fromArray(['background_color' => '#123456']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::UPDATE, $dto, $achievement->id);
    }

    // ---- UPDATE_SEEN_AT ----------------------------------------------------

    #[Test]
    public function it_accepts_seen_at_for_a_user_that_has_the_achievement()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();
        $achievement->users()->attach($user->id);

        $dto = AchievementServiceDTO::fromArray(['user_id' => $user->id, 'seen_at' => '2026-10-09 10:00:00']);

        $this->validator->validate(CustomRules::UPDATE_SEEN_AT, $dto, $achievement->id);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_seen_at_for_a_user_without_the_achievement()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();

        $dto = AchievementServiceDTO::fromArray(['user_id' => $user->id, 'seen_at' => '2026-10-09 10:00:00']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CustomRules::UPDATE_SEEN_AT, $dto, $achievement->id);
    }

    #[Test]
    public function it_rejects_seen_at_for_a_nonexistent_user()
    {
        $achievement = Achievement::factory()->create();

        $dto = AchievementServiceDTO::fromArray(['user_id' => 999999, 'seen_at' => '2026-10-09 10:00:00']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CustomRules::UPDATE_SEEN_AT, $dto, $achievement->id);
    }

    #[Test]
    public function it_rejects_seen_at_without_user_id()
    {
        $achievement = Achievement::factory()->create();

        $dto = AchievementServiceDTO::fromArray(['seen_at' => '2026-10-09 10:00:00']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CustomRules::UPDATE_SEEN_AT, $dto, $achievement->id);
    }

    #[Test]
    public function it_rejects_a_missing_seen_at()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();
        $achievement->users()->attach($user->id);

        $dto = AchievementServiceDTO::fromArray(['user_id' => $user->id]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CustomRules::UPDATE_SEEN_AT, $dto, $achievement->id);
    }

    #[Test]
    public function it_rejects_an_invalid_seen_at_date()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();
        $achievement->users()->attach($user->id);

        $dto = AchievementServiceDTO::fromArray(['user_id' => $user->id, 'seen_at' => 'not-a-date']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CustomRules::UPDATE_SEEN_AT, $dto, $achievement->id);
    }
}
