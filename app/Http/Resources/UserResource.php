<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\AchievementNestedResource;
use App\Http\Resources\Nested\CustomerNestedResource;
use App\Http\Resources\Nested\GroupNestedResource;
use App\Http\Resources\Nested\RoleNestedResource;
use App\Http\Resources\Nested\TenantNestedResource;
use App\Http\Resources\Nested\TrailNestedResource;
use App\Http\Resources\Nested\UserCourseNestedResource;
use App\Http\Resources\Nested\UserWishListNestedResource;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    private bool $forceContact = false;

    /**
     * @return $this
     */
    public function withContact(): static{
        $this->forceContact = true;
        return $this;
    }

    /** Busca o tenant padrão uma única vez por requisição, em vez de uma vez por usuário da listagem. */
    private function defaultTenant(Request $request): ?Tenant
    {
        if (!$request->attributes->has('default_tenant')) {
            $request->attributes->set('default_tenant', Tenant::getDefaultTenant());
        }

        return $request->attributes->get('default_tenant');
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canViewContact = $this->forceContact || $request->user()?->can('show', $this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->when($canViewContact, $this->email),
            'user_doc' => $this->when($canViewContact, $this->user_doc),
            'professional_register' => $this->when($canViewContact, $this->professional_register),
            'customer' => $this->customer ? new CustomerNestedResource($this->customer): null,
            'tenant' => new TenantNestedResource($this->tenant ?? $this->defaultTenant($request)),
            'wish_list' => UserWishListNestedResource::collection($this->wishList),
            'voucher' => $this->when($canViewContact, $this->voucher),
            'phone' => $this->when($canViewContact, $this->phone),
            'roles' => RoleNestedResource::collection($this->roles),
            'groups' => GroupNestedResource::collection($this->groups),
            'courses' => UserCourseNestedResource::collection(
                $this->relationLoaded('coursesWithTrashed')
                    ? $this->coursesWithTrashed
                    : $this->coursesWithTrashed()->get()
            ),
            'achievements' => AchievementNestedResource::collection($this->achievements),
            'trails' => TrailNestedResource::collection($this->trails),
            'email_verified_at' => $this->email_verified_at,
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s'),
        ];
    }
}
