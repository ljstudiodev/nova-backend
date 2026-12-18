<?php

namespace App\Rules;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class ExistsWithTrashedRule
{
    /**
     * `exists` que só aceita registros soft deleted quando o usuário pode apagá-los.
     *
     * @param User|null   $user         usuário do request
     * @param string      $table        tabela do `exists`
     * @param string      $column       coluna do `exists`
     * @param string      $policyClass  policy do registro referenciado
     * @param string|null $relatedClass model do registro referenciado (2º parâmetro da policy)
     * @param mixed       $register     id enviado no próprio campo (input do cliente)
     *
     * Sem usuário, sem `relatedClass`, com `register` inválido ou registro inexistente,
     * cai em `withoutTrashed()` e o `exists` acusa a inexistência normalmente (422).
     */
    public static function make(?User $user, string $table, string $column, string $policyClass, ?string $relatedClass = null, mixed $register = null): Exists
    {
        $rule = Rule::exists($table, $column);

        if (! $user || ! $relatedClass || filter_var($register, FILTER_VALIDATE_INT) === false) {
            return $rule->withoutTrashed();
        }

        $record = app($relatedClass)->withTrashed()->find((int) $register);

        if ($record && $record->trashed() && app($policyClass)->delete($user, $record)) {
            return $rule;
        }

        return $rule->withoutTrashed();
    }
}
