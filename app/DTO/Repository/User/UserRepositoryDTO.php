<?php

namespace App\DTO\Repository\User;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use App\Enums\RoleNames;

readonly class UserRepositoryDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public ?string $email,
        public ?string $password,
        public ?string $user_doc,
        public ?string $professional_register,
        public ?bool $is_contact_public,
        public ?string $phone,
        public int|array|null $customer_id,
        public int|array|null $tenant_id,
        public int|array|null $courses,
        public int|array|null $groups,
        public string|array|null $role,
        public ?int $instructor_id,
        public ?string $voucher,
        public ?string $signature,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            email: $data['email'] ?? null,
            password: $data['password'] ?? null,
            user_doc: $data['user_doc'] ?? null,
            professional_register: $data["professional_register"] ?? null,
            is_contact_public: $data["is_contact_public"] ?? null,
            phone: $data['phone'] ?? null,
            customer_id: $data['customer_id'] ?? null,
            tenant_id: $data['tenant_id'] ?? null,
            courses: $data['courses'] ?? null,
            groups: $data['groups'] ?? null,
            role: self::normalizeRole($data['role'] ?? null),
            instructor_id: $data['instructor_id'] ?? null,
            voucher: $data['voucher'] ?? null,
            signature: $data['signature'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            sent: array_keys($data)
        );
    }

    private static function normalizeRole(mixed $role): array|string|null
    {
        if ($role instanceof RoleNames) {
            return $role->value;
        }

        if (is_array($role)) {
            return array_map(
                fn ($item) => $item instanceof RoleNames ? $item->value : $item,
                $role
            );
        }

        return $role;
    }

    public function toArray(): array{
        return [
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'user_doc' => $this->user_doc,
            'professional_register' => $this->professional_register,
            'is_contact_public' => $this->is_contact_public,
            'phone' => $this->phone,
            'customer_id' => $this->customer_id,
            'tenant_id' => $this->tenant_id,
            'voucher' => $this->voucher,
        ];
    }
}
