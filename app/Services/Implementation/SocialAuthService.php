<?php

namespace App\Services\Implementation;

use App\DTO\Repository\Preference\UserHasPreferenceRepositoryDTO;
use App\DTO\Repository\User\UserRepositoryDTO;
use App\DTO\Repository\User\UserRolesRepositoryDTO;
use App\DTO\Response\AuthResponseDTO;
use App\DTO\Service\User\UserServiceDTO;
use App\Enums\RoleNames;
use App\Events\SubscriptionUserCreateEvent;
use App\Models\User;
use App\Repositories\Contracts\PreferenceRepositoryInterface;
use App\Repositories\Contracts\SocialAccountRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Contracts\SocialAuthServiceInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class SocialAuthService implements SocialAuthServiceInterface
{
    /**
     * driver:       nome do driver no Socialite.
     * trusts_email: o provider garante que o e-mail é do usuário (Google envia email_verified).
     *               A Microsoft não garante (em contas corporativas o e-mail pode ser forjado - nOAuth),
     *               então ali nunca se vincula por e-mail nem se marca o e-mail como verificado.
     */
    private const PROVIDERS = [
        'google' => ['driver' => 'google', 'trusts_email' => true],
        'microsoft' => ['driver' => 'azure', 'trusts_email' => false],
    ];
    private const CODE_TTL_SECONDS = 60;
    private const REGISTRATION_TTL_SECONDS = 900;
    private const LINK_INTENT_TTL_SECONDS = 600;

    public function __construct(
        private UserRepositoryInterface $userRepository,
        private SocialAccountRepositoryInterface $socialAccountRepository,
        private PreferenceRepositoryInterface $preferenceRepository,
    ){}

    public function redirect(string $provider): RedirectResponse
    {
        return Socialite::driver($this->config($provider)['driver'])->stateless()->redirect();
    }

    public function handleCallback(string $provider): string
    {
        $config = $this->config($provider);
        $socialUser = Socialite::driver($config['driver'])->stateless()->user();

        $email = $this->resolveEmail($provider, $socialUser);
        $providerId = (string) $socialUser->getId();

        $payload = DB::transaction(function () use ($provider, $config, $socialUser, $email, $providerId) {
            $account = $this->socialAccountRepository->findByProvider($provider, $providerId);

            if ($account) {
                return ['status' => 'authenticated', 'user_id' => $account->user_id];
            }

            $users = $this->userRepository->getUsersByEmail($email);

            if ($users->isNotEmpty() && !$config['trusts_email']) {
                throw new \DomainException('account_exists');
            }

            if ($users->count() > 1) {
                throw new \DomainException('ambiguous_account');
            }

            if ($users->count() === 1) {
                $user = $users->first();
                $this->socialAccountRepository->link($user, $provider, $providerId, $email);

                if (!$user->hasVerifiedEmail()) {
                    $user->markEmailAsVerified();
                }

                return ['status' => 'authenticated', 'user_id' => $user->id];
            }

            return [
                'status' => 'registration_required',
                'social' => [
                    'provider' => $provider,
                    'id' => $providerId,
                    'email' => $email,
                    'name' => $socialUser->getName() ?: $email,
                ],
            ];
        });

        $code = Str::random(48);
        Cache::put($this->codeKey($code), $payload, self::CODE_TTL_SECONDS);

        return $code;
    }

    public function exchange(string $code): array
    {
        // pull: uso único
        $payload = Cache::pull($this->codeKey($code));

        if (!$payload) {
            throw new UnauthorizedHttpException('Unauthorized', 'Invalid or expired code');
        }

        if ($payload['status'] === 'authenticated') {
            $user = $this->userRepository->simpleGetUserById($payload['user_id']);

            return ['status' => 'authenticated', 'auth' => $this->issueToken($user)];
        }

        $registrationToken = Str::random(48);
        Cache::put($this->registrationKey($registrationToken), $payload['social'], self::REGISTRATION_TTL_SECONDS);

        return [
            'status' => 'registration_required',
            'registration_token' => $registrationToken,
            'name' => $payload['social']['name'],
            'email' => $payload['social']['email'],
        ];
    }

    public function startLink(User $user, string $provider): string
    {
        $driver = $this->config($provider)['driver'];

        $state = Str::random(48);
        Cache::put($this->linkIntentKey($state), ['user_id' => $user->id, 'provider' => $provider], self::LINK_INTENT_TTL_SECONDS);

        // Em modo stateless o Socialite não gera state; passamos o nosso como parâmetro da URL
        return Socialite::driver($driver)->stateless()->with(['state' => $state])->redirect()->getTargetUrl();
    }

    public function hasLinkIntent(string $state): bool
    {
        return Cache::has($this->linkIntentKey($state));
    }

    public function handleLinkCallback(string $provider, string $state): string
    {
        $config = $this->config($provider);

        // pull: o state só vale uma vez
        $intent = Cache::pull($this->linkIntentKey($state));

        if (!$intent || $intent['provider'] !== $provider) {
            throw new \DomainException('link_invalid');
        }

        $socialUser = Socialite::driver($config['driver'])->stateless()->user();
        $providerId = (string) $socialUser->getId();

        try {
            $email = $this->resolveEmail($provider, $socialUser);
        } catch (\DomainException) {
            // No vínculo o e-mail é só informativo
            $email = null;
        }

        $user = $this->userRepository->simpleGetUserById($intent['user_id']);
        $this->assertLinkable($user, $provider, $providerId);

        $code = Str::random(48);
        Cache::put($this->linkCodeKey($code), [
            'user_id' => $user->id,
            'provider' => $provider,
            'id' => $providerId,
            'email' => $email,
        ], self::CODE_TTL_SECONDS);

        return $code;
    }

    public function confirmLink(User $user, string $provider, string $code): void
    {
        $this->config($provider);

        $payload = Cache::pull($this->linkCodeKey($code));

        if (!$payload || $payload['provider'] !== $provider) {
            throw new UnauthorizedHttpException('Unauthorized', 'Invalid or expired code');
        }

        if ((int) $payload['user_id'] !== (int) $user->id) {
            throw new AuthorizationException('This link was not started by the authenticated user');
        }

        try {
            $this->assertLinkable($user, $provider, $payload['id']);
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['code' => [$e->getMessage()]]);
        }

        if (!$this->socialAccountRepository->findByProvider($provider, $payload['id'])) {
            $this->socialAccountRepository->link($user, $provider, $payload['id'], $payload['email']);
        }
    }

    /**
     * @throws \DomainException account_already_linked | provider_already_linked
     */
    private function assertLinkable(User $user, string $provider, string $providerId): void
    {
        $existing = $this->socialAccountRepository->findByProvider($provider, $providerId);

        if ($existing && (int) $existing->user_id !== (int) $user->id) {
            throw new \DomainException('account_already_linked');
        }

        $own = $this->socialAccountRepository->findByUserAndProvider($user, $provider);

        if ($own && $own->provider_id !== $providerId) {
            throw new \DomainException('provider_already_linked');
        }
    }

    public function completeRegistration(string $registrationToken, UserServiceDTO $dto): AuthResponseDTO
    {
        $social = Cache::get($this->registrationKey($registrationToken));

        if (!$social) {
            throw new UnauthorizedHttpException('Unauthorized', 'Invalid or expired registration token');
        }

        $trusted = $this->config($social['provider'])['trusts_email'];

        $user = DB::transaction(function () use ($social, $dto, $trusted) {
            // Conta já vinculada entre a troca do código e agora (ex.: clique duplo)
            if ($this->socialAccountRepository->findByProvider($social['provider'], $social['id'])) {
                throw new UnauthorizedHttpException('Unauthorized', 'Social account already registered');
            }

            $dtoRepository = UserRepositoryDTO::fromArray([
                'name' => $social['name'],
                'email' => $social['email'],
                // Conta sem senha local: o usuário pode definir uma via "esqueci a senha"
                'password' => Str::random(40),
                'user_doc' => $dto->user_doc,
                'phone' => $dto->phone,
                'tenant_id' => $dto->tenant_id,
                'customer_id' => $dto->customer_id,
                'role' => RoleNames::STUDENT->value,
            ]);

            $user = $this->userRepository->create($dtoRepository);

            if ($trusted) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $this->userRepository->createUserRoles($user, UserRolesRepositoryDTO::fromArray(RoleNames::STUDENT->value));
            $this->socialAccountRepository->link($user, $social['provider'], $social['id'], $social['email']);

            SubscriptionUserCreateEvent::dispatch($user);

            // E-mail não garantido pelo provider: segue o fluxo normal de verificação por e-mail
            if (!$trusted) {
                event(new Registered($user));
            }

            return $user;
        });

        Cache::forget($this->registrationKey($registrationToken));

        return $this->issueToken($user);
    }

    private function config(string $provider): array
    {
        return self::PROVIDERS[$provider] ?? throw new NotFoundHttpException('Unknown provider');
    }

    private function resolveEmail(string $provider, SocialiteUser $socialUser): string
    {
        if ($provider === 'google') {
            $verified = filter_var($socialUser->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

            // Sem e-mail verificado pelo Google não dá pra vincular/criar conta com segurança
            if (!$socialUser->getEmail() || !$verified) {
                throw new \DomainException('email_not_verified');
            }

            return $socialUser->getEmail();
        }

        // Microsoft: prefere o e-mail real (mail); userPrincipalName pode nem ser um e-mail de verdade
        $email = $socialUser->user['mail'] ?? $socialUser->getEmail();

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \DomainException('email_not_available');
        }

        return $email;
    }

    private function issueToken(User $user): AuthResponseDTO
    {
        $token = Auth::guard('api')->login($user);

        $hasPreferences = $this->preferenceRepository->userHasPreferences(
            UserHasPreferenceRepositoryDTO::fromInt($user->id)
        );

        return AuthResponseDTO::fromLogin($token, $hasPreferences, $user->id);
    }

    private function codeKey(string $code): string
    {
        return 'social_auth:code:' . hash('sha256', $code);
    }

    private function linkIntentKey(string $state): string
    {
        return 'social_auth:link_intent:' . hash('sha256', $state);
    }

    private function linkCodeKey(string $code): string
    {
        return 'social_auth:link_code:' . hash('sha256', $code);
    }

    private function registrationKey(string $token): string
    {
        return 'social_auth:registration:' . hash('sha256', $token);
    }
}
