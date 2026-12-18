<?php

namespace App\DTO\Service\User;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use App\Enums\RoleNames;
use Carbon\Carbon;

readonly class UserServiceDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public ?string $email,
        public ?string $password,
        public ?string $password_confirmation,
        public RoleNames|array|null $role,
        public ?string $user_doc,
        public ?string $professional_register,
        public ?bool $is_contact_public,
        public ?string $phone,
        public int|array|null $customer_id,
        public int|array|null $tenant_id,
        public int|array|null $courses,
        public int|array|null $groups,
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
            password_confirmation: $data['password_confirmation'] ?? null,
            role: self::checkAndReturnRoleName($data["role"] ?? null),
            user_doc: $data['user_doc'] ?? null,
            professional_register: $data["professional_register"] ?? null,
            is_contact_public: $data["is_contact_public"] ?? null,
            phone: $data['phone'] ?? null,
            customer_id: $data['customer_id'] ?? null,
            tenant_id: $data["tenant_id"] ?? null,
            courses: $data['courses'] ?? null,
            groups: $data['groups'] ?? null,
            instructor_id: $data["instructor_id"] ?? null,
            voucher: $data['voucher'] ?? null,
            signature: $data['signature'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
            'role' => $this->role,
            'user_doc' => $this->user_doc,
            'professional_register' => $this->professional_register,
            'is_contact_public' => $this->is_contact_public,
            'phone' => $this->phone,
            'customer_id' => $this->customer_id,
            'tenant_id' => $this->tenant_id,
            'courses' => $this->courses,
            'groups' => $this->groups,
            'instructor_id' => $this->instructor_id,
            'voucher' => $this->voucher,
            'signature' => $this->signature,
            'perPage' => $this->perPage,
            'orderColumn' => $this->orderColumn,
            'orderDirection' => $this->orderDirection,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    private static function checkAndReturnRoleName(mixed $value): RoleNames|array|null
    {
        if (is_string($value)) {
            $value = RoleNames::tryFrom($value);
        }
        return $value;
    }

    private static function setDateRange(array $dateRange): array{
        return [
            Carbon::parse($dateRange[0])->startOfDay()->format("Y-m-d H:i:s"),
            Carbon::parse($dateRange[1])->endOfDay()->format("Y-m-d H:i:s")
        ];
    }
}
