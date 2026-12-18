<?php

namespace App\Http\Requests\Preference;

use App\Models\Preference;
use App\Repositories\Contracts\PreferenceRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class PreferenceDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(PreferenceRepositoryInterface $repository): bool
    {
        $preference = $repository->getPreferenceById($this->route('id'));
        return $this->user()->can('delete', $preference);
    }
}
