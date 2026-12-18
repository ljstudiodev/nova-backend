<?php

namespace App\Http\Requests\Newsletter;

use App\Repositories\Contracts\NewsletterRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class NewsletterUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(NewsletterRepositoryInterface $repository): bool
    {
        $newsletter = $repository->getNewsletterById($this->route('id'));
        return $this->user()->can('update', $newsletter);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => 'missing',
            'title' => 'sometimes|string',
            'content' => 'sometimes|string',
            'remove_media' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
            'subscriber_id' => 'missing',
        ];
    }
}
