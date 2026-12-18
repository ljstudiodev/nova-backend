<?php

namespace App\Http\Requests\Node;

use App\Repositories\Contracts\NodeRepositoryInterface;
use App\Traits\MergesContentVisibility;
use Illuminate\Foundation\Http\FormRequest;

class NodeShowRequest extends FormRequest
{
    use MergesContentVisibility;

    public function authorize(NodeRepositoryInterface $repository): bool
    {
        $node = $repository->getNodeById($this->route('id'));
        return $this->user()->can('show', $node);
    }

    public function rules(): array{
        return [
            'tenant_id' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ){
                        return;
                    }

                    $fail('The :attribute must be an integer or an array of integers.');
                }
            ],
            'customer_id' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ){
                        return;
                    }

                    $fail('The :attribute must be an integer or an array of integers.');
                }
            ],
        ] + $this->contentVisibilityRules();
    }

    protected function prepareForValidation(){
        $this->mergeContentVisibility();
    }
}
