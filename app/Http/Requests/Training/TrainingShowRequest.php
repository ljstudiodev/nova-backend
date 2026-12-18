<?php

namespace App\Http\Requests\Training;

use App\Enums\TrainingTypes;
use App\Models\Training;
use App\Repositories\Contracts\TrainingRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class TrainingShowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(TrainingRepositoryInterface $repository): bool
    {
        $training = $repository->getTrainingById($this->route('id'));
        return $this->user()->can('show', $training);
    }
}
