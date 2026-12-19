# 📦 نظام إدارة المخزون
**Laravel 12 | PHP 8.2+ | MySQL | Bootstrap 5 RTL | Google Sheets | WhatsApp**

---

## 🚀 خطوات التثبيت

> **⚠️ تحذير مهم — قاعدة بيانات جديدة فقط:**
> تمت ترقية النظام إلى Laravel 12 / PHP 8.2 وضغط الـ migrations القديمة (13 ملفًا) في 3 ملفات baseline.
> لذلك هذا الإصدار يعمل على **قاعدة بيانات جديدة فارغة** فقط، ولا يمكن ترقية قاعدة بيانات قديمة
> أنشأتها الـ migrations السابقة بـ `php artisan migrate` مباشرة.
> لا تشغّل `migrate:fresh` أبدًا على قاعدة بيانات فيها بيانات حقيقية — سيحذف كل الجداول.
> إذا كانت لديك بيانات قديمة: خذ نسخة احتياطية كاملة أولًا، ثم أنشئ قاعدة بيانات جديدة باسم مختلف
> (مثل `inventory_db_new`) وجرّب عليها، ونقل البيانات القديمة خطوة منفصلة لاحقة.

### 1. تثبيت الـ Dependencies
```bash
composer install
```

### 2. إعداد ملف البيئة
```bash
cp .env.example .env
php artisan key:generate
```

### 3. إعداد قاعدة البيانات
في ملف `.env` عدّل (استخدم اسم قاعدة بيانات **جديدة وفارغة** للتجربة):
```
DB_CONNECTION=mysql
DB_DATABASE=inventory_db_new
DB_USERNAME=root
DB_PASSWORD=your_password
```
ثم تأكد أولًا أن المشروع يشير فعلًا لقاعدة البيانات الجديدة:
```bash
php artisan config:clear
php artisan db:show
```
يجب أن يظهر اسم قاعدة البيانات الجديدة في النتيجة — إذا ظهر اسم قاعدة البيانات القديمة توقف ولا تكمل.
بعد التأكد فقط:
```bash
php artisan migrate:fresh --seed
```

### 4. تشغيل المشروع
```bash
php artisan serve
```
**http://localhost:8000**

---

## 👤 بيانات الدخول
| الدور | البريد | كلمة المرور |
|-------|--------|-------------|
| مدير النظام | admin@inventory.com | Admin@123 |
| كاشير | cashier@inventory.com | Cashier@123 |

---

## ⚙️ إعداد Google Sheets (اختياري)

### الخطوات:
1. اذهب إلى [Google Cloud Console](https://console.cloud.google.com)
2. أنشئ مشروعاً جديداً → فعّل **Google Sheets API**
3. اذهب إلى **APIs & Services → Credentials**
4. أنشئ **Service Account** → حمّل ملف JSON
5. ضع الملف في: `storage/app/google-credentials.json`
6. افتح الـ Spreadsheet → شارك مع بريد الـ Service Account (Editor)
7. في `.env`:
```
GOOGLE_SPREADSHEET_ID=your_spreadsheet_id_here
```

### أوراق العمل المطلوبة في الـ Spreadsheet:
| الورقة | الأعمدة |
|--------|---------|
| `Sales` | Reference, Date, User, Customer, Product, SKU, Qty, Price, Subtotal, Discount, Total, Payment |
| `Inventory` | SKU, Name, Category, Qty, Unit, Min, Price, Cost, Status, Updated |
| `Attendance` | Name, Date, CheckIn, CheckOut, Status, Hours, RecordedAt |

> **ملاحظة:** المزامنة تعمل تلقائياً في الخلفية عبر Queue

---

## 📱 إعداد WhatsApp - Twilio (اختياري)

1. سجّل في [twilio.com](https://www.twilio.com) → فعّل WhatsApp Sandbox
2. في `.env`:
```
TWILIO_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_AUTH_TOKEN=xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_WHATSAPP_FROM=whatsapp:+14155238886
WHATSAPP_ADMIN_PHONE=+201019500621
```

### تشغيل Queue Worker (للمزامنة والتنبيهات):
```bash
# في terminal منفصل
php artisan queue:work --tries=3
```

---

## 🔐 الأدوار والصلاحيات
| الدور | الصلاحيات |
|-------|-----------|
| **admin** | كل الصلاحيات |
| **manager** | إدارة المخزون والمستودعات والتحويلات والأقسام والشركاء والتقارير والحضور |
| **cashier** | بيع + عرض المنتجات |
| **warehouse** | إدارة المخزون والمستودعات والتحويلات والأقسام + تسجيل التوريد |
| **employee** | لوحة التحكم فقط |

---

## 📦 الـ Packages (PHP 8.2+)
| Package | الإصدار | الغرض |
|---------|---------|--------|
| `laravel/framework` | ^12.0 | الإطار الأساسي |
| `spatie/laravel-permission` | ^6.0 | الأدوار والصلاحيات |
| `laravel/tinker` | ^2.10 | أداة تجربة تفاعلية |

> **Google Sheets:** تعمل بـ pure PHP openssl (RS256 JWT) بدون أي package خارجي
> **WhatsApp:** تعمل بـ curl مباشر بدون Twilio SDK

---

## ✅ مميزات النظام
- ✅ خصم المخزون فوري لحظة البيع
- ✅ التحقق من توافر الكمية قبل تسجيل البيع
- ✅ سجل كامل لكل حركة دخول/خروج
- ✅ تنبيه WhatsApp تلقائي عند نقص أي صنف
- ✅ تسجيل حضور وانصراف مع كشف التأخير
- ✅ مزامنة تلقائية مع Google Sheets
- ✅ صلاحيات مخصصة لكل دور
- ✅ لوحة تحكم مع رسم بياني للمبيعات
- ✅ تقارير: مبيعات / أرباح / مخزون كامل
- ✅ واجهة عربية RTL احترافية
- ✅ إدارة الموردين وفواتير التوريد مع تحديث المخزون وحركاته تلقائياً
- ✅ أرصدة مستقلة حسب المستودع، مع تحويل المخزون والتسويات
- ✅ إدارة الأقسام والموزعين وربط الموزع بفواتير البيع
- ✅ قارئ باركود في نقطة البيع مع التحقق من توفر المخزون قبل البيع
- ✅ تصدير تقارير المبيعات والمخزون إلى CSV متوافق مع Excel
- ✅ لوحة تحكم تعرض الأصناف النافدة وقيمة المخزون وإجراءات سريعة
- ✅ إنشاء فئة جديدة مباشرة من نموذج إضافة أو تعديل الصنف
- ✅ سجل حضور يومي قابل للبحث والتصفية والتعديل مع كشف الموظفين غير المسجلين
- ✅ تقارير حضور شهرية تتضمن ساعات العمل وإمكانية التصدير CSV

يمكن تحديد المستودع عند التوريد والبيع، وتحويل الأصناف بين المستودعات أو تسوية الرصيد بعد الجرد. كما تتوفر إدارة مستقلة للأقسام والموزعين وربط الموزع بعملية البيع. وتتيح صفحات الحضور البحث باسم الموظف، التصفية بالحالة، تعديل السجلات للمخولين، وتصدير السجل اليومي أو الملخص الشهري إلى CSV.

يُحفظ الباركود كحقل اختياري وفريد لكل صنف. يدعم البيع قارئ باركود USB الذي يرسل الرمز ثم Enter؛ ويمكن كذلك إدخال SKU يدويًا.

### الاختبارات
```bash
php artisan test
```
تعمل الاختبارات على SQLite في الذاكرة ولا تلمس قاعدة بياناتك.
