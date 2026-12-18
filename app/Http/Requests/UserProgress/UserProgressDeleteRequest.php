<?php

namespace App\Http\Requests\UserProgress;

use App\Enums\OrderDirection;
use App\Enums\RoleNames;
use App\Models\UserProgress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UserProgressDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', UserProgress::class);
    }
}
