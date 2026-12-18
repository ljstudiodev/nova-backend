<?php

namespace App\Services\Contracts;

use App\DTO\Response\AuthResponseDTO;
use App\DTO\Service\User\UserServiceDTO;
use App\Models\User;
use Symfony\Component\HttpFoundation\RedirectResponse;

interface SocialAuthServiceInterface
{
    /** Redireciona o navegador para o consentimento do provider (stateless). */
    public function redirect(string $provider): RedirectResponse;

    /**
     * Processa o retorno do provider e devolve um código de uso único (curta duração)
     * que o frontend troca por {@see exchange()}.
     *
     * @throws \DomainException com o motivo (email_not_verified, email_not_available, ambiguous_account, account_exists)
     */
    public function handleCallback(string $provider): string;

    /**
     * Troca o código de uso único.
     * - ['status' => 'authenticated', 'auth' => AuthResponseDTO]
     * - ['status' => 'registration_required', 'registration_token', 'name', 'email']
     */
    public function exchange(string $code): array;

    /**
     * Inicia o vínculo de uma conta social a um usuário logado.
     * Devolve a URL do provider (com um `state` ligado ao usuário) para o frontend navegar.
     */
    public function startLink(User $user, string $provider): string;

    /** O `state` devolvido pelo provider pertence a um vínculo iniciado por {@see startLink()}? */
    public function hasLinkIntent(string $state): bool;

    /**
     * Callback em modo vínculo: devolve um código de uso único (60s) para o frontend confirmar
     * com o JWT do usuário em {@see confirmLink()}. Nada é vinculado ainda.
     *
     * @throws \DomainException com o motivo (link_invalid, account_already_linked, provider_already_linked)
     */
    public function handleLinkCallback(string $provider, string $state): string;

    /**
     * Conclui o vínculo. Exige que o usuário autenticado seja o mesmo que iniciou o vínculo
     * (evita que um terceiro vincule a identidade da vítima à conta dele - CSRF).
     */
    public function confirmLink(User $user, string $provider, string $code): void;

    /** Conclui o cadastro de um e-mail ainda inexistente com os dados que faltam. */
    public function completeRegistration(string $registrationToken, UserServiceDTO $dto): AuthResponseDTO;
}
