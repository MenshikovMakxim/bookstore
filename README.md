# Реєстр міфічних створінь (Cryptid Registry)

Навчальний проєкт на Laravel 13, присвячений реєстру криптидів — міфічних створінь
на кшталт Бігфута, Лох-Неського чудовиська, Чупакабри та Мотмана.

Головна сторінка проєкту — це реєстр: можна додавати нових криптидів, редагувати їх,
видаляти, завантажувати зображення та переглядати останні 10 записів із бази даних.
Достовірність кожного свідчення розраховується автоматично.

Детальний опис модуля: [docs/cryptids-report.md](docs/cryptids-report.md).

## Можливості

- Створення, перегляд, редагування та видалення криптидів (повний CRUD).
- Завантаження зображень: JPG, PNG або WebP до 4 МБ.
- Зберігання файлів на диску `public` через Laravel Storage.
- Автоматична заміна старого зображення під час редагування.
- Видалення файлу зображення разом із записом.
- Валідація форми через Form Request.
- Бізнес-валідація: заборона дубліката назви в тій самій локації.
- Автоматичний розрахунок `credibility_score` (рівня достовірності).
- Список останніх 10 записів на головній сторінці.
- Українська та англійська локалізації інтерфейсу.
- Feature-тести на CRUD, валідацію та роботу з файлами.

## Стек

Laravel 13 · PHP 8.3+ · MySQL 8.4 · Laravel Sail · Blade · Tailwind CDN · Pest · Eloquent Storage

Модуль криптидів не потребує Vite-збірки: Tailwind підключається через CDN безпосередньо
у Blade-шаблоні.

## Швидкий старт

Потрібні Docker і PHP/Composer на хості.

```bash
cp .env.example .env
composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link
```

Після запуску відкрийте <http://localhost>.

`storage:link` обов’язковий: він створює `public/storage`, через який браузер отримує
завантажені зображення.

## Адреси

| Що | Адреса |
|---|---|
| Реєстр криптидів (головна) | <http://localhost> |
| Старий URL реєстру | <http://localhost/cryptids> → редірект на `/` |
| Книжкова головна проєкту | <http://localhost/home> |
| Mailpit | <http://localhost:8025> |
| MySQL з хоста | `127.0.0.1:3307`, користувач `sail` / `password` |

## Маршрути

| Метод | URL | Назва | Дія |
|---|---|---|---|
| GET | `/` | `cryptids.index` | Список + форма створення |
| POST | `/cryptids` | `cryptids.store` | Зберегти нового криптида |
| GET | `/cryptids/{cryptid}/edit` | `cryptids.edit` | Форма редагування |
| PUT/PATCH | `/cryptids/{cryptid}` | `cryptids.update` | Оновити запис |
| DELETE | `/cryptids/{cryptid}` | `cryptids.destroy` | Видалити запис |
| GET | `/cryptids` | — | Редірект на `/` |

## Як працює створення запису

```text
Форма
  -> StoreCryptidRequest        перевіряє поля та файл
  -> CryptidController@store
  -> CryptidService::create()
       -> CryptidValidator      перевіряє дублікат назви + локації
       -> зберігає зображення на диск public
       -> обчислює credibility_score
       -> Cryptid::create()
  -> redirect на головну
       -> flash-повідомлення
       -> блок «Щойно створений запис»
```

Контролер залишається тонким: він приймає запит, викликає сервіс і повертає відповідь.
Бізнес-логіка живе у сервісі та валідаторі.

## Основні файли

