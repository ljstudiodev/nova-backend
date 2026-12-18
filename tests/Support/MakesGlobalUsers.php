<?php

namespace Tests\Support;

use App\Models\Tenant;
use App\Models\User;

/**
 * As rotas publicas so exibem conteudo de instrutor do tenant default sem customer.
 * Com este trait, todo usuario criado sem customer (inclusive os instrutores das factories,
 * que nascem em um tenant qualquer) vai para o tenant default.
 */
trait MakesGlobalUsers
{
    protected function makeUsersGlobalByDefault(): Tenant
    {
        $default = Tenant::where('is_default', true)->first() ?? Tenant::factory()->create(['is_default' => true]);

        User::creating(function (User $user) use ($default) {
            if ($user->customer_id === null) {
                $user->tenant_id = $default->id;
            }
        });

        return $default;
    }
}
