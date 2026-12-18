<?php

namespace App\Http\Requests\Newsletter;

use App\Models\Newsletter;
use App\Repositories\Contracts\NewsletterRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class NewsletterDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(NewsletterRepositoryInterface $repository): bool
    {
        $newsletter = $repository->getNewsletterById($this->route('id'));
        return $this->user()->can('delete', $newsletter);
    }
}
