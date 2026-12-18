<?php

namespace App\Http\Requests\Trail;

use App\Enums\RoleNames;
use App\Models\Trail;
use App\Repositories\Contracts\TrailRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TrailDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(TrailRepositoryInterface $repository): bool
    {
        $trail = $repository->getTrailById($this->route('id'));
        return $this->user()->can('delete', $trail);
    }
}
