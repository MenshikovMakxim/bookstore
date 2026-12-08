# Модуль «Реєстр міфічних створінь» — звіт

## Мета

Окремий незалежний модуль, який дозволяє додавати криптидів (міфічних створінь) і переглядати
останні 10 записів із бази даних. Модуль не змінює логіку книжкового складу: він має власну
таблицю, модель, маршрути, валідацію, сервіс, контролер і Blade-сторінку.

Сторінка: **`/`** (корінь проєкту). Старий URL `/cryptids` перенаправляє на `/`.

---

## Архітектура: як запит проходить через модуль

### GET `/` — перегляд реєстру

```text
Браузер
  -> Route (routes/web.php)
  -> CryptidController@index
  -> CryptidService::recent(10)
  -> Cryptid (Eloquent)
  -> MySQL: SELECT * FROM cryptids ORDER BY id DESC LIMIT 10
  -> Blade: resources/views/cryptids/index.blade.php
  -> HTML-відповідь
```

### POST `/cryptids` — створення запису

```text
Форма в браузері
  -> Route (POST /cryptids)
  -> StoreCryptidRequest (перевірка полів форми)
  -> CryptidController@store
  -> CryptidService::create()
       -> CryptidValidator (бізнес-перевірка на дублікат)
       -> розрахунок credibility_score
       -> Cryptid::create()
       -> INSERT INTO cryptids
  -> redirect на /
       -> flash-повідомлення status
       -> flash-дані створеного запису created_cryptid
  -> CryptidController@index показує сторінку вже з новим записом
```

Такий поділ означає, що:

- **Route** відповідає лише за те, який URL викликає який метод контролера.
- **Form Request** перевіряє коректність даних форми.
- **Validator** перевіряє бізнес-правила, які не є простими правилами полів.
- **Service** містить сценарій створення запису й розрахунок похідних даних.
- **Controller** тонкий: приймає запит, викликає сервіс, повертає відповідь.
- **Model** описує таблицю та масове присвоєння.
- **Blade** відповідає лише за відображення.

---

## Файли модуля

| Призначення | Файл |
|---|---|
| Міграція таблиці | `database/migrations/2026_12_02_100000_create_cryptids_table.php` |
| Міграція зображень | `database/migrations/2026_12_02_100100_add_image_path_to_cryptids_table.php` |
| Модель | `app/Models/Cryptid.php` |
| Маршрут | `routes/web.php` |
| Form Request (створення) | `app/Http/Requests/StoreCryptidRequest.php` |
| Form Request (оновлення) | `app/Http/Requests/UpdateCryptidRequest.php` |
| Бізнес-валідатор | `app/Validators/CryptidValidator.php` |
| Сервіс | `app/Services/CryptidService.php` |
| Контролер | `app/Http/Controllers/CryptidController.php` |
| Blade-сторінка списку | `resources/views/cryptids/index.blade.php` |
| Blade-сторінка редагування | `resources/views/cryptids/edit.blade.php` |
| Спільна форма | `resources/views/cryptids/_form.blade.php` |
| Переклади | `lang/uk/ui.php`, `lang/en/ui.php` (ключі `ui.cryptids`) |

---

## 1. Міграція та таблиця `cryptids`

Файл: `database/migrations/2026_12_02_100000_create_cryptids_table.php`

Створюється таблиця з полями:

| Поле | Тип | Призначення |
|---|---|---|
| `id` | bigint, primary key | Ідентифікатор запису |
| `name` | string | Назва криптида |
| `location` | string | Локація, де його зустрічали |
| `image_path` | string, nullable | Шлях до зображення на диску `public` |
| `danger_level` | unsigned tiny integer | Рівень небезпеки від 1 до 10 |
| `credibility_score` | integer | Розрахований рівень достовірності |
| `created_at`, `updated_at` | timestamps | Дати створення й оновлення |

Додатково створено складений унікальний індекс:

```php
$table->unique(['name', 'location']);
```

Він захищає від появи двох однакових записів на рівні бази даних навіть у випадку
одночасних запитів. Основна перевірка дубліката все одно виконується у валідаторі, щоб
користувач отримав зрозумілу помилку, а не помилку бази даних.

