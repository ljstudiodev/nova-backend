<?php

namespace App\Rules;

use App\Models\User;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Validation\Validator;

/**
 * Base das regras de hierarquia tenant/customer x role.
 *
 * Valida o ESTADO FINAL do usuario (payload + o que ja esta salvo), por isso e uma regra
 * implicita: roda mesmo quando o campo nao vem no payload ou vem null.
 * No create nao existe usuario salvo ($user = null); no update $user e o usuario editado.
 */
abstract class UserHierarchyRule implements ValidationRule, DataAwareRule, ValidatorAwareRule
{
    public bool $implicit = true;

    protected ?Validator $validator = null;

    protected array $data = [];
    protected ?User $user = null;

    public function __construct(?int $user_id = null)
    {
        if ($user_id) {
            $this->user = app(UserRepositoryInterface::class)->getUserById($user_id);
        }
    }

    public function setData(array $data): static
    {
        $this->data = $data;
        return $this;
    }

    public function setValidator(Validator $validator): static
    {
        $this->validator = $validator;
        return $this;
    }

    /**
     * No update, so reavalia quando algo que afeta a hierarquia veio no payload;
     * senao uma edicao qualquer (ex.: nome) quebraria em usuarios legados fora da regra.
     */
    protected function shouldValidate(): bool
    {
        // Role invalida/nao permitida: o erro dela basta, nao empilha erros de hierarquia.
        if ($this->validator?->errors()->has('role')) {
            return false;
        }

        if (!$this->user) {
            return true;
        }

        foreach (['role', 'tenant_id', 'customer_id'] as $key) {
            if (array_key_exists($key, $this->data)) {
                return true;
            }
        }

        return false;
    }

    protected function finalRole(): ?string
    {
        return $this->data['role'] ?? $this->user?->getRoleNames()->first();
    }

    protected function finalValue(string $field): mixed
    {
        if (array_key_exists($field, $this->data)) {
            return $this->data[$field];
        }

        return $this->user?->{$field};
    }
}
