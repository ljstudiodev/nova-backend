<?php

namespace App\DTO\Service;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Carbon\Carbon;

readonly class CustomerServiceDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public int|array|null $tenant_id,
        public ?string $company_alias,
        public ?string $company_name,
        public ?string $company_doc,
        public ?string $phone,
        public ?string $site,
        public int|array|null $country_id,
        public ?string $state,
        public ?string $city,
        public ?string $zipcode,
        public ?string $address,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            tenant_id: $data["tenant_id"] ?? null,
            company_alias: $data["company_alias"] ?? null,
            company_name: $data["company_name"] ?? null,
            company_doc: $data["company_doc"] ?? null,
            phone: $data["phone"] ?? null,
            site: $data["site"] ?? null,
            country_id: $data["country_id"] ?? null,
            state: $data["state"] ?? null,
            city: $data["city"] ?? null,
            zipcode: $data["zipcode"] ?? null,
            address: $data["address"] ?? null,
            perPage: $data["perPage"] ?? null,
            orderColumn: $data["orderColumn"] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            "tenant_id" => $this->tenant_id,
            "company_alias" => $this->company_alias,
            "company_name" => $this->company_name,
            "company_doc" => $this->company_doc,
            "phone" => $this->phone,
            "site" => $this->site,
            "country_id" => $this->country_id,
            "state" => $this->state,
            "city" => $this->city,
            "zipcode" => $this->zipcode,
            "address" => $this->address,
            "perPage" => $this->perPage,
            "orderColumn" => $this->orderColumn,
            "orderDirection" => $this->orderDirection,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at
        ];
    }

    private static function setDateRange(array $dateRange): array{
        return [
            Carbon::parse($dateRange[0])->startOfDay()->format("Y-m-d H:i:s"),
            Carbon::parse($dateRange[1])->endOfDay()->format("Y-m-d H:i:s")
        ];
    }
}
