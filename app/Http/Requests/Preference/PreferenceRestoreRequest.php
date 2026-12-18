<?php

namespace App\Http\Requests\Preference;

use App\Repositories\Contracts\PreferenceRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class PreferenceRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(PreferenceRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getPreferenceByIdWithTrashed($this->route('id')));
    }
}
