# دليل الإعداد — الحالة الفعلية (مكتمل ✅)

> هذه البيئة أُعدّت وأُثبّتت فعلياً في جهازك بتاريخ 2026-12-13. هذا المستند يسجّل ما تم وكيف تستعيد التشغيل بعد إعادة تشغيل الجهاز.

## البيئة الحالية

| العنصر | القيمة |
|---|---|
| السيرفر | XAMPP: Apache 2.4.56 + MariaDB 10.4.28 + PHP 8.2.4 |
| Joomla | **5.4.12** مثبّت عبر المثبّت الرسمي CLI في `C:\xampp\htdocs\trainingeval` |
| قاعدة البيانات | `trainingeval` — المستخدم `root` بدون كلمة مرور — بادئة الجداول `te_` |
| حساب الإدارة | المستخدم: `admin` — كلمة المرور: `Tr@1nEval#2026` |
| روابط | الموقع: http://localhost/trainingeval — الإدارة: http://localhost/trainingeval/administrator |
| المكوّن | `com_trainingeval` v0.1.0 مثبّت بنجاح (14 جدول `te_trainingeval_*` + مجموعات Instructor/Student) |

## تشغيل الخدمات بعد إعادة تشغيل الويندوز

الطريقة الأسهل: افتح **XAMPP Control Panel** واضغط Start أمام Apache وMySQL.

أو من PowerShell (يشتغلون كعمليات مستقلة):

```powershell
# MySQL
Invoke-CimMethod -ClassName Win32_Process -MethodName Create -Arguments @{ CommandLine = '"C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone' }
# Apache
Invoke-CimMethod -ClassName Win32_Process -MethodName Create -Arguments @{ CommandLine = '"C:\xampp\apache\bin\httpd.exe" -w' }
```

> ملاحظة: بدأنا Apache/MySQL من جلسة أوامر عادية فتوقفوا بعد انتهاء الجلسة؛ أسلوب WMI أعلاه يخلق العملية خارج شجرة أوامرنا فتبقى حيّة.

## إعادة بناء حزمة التثبيت (بعد أي تعديل على الكود)

```powershell
php C:\Users\2025\OneDrive\Desktop\modar_project\build\build-zip.php
php C:\xampp\htdocs\trainingeval\cli\joomla.php extension:install --path="C:\Users\2025\OneDrive\Desktop\modar_project\com_trainingeval.zip"
```

- سكربت `build/build-zip.php` يستخدم `ZipArchive` في PHP لأن `Compress-Archive` في PowerShell 5.1 يكتب أسماء الإدخالات بفواصل `\` غير قياسية فيفشل استخراجها لدى Joomla.
- أمر `extension:install` يقبل **ملف zip فقط** (لا يقبل مجلد).
- التثبيت بنمط `upgrade` فيقبل التحديث فوق النسخة السابقة دون حذف البيانات.

## ملاحظات مسجّلة

1. **PHP 8.2.4**: دعمها الأمني ينتهي 2026-12-31 وJoomla تعرض تحذيراً بذلك. كافية لمشروع التخرج محلياً؛ إن رغبت بالترقية لاحقاً نستخدم XAMPP بحزمة PHP أحدث.
2. **Joomla 5 في وضع security-only** (دعم حتى 2027-10-12) — مواصفات مشروعك ثابتة على 4/5 لذا نبقى على 5.4.
3. لغة لوحة الإدارة حالياً إنجليزية؛ حزمة العربية ستُفعّل بمرحلة تحسين RTL (المرحلة 6). المثبّت اكتشف لغة المتصفح العربية تلقائياً وقت العرض.
4. `water_tanker_db` قاعدة مشروع آخر على جهازك — لا يلمسها هذا المشروع أبداً.

## المشاكل التي واجهت التثبيت وحلولها (للتوثيق)

| المشكلة | السبب | الحل |
|---|---|---|
| "Unable to install extension" مع `--path` لمجلد | الأمر يقبل zip فقط | بناء zip أولاً |
| فشل النسخ داخل المثبّت | Compress-Archive يكتب فاصلة `\` داخل zip | سكربت `build-zip.php` بـ PHP |
| `Call to undefined method Usergroup::setLocation()` | جدول Usergroup ليس Nested Table بكلاسه | الاكتفاء بـ title+parent_id؛ `store()` يعيد بناء الشجرة |
