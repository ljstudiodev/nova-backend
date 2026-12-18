<?php

namespace App\Http\Requests\Tenant;

use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class TenantShowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(TenantRepositoryInterface $repository): bool
    {
        $tenant = $repository->getTenantById($this->route('id'));
        return $this->user()->can('show', $tenant);
    }
}
