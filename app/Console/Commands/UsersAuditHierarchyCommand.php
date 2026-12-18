<?php

namespace App\Console\Commands;

use App\Enums\RoleNames;
use App\Models\User;
use Illuminate\Console\Command;
use Symfony\Component\Console\Command\Command as CommandAlias;

/**
 * Relatorio (e saneamento opcional) de usuarios que violam a hierarquia tenant/customer x role.
 *
 * Sem opcoes: so lista, nao altera nada.
 * --fix: aplica so as correcoes inequivocas (Admin sem tenant/customer, Director sem customer),
 *        depois de confirmacao. O que exige decisao humana (falta tenant/customer, customer de
 *        outro tenant) continua so no relatorio.
 */
class UsersAuditHierarchyCommand extends Command
{
    protected $signature = 'users:audit-hierarchy {--fix : Aplica as correcoes inequivocas apos confirmacao}';

    protected $description = 'Lista usuarios com tenant_id/customer_id incoerentes com a role';

    public function handle(): int
    {
        $rows = [];
        $fixable = [];

        User::with(['roles', 'customer'])->chunkById(500, function ($users) use (&$rows, &$fixable) {
            foreach ($users as $user) {
                $role = $user->getRoleNames()->first();
                [$problems, $autoFix] = $this->evaluate($user, $role);

                if ($problems) {
                    $rows[] = [$user->id, $user->email, $role ?? '-', $user->tenant_id ?? '-', $user->customer_id ?? '-', implode('; ', $problems)];
                }

                if ($autoFix) {
                    $fixable[$user->id] = $autoFix;
                }
            }
        });

        if (!$rows) {
            $this->info('Nenhum usuario viola a hierarquia tenant/customer.');
            return CommandAlias::SUCCESS;
        }

        $this->table(['id', 'email', 'role', 'tenant_id', 'customer_id', 'problema'], $rows);
        $this->warn(count($rows) . ' usuario(s) fora da regra; ' . count($fixable) . ' com correcao automatica possivel.');

        if (!$this->option('fix')) {
            $this->line('Nada foi alterado. Use --fix para aplicar as correcoes inequivocas.');
            return CommandAlias::FAILURE;
        }

        if (!$fixable) {
            $this->line('Nenhuma correcao inequivoca a aplicar; o restante precisa de revisao manual.');
            return CommandAlias::FAILURE;
        }

        if (!$this->confirm('Limpar os campos acima (ids: ' . implode(', ', array_keys($fixable)) . ')?')) {
            $this->line('Cancelado, nada alterado.');
            return CommandAlias::FAILURE;
        }

        foreach ($fixable as $id => $changes) {
            User::whereKey($id)->update($changes);
        }

        $this->info(count($fixable) . ' usuario(s) corrigido(s). Rode novamente para ver o que sobrou.');

        return CommandAlias::SUCCESS;
    }

    /**
     * @return array{0: array<int, string>, 1: array<string, null>} [problemas, correcao automatica]
     */
    private function evaluate(User $user, ?string $role): array
    {
        $problems = [];
        $autoFix = [];

        if (!$role) {
            return [['sem role'], []];
        }

        $tenant = $user->tenant_id;
        $customer = $user->customer_id;

        if ($role === RoleNames::ADMIN->value) {
            if ($tenant) {
                $problems[] = 'Admin com tenant';
                $autoFix['tenant_id'] = null;
            }
            if ($customer) {
                $problems[] = 'Admin com customer';
                $autoFix['customer_id'] = null;
            }
        }

        if ($role === RoleNames::DIRECTOR->value && $customer) {
            $problems[] = 'Director com customer';
            $autoFix['customer_id'] = null;
        }

        $needsTenant = in_array($role, [
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value,
            RoleNames::TRAINER->value,
            RoleNames::STUDENT->value,
        ], true);

        if ($needsTenant && !$tenant) {
            $problems[] = "$role sem tenant";
        }

        if ($role === RoleNames::MANAGER->value && !$customer) {
            $problems[] = 'Manager sem customer';
        }

        if ($customer && $tenant && $user->customer && (int) $user->customer->tenant_id !== (int) $tenant) {
            $problems[] = 'customer de outro tenant';
        }

        return [$problems, $autoFix];
    }
}