Міграція вже виконана командою:

```bash
./vendor/bin/sail artisan migrate
```

---

## 2. Модель `Cryptid`

Файл: `app/Models/Cryptid.php`

```php
#[Fillable(['name', 'location', 'image_path', 'danger_level', 'credibility_score'])]
class Cryptid extends Model
{
    protected function casts(): array
    {
        return [
            'danger_level' => 'integer',
            'credibility_score' => 'integer',
        ];
    }
}
```

Що це дає:

- `#[Fillable]` — PHP-атрибут Laravel 13, який визначає поля, дозволені для масового
  присвоєння через `Cryptid::create([...])`. Це захист від mass assignment.
- `casts()` — гарантує, що `danger_level` і `credibility_score` повертаються як `int`,
  навіть якщо драйвер БД повернув їх рядками.

Модель не має зв’язків з книгами чи іншими таблицями, тому модуль повністю незалежний.

---

## 3. Маршрут (Route)

Файл: `routes/web.php`

```php
Route::get('/', [CryptidController::class, 'index'])->name('cryptids.index');
Route::resource('cryptids', CryptidController::class)->only(['store', 'edit', 'update', 'destroy']);
Route::get('/cryptids', fn () => redirect('/'));
```

`Route::resource` — це скорочення для набору REST-маршрутів. Разом із кореневим
маршрутом модуль має повний CRUD:

| HTTP-метод | URL | Назва маршруту | Дія контролера |
|---|---|---|---|
| GET | `/` | `cryptids.index` | `CryptidController@index` |
| POST | `/cryptids` | `cryptids.store` | `CryptidController@store` |
| GET | `/cryptids/{cryptid}/edit` | `cryptids.edit` | `CryptidController@edit` |
| PUT/PATCH | `/cryptids/{cryptid}` | `cryptids.update` | `CryptidController@update` |
| DELETE | `/cryptids/{cryptid}` | `cryptids.destroy` | `CryptidController@destroy` |
| GET | `/cryptids` | — | redirect на `/` |

Книжкова головна сторінка проєкту залишилася доступною за `/home` (назва маршруту
залишилася `home`, тому існуючі посилання й тести працюють без змін).

Навіщо маршрут:

- пов’язує URL з методом контролера;
- дає змогу генерувати URL через `route('cryptids.index')` і `route('cryptids.store')`,
  не хардкодячи `/` у Blade;
- автоматично застосовує web-middleware, зокрема сесії та CSRF-захист.

`GET` використовується для показу сторінки, `POST` — для зміни даних. Тому форма має
`method="POST"`, а Laravel перевіряє CSRF-токен через `@csrf`.

---

## 4. Form Request — валідація форми

Файл: `app/Http/Requests/StoreCryptidRequest.php`

**Form Request** — окремий клас запиту, який Laravel автоматично викликає перед методом
контролера, якщо типізувати параметр як `StoreCryptidRequest`.

```php
public function authorize(): bool
{
    return true;
}

public function rules(): array
{
    return [
        'name' => ['required', 'string', 'max:255'],
        'location' => ['required', 'string', 'max:255'],
        'danger_level' => ['required', 'integer', 'between:1,10'],
    ];
}
```

Що перевіряється:

| Поле | Правила | Пояснення |
|---|---|---|
| `name` | `required`, `string`, `max:255` | Назва обов’язкова, рядок до 255 символів |
| `location` | `required`, `string`, `max:255` | Локація обов’язкова, рядок до 255 символів |
| `danger_level` | `required`, `integer`, `between:1,10` | Ціле число від 1 до 10 |

`authorize()` повертає `true`, бо модуль публічний: окремої авторизації для додавання
криптида немає.

Якщо валідація не проходить, Laravel:

1. не викликає `CryptidController@store`;
2. робить redirect назад на форму;
3. кладе помилки в сесію (`$errors`);
4. зберігає введені значення для `old()`.

Саме тому у Blade є блок `@if ($errors->any())` і `value="{{ old('name') }}"`.

