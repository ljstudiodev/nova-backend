<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Unicidade de uma COMBINACAO de colunas (espelha os indices unicos compostos do banco).
 *
 * Valida o ESTADO FINAL da combinacao: o valor do proprio campo + as demais colunas vindas do
 * payload; coluna que nao veio no payload (PATCH parcial) assume o valor ja salvo no registro.
 * Sem isso, o campo irmao ausente viraria null e a unicidade nunca seria detectada.
 *
 * Uso: new UniqueCompositeRule('subscriptions', ['subscriber_id', 'publisher_id'], $this->route('id'))
 * No create basta nao passar o $ignoreId.
 *
 * Obs.: so use com colunas NOT NULL, pois null no payload e tratado como "nao enviado".
 * Registros soft deleted contam como existentes, igual ao indice unico do banco.
 */
class UniqueCompositeRule implements ValidationRule, DataAwareRule
{
    protected array $data = [];

    /**
     * @param string $table
     * @param string[] $columns Colunas que formam o indice unico (incluindo a do campo validado).
     * @param int|string|null $ignoreId Id do registro editado (update), ignorado na checagem.
     */
    public function __construct(
        protected string $table,
        protected array $columns,
        protected int|string|null $ignoreId = null
    ) {}

    public function setData(array $data): static
    {
        $this->data = $data;
        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // null/ausente: os demais validators do campo (type/required) ja reportam o erro.
        if ($value === null) {
            return;
        }

        $current = $this->ignoreId
            ? DB::table($this->table)->where('id', $this->ignoreId)->first()
            : null;

        $query = DB::table($this->table);

        foreach ($this->columns as $column) {
            $query->where($column, $this->finalValue($column, $attribute, $value, $current));
        }

        if ($this->ignoreId) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if ($query->exists()) {
            // Mesma mensagem do Rule::unique padrao, para nao mudar o contrato de erro da API.
            $fail('validation.unique')->translate();
        }
    }

    protected function finalValue(string $column, string $attribute, mixed $value, ?object $current): mixed
    {
        if ($column === $attribute) {
            return $value;
        }

        if (isset($this->data[$column])) {
            return $this->data[$column];
        }

        return $current?->{$column};
    }
}
