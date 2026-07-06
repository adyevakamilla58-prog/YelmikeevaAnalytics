# WB Sync

Проект на Laravel для загрузки данных из WB API в локальную MySQL БД.

## Что реализовано

- Загрузка данных по эндпоинтам `/api/orders`, `/api/sales`, `/api/stocks`, `/api/incomes`
- Поддержка пагинации и обновления существующих записей по уникальному ключу
- Миграции для таблиц `orders`, `sales`, `stocks`, `incomes`
- Команда Artisan: `php artisan api:sync`

## Доступы к API

- Хост: http://109.73.206.144:6969
- Ключ: E6kUTYrYwZq2tN4QEtyzsbEBk3ie

## Доступы к БД

- Хост: MySQL-8.4
- Порт: 3306
- База: wb_data
- Пользователь: root
- Пароль: пустой
- Таблицы: `orders`, `sales`, `stocks`, `incomes`

## Запуск

```bash
php artisan migrate
php artisan api:sync --date-from=2024-01-01 --date-to=2026-07-06 --page-size=500
```

## Примечания

- Для `stocks` используется только `dateFrom`; `dateTo` не требуется.
- Команда поддерживает параметры `--date-from`, `--date-to`, `--page-size`, `--limit`.
- Для ограничения объёма выгрузки можно передать `--limit=100`.
