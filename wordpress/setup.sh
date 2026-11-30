#!/usr/bin/env bash
# Каменный цветок — «Новый год 2027» на WordPress: установка одной командой.
#   ./setup.sh          — поднять контейнеры, установить WP, тему и контент (повторно — безопасно)
#   ./setup.sh --reset  — подсказка, как начать с нуля
set -euo pipefail
cd "$(dirname "$0")"

if [[ "${1:-}" == "--reset" ]]; then
  echo "Чтобы удалить базу и файлы WP и поставить заново: docker compose down -v && ./setup.sh"
  exit 0
fi

# 1. .env с паролями (создаётся один раз, в git не попадает)
if [[ ! -f .env ]]; then
  gen() { LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c "${1:-24}"; }
  sed -e "s/^DB_PASSWORD=.*/DB_PASSWORD=$(gen)/" \
      -e "s/^DB_ROOT_PASSWORD=.*/DB_ROOT_PASSWORD=$(gen)/" \
      -e "s/^WP_ADMIN_PASSWORD=.*/WP_ADMIN_PASSWORD=$(gen 16)/" env.example > .env
  echo "Создан .env (пароли сгенерированы)"
fi
set -a; source .env; set +a

wp() { docker compose run --rm -T cli wp "$@"; }

# 2. Контейнеры
docker compose up -d db wordpress mailpit

echo -n "Жду WordPress"
for i in $(seq 1 90); do
  if docker compose exec -T wordpress test -f /var/www/html/wp-config.php 2>/dev/null; then echo " — готов"; break; fi
  echo -n "."; sleep 2
  [[ $i == 90 ]] && { echo; echo "WordPress не поднялся, смотрите: docker compose logs wordpress"; exit 1; }
done

# 3. Установка
if ! wp core is-installed >/dev/null 2>&1; then
  wp core install --url="$WP_URL" --title="$WP_TITLE" \
    --admin_user="$WP_ADMIN_USER" --admin_password="$WP_ADMIN_PASSWORD" --admin_email="$WP_ADMIN_EMAIL" --skip-email
  wp language core install ru_RU --activate || echo "Русский язык не скачался (нет интернета?) — можно поставить позже в Настройках"
fi
wp theme activate kamenniy-cvetok
wp eval-file /import/import.php
wp rewrite flush --hard >/dev/null 2>&1 || true

echo
echo "Готово:"
echo "  Сайт:    $WP_URL"
echo "  Админка: $WP_URL/wp-admin  (логин и пароль — в wordpress/.env: WP_ADMIN_USER / WP_ADMIN_PASSWORD)"
echo "  Письма:  http://localhost:${MAILPIT_PORT:-8091}  (Mailpit — сюда приходят заявки с формы)"
