<?php

namespace App\Services\Implementation;

use App\Actions\Contracts\SubscriptionManagementActionInterface;
use App\DTO\Repository\Preference\UserHasPreferenceRepositoryDTO;
use App\DTO\Repository\User\UserCoursesRepositoryDTO;
use App\DTO\Repository\User\UserGroupsRepositoryDTO;
use App\DTO\Repository\User\UserRepositoryDTO;
use App\DTO\Repository\User\UserRolesRepositoryDTO;
use App\DTO\Response\AuthResponseDTO;
use App\DTO\Service\User\UserServiceDTO;
use App\Enums\RoleNames;
use App\Enums\RulesToValidators\CrudRules;
use App\Events\SubscriptionUserCreateEvent;
use App\Models\User;
use App\Repositories\Contracts\PreferenceRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Contracts\AuthServiceInterface;
use App\Validators\User\UserValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class AuthService implements AuthServiceInterface
{

    private UserRepositoryInterface $userRepository;
    private UserValidator $userValidator;
    private PreferenceRepositoryInterface $preferenceRepository;

    public function __construct(
        UserRepositoryInterface $userRepository,
        PreferenceRepositoryInterface $preferenceRepository,
        UserValidator $userValidator,
    ){
        $this->userRepository = $userRepository;
        $this->userValidator = $userValidator;
        $this->preferenceRepository = $preferenceRepository;
    }

    public function register(UserServiceDTO $dtoService): User
    {
        $this->userValidator->validate(CrudRules::CREATE, $dtoService);

        $dtoRepository = UserRepositoryDTO::fromArray($dtoService->toArray());

        return DB::transaction(function () use ($dtoRepository, $dtoService) {
            $user = $this->userRepository->create($dtoRepository);

            if ($dtoService->role) {
                $this->userRepository->createUserRoles($user, UserRolesRepositoryDTO::fromArray($dtoService->role->value));
            }

            if ($dtoService->courses !== null) {
                $this->userRepository->syncUserCourses($user, UserCoursesRepositoryDTO::fromArray($dtoService->courses));
            }

            if ($dtoService->groups !== null) {
                $this->userRepository->syncUserGroups(
                    $user,
                    UserGroupsRepositoryDTO::fromArray($dtoService->groups)
                );
            }

            SubscriptionUserCreateEvent::dispatch($user);

            event(new Registered($user));
            return $user;
        });
    }

    public function login(UserServiceDTO $dtoService): ?AuthResponseDTO{

        $token = Auth::attempt([
            'email' => $dtoService->email,
            'password' => $dtoService->password
        ]);

        if (!$token){
            throw new UnauthorizedHttpException('Unauthorized', 401);
        }

        $user = Auth::user();
        $dto = UserHasPreferenceRepositoryDTO::fromInt($user->id);
        $hasPreferences = $this->preferenceRepository->userHasPreferences($dto);

        return AuthResponseDTO::fromLogin($token, $hasPreferences, $user->id);
    }

    public function logout() : Authenticatable
    {
        $user = Auth::user();
        Auth::logout();
        return $user;
    }

    public function refresh(): ?AuthResponseDTO
    {
        $newToken = Auth::refresh();

        if (!$newToken) {
            throw new UnauthorizedHttpException('Unauthorized', 'Token refresh failed');
        }

        return AuthResponseDTO::fromString($newToken);
    }

    public function verify(int $id, string $hash): void{
        $user = $this->userRepository->getUserById($id);

        if (!hash_equals(sha1($user->getEmailForVerification()), $hash)){
            throw new AuthorizationException('Unauthorized');
        }

        if ($user->hasVerifiedEmail()){
            return;
        }

        $user->markEmailAsVerified();
        event(new Verified($user));
    }

    public function resendVerification(UserServiceDTO $dto): void{
        $this->userValidator->validate(CrudRules::GET, $dto);
        $user = $this->userRepository->getUserByEmail($dto->email);

        if (!$user || $user->hasVerifiedEmail()){
            return;
        }

        $user->sendEmailVerificationNotification();
    }
}
