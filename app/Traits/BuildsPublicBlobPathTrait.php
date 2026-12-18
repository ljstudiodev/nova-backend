<?php

namespace App\Traits;

use Illuminate\Support\Str;

trait BuildsPublicBlobPathTrait
{
    /**
     * Converte o subject salvo no banco (/blobServices/default/containers/{container}/blobs/{path})
     * na URL pública do blob. Retorna null se vazio ou fora do padrão esperado.
     */
    protected static function makePublicBlobPath(?string $storedValue): ?string
    {
        if (!$storedValue) {
            return null;
        }

        $account   = config('filesystems.disks.azure_public.name');
        $container = config('filesystems.disks.azure_public.container');

        $path   = parse_url($storedValue, PHP_URL_PATH) ?? $storedValue;
        $needle = "/{$container}/blobs/";

        if (!Str::contains($path, $needle)) {
            return null;
        }

        $relative = ltrim(Str::after($path, $needle), '/');

        return "https://{$account}.blob.core.windows.net/{$container}/{$relative}";
    }
}
