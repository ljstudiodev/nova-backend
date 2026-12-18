<?php

namespace App\Actions\Contracts;

interface ExpireCertificatesActionInterface
{
    public function execute(): int;
}
