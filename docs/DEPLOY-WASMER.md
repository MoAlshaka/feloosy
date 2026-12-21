# النشر على Wasmer Edge

الريبو ده جاهز للنشر زي «وقتك» بالظبط: `git push` والمنصة تبني وتشغّل، من غير أي
خطوة يدوية على السيرفر.

## الشكل اللي المنصة بتتوقعه

- تطبيق Laravel في **جذر الريبو** (مش في `server/`). ده اللي بيخلي Wasmer تلقط
  الريبو كتطبيق PHP من غير سؤال.
- `Dockerfile` في الجذر: بيبني على `php:8.3-cli`، يثبّت `pdo_pgsql` و`mbstring`
  و`intl` و`zip` و`bcmath`، يعمل `composer install --no-dev`، ويشغّل السيرفر على
  `${PORT}` بمجلد `public`.
- `app.yaml.example` فيه المهام المجدولة (اختياري، شوف تحت).

## 1) الريبو

```cmd
git init
git add .
git commit -m "feloosy"
git branch -M main
git remote add origin https://github.com/<USERNAME>/feloosy.git
git push -u origin main
```

الريبو ينفع private أو public. **لو public: مفيش أي سر في الكود.** الـ `.env`
مستثنى من الصورة بـ `.dockerignore`، ومفيش أي مفتاح في الريبو.

## 2) التطبيق على Wasmer

1. من لوحة Wasmer: **Create app** → اربط ريبو GitHub → الفرع `main`.
2. المنصة تلقط الـ `Dockerfile` وتبني منه. مفيش build command ولا start command
   تتكتب، الاتنين جوه الـ Dockerfile.
3. الاسم: `feloosy` → الرابط `https://feloosy.wasmer.app`.

## 3) قاعدة البيانات (Postgres)

SQLite **مش** خيار على المنصة: الملفات مؤقتة والنسخة بتتبدل، فأي كتابة بتضيع.
فالمطلوب Postgres:

1. من لوحة التطبيق: **Database → Create Postgres** (قاعدة واحدة لكل تطبيق،
   ومنطقة واحدة).
2. هات قيم الاتصال: host, port, database, username, password.

`config/database.php` بيقرأ `DB_URL` لو موجود، أو القيم المنفصلة، فالاتنين شغالين.

## 4) الأسرار (اللي لازم تدخل قبل أول تشغيل)

من اللوحة (**Settings → Secrets**) أو بالـ CLI:

```bash
wasmer app secrets create APP_KEY "base64:..."
wasmer app secrets create APP_ENV production
wasmer app secrets create APP_DEBUG false
wasmer app secrets create APP_URL https://feloosy.wasmer.app
wasmer app secrets create APP_LOCALE ar
wasmer app secrets create DB_CONNECTION pgsql
wasmer app secrets create DB_HOST <host>
wasmer app secrets create DB_PORT 5432
wasmer app secrets create DB_DATABASE <database>
wasmer app secrets create DB_USERNAME <user>
wasmer app secrets create DB_PASSWORD <password>
wasmer app secrets create SESSION_DRIVER database
wasmer app secrets create CACHE_STORE database
wasmer app secrets create QUEUE_CONNECTION database
wasmer app secrets create LOG_CHANNEL stderr
wasmer app secrets create REGISTRATION_OPEN false
wasmer app secrets create CRON_TOKEN <نص عشوائي طويل>
```

- `APP_KEY` جديد للسيرفر، مش اللي في `.env` المحلي:
  `php artisan key:generate --show` بيطبع واحد.
- `LOG_CHANNEL=stderr`: مفيش ديسك يعيش، فاللوج لازم يروح للـ stderr عشان تشوفه في
  لوحة المنصة.
- `SESSION_DRIVER` و`CACHE_STORE` و`QUEUE_CONNECTION` كلهم `database` عشان يعيشوا
  في Postgres بدل ملفات النسخة المؤقتة.
