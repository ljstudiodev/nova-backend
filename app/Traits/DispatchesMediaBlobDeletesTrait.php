<?php

namespace App\Traits;

use App\DTO\Service\Azure\AzureBlobDeleteServiceDTO;
use App\Jobs\AzureBlobDeleteJob;
use Illuminate\Database\Eloquent\Model;

/**
 * Remoção de mídia no Azure guiada por flags booleanas (remove_*) do PATCH.
 *
 * Para cada flag === true cujo registro tem um blob reconhecível salvo na coluna,
 * despacha o AzureBlobDeleteJob. A coluna NÃO é alterada aqui: quem a zera é o
 * webhook, ao receber o evento BlobDeleted do Event Grid. O blob apagado vem
 * sempre do banco, nunca do cliente.
 */
trait DispatchesMediaBlobDeletesTrait
{
    /**
     * @param array<string, string> $flagToColumn flag do DTO => coluna da mídia no model
     */
    protected function dispatchMediaBlobDeletes(Model $model, object $dtoService, array $flagToColumn): void
    {
        foreach ($flagToColumn as $flag => $column) {
            if ($dtoService->{$flag} === true) {
                $this->dispatchBlobDelete($model->{$column});
            }
        }
    }

    /**
     * Despacha o delete de um blob a partir do valor salvo no banco. Valor vazio ou que
     * não é um blob reconhecível é ignorado: não há o que apagar.
     */
    protected function dispatchBlobDelete(?string $storedValue): void
    {
        if (!$storedValue) {
            return;
        }

        $blobDelete = AzureBlobDeleteServiceDTO::fromArray(['blobPath' => $storedValue]);

        if ($blobDelete->blobPath === '') {
            return;
        }

        AzureBlobDeleteJob::dispatch($blobDelete)->afterCommit();
    }

    /**
     * Tira as flags do array de update: elas não são colunas.
     *
     * @param array<string, string> $flagToColumn
     */
    protected function withoutMediaFlags(array $data, array $flagToColumn): array
    {
        return array_diff_key($data, $flagToColumn);
    }
}
