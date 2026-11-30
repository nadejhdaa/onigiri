# Commerce Menu Importer

Кастомный Drush-импортёр для Drupal Commerce 11. Ожидает bundles `default` у товара и вариации, словарь `category`, поле `field_images` на вариации, поле `field_kbzhu` на вариации и магазин по умолчанию.

## Установка

Скопируйте папку `commerce_menu_importer` в `web/modules/custom/`, затем:

```bash
ddev drush en commerce_menu_importer -y
ddev drush cr
```

## Проверка CSV без записи в базу

```bash
ddev drush commerce-menu:import /var/www/html/catalog.csv --dry-run
```

## Импорт

```bash
ddev drush commerce-menu:import /var/www/html/catalog.csv
```

Путь должен существовать внутри контейнера. Если CSV находится в корне Drupal-проекта, используйте `catalog.csv`.

## CSV

Ожидаются заголовки: `category_path,title,sku,description,price_rub,weight_g,pieces,currency_code,published,image_path,kbju`.

- `category_path` — название термина словаря `category`; при отсутствии термин создаётся.
- `title` — название товара.
- `sku` — уникальный SKU вариации; поиск существующей вариации выполняется по SKU.
- `description` — описание товара.
- `price_rub` — цена вариации.
- `weight_g` — вес вариации в граммах.
- `currency_code` — например, `RUB`.
- `published` — `0` или `1`; в черновом каталоге рекомендуется `0`.
- `image_path` — ID или UUID существующей Media-сущности bundle `image`; несколько значений разделяются `|`. Путь к файлу сам по себе не является Media ID.
- `kbju` — необязательная строка, например `protein=10;fat=5;carb=20;energy=180`. Не заполняйте без подтверждённых данных.

`field_kbzhu` на вариации использует ключи `protein`, `fat`, `carb`, `energy`. Поле товара `field_kbju` не заполняется. Пустые `image_path` и `kbju` не перезаписывают уже существующие значения.

Перед первым реальным запуском сделайте резервную копию базы и проверьте импорт на копии сайта. Этот пакет подготовлен по присланной конфигурации, но не запускался в вашем DDEV-проекте. `--dry-run` проверяет CSV и SKU, но не тестирует сохранение Commerce-сущностей.
