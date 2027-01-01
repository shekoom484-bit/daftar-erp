[![CI](https://github.com/shekoom484-bit/daftar-erp/actions/workflows/ci.yml/badge.svg)](https://github.com/shekoom484-bit/daftar-erp/actions/workflows/ci.yml)

# Daftar ERP — small business ERP in Laravel

**English summary:** A small ERP for a wholesale distributor, built with Laravel and Blade. Customers, products, invoices with line items, a stock ledger that reacts to issued invoices, reports that reconcile the ledger, and role-based permissions. 22 tests (feature and unit), SQLite, no front-end build step.

A live demo is not hosted: this is a Laravel application with a database, so it needs a PHP server. The screenshots below are of the app running locally with the seeded data, and the setup steps at the bottom take about two minutes.

---

## نظرة عامة

**دفتر** تطبيق ERP صغير لشركة توزيع، مبني بـ Laravel وBlade. الفكرة ليست عدد الشاشات، بل أن الوحدات مترابطة فعلاً:

- إصدار فاتورة **يخرج البضاعة من المخزن** ويكتب حركة مخزون مرتبطة بالفاتورة نفسها.
- إلغاء الفاتورة **يرجّع البضاعة** ويكتب حركة عكسية، فلا يضيع أثر أي تغيير.
- تقرير الجرد يطابق **الرصيد المحفوظ** مع **مجموع الحركات**، ويقول بوضوح هل الاثنان متفقان أم لا.
- الصلاحيات: مدير، محاسب، ومشاهد للقراءة فقط، ومفروضة في الـ Policies وليس في الواجهة فقط.

## Screenshots

| Dashboard | Invoice |
| --- | --- |
| ![Dashboard](docs/screenshots/dashboard.png) | ![Invoice](docs/screenshots/invoice.png) |

| Products | Reports |
| --- | --- |
| ![Products](docs/screenshots/products.png) | ![Reports](docs/screenshots/reports.png) |

الهاتف: <img src="docs/screenshots/dashboard-phone.png" alt="Dashboard on a phone" width="300">

## الوحدات

| الوحدة | ما تفعله |
| --- | --- |
| العملاء | إضافة وتعديل العملاء، وعرض إجمالي ما تم فوترته لكل عميل |
| المنتجات | أصناف بـ SKU وسعر بيع وسعر تكلفة وحد إعادة الطلب |
| الفواتير | مسودة ثم إصدار، بنود متعددة، خصم، إجمالي محسوب، طباعة |
| مخزون | دفتر حركات: افتتاحي، فاتورة، إلغاء فاتورة، تسوية يدوية |
| تقارير | مبيعات شهرية، أفضل الأصناف، تقييم المخزون، مطابقة الدفتر |
| صلاحيات | مدير / محاسب / مشاهد، عبر Policies وGates |

## المكدس

- PHP 8.3+ و Laravel 13
- Blade مع CSS مكتوب يدوياً (لا Vite ولا npm، التثبيت لا يحتاج Node)
- SQLite افتراضياً (يمكن تغييرها إلى MySQL أو PostgreSQL من `.env`)
- PHPUnit لاختبارات الميزات

## نموذج البيانات والقرارات

```
users(id, name, email, password, role)
customers(id, name, company, email, phone, city, address, notes)
products(id, sku, name, unit, price_cents, cost_cents, stock_qty, reorder_level, active)
invoices(id, number, customer_id, user_id, status, issue_date, due_date,
         discount_cents, total_cents, issued_at, voided_at, notes)
invoice_items(id, invoice_id, product_id, description, quantity,
              unit_price_cents, line_total_cents)
stock_movements(id, product_id, user_id, quantity_delta, balance_after,
                reason, source_type, source_id, note)
```

قرارات متعمّدة، وكل واحد منها سؤال متوقع في المقابلة:

1. **الفلوس أعداد صحيحة بالقرش** (`price_cents`, `total_cents`). لا `float` في أي مبلغ، فالمجاميع لا تنحرف، والتحويل من نص المستخدم يتم في `App\Support\Money`.
2. **المخزون له رصيد محفوظ ودفتر حركات معاً.** `products.stock_qty` سريع للقراءة، و`stock_movements` هو الحقيقة الكاملة. كل تغيير يمر من `StockService` الذي يكتب الحركة ويحدّث الرصيد في نفس الـ transaction، والتقرير يقارن الاثنين ويشتكي لو اختلفا.
3. **الحركة مرتبطة بالمستند** عبر علاقة polymorphic (`source_type` / `source_id`)، فتقدر تفتح الفاتورة وتشوف حركاتها، وتفتح الحركة وتعرف أي فاتورة سببها.
4. **الإصدار والإلغاء داخل transaction واحدة.** لو صنف واحد غير كافي، لا تُخصم أي كمية ولا تُكتب أي حركة، والفاتورة تبقى مسودة. هذا مُختبَر.
5. **الفاتورة المسودة فقط قابلة للتعديل**، والمرحّلة لا تتغير. الإلغاء للمدير فقط ويُرجع المخزون بحركة عكسية.
6. **ترقيم الفواتير** `INV-YYYY-NNNN` محسوب داخل transaction بـ `lockForUpdate`. صراحةً: هذا يكفي لموظف واحد، ولو صار الإصدار متزامناً من أكثر من شخص فالخطوة الصحيحة هي جدول تسلسل مخصص. مكتوب هنا لأن إخفاءه أسوأ من ذكره.

## التثبيت والتشغيل

```bash
git clone https://github.com/shekoom484-bit/daftar-erp.git
cd daftar-erp

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

افتح `http://localhost:8000`.

حسابات البيانات التجريبية (كلمة المرور للجميع `password`):

| البريد | الصلاحية |
| --- | --- |
| `admin@daftar.test` | مدير: كل شيء، بما فيه الإلغاء |
| `accountant@daftar.test` | محاسب: فواتير وعملاء وأصناف وتعديلات مخزون |
| `viewer@daftar.test` | مشاهد: قراءة فقط |

للتشغيل على MySQL بدّل `DB_CONNECTION` وبيانات الاتصال في `.env` ثم `php artisan migrate --seed` مرة أخرى.

## الاختبارات

```bash
php artisan test
```

٢٢ اختباراً، ٦٧ تحققاً، كلها ناجحة. أهم ما تغطيه:

- إصدار فاتورة يخصم المخزون ويكتب حركة مرتبطة بالفاتورة.
- فاتورة بكمية أكبر من المخزون **لا** تُصدر، ولا تُخصم أي كمية.
- إلغاء فاتورة يُرجع الكميات ويكتب حركة عكسية.
- الإجمالي = مجموع البنود ناقص الخصم، والخصم الأكبر من الإجمالي مرفوض.
- الصلاحيات: الزائر يُحوَّل لتسجيل الدخول، المشاهد لا ينشئ، المحاسب لا يلغي، المدير يلغي.
- تسوية المخزون تتطلب سبباً، وتكتب حركة بالرصيد بعد التغيير.
- كل صفحة رئيسية تُفتح، وتقرير المطابقة يقول «Reconciled» على البيانات التجريبية.
- دفتر الحركات يساوي الرصيد المحفوظ بعد عدة فواتير.
- اختبارات وحدة للفلوس: تحويل النص إلى قروش، والتنسيق للعرض، والرجوع من الصيغة إلى الرقم بدون فقدان.

## ما بُني بمساعدة الذكاء الاصطناعي، وما يجب أن تشرحه بنفسك

الذكاء الاصطناعي ساعد في كتابة معظم الكود الأولي: الـ migrations، الـ controllers، الـ Blade، ملف الـ CSS، والـ seeders. هذا مذكور صراحةً، وليس مخفياً.

الأجزاء التي يجب أن تكون قادراً على شرحها سطراً بسطر قبل أي مقابلة، لأنها القرارات التي تُسأل عنها:

- لماذا المبالغ أعداد صحيحة بالقرش وليست `float`، وكيف يعمل `Money::parse`.
- لماذا يوجد رصيد مخزون محفوظ **و** دفتر حركات، وكيف يمنع `StockService` أن يختلفا.
- كيف تضمن `DB::transaction` في `InvoiceService::issue` عدم خصم نصف فاتورة، ولماذا تُفحص الكميات قبل بدء الـ transaction.
- كيف تعمل الـ Policy: من يستطيع إلغاء فاتورة ولماذا المدير فقط.
- لماذا الترقيم بـ `lockForUpdate` وما حدوده.
- كيف تربط علاقة polymorphic الحركة بالفاتورة.

البيانات التجريبية (عملاء وأصناف وفواتير) وهمية بالكامل، والأسماء والشركات فيها خيالية.

## الترخيص

MIT — انظر [LICENSE](LICENSE).
