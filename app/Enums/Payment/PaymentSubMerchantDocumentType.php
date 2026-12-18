<?php

namespace App\Enums\Payment;

enum PaymentSubMerchantDocumentType: string
{
    case CPF = 'CPF';
    case CNPJ = 'CNPJ';
    case PASSPORT_BR = 'PASSPORT_BR';
    case DNI = 'DNI';
    case CUIL = 'CUIL';
    case CUIT = 'CUIT';
    case PASSPORT_AR = 'PASSPORT_AR';
    case RUT = 'RUT';
    case CI = 'CI';
    case CURP = 'CURP';
    case RFC = 'RFC';
}
