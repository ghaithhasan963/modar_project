# دليل الإعداد — الحالة الفعلية (مكتمل ✅)

> البيئة انعدت واتنصبت فعلياً على جهازنا بتاريخ 2026-12-13. هاد المستند بيسجل شو انعمل وكيف منرجع نشغل كل شي بعد ما نطفي الجهاز أو نعيد تشغيلو.

## البيئة الحالية

| العنصر | القيمة |
|---|---|
| السيرفر | XAMPP: Apache 2.4.56 + MariaDB 10.4.28 + PHP 8.2.4 |
| Joomla | **5.4.12** منصب عبر المثبت الرسمي CLI بـ `C:\xampp\htdocs\trainingeval` |
| قاعدة البيانات | `trainingeval` — المستخدم `root` بدون كلمة مرور — بادئة الجداول `te_` |
| حساب الإدارة | المستخدم: `admin` — كلمة المرور: `Tr@1nEval#2026` |
| الروابط | الموقع: http://localhost/trainingeval — الإدارة: http://localhost/trainingeval/administrator |
| المكوّن | `com_trainingeval` v0.1.0 منصب بنجاح (14 جدول `te_trainingeval_*` + مجموعات Instructor/Student) |

## تشغيل الخدمات بعد إعادة تشغيل الويندوز

الأسهل: منفتح **XAMPP Control Panel** ومنضغط Start جنب Apache وMySQL.

أو من PowerShell (بيشتغلوا كعمليات مستقلة):

```powershell
# MySQL
Invoke-CimMethod -ClassName Win32_Process -MethodName Create -Arguments @{ CommandLine = '\"C:\xampp\mysql\bin\mysqld.exe\" --defaults-file=\"C:\xampp\mysql\bin\my.ini\" --standalone' }
# Apache
Invoke-CimMethod -ClassName Win32_Process -MethodName Create -Arguments @{ CommandLine = '\"C:\xampp\apache\bin\httpd.exe\" -w' }
```

> ملاحظة من خبرتنا: لما شغلنا Apache/MySQL من جلسة أوامر عادية وقفوا بعد ما الجلسة خلصت؛ أسلوب WMI فوق بيعمل العملية برة شجرة أوامرنا فبتضل حية.

## إعادة بناء حزمة التنصيب (بعد أي تعديل على الكود)

```powershell
php C:\Users\2025\OneDrive\Desktop\modar_project\build\build-zip.php
php C:\xampp\htdocs\trainingeval\cli\joomla.php extension:install --path="C:\Users\2025\OneDrive\Desktop\modar_project\com_trainingeval.zip"
```

- سكربت `build/build-zip.php` بيستخدم `ZipArchive` بـ PHP لأن `Compress-Archive` بالباورشل 5.1 بيكتب أسماء الإدخالات بفواصل `\` غير قياسية فجوملا بيفشل يفكها.
- أمر `extension:install` بيقبل **ملف zip بس** (ما بيقبل مجلد).
- التثبيت بنمط `upgrade` بيقبل التحديث فوق النسخة السابقة بدون حذف البيانات.

## ملاحظات منسجلها

1. **PHP 8.2.4**: دعمها الأمني بيخلص 2026-12-31 وجوملا بتعرض تحذير بذلك. كافية لمشروع التخرج محلياً؛ لو بدنا نرقى لاحقاً منستخدم XAMPP بحزمة PHP أحدث.
2. **Joomla 5 بوضع security-only** (دعم حتى 2027-10-12) — مواصفات المشروع ثابتة على 4/5 فمنضل على 5.4.
3. لغة لوحة الإدارة حالياً إنجليزية؛ حزمة العربية رح تتفتل بمرحلة تحسين RTL (المرحلة 6). المثبّت اكتشف لغة المتصفح العربية لحالها وقت العرض.
4. `water_tanker_db` قاعدة مشروع تاني عالجهاز — المشروع تبعنا ما بيلمسها أبداً.

## المشاكل يلي وقفت معنا بالتنصيب وحلولها (مهم للمناقشة)

| المشكلة | السبب | الحل |
|---|---|---|
| "Unable to install extension" مع `--path` لمجلد | الأمر بيقبل zip بس | منبني zip الأول |
| فشل النسخ داخل المثبّت | Compress-Archive بيكتب فاصلة `\` جوا الـ zip | سكربت `build-zip.php` بـ PHP |
| `Call to undefined method Usergroup::setLocation()` | افترضنا إن جدول Usergroup بيشتغل كـ Nested Table | منكتفى بـ title+parent_id؛ `store()` لحالها بتعيد بناء الشجرة |
