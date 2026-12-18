<?php

namespace App\Http\Requests\Newsletter;

use App\Repositories\Contracts\NewsletterRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class NewsletterRestoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Quem pode deletar o registro pode restaurá-lo (mesma policy do delete).
     */
    public function authorize(NewsletterRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getNewsletterByIdWithTrashed($this->route('id')));
    }
}