- `REGISTRATION_OPEN=false`: ده اللي بيقفل التسجيل العام. من غيره أي حد يعرف
  الرابط يقدر يعمل حساب على تطبيق فلوس شغال. **أول حاجة تعملها بعد النشر.**

## 5) أول نشر

الـ `Dockerfile` بيشغّل `php artisan migrate --force` قبل السيرفر، فالجداول
بتتعمل لوحدها. مفيش `--seed` في الإنتاج: سجّل حسابك بنفسك (وأنت اللي فاتح
التسجيل مؤقتاً)، أو اعمل مستخدم من `php artisan tinker`.

## 6) المهام المجدولة (فواتير متكررة وتذكيرات)

Wasmer **مش** بتسيب عملية شغالة على طول (النسخ بتقف لما مفيش طلبات)، فـ
`php artisan schedule:work` مش هينفع. فيه طريقين، والاتنين بينادوا نفس الأمر
`php artisan feloosy:tick`:

### أ) كرون المنصة (لو اشتغل)

```cmd
ren app.yaml.example app.yaml
git add app.yaml && git commit -m "cron" && git push
```

`app.yaml` فيه مهمة كل 5 دقايق (`*/5 * * * *`) بتشغّل الأمر، ومهمة تانية
`pre-deployment` بتعمل migrate قبل كل نسخة جديدة. **5 دقايق هي أقل فترة مضمونة
على المنصة.**

### ب) أي مجدول خارجي (مضمون)

المسار `/internal/tick` شغال على طول، ومحمي بتوكن. لو `CRON_TOKEN` فاضي بيرجع
404. من cron-job.org أو GitHub Actions schedule أو أي أداة عندك:

```bash
curl -fsS -X POST "https://feloosy.wasmer.app/internal/tick" \
  -H "Authorization: Bearer $CRON_TOKEN"
```

أو بالـ query string لو الأداة مش بتدعم الهيدر:

```bash
curl -fsS "https://feloosy.wasmer.app/internal/tick?token=$CRON_TOKEN"
```

الرد JSON فيه `ok: true` ومخرجات الأمر. كل تذكير له مفتاح منع تكرار، فلو ناديت
المسار كذا مرة مش هيتبعت نفس التنبيه مرتين.

## 7) اللوجات وإعادة النشر

- اللوج: لوحة Wasmer → Logs (لأن `LOG_CHANNEL=stderr`).
- أي push على `main` = نشر جديد.
- الـ migrations بتتنفذ تلقائياً مع كل نسخة.

## 8) مشاكل شائعة

| المشكلة | الحل |
| --- | --- |
| الصفحة 500 بعد أول نشر | `APP_KEY` مش متظبط، أو `DB_*` غلط. شوف اللوج. |
| `could not find driver` | الـ Dockerfile ناقص `pdo_pgsql` — اتأكد إنه النسخة الأخيرة. |
| الجلسات بتضيع مع كل cold start | `SESSION_DRIVER` مش `database`. |
| مفيش تذكيرات خالص | مفيش كرون شغال: شوف القسم 6 ونفّذ أ أو ب. |
| التسجيل شغال والموقع عام | `REGISTRATION_OPEN=false` مش متظبط. |
| البيانات اختفت بعد إعادة نشر | قاعدة البيانات SQLite مش Postgres. |

## 9) اللي متأكد منه واللي لأ

- متأكد: الصورة نفسها — نفس ترتيب `Dockerfile` اللي شغال على «وقتك» على نفس
  المنصة.
- متأكد: التطبيق شغال على Postgres — الـ migrations والاختبارات اتنفذوا على
  Postgres حقيقي، مش SQLite بس.
- **مش متأكد:** هل Wasmer هتلقط `app.yaml` مع تطبيق مبني من Dockerfile (مشروع
  «وقتك» مفيهوش `app.yaml`، فمفيش سابقة). عشان كده المسار `/internal/tick` موجود:
  لو المهمة المجدولة مش ظاهرة في اللوحة، استخدم الطريق (ب) وهو مضمون.
