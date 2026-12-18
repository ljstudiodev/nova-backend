<?php

namespace App\Actions\Contracts;

use App\DTO\Response\Nfe\Contract\NfseResponseDTOInterface;
use App\DTO\Service\Nfse\NfseServiceDTO;

interface NfseActionInterface
{
    public function execute(NfseServiceDTO $dto): ?NfseResponseDTOInterface;
}
