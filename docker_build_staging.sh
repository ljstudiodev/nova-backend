#!/bin/bash
set -e

# Configurações
DEPLOY_PATH="/var/www/nova/nova_backend"
DOCKER_IMAGE_NAME_TEST="nova_backend_test_$(date +%Y%m%d%H%M%S)"
DOCKER_IMAGE_NAME="nova_backend_$(date +%Y%m%d%H%M%S)"
CONTAINER_NAME="nova_api"
COMPOSE_FILE="$DEPLOY_PATH/docker-compose.app.yml"
NETWORK_NAME="nova_staging"
EXTERNAL_CONTAINER="nova_web"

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

echo "Feito! Network '$NETWORK_NAME' criada com sucesso."

if docker ps -a --format '{{.Names}}' | grep -Fxq "$EXTERNAL_CONTAINER"; then
  if docker inspect -f '{{json .NetworkSettings.Networks}}' "$EXTERNAL_CONTAINER" | grep -q "\"$NETWORK_NAME\""; then
    echo "Container '$EXTERNAL_CONTAINER' já está na network '$NETWORK_NAME'. Mantendo."
  else
    echo "Container '$EXTERNAL_CONTAINER' encontrado. Conectando na network '$NETWORK_NAME'..."
    docker network connect "$NETWORK_NAME" "$EXTERNAL_CONTAINER"
    echo "✅ Container '$EXTERNAL_CONTAINER' conectado com sucesso."
  fi
else
  echo "⚠️ Container '$EXTERNAL_CONTAINER' não encontrado. Pulando reconexão."
fi

# Gera docker-compose de produção
rm -f "$COMPOSE_FILE"
cat > "$COMPOSE_FILE" <<EOL
version: "3.9"
services:

  redis_nova:
    image: redis:7.4-alpine
    container_name: redis_nova_server
    ports:
      - "6380:6379"
    networks:
      - nova_staging
    volumes:
      - redis_nova_data:/data

  backend:
    image: $DOCKER_IMAGE_NAME
    container_name: "$CONTAINER_NAME"
    volumes:
      - ./.env.staging:/var/www/app/.env
    ports:
      - "127.0.0.1:9061:80"
    networks:
      - nova_staging
    depends_on:
      - redis_nova

networks:
  nova_staging:
    external: true

volumes:
    redis_nova_data:
EOL

# Executa testes sem entrypoint (sem nginx/php-fpm/worker)
echo "Executando testes..."
set +e
docker run --rm \
    --entrypoint "" \
    -w /var/www/app \
    -v "$DEPLOY_PATH/.env.staging:/var/www/app/.env" \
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
    docker-compose -f "$COMPOSE_FILE" up -d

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
