# التشغيل على Windows (XAMPP)

## 1. المتطلبات

- XAMPP مع PHP 8.3 أو أحدث و MySQL/MariaDB (شغّل Apache و MySQL من لوحة XAMPP).
- Composer في الـ PATH ([getcomposer.org](https://getcomposer.org/download/)).
- (اختياري للتطبيق) Flutter 3.22+ و Android SDK، أو تستخدم الـ APK الجاهز من GitHub Actions.

اتأكد من الإصدارات:

```cmd
php -v
composer -V
mysql --version
```

## 2. قاعدة البيانات

من phpMyAdmin (http://localhost/phpmyadmin) اعمل قاعدة بيانات جديدة اسمها `feloosy`
واختار Collation `utf8mb4_unicode_ci`.

أو من CMD:

```cmd
"C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE feloosy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

## 3. تركيب السيرفر

```cmd
composer install
copy .env.example .env
php artisan key:generate
```

افتح `.env` وعدّل:

```ini
APP_URL=http://127.0.0.1:8000
APP_LOCALE=ar

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=feloosy
DB_USERNAME=root
DB_PASSWORD=
```

ثم:

```cmd
php artisan migrate --seed
php artisan serve
```

افتح http://127.0.0.1:8000

- مستخدم ديمو: `demo@feloosy.test` / `password`
- أدمن: `admin@feloosy.test` / `password` (يدخل على `/admin`)

### ب) التشغيل من XAMPP تحت مجلد (htdocs)

لو هتحط المشروع جوه `htdocs` زي `C:\xampp\htdocs\Me\feloosy`، افتحه من
`http://localhost/Me/feloosy/public` — لازم `/public` في آخر العنوان، مش جذر
المشروع (لو فتحت `http://localhost/Me/feloosy` هتلاقي قائمة ملفات أو 403).

1. في `.env` خلي `APP_URL` بنفس المسار بالظبط:

```ini
APP_URL=http://localhost/Me/feloosy/public
```

2. شغّل Apache و MySQL من لوحة XAMPP، وتأكد إن `mod_rewrite` شغال وإن
   `AllowOverride All` متظبطة لمجلد `htdocs` في `httpd.conf` — من غيرها
   `/login` هيرجع 404.
3. ملف `public/.htaccess` جاي مع المشروع، مش محتاج تعديل.
4. روابط الـ CSS والـ JS بتتبني من نفس الطلب، فبتشتغل تحت أي مجلد من غير تعديل.
5. في التطبيق، عنوان السيرفر لازم يبقى فيه نفس المسار:
   `http://192.168.1.10/Me/feloosy/public/api/v1` (بدّل الـ IP بـ IP جهازك
   من `ipconfig`، وخلي الموبايل والكمبيوتر على نفس الشبكة).

> أي أداة بتقرأ `APP_URL` (زي روابط الإيميل) لازم تشوف نفس المسار، فلو غيّرت
> مكان المشروع غيّر `APP_URL` معاه.

> لو ظهرت رسالة `could not find driver` ثبّت امتداد `pdo_mysql` من `php.ini`
> (شيل `;` من أول `extension=pdo_mysql`)، ولو `mbstring` مش موجود شيل `;` من `extension=mbstring`.

## 4. الفواتير المتكررة والإشعارات

المهمة المجدولة هي اللي بتولّد الفواتير وتبعت التذكيرات:

```cmd
php artisan schedule:work
```

سيبها شغالة في نافذة CMD منفصلة، أو شغّل الأمر يدوياً كل مرة:

```cmd
php artisan feloosy:tick
```

على السيرفر الحقيقي استخدم Task Scheduler كل دقيقة:

```cmd
php artisan schedule:run
```

الإشعارات محلياً بتتسجل في جدول `push_log` (تقدر تشوفها في لوحة الإدارة).
لإرسال إشعارات حقيقية على الموبايل: ضيف في `.env`

```ini
FELOOSY_PUSH_DRIVER=fcm
FCM_SERVER_KEY=your_firebase_server_key
```

## 5. التطبيق (Flutter)

### أ) بناء APK على GitHub (الأسهل)

1. اعمل ريبو جديد على GitHub وارفع محتويات المجلد (من غير `vendor`).
2. الـ workflow `.github/workflows/android.yml` هيبني الـ APK لوحده عند كل push على `main`.
3. من تبويب **Actions** افتح آخر run ونزّل `feloosy-apk`، وفك الضغط وثبّت `app-release.apk`.

### ب) تشغيل محلي

```cmd
cd mobile_app
flutter pub get
flutter run
```

عنوان السيرفر الافتراضي في التطبيق `http://10.0.2.2:8000/api/v1` (محاكي أندرويد
بيوصل لجهازك من خلال 10.0.2.2). على موبايل حقيقي: من شاشة الدخول اضغط
«عنوان السيرفر» وحط IP جهازك، مثال `http://192.168.1.10:8000/api/v1`،
وشغّل السيرفر بـ:

```cmd
php artisan serve --host=0.0.0.0 --port=8000
```

## 6. أول استخدام

1. سجّل حساب جديد (بيتعمل لك تصنيفات عربية جاهزة وحساب كاش).
2. من **الإعدادات** حدد عملتك الأساسية.
3. من **الحسابات** ضيف حساب كاش/بنك/محفظة.
4. لو عندك حساب بعملة تانية، ضيف سعر الصرف من **الإعدادات ← أسعار الصرف**
   (وحدة واحدة من العملة = كام من عملتك الأساسية).
5. سجّل أول حركة من زر **+**.
6. حدد ميزانية الشهر من **الميزانية**.

## 7. النسخ الاحتياطي

من **الإعدادات ← بياناتك**:

- `تصدير CSV` / `تصدير Excel` — كل الحركات.
- `نسخة احتياطية JSON` — كل حاجة (حسابات، تصنيفات، حركات، ميزانيات، أهداف، ديون، متكرر، أسعار صرف).

## 8. مشاكل شائعة

| المشكلة | الحل |
| --- | --- |
| `could not find driver` | فعّل `extension=pdo_mysql` في `php.ini` |
| صفحة بيضاء أو 500 | `php artisan config:clear` و `php artisan view:clear`، وشوف `storage/logs/laravel.log` |
| «مفيش سعر صرف» عند تسجيل حركة بعملة أجنبية | ضيف سعر الصرف بتاريخ قبل أو يوم الحركة |
| التطبيق مش بيكلم السيرفر | تأكد من عنوان السيرفر في شاشة الدخول، وأن الموبايل والكمبيوتر على نفس الشبكة |
| `Database file does not exist` | نسيت تحويل `DB_CONNECTION` لـ `mysql` في `.env` |
| `requires php ^8.3` عند `composer install` | نسخة PHP في XAMPP قديمة: نزّل 8.3 أو أحدث |
| 404 على `/login` تحت XAMPP | شغّل `mod_rewrite` و `AllowOverride All`، وافتح `/public` في آخر العنوان |
| الصفحة بتفتح من غير ستايل | افتح من `/public` مش جذر المشروع، وبعدها `php artisan config:clear` |
| `php artisan schedule:work` مش شغال | شغّل `php artisan feloosy:tick` يدوياً للتجربة |
