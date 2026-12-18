<?php

namespace App\Http\Requests\Nfse;

use App\DTO\Repository\NfseRepositoryDTO;
use App\Models\Nfse;
use App\Repositories\Contracts\NfseRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class NfseShowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(NfseRepositoryInterface $repository): bool
    {
        $nfse = $repository->getNfeByInvoiceId(NfseRepositoryDTO::fromArray([
            'invoice_id' => $this->route('invoice_id')
        ]));

        return $this->user()->can('show', $nfse);
    }
}
