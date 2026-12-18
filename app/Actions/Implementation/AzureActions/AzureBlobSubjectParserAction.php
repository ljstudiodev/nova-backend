<?php

namespace App\Actions\Implementation\AzureActions;

use App\Actions\Contracts\AzureBlobSubjectParserActionInterface;
use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;
use Illuminate\Support\Str;

class AzureBlobSubjectParserAction implements AzureBlobSubjectParserActionInterface
{
    public function execute(array $data): AzureBlobWebhookServiceDTO
    {
        $segments = self::getSegmentsAfterContainer($data['subject']);

        $origin    = $segments[0] ?? null;
        $origin_id = isset($segments[1]) ? (int) $segments[1] : null;

        if (count($segments) >= 4) {
            $origin_children = $segments[2];
            $filename = $segments[3];
        } else {
            $origin_children = null;
            $filename = $segments[2] ?? '';
        }

        return AzureBlobWebhookServiceDTO::fromArray([
            'eventType' => $data['eventType'],
            'subject' => $data['subject'],
            'contentType' => $data['data']['contentType'],
            'contentLength' => $data['data']['contentLength'] ?? null,
            'origin' => $origin,
            'origin_id' => $origin_id,
            'origin_children' => $origin_children,
            'input_alias' => self::extractInputAlias($filename)
        ]);
    }

    private function getSegmentsAfterContainer(string $subject): array {
        $containers = [config('filesystems.disks.azure_public.container'), config('filesystems.disks.azure.container')];
        $container = collect($containers)->first(fn ($c) => Str::contains($subject, "/{$c}/blobs/"));

        if ($container === null) {
            return [];
        }

        // O subject e gerado por nos: /blobServices/default/containers/{container}/blobs/{origin}/...
        return explode('/', Str::after($subject, "/{$container}/blobs/"));
    }

    private function extractInputAlias(string $filename): string {
        preg_match('/^(.+?)_?\d{4}-\d{2}-\d{2}/', $filename, $matches);
        return $matches[1] ?? $filename;
    }
}
