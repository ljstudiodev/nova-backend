<?php

namespace App\Http\Requests\Subscription;

use App\Models\Subscription;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class SubscriptionDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(SubscriptionRepositoryInterface $repository): bool
    {
        $subscription = $repository->getSubscriptionById($this->route('id'));
        return $this->user()->can('delete', $subscription);
    }
}