Після успішної валідації `$request->validated()` повертає лише дозволені поля:
`name`, `location`, `danger_level`.

---

## 5. Валідатор бізнес-логіки `CryptidValidator`

Файл: `app/Validators/CryptidValidator.php`

Form Request перевіряє **форму** (типи, обов’язковість, межі). Окремий валідатор перевіряє
**бізнес-правило**: не можна додати криптида з такою самою назвою в тій самій локації.

```php
$validator = Validator::make($data, [
    'name' => ['required', 'string', 'max:255'],
    'location' => ['required', 'string', 'max:255'],
    'danger_level' => ['required', 'integer', 'between:1,10'],
]);

$validator->after(function ($validator) use ($data, $ignore): void {
    if ($validator->errors()->hasAny(['name', 'location'])) {
        return;
    }

    $query = Cryptid::query();

    if ($ignore !== null) {
        $query->whereKeyNot($ignore->getKey());
    }

    $duplicate = $query
        ->whereRaw('lower(name) = ?', [mb_strtolower(trim((string) $data['name']))])
        ->whereRaw('lower(location) = ?', [mb_strtolower(trim((string) $data['location']))])
        ->exists();

    if ($duplicate) {
        $validator->errors()->add('name', __('ui.cryptids.duplicate'));
    }
});

return $validator->validate();
```

Покроково:

1. `Validator::make()` створює валідатор із тими самими базовими правилами.
2. `after()` додає перевірку, яка виконується після основних правил.
3. Якщо `name` або `location` уже не пройшли базову перевірку, запит до БД не робиться.
4. `lower(name)` і `lower(location)` роблять пошук дубліката нечутливим до регістру.
5. `trim()` прибирає пробіли по краях перед порівнянням.
6. Під час редагування `$ignore` виключає сам запис із пошуку дублікатів.
7. Якщо дублікат знайдено, помилка додається до поля `name`.
8. `validate()` повертає перевірені дані або кидає `ValidationException`.

Повідомлення береться з локалізації: `__('ui.cryptids.duplicate')`.

Навіщо окремий валідатор, а не все у Form Request:

- Form Request описує контракт HTTP-форми;
- валідатор описує бізнес-правило, яке може використовуватися не лише з HTTP-формою;
- сервіс викликає валідатор самостійно, тому правило діє навіть при створенні запису з
  коду, консолі чи майбутнього API.

---

## 6. Сервіс `CryptidService`

Файл: `app/Services/CryptidService.php`

Сервіс — це клас, який містить сценарій роботи з даними. Контролер не знає, як саме
перевіряти дублікати чи рахувати достовірність; він лише викликає сервіс.

```php
public function create(array $data): Cryptid
{
    $validated = $this->validator->validate($data);

    $validated['credibility_score'] = $this->credibilityScore($validated);

    return Cryptid::create($validated);
}

public function update(Cryptid $cryptid, array $data): Cryptid
{
    $validated = $this->validator->validate($data, $cryptid);

    $validated['credibility_score'] = $this->credibilityScore($validated);

    $cryptid->update($validated);

    return $cryptid;
}

public function delete(Cryptid $cryptid): void
{
    $cryptid->delete();
}

public function recent(int $limit = 10): Collection
{
    return Cryptid::query()->latest('id')->limit($limit)->get();
}
```

### `create()`

1. Викликає `CryptidValidator`, який перевіряє бізнес-правила й повертає очищений масив.
2. Додає обчислене поле `credibility_score`.
3. Зберігає запис через `Cryptid::create()`.
4. Повертає створену модель.

### `recent()`

Повертає останні записи з БД:

```sql
SELECT * FROM cryptids ORDER BY id DESC LIMIT 10;
```

Сортування саме за `id`, а не за `created_at`: кілька записів можуть мати однаковий
timestamp, а `id` завжди монотонно зростає. `limit(10)` гарантує, що на сторінці буде не
більше 10 записів.

Сервіс отримує `CryptidValidator` через конструктор — це приклад dependency injection.
Laravel сам створює потрібні залежності.

---

## 7. Контролер `CryptidController`

Файл: `app/Http/Controllers/CryptidController.php`

