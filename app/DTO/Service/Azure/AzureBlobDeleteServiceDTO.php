<?php

namespace App\DTO\Service\Azure;

use Illuminate\Support\Str;

readonly class AzureBlobDeleteServiceDTO
{
    public function __construct(
        public string $blobPath,
        public string $disk,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            blobPath: self::resolveRelativePath($data['blobPath']),
            disk: self::resolveDiskPath($data['blobPath']),
        );
    }

    public function toArray(): array{
        return [
            'blobPath' => $this->blobPath,
            'disk' => $this->disk
        ];
    }

    private static function resolveRelativePath(string $blobUrl): string
    {
        $path = parse_url($blobUrl, PHP_URL_PATH) ?? $blobUrl;
        $container = collect([config('filesystems.disks.azure.container'), config('filesystems.disks.azure_public.container')])
            ->first(fn ($c) => Str::contains($path, "/{$c}/blobs/"));
        $needle = "/{$container}/blobs/";

        if (!Str::contains($path, $needle)) {
            return '';
        }

        return ltrim(Str::after($path, $needle), '/');
    }

    private static function resolveDiskPath(string $blobUrl): string
    {
        $path = parse_url($blobUrl, PHP_URL_PATH) ?? $blobUrl;

        foreach (['azure_public', 'azure'] as $disk) {
            $container = config("filesystems.disks.$disk.container");
            if (Str::contains($path, "/{$container}/blobs/")) {
                return $disk;
            }
        }

        return 'azure';
    }
}
