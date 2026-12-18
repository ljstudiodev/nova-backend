<?php

namespace App\Repositories\Implementation;

use App\Models\SocialAccount;
use App\Models\User;
use App\Repositories\Contracts\SocialAccountRepositoryInterface;

class SocialAccountRepository implements SocialAccountRepositoryInterface
{
    public function __construct(private SocialAccount $socialAccountModel){}

    public function findByProvider(string $provider, string $providerId): ?SocialAccount
    {
        return $this->socialAccountModel
            ->with('user')
            ->where('provider', $provider)
            ->where('provider_id', $providerId)
            ->first();
    }

    public function findByUserAndProvider(User $user, string $provider): ?SocialAccount
    {
        return $this->socialAccountModel
            ->where('user_id', $user->id)
            ->where('provider', $provider)
            ->first();
    }

    public function link(User $user, string $provider, string $providerId, ?string $providerEmail): SocialAccount
    {
        return $this->socialAccountModel->create([
            'user_id' => $user->id,
            'provider' => $provider,
            'provider_id' => $providerId,
            'provider_email' => $providerEmail,
        ]);
    }
}
