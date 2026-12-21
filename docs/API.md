# API v1

كل المسارات تحت `/api/v1`. التوثيق بـ **Sanctum Bearer token**:

```
Authorization: Bearer <token>
Accept: application/json
```

الردود JSON. أخطاء التحقق بترجع `422` بالشكل:

```json
{ "message": "...", "errors": { "amount": ["المبلغ مطلوب."] } }
```

المبالغ بتتبعت كنص عشري (`"125.50"`) وبتترجع مرتين: نص (`amount`) وصحيح
بالقرش (`amount_minor`). استخدم `*_minor` في الحسابات.

## المصادقة

| Method | المسار | الوصف |
| --- | --- | --- |
| POST | `/register` | `name, email, password, device_name` → `token` + `user` |
| POST | `/login` | `email, password, device_name` → `token` + `user` |
| POST | `/logout` | يحذف التوكن الحالي |
| GET | `/me` | بيانات المستخدم |
| PATCH | `/me` | `name, base_currency, locale, daily_nudge_enabled, daily_nudge_time, remind_before_days` |

## البدء البارد

`GET /bootstrap` — كل اللي التطبيق محتاجه في نداء واحد:

```json
{
  "user": { "id": 1, "name": "...", "base_currency": "EGP", "locale": "ar" },
  "accounts": [ { "id": 1, "name": "كاش", "type": "cash", "currency_code": "EGP", "balance_minor": 250000 } ],
  "total_balance": { "minor": 8561120, "missing": {} },
  "categories": [ { "id": 1, "name": "طعام", "type": "expense", "color": "#F97316", "icon": "food" } ],
  "currencies": [ { "code": "USD", "latest_rate": "49.15", "is_base": false } ],
  "budgets": [ { "id": 1, "category": "طعام", "amount_minor": 400000, "spent_minor": 198465, "percent": 49.6, "state": "ok" } ],
  "summary": { "income_minor": 1850000, "expense_minor": 853465, "net_minor": 996535, "savings_rate": 53.9 },
  "debt_totals": { "owed_by_me_minor": 800000, "owed_to_me_minor": 300000 },
  "templates": [ { "category_id": 1, "name": "طعام", "amount_minor": 3000, "uses": 8 } ],
  "unread_notifications": 0
}
```

`templates` هي الحركات المتكررة اللي المستخدم بيعملها فعلاً — بتغذي الإدخال السريع.

## الحسابات

| Method | المسار | الوصف |
| --- | --- | --- |
| GET | `/accounts` | الحسابات + `total` |
| POST | `/accounts` | `name, type(cash\|bank\|wallet), currency_code, opening_balance?` |
| PATCH | `/accounts/{id}` | `name, type, opening_balance, is_archived` |
| DELETE | `/accounts/{id}` | يرفض لو فيه حركات |
| POST | `/transfers` | `account_id, transfer_account_id, amount, transfer_amount?, occurred_on, note?` |

## الحركات

| Method | المسار | الوصف |
| --- | --- | --- |
| GET | `/transactions` | فلاتر: `from, to, type, account_id, category_id, q, per_page` |
| POST | `/transactions` | `type(income\|expense\|transfer), account_id, category_id?, amount, occurred_on, note?, client_uuid?` |
| GET | `/transactions/{id}` | حركة واحدة |
| PUT | `/transactions/{id}` | تعديل كامل |
| DELETE | `/transactions/{id}` | حذف |

`client_uuid` اختياري، وبيمنع تسجيل نفس الحركة مرتين لو التطبيق أعاد الإرسال
بعد انقطاع الشبكة — استخدمه في كل إدخال من الموبايل.

التحويل بيرجع كحركة واحدة فيها `account` (المصدر) و`transfer_account` (المستلم)
و`transfer_amount_minor` بعملة الحساب المستلم.

## التصنيفات

`GET/POST /categories`، `PATCH/DELETE /categories/{id}` —
`name_ar, name_en?, type(income|expense), color?, icon?`

## الميزانية

| Method | المسار | الوصف |
| --- | --- | --- |
| GET | `/budgets?month=YYYY-MM` | الميزانيات + المصروف + `totals` |
| POST | `/budgets` | `category_id, month(YYYY-MM), amount, alert_threshold?` |
| PATCH | `/budgets/{id}` | `amount, alert_threshold` |
| DELETE | `/budgets/{id}` | |

## الأهداف

`GET /goals` · `POST /goals` (`name, target, target_date`) ·
`POST /goals/{id}/contribute` (`amount, contributed_on, note?`) · `DELETE /goals/{id}`

## الديون والأقساط

| Method | المسار | الوصف |
| --- | --- | --- |
| GET | `/debts` | قائمة + `totals` |
| POST | `/debts` | `direction(owed_by_me\|owed_to_me), counterparty, total, currency_code, installments_count, first_due_date` |
| GET | `/debts/{id}` | مع جدول الأقساط |
| POST | `/installments/{id}/pay` | `account_id?, create_transaction?` |
| POST | `/installments/{id}/unpay` | |
| DELETE | `/debts/{id}` | |

## الفواتير المتكررة

`GET/POST /recurring`، `PATCH/DELETE /recurring/{id}` —
`title, type, account_id, category_id?, amount, frequency(monthly|weekly|yearly), due_day, due_month?, starts_on, remind_days_before?, auto_generate?`

التوليد بيحصل من `php artisan feloosy:tick` (أو الـ scheduler)، ومرة واحدة لكل فترة.

## التقارير

| Method | المسار | الوصف |
| --- | --- | --- |
| GET | `/reports/summary?month=YYYY-MM` | الشهر ده + الشهر اللي فات + نسبة التغيير |
| GET | `/reports/categories?month=YYYY-MM` | `expense[]` و`income[]` بالنسب |
| GET | `/reports/accounts?month=YYYY-MM` | المصروف لكل حساب |
| GET | `/reports/yearly?year=YYYY` | 12 شهر + إجمالي السنة |

## العملات وأسعار الصرف

`GET /currencies` · `POST /currencies/rates` (`currency_code, rate, effective_date`) ·
`DELETE /currencies/rates/{id}`

`rate` معناها: وحدة واحدة من العملة = كام من العملة الأساسية.

## الإشعارات والأجهزة

`GET /notifications` · `POST /notifications/{id}/read` · `POST /notifications/read-all` ·
`POST /devices` (`token, platform`) · `DELETE /devices` (`token`)

## مثال سريع

```bash
curl -s -X POST http://127.0.0.1:8000/api/v1/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"demo@feloosy.test","password":"password","device_name":"curl"}'

curl -s http://127.0.0.1:8000/api/v1/bootstrap -H 'Authorization: Bearer <token>'

curl -s -X POST http://127.0.0.1:8000/api/v1/transactions \
  -H 'Authorization: Bearer <token>' -H 'Content-Type: application/json' \
  -d '{"type":"expense","account_id":1,"category_id":1,"amount":"45.00","occurred_on":"2026-12-20","note":"قهوة","client_uuid":"8f1c..."}'
```
