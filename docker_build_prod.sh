#!/bin/bash
set -e

# Configurações
DEPLOY_PATH="/var/www/nova_backend"
DOCKER_IMAGE_NAME_TEST="nova_backend_test_$(date +%Y%m%d%H%M%S)"
DOCKER_IMAGE_NAME="nova_backend_$(date +%Y%m%d%H%M%S)"
CONTAINER_NAME="nova_api"
COMPOSE_FILE="$DEPLOY_PATH/docker-compose.app.yml"
NETWORK_NAME="nova"

echo "➡ Iniciando build da imagem Docker Teste: $DOCKER_IMAGE_NAME_TEST"

cd "$DEPLOY_PATH"

# Build da imagem de teste
docker build --target test -t "$DOCKER_IMAGE_NAME_TEST" .

echo "✅ Imagem de teste criada com sucesso"

if docker network inspect "$NETWORK_NAME" &>/dev/null; then
  echo "Network '$NETWORK_NAME' já existe. Mantendo."
else
  echo "Criando network '$NETWORK_NAME'..."
  docker network create "$NETWORK_NAME"
  echo "Feito! Network '$NETWORK_NAME' criada com sucesso."
fi

# Gera docker-compose de produção
rm -f "$COMPOSE_FILE"
cat > "$COMPOSE_FILE" <<EOL
version: "3.9"
services:

  redis_nova:
    image: redis:7.4-alpine
    container_name: redis_nova_server
    restart: unless-stopped
    ports:
      - "127.0.0.1:6380:6379"
    networks:
      - nova
    volumes:
      - redis_nova_data:/data

  backend:
    image: $DOCKER_IMAGE_NAME
    container_name: "$CONTAINER_NAME"
    restart: unless-stopped
    volumes:
      - ./.env.prod:/var/www/app/.env
    ports:
      - "127.0.0.1:9061:80"
    networks:
      - nova
    depends_on:
      redis_nova:
        condition: service_started
      mysql_nova:
        condition: service_healthy

  mysql_nova:
    image: mysql:8.0
    container_name: mysql_nova_server
    restart: unless-stopped
    environment:
      MYSQL_ROOT_PASSWORD: \${MYSQL_ROOT_PASSWORD}
      MYSQL_DATABASE: \${DB_DATABASE}
      MYSQL_USER: \${DB_USERNAME}
      MYSQL_PASSWORD: \${DB_PASSWORD}
      TZ: America/Sao_Paulo
    command: --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci
    networks:
      - nova
    volumes:
      - mysql_nova_data:/var/lib/mysql
    ports:
      - "127.0.0.1:3307:3306"
    healthcheck:
      test: ["CMD-SHELL", "mysqladmin ping -h 127.0.0.1 -p\$\$MYSQL_ROOT_PASSWORD --silent"]
      interval: 10s
      timeout: 5s
      retries: 10

networks:
  nova:
    external: true

volumes:
    redis_nova_data:
    mysql_nova_data:
EOL

# Executa testes sem entrypoint (sem nginx/php-fpm/worker)
echo "Executando testes..."
set +e
docker run --rm \
    --entrypoint "" \
    -w /var/www/app \
    -v "$DEPLOY_PATH/.env.prod:/var/www/app/.env" \
    "$DOCKER_IMAGE_NAME_TEST" \
    php artisan test 2>&1
TEST_EXIT_CODE=$?
set -e

echo "PHPUnit exit code: $TEST_EXIT_CODE"

if [ $TEST_EXIT_CODE -eq 0 ]; then
    echo "✅ Testes passaram com sucesso!"

    echo "Build da imagem Docker da aplicação"
    docker build --target app -t "$DOCKER_IMAGE_NAME" .

    echo "Removendo containers antigos"
    docker rm -f "$CONTAINER_NAME" || true
    docker rm -f "redis_nova_server" || true

    echo "Criando novo container da aplicação"
    docker compose --env-file "$DEPLOY_PATH/.env.prod" -f "$COMPOSE_FILE" up -d

    echo "Removendo imagem de teste"
    docker rmi "$DOCKER_IMAGE_NAME_TEST"

    echo "Removendo recursos Docker não utilizados"
    docker image prune -a -f
    docker system prune -f

    echo "✅ Processo finalizado com sucesso!"

else
    echo "❌ Testes falharam! Exit code: $TEST_EXIT_CODE"
    echo "Removendo imagem de teste..."
    docker rmi "$DOCKER_IMAGE_NAME_TEST" || true
    exit 1
fi
