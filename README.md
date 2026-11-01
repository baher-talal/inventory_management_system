# 📦 نظام إدارة المخزون
**Laravel 7 | PHP 7.3 | MySQL | Bootstrap 5 RTL | Google Sheets | WhatsApp**

---

## 🚀 خطوات التثبيت

### 1. تثبيت الـ Dependencies
```bash
composer update
```

### 2. إعداد ملف البيئة
```bash
cp .env.example .env
php artisan key:generate
```

### 3. إعداد قاعدة البيانات
في ملف `.env` عدّل:
```
DB_DATABASE=inventory_db
DB_USERNAME=root
DB_PASSWORD=your_password
```
ثم:
```bash
php artisan migrate
php artisan db:seed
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
GOOGLE_SPREADSHEET_ID=1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgVE2upms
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

## 📦 الـ Packages (كلها تشتغل على PHP 7.3.9)
| Package | الإصدار | الغرض |
|---------|---------|--------|
| `laravel/framework` | ^7.0 | الإطار الأساسي |
| `spatie/laravel-permission` | ^4.0 | الأدوار والصلاحيات |
| `fruitcake/laravel-cors` | ^2.0 | CORS Headers |
| `guzzlehttp/guzzle` | ^7.0 | HTTP Client |
| `fideloper/proxy` | ^4.4 | Trusted Proxies |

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

تُنقل الأرصدة الحالية تلقائياً إلى المستودع الرئيسي عند تطبيق التحديث. يمكن بعد ذلك تحديد المستودع عند التوريد والبيع، وتحويل الأصناف بين المستودعات أو تسوية الرصيد بعد الجرد. كما تتوفر إدارة مستقلة للأقسام والموزعين وربط الموزع بعملية البيع. وتتيح صفحات الحضور البحث باسم الموظف، التصفية بالحالة، تعديل السجلات للمخولين، وتصدير السجل اليومي أو الملخص الشهري إلى CSV.

### تحديث قاعدة البيانات
بعد تنزيل إصدار يتضمن هذه الإضافات، شغّل:
```bash
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder
```

يُحفظ الباركود كحقل اختياري وفريد لكل صنف. يدعم البيع قارئ باركود USB الذي يرسل الرمز ثم Enter؛ ويمكن كذلك إدخال SKU يدويًا.
