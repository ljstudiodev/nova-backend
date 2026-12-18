<?php

namespace App\Traits;

use App\Enums\ContentVisibility;
use App\Enums\RoleNames;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Validation\Rule;

/**
 * Escopo de visualizacao dos FormRequests de list/show de Course, Node e Lesson.
 * Quem nao e Admin/Developer tem tenant_id, customer_id e content_visibility sobrescritos
 * pelos do proprio usuario, seja o que for que o cliente envie.
 */
trait MergesContentVisibility
{
    protected function mergeContentVisibility(): void
    {
        $user = $this->user();

        if ($user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])) {
            // Admin/Developer filtram por tenant_id/customer_id, sem a regra de visibilidade
            $this->query->remove('content_visibility');
            $this->request->remove('content_visibility');

            return;
        }

        $this->merge([
            // Usuario sem tenant (dado antigo) e tratado como do tenant default
            'tenant_id' => $user->tenant_id ?? app(TenantRepositoryInterface::class)->getDefaultTenant()->id,
            'customer_id' => $user->customer_id,
            'content_visibility' => $user->hasRole(RoleNames::DIRECTOR->value)
                ? ContentVisibility::WHOLE_TENANT->value
                : ContentVisibility::OWN_CUSTOMER->value,
        ]);
    }

    protected function contentVisibilityRules(): array
    {
        return ['content_visibility' => ['sometimes', Rule::enum(ContentVisibility::class)]];
    }
}
