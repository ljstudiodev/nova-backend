<?php

namespace App\Http\Requests\Achievement;

use App\Models\Achievement;
use App\Models\User;
use App\Rules\UserAchievementExistsRule;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use App\Rules\ExistsWithTrashedRule;
use App\Policies\UserPolicy;

class AchievementUpdateSeentAtRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('updateSeenAt', Achievement::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('user_id'))
            ],
            'seen_at' => 'required|date',
        ];
    }

    protected function prepareForValidation(){
        $this->merge([
            'user_id' => $this->user()->id,
            'seen_at' => Carbon::now()->format('Y-m-d H:i:s')
        ]);
    }
}
