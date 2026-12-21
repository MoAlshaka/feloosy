# فُلوسي / Feloosy

تطبيق فلوس شخصي: حسابات، حركات، تحويلات، عملات متعددة بأسعار صرف بتاريخ،
ميزانية شهرية، أهداف توفير، ديون وأقساط، تقارير، وإشعارات. عربي أول مع تبديل
إنجليزي، وويب + API + تطبيق أندرويد.

A personal-finance app: accounts, transactions, transfers, multi-currency with
dated rates, monthly budgets, savings goals, debts with installments, reports
and reminders. Arabic first with an English switch, delivered as a Laravel web
app + API and a Flutter Android app.

## المحتويات / Layout

```
.                     تطبيق Laravel نفسه (الويب + الـ API + لوحة الأدمن)
Dockerfile            صورة الإنتاج (Wasmer Edge أو أي دوكر)
app.yaml.example      كرون المنصة (اختياري، شوف docs/DEPLOY-WASMER.md)
mobile_app/           تطبيق Flutter
.github/workflows/    بناء الـ APK مع كل push على main
docs/                 INSTALL-WINDOWS · DEPLOY-WASMER · API · DESIGN
```

التطبيق اللارافلي في جذر الريبو مش في مجلد `server/`، عشان Wasmer يلقط الريبو
على طول من غير أي إعداد. نفس ترتيب مشروع «وقتك».

## بسرعة (ويندوز / XAMPP)

```cmd
composer install
php artisan serve
```

افتح `http://127.0.0.1:8000` — الدخول `demo@feloosy.test` / `password`،
والأدمن `admin@feloosy.test` / `password` على `/admin`.

الـ `.env` جاي جاهز مع `APP_KEY` وقاعدة SQLite فيها داتا تجريبية. للفواتير
المتكررة والتذكيرات سيب ده شغال في تيرمنال تاني:

```cmd
php artisan schedule:work
```

التفاصيل الكاملة: [docs/INSTALL-WINDOWS.md](docs/INSTALL-WINDOWS.md).

## على السيرفر

`git push` على الريبو المتوصّل بـ Wasmer، وهو يبني الـ `Dockerfile` ويشغّله.
الخطوات بالتفصيل، والأسرار المطلوبة، والمهام المجدولة:
[docs/DEPLOY-WASMER.md](docs/DEPLOY-WASMER.md).

## التطبيق

```cmd
cd mobile_app
flutter pub get
flutter build apk --release
```

أو سيب GitHub Actions يبنيه ويرفعه كـ artifact مع كل push على `main`.

## الاختبارات

- السيرفر: `php artisan test` — 65 اختبار بتغطي المصادقة، التحويل بين العملات،
  استثناء التحويلات من التقارير، حساب الميزانية، جداول الأقساط، idempotency
  الفواتير المتكررة، الإشعارات، الويب، الـ API، والتصدير. شغّالة على SQLite
  وPostgres الاتنين.
- التطبيق: `flutter analyze` و`flutter test`.
