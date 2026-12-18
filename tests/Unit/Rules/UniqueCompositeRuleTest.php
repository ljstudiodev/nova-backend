<?php

namespace Tests\Unit\Rules;

use App\Models\Subscription;
use App\Models\User;
use App\Rules\UniqueCompositeRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Translation\PotentiallyTranslatedString;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UniqueCompositeRuleTest extends TestCase
{
    private User $a;
    private User $b;
    private User $c;
    private Subscription $ab;   // (a, b) - registro editado nos testes de update
    private Subscription $ac;   // (a, c)

    protected function setUp(): void
    {
        parent::setUp();

        [$this->a, $this->b, $this->c] = User::factory()->count(3)->create()->all();

        $this->ab = Subscription::factory()->create(['subscriber_id' => $this->a->id, 'publisher_id' => $this->b->id]);
        $this->ac = Subscription::factory()->create(['subscriber_id' => $this->a->id, 'publisher_id' => $this->c->id]);
    }

    private function errors(array $data, string $attribute, ?int $ignoreId = null, ?string $table = null, ?array $columns = null): array
    {
        $errors = [];
        $rule = (new UniqueCompositeRule(
            $table ?? 'subscriptions',
            $columns ?? ['subscriber_id', 'publisher_id'],
            $ignoreId
        ))->setData($data);

        // O $fail real do Laravel devolve um PotentiallyTranslatedString (a rule chama ->translate()).
        $rule->validate($attribute, $data[$attribute] ?? null, function ($message) use (&$errors) {
            $errors[] = $message;
            return new PotentiallyTranslatedString($message, $this->app['translator']);
        });

        return $errors;
    }

    #[Test]
    public function update_uses_the_stored_value_of_the_missing_sibling_column()
    {
        // PATCH {publisher_id: c} no registro (a, b): subscriber_id nao veio, entao vale o salvo (a) -> (a, c) ja existe
        $errors = $this->errors(['publisher_id' => $this->c->id], 'publisher_id', $this->ab->id);

        $this->assertCount(1, $errors);
    }

    #[Test]
    public function update_passes_when_the_final_combination_is_free()
    {
        $free = User::factory()->create();

        $this->assertEmpty($this->errors(['publisher_id' => $free->id], 'publisher_id', $this->ab->id));
    }

    #[Test]
    public function update_ignores_the_record_being_edited()
    {
        // reenviar o mesmo valor do proprio registro nao e duplicidade
        $this->assertEmpty($this->errors(['publisher_id' => $this->b->id], 'publisher_id', $this->ab->id));
        $this->assertEmpty($this->errors(['subscriber_id' => $this->a->id], 'subscriber_id', $this->ab->id));
    }

    #[Test]
    public function update_checks_the_combination_when_both_columns_are_sent()
    {
        $errors = $this->errors(
            ['subscriber_id' => $this->a->id, 'publisher_id' => $this->c->id],
            'publisher_id',
            $this->ab->id
        );

        $this->assertCount(1, $errors);
    }

    #[Test]
    public function update_uses_the_sibling_sent_in_the_payload_instead_of_the_stored_one()
    {
        // (b, c) nao existe; o subscriber salvo (a) nao deve ser usado quando o payload traz outro
        $this->assertEmpty($this->errors(
            ['subscriber_id' => $this->b->id, 'publisher_id' => $this->c->id],
            'publisher_id',
            $this->ab->id
        ));
    }

    #[Test]
    public function update_treats_a_null_sibling_as_not_sent()
    {
        $errors = $this->errors(
            ['subscriber_id' => null, 'publisher_id' => $this->c->id],
            'publisher_id',
            $this->ab->id
        );

        $this->assertCount(1, $errors);
    }

    #[Test]
    public function update_validates_the_other_column_of_the_pair_too()
    {
        // PATCH {subscriber_id: x} onde (x, b) ja existe
        $other = User::factory()->create();
        Subscription::factory()->create(['subscriber_id' => $other->id, 'publisher_id' => $this->b->id]);

        $this->assertCount(1, $this->errors(['subscriber_id' => $other->id], 'subscriber_id', $this->ab->id));
    }

    #[Test]
    public function create_fails_when_the_combination_already_exists()
    {
        $errors = $this->errors(['subscriber_id' => $this->a->id, 'publisher_id' => $this->b->id], 'publisher_id');

        $this->assertCount(1, $errors);
    }

    #[Test]
    public function create_passes_when_the_combination_is_free()
    {
        $this->assertEmpty($this->errors(['subscriber_id' => $this->b->id, 'publisher_id' => $this->c->id], 'publisher_id'));
    }

    #[Test]
    public function it_does_not_report_anything_when_the_validated_value_is_null()
    {
        // quem reclama de null sao as outras regras do campo (integer/required)
        $this->assertEmpty($this->errors(['publisher_id' => null], 'publisher_id', $this->ab->id));
    }

    #[Test]
    public function it_frees_the_pair_once_the_record_is_deleted()
    {
        // Subscriptions nao tem mais soft delete: apagar libera o par de vez.
        $this->ac->delete();

        $errors = $this->errors(['publisher_id' => $this->c->id], 'publisher_id', $this->ab->id);

        $this->assertEmpty($errors);
    }

    #[Test]
    public function the_error_message_is_the_default_laravel_unique_message()
    {
        $validator = Validator::make(
            ['publisher_id' => $this->c->id],
            ['publisher_id' => ['sometimes', new UniqueCompositeRule('subscriptions', ['subscriber_id', 'publisher_id'], $this->ab->id)]]
        );

        $this->assertTrue($validator->fails());
        $this->assertSame([$this->alreadyTakenFieldMessage('publisher_id')], $validator->errors()->get('publisher_id'));
    }

    #[Test]
    public function it_receives_the_payload_when_used_inside_the_laravel_validator()
    {
        $rules = ['publisher_id' => ['sometimes', new UniqueCompositeRule('subscriptions', ['subscriber_id', 'publisher_id'], $this->ab->id)]];

        $this->assertTrue(Validator::make(['publisher_id' => $this->c->id], $rules)->fails());
        $this->assertFalse(Validator::make(['publisher_id' => User::factory()->create()->id], $rules)->fails());
    }

    #[Test]
    public function it_does_not_run_when_the_field_is_not_in_the_payload()
    {
        $rules = ['publisher_id' => ['sometimes', new UniqueCompositeRule('subscriptions', ['subscriber_id', 'publisher_id'], $this->ab->id)]];

        $this->assertFalse(Validator::make([], $rules)->fails());
    }

    #[Test]
    public function it_works_for_the_users_email_and_user_doc_pair()
    {
        $first = User::factory()->create(['email' => 'same@example.com', 'user_doc' => 'DOC-1']);
        $second = User::factory()->create(['email' => 'same@example.com', 'user_doc' => 'DOC-2']);

        // mesmo email com documento diferente e permitido; so a combinacao e unica
        $this->assertEmpty($this->errors(['email' => 'same@example.com'], 'email', $second->id, 'users', ['email', 'user_doc']));

        // PATCH {user_doc: DOC-1} no segundo usuario -> (same@example.com, DOC-1) ja pertence ao primeiro
        $errors = $this->errors(['user_doc' => 'DOC-1'], 'user_doc', $second->id, 'users', ['email', 'user_doc']);

        $this->assertCount(1, $errors);
        $this->assertNotSame($first->id, $second->id);
    }
}
