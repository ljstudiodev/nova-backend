<?php

namespace App\Http\Requests\Certificate;

use App\Repositories\Contracts\CertificateRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class CertificateDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(CertificateRepositoryInterface $repository): bool
    {
        return $this->user()->can('delete', $repository->getCertificateById($this->route('id')));
    }
}
