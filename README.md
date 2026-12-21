# Nova Backend: base SaaS em Laravel 12

API REST que serve como **esqueleto SaaS para futuros projetos**. A ideia é não começar do zero: autenticação, permissões, tenants, pagamentos, armazenamento de arquivos, testes e deploy já estão montados, seguindo boas práticas e uma arquitetura limpa em camadas.

O código traz módulos de uma plataforma de ensino (cursos, trilhas, exames, certificados e conquistas). Eles servem como implementação de referência: em um novo projeto, mantenha o núcleo e substitua o domínio.

## Stack

| Item | Tecnologia |
|---|---|
| Linguagem e framework | PHP 8.2+ (imagem Docker com 8.3) e Laravel 12 |
| Banco de dados | MySQL 8 (SQLite nos testes) |
| Cache e filas | Redis |
| Autenticação | JWT (`tymon/jwt-auth`) e login social Google/Microsoft (Socialite) |
| Autorização | `spatie/laravel-permission` e Policies |
| Armazenamento | Azure Blob Storage |
| Documentação da API | Swagger/OpenAPI (`l5-swagger`) |
| PDF | `laravel-dompdf` |
| Testes e estilo | PHPUnit 11 e Laravel Pint |

## Arquitetura

Cada requisição atravessa camadas com uma responsabilidade cada:

```
Route → Middleware → FormRequest → Controller
                                       │ Service DTO
                                       ▼
                                    Service ──► Validator (regras de negócio)
                                       │    └─► Action (operação específica)
                                       │ Repository DTO
                                       ▼
                                   Repository → Model (Eloquent)
                                       │
Resposta JSON ◄── API Resource ◄───────┘
```

| Camada | Pasta | Responsabilidade |
|---|---|---|
| Request | `app/Http/Requests` | Validar o formato da entrada |
| Controller | `app/Http/Controllers` | Orquestrar a requisição, sem regra de negócio |
| DTO | `app/DTO` | Transportar dados tipados entre camadas |
| Service | `app/Services` | Casos de uso e regras de negócio |
| Validator | `app/Validators`, `app/Rules` | Validações de domínio |
| Action | `app/Actions` | Operações isoladas e reutilizáveis |
| Repository | `app/Repositories` | Acesso a dados |
| Resource | `app/Http/Resources` | Formato da resposta |
| Policy | `app/Policies` | Permissão sobre cada recurso |

Services, Repositories e Actions são separados em `Contracts/` (interfaces) e `Implementation/`. As ligações ficam em [`ServiceBindingProvider`](app/Providers/ServiceBindingProvider.php), de modo que as camadas dependem de abstrações, não de classes concretas.

O endpoint `GET /api/countries` é o exemplo mais curto para entender o fluxo: `CountryController` → `CountryService` → `CountryRepository`.

## O que já vem pronto

**Núcleo reaproveitável**

- Cadastro, login, verificação de e-mail e recuperação de senha
- JWT com renovação deslizante e login social (Google e Microsoft)
- Usuários, papéis, grupos, tenants, entidades e clientes
- Pagamentos via Getnet (cartão com 3DS, Pix, boleto), webhooks e assinaturas
- Emissão de NFS-e via Notaas
- Upload para o Azure Blob com URLs SAS
- Rate limiting para rotas públicas e autenticadas
- Exceções da API gravadas no banco (`/api/api-exceptions/list`)
- Detecção de N+1: lazy loading bloqueado fora de produção e registrado em log na produção
- Health check em `/up`

**Domínio de exemplo**

Cursos, aulas, trilhas, treinamentos, exames, certificados, conquistas, newsletters, preferências, lista de desejos e dashboard.

## Começando

Requisitos: PHP 8.2+, Composer, MySQL e Redis.

> **Observação:** este é um backend só de API, sem `package.json`. Os scripts `composer setup` e `composer dev`, herdados do Laravel, chamam `npm` e falham nas etapas de front-end. Use os comandos abaixo.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

O `.env.example` vem com os valores em branco. Preencha ao menos:

- `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `FRONTEND_URL`
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `CACHE_STORE`, `QUEUE_CONNECTION`, `SESSION_DRIVER`, `REDIS_HOST`, `REDIS_PORT`, `REDIS_CLIENT`
- `AUTH_GUARD`

Azure, e-mail, Google e Microsoft só são necessários para as funcionalidades correspondentes.

Depois, crie o banco e suba a aplicação:

```bash
php artisan migrate
php artisan db:seed
php artisan serve
```

Em outros terminais, rode o worker de filas e o agendador:

```bash
php artisan queue:work
php artisan schedule:work
```

### Seeders

- `php artisan db:seed`: dados essenciais (tabelas base, usuário inicial e papéis)
- `php artisan db:seed --class=DevelopmentSeeder`: dados fictícios para desenvolvimento

> ⚠️ O usuário inicial é criado por `database/seeders/v_100/CreateFirstUser.php` com credenciais fixas. Altere-as antes de qualquer ambiente exposto.

## Documentação da API

```bash
php artisan l5-swagger:generate
```

Acesse `/api/documentation`. A rota não tem middleware de proteção por padrão; restrinja o acesso em produção se necessário.

## Testes e estilo de código

```bash
php artisan test
vendor/bin/pint
```

Os testes ficam em `tests/Unit` e `tests/Feature` e usam SQLite.

## Deploy com Docker

O [`Dockerfile`](Dockerfile) tem os estágios `test` e `app`, com Nginx, PHP-FPM, worker de filas e agendador gerenciados pelo Supervisor. Na inicialização, o `entrypoint.sh` executa as migrations.

Os scripts `docker_build_staging.sh` e `docker_build_prod.sh` geram o `docker-compose` e publicam o ambiente. Eles têm caminhos, portas e nomes de containers fixos.

## Usando como base para um novo projeto

1. Copie o repositório e inicie um histórico Git novo.
2. Troque nomes, portas e caminhos nos scripts de deploy e no `nginx.conf`.
3. Remova os módulos de domínio que não usar: rotas, controllers, requests, resources, DTOs, services, repositories, models, policies, migrations, seeders, testes e os bindings no `ServiceBindingProvider`.
4. Troque o usuário inicial e ajuste os papéis (`app/Enums/RoleNames.php`).
5. Para um novo módulo, siga o fluxo de camadas acima, registre os bindings e escreva os testes.
