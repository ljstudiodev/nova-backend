<?php

namespace App\Traits;

use App\Enums\ContentVisibility;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

trait ScopesByInstructor
{
    /**
     * Escopo pelo tenant / customer do instrutor do curso.
     *
     * Sem $visibility (Admin/Developer): tenant_id e customer_id sao filtros comuns, combinados com AND.
     *
     * Com $visibility, tenant_id e customer_id sao os de quem consulta, que enxerga:
     *   - o conteudo global: instrutor do tenant default sem customer;
     *   - do proprio tenant: sem customer e do proprio customer (OWN_CUSTOMER)
     *     ou tudo (WHOLE_TENANT).
     *
     * GLOBAL (rotas publicas, sem usuario) enxerga somente o conteudo global.
     *
     * @param Builder $query
     * @param string $instructorRelation caminho da relacao ate o instrutor do curso
     * @param int|array|null $tenantId
     * @param int|array|null $customerId
     * @param string|null $visibility valor de ContentVisibility
     * @return void
     */
    protected function scopeByInstructor(
        Builder $query,
        string $instructorRelation,
        int|array|null $tenantId,
        int|array|null $customerId,
        ?string $visibility = null
    ): void {
        $tenantIds = (array) $tenantId;
        $customerIds = (array) $customerId;
        $visibility = $visibility !== null ? ContentVisibility::from($visibility) : null;

        if ($visibility === null && !$tenantIds && !$customerIds) {
            return;
        }

        $defaultTenantId = $visibility !== null
            ? app(TenantRepositoryInterface::class)->getDefaultTenant()?->id
            : null;

        $query->whereHas($instructorRelation, function ($query) use ($tenantIds, $customerIds, $visibility, $defaultTenantId) {
            // O agrupamento impede que o orWhere escape da ligacao com o curso.
            $query->withTrashed()->where(function ($query) use ($tenantIds, $customerIds, $visibility, $defaultTenantId) {
                if ($visibility === null) {
                    $query->when($tenantIds, fn ($query) => $query->whereIn('users.tenant_id', $tenantIds))
                        ->when($customerIds, fn ($query) => $query->whereIn('users.customer_id', $customerIds));

                    return;
                }

                if ($visibility === ContentVisibility::GLOBAL) {
                    // Sem tenant default o whereIn vazio nao encontra nada
                    $query->whereIn('users.tenant_id', array_filter([$defaultTenantId]))
                        ->whereNull('users.customer_id');

                    return;
                }

                // Proprio tenant. whereIn com lista vazia nao encontra nada (nunca vira IS NULL).
                $query->where(function ($query) use ($tenantIds, $customerIds, $visibility) {
                    $query->whereIn('users.tenant_id', $tenantIds);

                    if ($visibility === ContentVisibility::OWN_CUSTOMER) {
                        $query->where(function ($query) use ($customerIds) {
                            $query->whereNull('users.customer_id')
                                ->orWhereIn('users.customer_id', $customerIds);
                        });
                    }
                });

                if ($defaultTenantId !== null) {
                    $query->orWhere(function ($query) use ($defaultTenantId) {
                        $query->where('users.tenant_id', $defaultTenantId)
                            ->whereNull('users.customer_id');
                    });
                }
            });
        });
    }
}