```php
public function __construct(private readonly CryptidService $service) {}

public function index(): View
{
    return view('cryptids.index', [
        'cryptids' => $this->service->recent(),
        'created' => session('created_cryptid'),
    ]);
}

public function store(StoreCryptidRequest $request): RedirectResponse
{
    $cryptid = $this->service->create($request->validated());

    return redirect()
        ->route('cryptids.index')
        ->with('created_cryptid', $cryptid->toArray())
        ->with('status', __('ui.cryptids.flash.created'));
}

public function edit(Cryptid $cryptid): View
{
    return view('cryptids.edit', ['cryptid' => $cryptid]);
}

public function update(UpdateCryptidRequest $request, Cryptid $cryptid): RedirectResponse
{
    $this->service->update($cryptid, $request->validated());

    return redirect()
        ->route('cryptids.index')
        ->with('status', __('ui.cryptids.flash.updated'));
}

public function destroy(Cryptid $cryptid): RedirectResponse
{
    $this->service->delete($cryptid);

    return redirect()
        ->route('cryptids.index')
        ->with('status', __('ui.cryptids.flash.deleted'));
}
```

### `index()`

- бере останні 10 записів через сервіс;
- читає з сесії `created_cryptid` — запис, який був щойно створений;
- передає обидва значення у Blade.

### `store()`

- отримує вже провалідовані дані з `StoreCryptidRequest`;
- передає їх у сервіс;
- робить redirect на `cryptids.index`;
- через `with()` кладе в сесію:
  - `created_cryptid` — дані нового запису для блоку «Щойно створений запис»;
  - `status` — повідомлення про успіх.

Flash-дані живуть лише один наступний запит. Тому блок створеного запису з’являється після
redirect і зникає після оновлення сторінки.

---

## 8. Blade-сторінка

Файл: `resources/views/cryptids/index.blade.php`

Сторінка зроблена як самостійний HTML-документ і підключає Tailwind через CDN:

```html
<script src="https://cdn.tailwindcss.com"></script>
```

Це не змінює Vite-збірку проєкту: модуль не залежить від `resources/css/app.css` чи
`resources/js/app.js`.

### Зображення та storage

Зображення зберігаються на диску `public` у `storage/app/public/cryptids/`, а в БД
записується лише відносний шлях (`cryptids/bigfoot.jpg`). Щоб файли були доступні з
браузера, створено символічне посилання:

```bash
./vendor/bin/sail artisan storage:link
```

URL зображення формує модель:

```php
public function imageUrl(): ?string
{
    return $this->image_path
        ? Storage::disk('public')->url($this->image_path)
        : null;
}
```

Тобто Blade не збирає шлях вручну: він викликає `$cryptid->imageUrl()`, який через
`Storage` повертає публічний URL виду `/storage/cryptids/bigfoot.jpg`.

Зображення можна завантажити з форми:

- форма має `enctype="multipart/form-data"` і поле `image` типу `file`;
- `StoreCryptidRequest` / `UpdateCryptidRequest` перевіряють файл правилами
  `nullable|image|mimes:jpg,jpeg,png,webp|max:4096`;
- `CryptidService` витягує `UploadedFile`, зберігає його через
  `$file->store('cryptids', 'public')` і записує шлях у `image_path`;
- під час редагування новий файл замінює старий, а старий видаляється з диска;
- під час видалення криптида його файл також видаляється через `Storage::disk('public')->delete()`.

На сторінці є три блоки:

1. **Форма додавання**
   - поля `name`, `location`, `danger_level` і `image` (файл);
   - `@csrf` для захисту від CSRF;
   - `old()` для збереження введених значень після помилки;
   - вивід усіх помилок валідації.

2. **Блок «Щойно створений запис»**
   - показується, якщо в сесії є `created_cryptid`;
   - виводить назву, локацію, рівень небезпеки й достовірність.

3. **Список останніх 10 записів**
   - дані з `CryptidService::recent()`;
   - мініатюра зображення з `storage/app/public/cryptids` через `$cryptid->imageUrl()`;
   - рівень небезпеки підсвічується кольором:
     - зелений — 1–3;
     - жовтий — 4–7;
     - червоний — 8–10;
   - дата створення форматується через `translatedFormat('d.m.Y H:i')`.