| Призначення | Файл |
|---|---|
| Міграція таблиці | `database/migrations/2026_12_02_100000_create_cryptids_table.php` |
| Міграція зображень | `database/migrations/2026_12_02_100100_add_image_path_to_cryptids_table.php` |
| Модель | `app/Models/Cryptid.php` |
| Маршрути | `routes/web.php` |
| Form Request (створення) | `app/Http/Requests/StoreCryptidRequest.php` |
| Form Request (оновлення) | `app/Http/Requests/UpdateCryptidRequest.php` |
| Бізнес-валідатор | `app/Validators/CryptidValidator.php` |
| Сервіс | `app/Services/CryptidService.php` |
| Контролер | `app/Http/Controllers/CryptidController.php` |
| Сторінка списку | `resources/views/cryptids/index.blade.php` |
| Сторінка редагування | `resources/views/cryptids/edit.blade.php` |
| Спільна форма | `resources/views/cryptids/_form.blade.php` |
| Переклади | `lang/uk/ui.php`, `lang/en/ui.php` |

## Модель даних

Таблиця `cryptids`:

| Поле | Тип | Призначення |
|---|---|---|
| `id` | bigint | Ідентифікатор |
| `name` | string | Назва криптида |
| `location` | string | Локація спостереження |
| `image_path` | string, nullable | Шлях до зображення на диску `public` |
| `danger_level` | tiny integer | Рівень небезпеки від 1 до 10 |
| `credibility_score` | integer | Розрахована достовірність |
| `created_at`, `updated_at` | timestamps | Дати створення й оновлення |

Складений унікальний індекс `(name, location)` додатково захищає від дублікатів на рівні
бази даних.

## Валідація

Поля форми:

| Поле | Правила |
|---|---|
| `name` | `required`, `string`, `max:255` |
| `location` | `required`, `string`, `max:255` |
| `danger_level` | `required`, `integer`, `between:1,10` |
| `image` | `nullable`, `image`, `mimes:jpg,jpeg,png,webp`, `max:4096` |

Після базової валідації `CryptidValidator` перевіряє бізнес-правило: криптид із такою
самою назвою в тій самій локації вже не може бути доданий. Під час редагування поточний
запис виключається з перевірки, тому збереження без зміни назви працює коректно.

## Розрахунок достовірності

`credibility_score` не вводиться вручну. Сервіс обчислює його за формулою:

```text
score = 100 - (danger_level * 7) + довжина(name) + довжина(location)
credibility_score = clamp(score, 1, 100)
```

Логіка:

- чим небезпечніше створіння, тим нижча достовірність свідчення;
- детальніша назва й локація трохи підвищують оцінку;
- результат завжди лежить у межах 1–100.

Приклад для Бігфута (`danger_level = 6`, `Бігфут` — 6 символів, `Ліси Північної Америки`
— 22 символи):

```text
100 - 42 + 6 + 22 = 86
```

## Зображення та Storage

- Форма має `enctype="multipart/form-data"` і поле `image` типу `file`.
- Файл зберігається у `storage/app/public/cryptids/`.
- У базі зберігається лише відносний шлях, наприклад `cryptids/bigfoot.jpg`.
- Публічний URL формує модель:

```php
public function imageUrl(): ?string
{
    return $this->image_path
        ? Storage::disk('public')->url($this->image_path)
        : null;
}
```

- Під час редагування новий файл замінює старий.
- Під час видалення криптида файл також видаляється з диска.

## Тести та стиль коду

```bash
./vendor/bin/sail test
./vendor/bin/sail test tests/Feature/Cryptids/CryptidCrudTest.php
./vendor/bin/sail pint
```

Тести покривають створення, редагування, видалення, дублікати, завантаження зображень,
заміну файлу та очищення файлу під час видалення.

## Локалізація

- `APP_LOCALE=uk`, `APP_FALLBACK_LOCALE=en`, `APP_FAKER_LOCALE=uk_UA`.
- Тексти інтерфейсу — у `lang/{uk,en}/ui.php`, у шаблонах — лише `__()`.
- Код, ідентифікатори та коментарі — англійською.

## Корисні команди

```bash
./vendor/bin/sail up -d
./vendor/bin/sail down
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail artisan route:list --name=cryptids
./vendor/bin/sail artisan tinker
```

Історичні книжкові сторінки проєкту залишилися доступними, але головна тема цього README —
реєстр міфічних створінь.
