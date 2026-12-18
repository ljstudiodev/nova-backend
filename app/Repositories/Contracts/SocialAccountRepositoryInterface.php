<?php

namespace App\Repositories\Contracts;

use App\Models\SocialAccount;
use App\Models\User;

interface SocialAccountRepositoryInterface
{
    public function findByProvider(string $provider, string $providerId): ?SocialAccount;

    public function findByUserAndProvider(User $user, string $provider): ?SocialAccount;

    public function link(User $user, string $provider, string $providerId, ?string $providerEmail): SocialAccount;
}