Усі тексти беруться з `__('ui.cryptids.*')`, тому сторінка має українську та англійську
локалізації.

---

## 9. Як визначається `credibility_score`

Достовірність **не вводиться користувачем**. Її обчислює сервіс під час створення запису:

```php
private function credibilityScore(array $data): int
{
    $score = 100
        - ($data['danger_level'] * 7)
        + mb_strlen($data['name'])
        + mb_strlen($data['location']);

    return max(1, min(100, $score));
}
```

Формула:

```text
credibility_score = 100 - (danger_level * 7) + довжина назви + довжина локації
```

Потім результат обмежується діапазоном **від 1 до 100**:

```text
credibility_score = clamp(score, 1, 100)
```

### Логіка формули

- **База 100** — максимально правдоподібне свідчення.
- **`danger_level * 7`** — чим небезпечніше створіння, тим менш правдоподібним вважається
  повідомлення. Кожен бал небезпеки зменшує достовірність на 7.
- **Довжина назви та локації** — детальніше свідчення (конкретна назва й конкретне місце)
  додає трохи ваги назад.
- **`max(1, ...)`** — достовірність ніколи не стає нульовою або від’ємною.
- **`min(100, ...)`** — достовірність не перевищує 100.

### Приклади

| Криптид | Небезпека | Назва | Локація | Розрахунок | Результат |
|---|---:|---|---|---|---:|
| Бігфут | 6 | `Бігфут` (6) | `Ліси Північної Америки` (22) | 100 − 42 + 6 + 22 | 86 |
| Вендіго | 10 | `Вендіго` (7) | `Ліси Великих озер` (17) | 100 − 70 + 7 + 17 | 54 |
| Кракен | 9 | `Кракен` (6) | `Північна Атлантика` (18) | 100 − 63 + 6 + 18 | 61 |

Отже, небезпечніші створіння зазвичай мають нижчу достовірність, але довші й конкретніші
описи трохи підвищують оцінку.

---

## 10. Додані тестові записи

У локальну базу додано 13 популярних криптидів:

1. Бігфут
2. Лох-Неське чудовисько
3. Чупакабра
4. Єті
5. Мокеле-мбембе
6. Мотман
7. Джерсійський диявол
8. Кракен
9. Вендіго
10. Огопого
11. Сквонк
12. Скінвокер
13. Доверський демон

Записи додавалися через `CryptidService`, тому для кожного автоматично перевірено
дублікат і розраховано `credibility_score`. На сторінці видно 10 останніх; решта
зберігається в базі.

---

## 11. Як запустити й перевірити

```bash
# Підняти контейнери
./vendor/bin/sail up -d

# Застосувати міграції
./vendor/bin/sail artisan migrate

# Відкрити сторінку
# http://localhost/

# Перевірити маршрути
./vendor/bin/sail artisan route:list --name=cryptids

# Запустити тести
./vendor/bin/sail test
```

Очікувані маршрути:

```text
GET|HEAD  /          cryptids.index       CryptidController@index
POST      cryptids   cryptids.store       CryptidController@store
GET|HEAD  home       home                 HomeController
```

---

## 12. Що перевіряє модуль у дії

- Порожні поля форми → помилки валідації, дані не зберігаються.
- `danger_level` поза межами 1–10 → помилка валідації.
- Назва й локація вже існують → бізнес-валідатор додає помилку до поля `name`.
- Успішне створення → redirect, flash-повідомлення, блок «Щойно створений запис».
- Список завжди містить не більше 10 останніх записів.
- `credibility_score` завжди обчислюється на сервері й лежить у межах 1–100.

---

## 13. Можливі розширення

- Додати `show` для окремої сторінки криптида.
- Додати пошук за назвою або фільтр за локацією.
- Додати пагінацію замість жорсткого `limit(10)`.
- Додати авторизацію для створення записів.
- Винести формули достовірності в окремий клас або конфіг.
- Додати Feature-тест на дублікат, валідацію та рендер сторінки.
