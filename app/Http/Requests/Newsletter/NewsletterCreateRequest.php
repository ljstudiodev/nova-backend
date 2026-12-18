<?php

namespace App\Http\Requests\Newsletter;

use App\Enums\RoleNames;
use App\Models\Newsletter;
use Illuminate\Foundation\Http\FormRequest;
use App\Rules\ExistsWithTrashedRule;
use App\Models\User;
use App\Policies\UserPolicy;

class NewsletterCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Newsletter::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id'))],
            'title' => 'required|string',
            'content' => 'required|string',
            'is_active' => 'required|boolean',
        ];
    }

    protected function prepareForValidation(){
        $this->merge([
            'user_id' => $this->user()->id,
        ]);
    }
}
