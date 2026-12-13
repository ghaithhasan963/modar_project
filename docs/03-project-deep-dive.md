# الفهم العميق للمشروع — المرجع الكامل (للمناقشة والتقرير)

> هدف هذا الملف: أن تفهم **كل قطعة** في المشروع، لماذا وُجدت، وكيف تعمل، حتى تجيب عن أي سؤال بثقة. مرتّب من الصورة الكبيرة نحو التفاصيل الدقيقة.

---

## القسم 1: الصورة الكبيرة

### 1.1 ما الذي نبنيه؟
نظام ويب متكامل لإدارة **الحزم التدريبية والمقررات الأكاديمية**: المدرّب ينشئ مقررات وبنك أسئلة وامتحانات، الطالب يسجّل ويقدم الامتحانات ويرى نتائجه وتقدمه، والمدير يراقب الإحصائيات العامة — مع تقارير ورسوم بيانية وإشعارات داخلية.

### 1.2 ما الذي نبنيه بأنفسنا وما الذي نستخدمه جاهزاً؟ (سؤال مناقشة شبه مؤكد)

| نبنيه بأنفسنا (Component مخصص) | نستخدمه جاهزاً من Joomla |
|---|---|
| منطق المقررات والتسجيل | نظام المستخدمين (تسجيل، دخول، كلمات مرور مشفّرة bcrypt) |
| بنك الأسئلة والامتحانات | مجموعات المستخدمين والصلاحيات ACL |
| واجهة الامتحان التفاعلية (JS) | جلسات الجلسة والأمان (توكنات CSRF) |
| التصحيح التلقائي واليدوي | نظام القوالب (Atum للإدارة، Cassiopeia للموقع) |
| التقارير والرسوم (Chart.js) | نظام اللغات والترجمة (INI) |
| الإشعارات الداخلية | قاعدة البيانات Query Builder والجداول API |

**السبب**: المواصفة تمنع الإضافات الجاهزة (LMS/اختبارات) لأن الهدف إظهار مهارة بناء المنطق يدوياً بنمط MVC، مع الاستفادة من البنية التحتية المجرّبة أمنياً في Joomla.

### 1.3 أنواع الإضافات في Joomla (الفرق حاسم للمناقشة)

| النوع | ماذا يفعل | مثال في مشروعنا |
|---|---|---|
| **Component** | تطبيق كامل يُنفَّذ في وسط الصفحة، له إدارة خلفية وقاعدة بيانات خاصة | `com_trainingeval` — قلب المشروع كله |
| Module | صندوق صغير بموضع محدد من القالب (يمين، فوتر...) | مستقبلاً: وحدة "الإشعارات غير المقروءة" (اختياري) |
| Plugin | هوك يتفاعل مع أحداث النظام | مستقبلاً: إرسال بريد عند الموافقة |
| Template | الشكل العام (HTML/CSS للنظام كله) | نستخدم Atum/Cassiopeia كما هي |
| Package | حزمة تضم عدة إضافات معاً | لا نحتاجه |

**ليش Component وليس Module؟** لأن المنطق الكامل (نماذج، جداول، صلاحيات، إدارة خلفية، تدفقات متعددة الصفحات) يتطلب تطبيقاً كاملاً؛ الـ Module مجرد صندوق عرض.

---

## القسم 2: دورة حياة الطلب — كيف يعمل Joomla من URL حتى HTML

هذا التسلسل هو **أهم شي تفهمه**، لأن أي سؤال "كيف يشتغل؟" يبدأ من هون:

```mermaid
flowchart TD
    A[المتصفح يطلب URL<br>index.php?option=com_trainingeval&view=courses] --> B[Apache يستقبل على المنفذ 80<br>ويمرر الطلب لـ PHP عبر mod_php]
    B --> C[ملف index.php الجذري لجوملا<br>يعرّف الثوابت ويحمّل الإطار]
    C --> D[حاوية الخدمات DI Container<br>تُبنى وتُسجل الخدمات الأساسية]
    D --> E[تطبيق الموقع CMSApplication<br>يحلل الـ SEF Router ويفكك option/view/task]
    E --> F[ExtensionManager يقلع المكوّن:<br>يقرأ سجل المكوّن من #__extensions<br>ويحمّل services/provider.php]
    F --> G[provider.php يسجل بالمصنعيات:<br>MVCFactory + DispatcherFactory + RouterFactory]
    G --> H[الـ Dispatcher يقرأ اسم الـ Controller من الطلب<br>ويطلبها من MVCFactory]
    H --> I[MVCFactory يبني اسم الكلاس بالـ namespace:<br>...Site\Controller\CoursesController وينشئ نسخة]
    I --> J[Controller.execute: يفحص الصلاحيات ACL + توكن CSRF<br>ثم يستدعي الموديل]
    J --> K[Model: يبني استعلامات عبر Query Builder<br>Prepared Statements ويعيد بيانات نظيفة]
    K --> L[View تجمع البيانات وتحدد القالب tmpl]
    L --> M[ملف tmpl/courses/default.php<br>يطبع HTML مع Escape ضد XSS]
    M --> N[القالب العام Cassiopeia يغلّف المخرجات<br>ويُعاد HTML كامل للمتصفح]
```

### 2.1 كيف يُشتق اسم كل كلاس؟ (قواعد MVCFactory)

عند طلب `view=courses` بالواجهة الخلفية (Administrator):

| الطبقة | الكلاس المتوقع | مسار الملف |
|---|---|---|
| Controller | `Modar\Component\Trainingeval\Administrator\Controller\CoursesController` | `admin/src/Controller/CoursesController.php` |
| Model | `Modar\Component\Trainingeval\Administrator\Model\CoursesModel` | `admin/src/Model/CoursesModel.php` |
| Table | `Modar\Component\Trainingeval\Administrator\Table\CourseTable` | `admin/src/Table/CourseTable.php` |
| View | `Modar\Component\Trainingeval\Administrator\View\Courses\HtmlView` | `admin/src/View/Courses/HtmlView.php` |
| القالب | — | `admin/tmpl/courses/default.php` |

ملاحظات ذكية للمناقشة:
- اسم الـ **Table** بالمفرد (CourseTable) والـ Model/View/Controller بالجمع (CoursesModel) للقوائم، وبالمفرد للشاشات التحريرية (CourseModel + view=course + forms/course.xml).
- الجداول تنتمي دائماً لقسم **Administrator** في الـ namespace حتى لو استخدمها كود الموقع — لأن MVCFactory يعرف يجيبها تلقائياً.
- ملفات الـ tmpl بأسماء صغيرة (lowercase) — Joomla يحتفظ بالأحرف الكبيرة لملفات كلاسات PHP.

---

## القسم 3: تشريح ملفات المشروع — ملف ملف

### 3.1 `trainingeval.xml` — ملف الـ Manifest (هوية المكوّن)

هذا الملف هو "بطاقة تعريف" يقرأها مثبّت Joomla. وسم بوسم:

| الوسم | المعنى |
|---|---|
| `<extension type="component" method="upgrade">` | النوع component، وmethod=upgrade يعني التثبيت فوق نسخة قديمة يُحدّثها بدل الرفض |
| `<name>COM_TRAININGEVAL</name>` | اسم العرض، مفتاح ترجمة يُحلّ من ملفات اللغة |
| `<element>com_trainingeval</element>` | المعرّف الفريد داخل جدول `#__extensions` (لو حذفنا الوسم يُشتق من اسم الملف trainingeval.xml) |
| `<namespace path="src">Modar\Component\Trainingeval</namespace>` | **سطر جوهري**: يولّد بادئتين تلقائياً — `\Site` يشير لـ `components/com_trainingeval/src` و`\Administrator` يشير لـ `administrator/components/com_trainingeval/src`. Joomla يسجلها في خريطة التحميل `autoload_psr4.php` |
| `<scriptfile>script.php</scriptfile>` | سكربت التثبيت (يُنفَّذ عند install/update/uninstall) |
| `<install><sql><file driver="mysql" charset="utf8">sql/install.mysql.utf8.sql</file>` | ملف SQL يُنفَّذ عند التثبيت؛ `#__` تُستبدل ببادئة الموقع `te_` |
| `<uninstall>...` | ملف SQL عند الإزالة |
| `<files folder="site">...</files>` | ملفات الواجهة الأمامية تُنسخ من مجلد `site/` بالحزمة إلى `components/com_trainingeval/` |
| `<media folder="media" destination="com_trainingeval">` | ملفات css/js تُنسخ إلى `media/com_trainingeval/` (أصول ثابتة خارج كود PHP) |
| `<administration><menu view="dashboard">` | عنصر القائمة الرئيسي بلوحة الإدارة |
| `<administration><submenu><menu view="courses">` | عناصر القائمة الفرعية — كل واحد يفتح view معيّن |
| `<administration><files folder="admin">` | ملفات الخلفية تُنسخ إلى `administrator/components/com_trainingeval/` (شامل access.xml و config.xml) |

### 3.2 `script.php` — سكربت التثبيت

- **تسمية الكلاس إلزامية**: `Com_TrainingevalInstallerScript` — Joomla يشتق الاسم من الـ element (com_ → Com_ + CamelCase + InstallerScript) ويحمّل الملف قبل/بعد خطوات التثبيت.
- **دورات الحياة**: `install()` / `update()` / `uninstall()` / `preflight()` / `postflight($type, $parent)` — نحن نستخدم `postflight` لأنها تعمل **بعد** إنشاء الجداول ونسخ الملفات وتسجيل المكوّن، فالبيئة جاهزة.
- **ماذا يفعل؟**
  1. يبحث عن مجموعة **Registered** (الأب المنطقي).
  2. ينشئ مجموعتي **Instructor** و **Student** إن لم تكونا موجودتين: يكفي تعيين `title` و `parent_id` ثم `store()` — لأن جدول Usergroup في Joomla **ليس** Nested Table بكلاسه، بل `store()` يستدعي `rebuild()` الذي يعيد بناء قيم `lft/rgt` للشجرة كلها تلقائياً. (مشكلة حقيقية واجهتنا وحلّيناها — قصة موثقة بالقسم 9).
  3. يخزّن معرّفي المجموعتين في **إعدادات المكوّن** (عمود params في `#__extensions` بصيغة JSON): `{"instructor_group_id":10,"student_group_id":11}`.
- **ليش نخزن المعرّفات بدل البحث بالاسم وقت التشغيل؟** لأن المدير قد يعيد تسمية المجموعة من لوحة Joomla؛ المعرّف ثابت فتبقى فحوصات ACL صحيحة. ولا نكتب فوق القيم عند التحديث (نتحقق `empty($params[$key])` قبل الكتابة).

### 3.3 `admin/services/provider.php` و `site/services/provider.php` — حاويات الخدمات

Joomla 4/5 تتبع مبدأ **Dependency Injection**: بدل أن "تلتصق" الكلاسات ببعضها (new داخل new)، تُسجَّل مصانع في حاوية، وكل كلاس يستقبل اعتمادياته جاهزة.

- `MVCFactoryServiceProvider('\\Modar\\Component\\Trainingeval')`: مسجّل مصنع إنشاء كلاسات MVC — يعرف يركّب الـ namespace الصحيح حسب القسم (Site/Administrator).
- `ComponentDispatcherFactoryServiceProvider`: مصنع الـ Dispatcher — الكائن الذي يقرأ الطلب ويقرر أي Controller يشتغل.
- `RouterFactoryServiceProvider` (الموقع فقط): مصنع روابط SEF لتحويل الروابط الودّية.
- `MVCComponent`: كائن الإضافة نفسه، نربطه بالمصانع عبر `setMVCFactory()` و `setRouter()`.
- الملفان **متماثلان تقريباً** — فرقهما الوحيد: نسخة الموقع تضيف RouterFactory لأن الواجهة الأمامية تحتاج توليد روابط SEF، أما الخلفية فروابطها مباشرة.

### 3.4 `admin/access.xml` — خريطة الصلاحيات ACL

- `<section name="component">`: صلاحيات على مستوى المكوّن كله.
- `<section name="course">` و `exam` و `question`: صلاحيات على مستوى العنصر الواحد (يستطيع المدير مثلاً منح مجموعة معينة صلاحية تعديل مقرر محدد فقط).
- الإجراءات `core.*` هي إجراءات Joomla القياسية (manage/create/edit/delete/edit.state/admin)، وأضفنا إجراءين مخصصين:
  - `trainingeval.grade`: تصحيح الإجابات ونشر النتائج.
  - `trainingeval.reports`: عرض التقارير.
- **قاعدة ذهبية أمنية**: هذه التعريفات لا تُظهر أزراراً فقط — كود الـ Controller **يفحصها على السيرفر** عبر `$this->app->getIdentity()->authorise('core.edit', 'com_trainingeval.course.' . $id)` قبل تنفيذ أي شيء. إخفاء الزر في الواجهة ليس حماية.

### 3.5 `admin/config.xml` — إعدادات المكوّن

- أي مكوّن له config.xml تظهر صفحة إعداداته تلقائياً عبر `com_config` (بلا كود إضافي).
- إعداداتنا: `default_pass_score` (60%)، `default_attempts` (1)، `csv_max_rows` (1000)، `notify_enrollment`، `notify_result`.
- تُقرأ وقت التشغيل بـ `$this->getParams()` أو `ComponentHelper::getParams('com_trainingeval')`.

### 3.6 ملفات اللغة (INI)

- `com_trainingeval.ini`: يُحمّل داخل صفحات المكوّن.
- `com_trainingeval.sys.ini`: يُحمّل في شاشات إدارة الإضافات والقوائم (مثل إدارة الإضافات وقوائم المنيو).
- الصيغة: `KEY="القيمة"` بترميز UTF-8. نحن نبني الواجهة على **مفاتيح ترجمة** بالكامل — فتغيير اللغة لا يتطلب لمس الكود (عربية RTL أساسية + إنجليزية).
- Joomla يحمل اللغة من مجلد اللغة العام ثم من مجلد المكوّن نفسه (`language/ar-AA/`).

### 3.7 `media/` — الأصول الثابتة

- تُنسخ إلى `media/com_trainingeval/` — منفصلة عن الكود، وتُحمّل بالمتصفح مباشرة (كاش أسرع).
- `css/site.css`: أنماط واجهة الموقع بمسارات CSS منطقية (`padding-inline`, `margin-block`) — تعمل تلقائياً مع RTL وLTR.
- `js/`: ستوضع فيه سكربتات الامتحان والرسوم بالمراحل 3–5.
- **ملف `index.html` الفاضي بكل مجلد**: ممارسة Joomla قياسية لمنع عرض قوائم الملفات (Directory Listing) لو فُتح مسار المجلد بالمتصفح مباشرة — طبقة أمان صغيرة. (وهي أيضاً حلّت مشكلة ثانية: أدوات الضغط تتجاهل المجلدات الفارغة فكان المثبّت يفشل).

### 3.8 `admin/sql/install.mysql.utf8.sql` و `uninstall...sql`

- التسمية القياسية: `install.<driver>.<charset>.sql` ويجب أن تطابق إعلان الـ manifest.
- **قاعدة `#__`**: Joomla يستبدلها ببادئة الموقع عند التنفيذ — لذلك تعمل المكوّنات مع أي بادئة (عندنا `te_`).
- المحرك InnoDB إلزامي لأنه الوحيد الداعم للمفاتيح الأجنبية والمعاملات (Transactions).
- utf8mb4 وليس utf8: يدعم كل رموز يونيكود (إيموجي، رموز رياضية) — utf8 القديم في MySQL يحفظ 3 بايتات فقط للحرف.

---

## القسم 4: قاعدة البيانات — القرارات والتفاصيل

### 4.1 لماذا 14 جدول والمواصفة طلبت 13؟

الجدول الإضافي `attempt_answer_options`. السبب: سؤال "اختيار من متعدد بإجابة **أو أكثر**" يعني الطالب قد يختار 0..N خياراً لكل سؤال — هذه علاقة متعدد-إلى-متعدد بين الإجابة والخيارات، ويُخزَّن كل خيار مختار **بصف مستقل** في جدول ربط. تخزينها JSON/نص كان سيكسر التطبيع ويمنع الفهرسة والتقارير الدقيقة.

### 4.2 قاعدة أنواع المفاتيح (اكتُشفت من كود Joomla الفعلي)

- `#__users.id` في Joomla 5 هو `int` **موقّع** (signed).
- المفاتيح الأجنبية في MySQL ترفض إنشاء القيد إذا اختلفت الأنواع/الإشارة → كل عمود يشير لمستخدم (user_id, instructor_id...) هو `int NOT NULL` موقّع، وكل مفتاح داخلي بين جداولنا هو `int unsigned` مطابق لمفاتيحنا الأساسية.

### 4.3 سياسة حذف المفاتيح الأجنبية (سؤال متكرر بالمناقشة)

| العلاقة | القاعدة | التبرير |
|---|---|---|
| `courses.instructor_id → users` | **RESTRICT** | لا يُحذف مدرّب عليه مقررات قبل إعادة إسنادها — منع فقدان بيانات صامت |
| `enrollments.user_id / attempts.user_id / notifications.user_id → users` | **CASCADE** | حذف حساب مستخدم ينظف آثاره بالكامل (متسق مع الخصوصية) |
| `questions → courses` | CASCADE | المقرر ابن الأصل |
| `attempts.question_id → questions` | **RESTRICT** | سؤال استُخدم في محاولة امتحان **لا يُحذف نهائياً** — حماية السجل التاريخي (الحذف يصبح منطقياً عبر state=-2) |
| `attempt_answer_options.option_id → question_options` | RESTRICT | نفس المنطق للخيارات المُجابة |
| `enrollments.package_id → packages` | **SET NULL** | حذف الحزمة لا يلغي التسجيل نفسه — التسجيل بالمقرر يبقى |
| `results → attempts/exams/courses` | CASCADE | النتيجة اشتقاقية من المحاولة |

### 4.4 الجداول الـ 14 — الغرض من كل واحد

| الجدول | الغرض | أهم الأعمدة |
|---|---|---|
| `packages` | الحزم التدريبية (مجموعة مقررات + مدة + سعر اختياري) | duration_days, price |
| `courses` | المقررات | code فريد، instructor_id، start/end_date، capacity (0=بلا حد) |
| `package_courses` | ربط M:N بين الحزم والمقررات | UNIQUE(package_id, course_id) يمنع التكرار |
| `enrollments` | تسجيل الطالب بموافقة | status آلة حالات، UNIQUE(course_id,user_id) يمنع تسجيل مزدوج |
| `question_categories` | مواضيع/تصنيفات الأسئلة لكل مقرر | UNIQUE(course_id,title) |
| `questions` | بنك الأسئلة | type (single/multiple/truefalse/short)، difficulty، points، explanation |
| `question_options` | خيارات الأسئلة الموضوعية | is_correct للتصحيح التلقائي |
| `exams` | إعدادات الامتحان | selection_mode، time_limit، attempts_allowed، open/close_at، pass_score، shuffle، show_correct_answers، publish_results |
| `exam_questions` | أسئلة كل امتحان | points اختيارية لتجاوز درجة السؤال، UNIQUE يمنع تكرار السؤال بالامتحان |
| `attempts` | محاولات الطالب | attempt_number، status، **question_ids JSON snapshot**، **expires_at من السيرفر**، score/percentage/passed |
| `attempt_answers` | إجابة الطالب لكل سؤال | answer_text للقصيرة، is_correct (NULL=لم يُصحح)، graded_by/graded_at |
| `attempt_answer_options` | الخيارات المختارة لكل إجابة (جدول الربط) | UNIQUE(attempt_answer_id, option_id) |
| `results` | النتائج النهائية (طبقة التقارير) | published (النشر للطالب)، فهرس (course_id, passed) لتقارير النجاح |
| `notifications` | إشعارات داخلية | type + is_read + فهرس (user_id, is_read) |

### 4.5 قرارات تصميمية متعمدة (نقاط قوة بالمناقشة)

1. **لقطة JSON لأسئلة المحاولة** (`attempts.question_ids`): عند بدء امتحان عشوائي نثبت أسئلة المحاولة وترتيبها وقت البدء. لو حُرّر الامتحان أو تغير بنك الأسئلة أثناء تقديم طالب، تظل محاولته متسقة وقابلة للتصحيح. (دينمَعلة مقصودة لمخالفة "عدم قابلية تغير ما عُرض").
2. **جدول results منفصل**: المحاولة = كيان تشغيلي؛ النتيجة = كيان تقاريري له حالة نشر. نشر النتيجة للطالب لا يعبث بجدول المحاولات، وفهرسة التقارير أنظف.
3. **آلات حالات صريحة** بعمود status نصي موثق بالقيم: enrollments: pending→approved→completed/withdrawn؛ attempts: in_progress→submitted→graded أو expired.
4. **فهارس مركبة مدروسة حسب الاستعلامات المتوقعة**: (user_id, status) لقائمة مقررات الطالب، (course_id, passed) لنسبة النجاح، (user_id, is_read) للإشعارات غير المقروءة، UNIQUE(exam_id,user_id,attempt_number) التي **تمنع قاعدة بياناتياً** تجاوز عدد المحاولات حتى لو حاول كودنا الخطأ أو اثنان طلبان متزامنان.
5. **أعمدة Joomla القياسية** في كل جدول رئيسي: state (1/0/-2 حذف منطقي)، access، asset_id (ربط ACL)، created/modified/created_by، checked_out/checked_out_time (قفل تحرير متزامن).

### 4.6 معلومة التطبيع (Normalization)

التصميم يحقق 3NF: لا مجموعات متكررة (1NF)، لا اعتماد جزئي على مفتاح مركب (2NF — لاحظ exam_questions مفصولة عن exams والأسئلة مفصولة عن المقررات)، لا اعتماد متعدٍ (3NF — بيانات المدرّب في users لا تتكرر). الاستثناءان المتعمدان (snapshot JSON و results كطبقة cache تقاريرية) لهما مبرر موثق أعلاه.

---

## القسم 5: الصلاحيات ACL — كيف تعمل فعلياً

### 5.1 بنية المجموعات

```
Public (1)
├── Guest (9)
├── Manager (6) → Administrator (7)
└── Registered (2)
    ├── Instructor (10)   ← أنشأها script.php
    └── Student (11)      ← أنشأها script.php
    └── Author → Editor → Publisher (افتراضية جوملا)
```

- الصلاحية **تورَّث للأبناء** تلقائياً (Registered يستطيع الدخول للموقع → أبناؤه كذلك).
- **User Group ≠ Access Level**: المجموعة تُمنح صلاحيات (فعل ما)، ومستوى الوصول يُمنح لمحتوى (من يرى ماذا). المقرر له عمود access يحدد مستوى الرؤية.

### 5.2 جدول `#__assets` وقواعد JSON

كل مكوّن وعنصر له سجل asset بشجرة هرمية (root.1 في الأعلى). قواعد الصلاحيات JSON مثل `{"core.manage":{"10":1}}` تعني: المجموعة 10 (Instructor) مسموح لها manage. الفحص يصعد بالشجرة ويدمج القواعد، ثم ينظر لمجموعات المستخدم كلها.

### 5.3 كيف سنطبق الدور الثلاثة عملياً (المرحلة 2+)

| الدور | مصدر صلاحيته | حماية إضافية بالكود |
|---|---|---|
| المدير | Super Users أو core.manage على المكوّن | يرى كل شيء |
| المدرّب | core.manage + core.create على المكوّن | **فحص ملكية**: كل استعلام تحرير يضيف `AND instructor_id = currentUser` — لا يعتمد الواجهة |
| الطالب | عضوية مجموعة Student + صلاحيات الموقع | استعلاماته مقيدة دائماً `WHERE user_id = currentUser` (ضد IDOR) |

---

## القسم 6: متطلبات الأمان — كل بند وميكانيزمه داخل Joomla

| المتطلب | الميكانيزم | أين يتحقق |
|---|---|---|
| Prepared Statements | Query Builder: `->where('id = :id')->bind(':id', $id, ParameterType::INTEGER)` — لا دمج نصوص أبداً | كل Model (المرحلة 2+) |
| CSRF | كل نموذج يطبع `<input name="token">` بقيمة `Session::getFormToken()` (هاش مربوط بمعرف الجلسة)؛ كل Controller ينفذ `Session::checkToken()` وإلا رفض | كل حفظ/حذف/AJAX |
| XSS | الطباعة عبر `htmlspecialchars` عبر مساعدات القوالب (Text::_، $this->escape) — مدخلات المستخدم لا تُطبع خاماً | كل tmpl |
| IDOR | كل استعلام بيانات طالب يُقيَّد بمعرّفه من الجلسة — لا نثق أبداً بـ attempt_id قادم من الرابط دون تحقق ملكية | Attempts/Results |
| وقت الامتحان من السيرفر | `expires_at = started_at + time_limit` يُحسب ويُخزن عند البدء؛ أي تسليم بعد expires_at يرفض **من السيرفر**؛ العداد بالمتصفح عرض فقط | محرك الامتحان (المرحلة 4) |
| حد المحاولات | UNIQUE(exam_id,user_id,attempt_number) + فحص attempts_allowed قبل الإنشاء | قاعدة البيانات + Model |
| رفع CSV آمن | فحص الامتداد (.csv فقط) والحجم وحد الصفوف من الإعدادات، قراءة سطرية، تحقق كل صف، لا تنفيذ أي محتوى | استيراد الأسئلة (المرحلة 3) |
| حد تسجيل الدخول | Joomla مدمج: قفل مؤقت بعد محاولات فاشلة + bcrypt لكلمات مرور + جلسات موقعة | النظام الأساسي |
| التحقق من المدخلات | طبقتان: Forms validation (XML rules: required, unique...) + Table::check() على السيرفر | كل النماذج |

---

## القسم 7: بيئة التشغيل (XAMPP) — ما تحتاج شرحه لو سُئلت

- **Apache** (منفذ 80): يستقبل HTTP ويشغّل PHP كوحدة `mod_php` — لا خادم تطبيق منفصل.
- **MariaDB** (منفذ 3306): خادم قاعدة البيانات؛ XAMPP الافتراضي root بدون كلمة مرور — مقبول محلياً فقط.
- **PHP 8.2**: ملاحظة موثقة — دعمه الأمني ينتهي 2026-12-31؛ كافية لمشروع تخرج محلي.
- **الأدوات CLI المستخدمة** (تُظهر إتقاناً بالمناقشة):
  - `php installation/joomla.php install ...` — تثبيت Joomla كامل دون متصفح.
  - `php cli/joomla.php extension:install --path=...zip` — تثبيت إضافة دون متصفح.
  - `build/build-zip.php` — بناء الحزمة بـ ZipArchive (مسارات `/` قياسية).

### القصة الحقيقية: 3 مشاكل واجهتنا أثناء التثبيت (مادة ذهبية للمناقشة — تثبت أنك لم تنسخ)

1. **`extension:install --path` ب مجلد فشل**: قرأنا كود الأمر الرسمي فاكتشفنا أنه يستدعي `InstallerHelper::unpack()` التي تعالج أرشيفات فقط → الحل: بناء zip أولاً.
2. **فشل نسخ الملفات أثناء التثبيت**: فحصنا إدخالات الـ zip فوجدنا PowerShell 5.1 يكتبها بفواصل `\` غير قياسية → بنينا `build-zip.php` بـ PHP يكتب فاصلة `/`.
3. **`Call to undefined method Usergroup::setLocation()`**: افترضنا أن جدول المستخدمين Nested Table — قراءة الكلاس أظهرت أن `store()` يستدعي `rebuild()` بنفسه → حذفنا الاستدعاء وأبقينا title+parent_id فقط.

**الدرس**: أداة القراءة للكود المصدري أسرع من التخمين، وكل حل موثق في `docs/01-setup-guide.md`.

---

## القسم 8: التدفق المستقبلي للامتحان (المرحلة 4) — خططته مسبقاً في التصميم

```mermaid
sequenceDiagram
    participant S as الطالب (متصفح)
    participant C as Controller (سيرفر)
    participant D as قاعدة البيانات

    S->>C: GET exam.view + زر "بدء المحاولة"
    C->>C: فحص: مسجّل؟ نافذة مفتوحة؟ محاولات متاحة؟
    C->>D: INSERT attempt (status=in_progress, question_ids=JSON, expires_at=NOW()+المدة)
    C-->>S: صفحة الأسئلة + العداد (من expires_at فقط!)
    loop حفظ تلقائي كل 15-30 ثانية
        S->>C: POST AJAX إجابة (token CSRF داخل الطلب)
        C->>C: تحقق ملكية المحاولة + ليست منتهية
        C->>D: UPSERT attempt_answers
    end
    S->>C: زر تسليم (أو انتهاء expires_at على السيرفر)
    C->>D: تحديث status=submitted + تصحيح موضوعي فوري
    C->>D: INSERT results (published حسب إعداد الامتحان)
    C->>D: INSERT notification "result_published"
    C-->>S: النتيجة الفورية (إن سمح الامتحان) أو "بانتظار التصحيح"
```

نقاط أمنية مدمجة بالتصميم: العداد يُحسب من `expires_at` المخزنة (السيرفر هو المرجع)، التصحيح اليدوي للإجابات القصيرة عبر شاشة المدرّب المقيّدة بـ `trainingeval.grade`، وIDOR مستحيل لأن كل قراءة/كتابة تُقيَّد بـ `attempt.user_id = current user`.

---

## القسم 9: خريطة المراحل ↔ المتطلبات

| المرحلة | ما يُسلّم | جداول/أجزاء معنية |
|---|---|---|
| 1 (منجزة) | البنية + manifest + SQL + تثبيت فعلي | كل الجداول، المجموعات، القوائم |
| 2 | إدارة المقررات والحزم + التسجيل والموافقة + ACL | courses, packages, package_courses, enrollments + Forms/Controllers خلفية + واجهة طالب |
| 3 | بنك الأسئلة + استيراد CSV + منشئ الامتحانات | questions, options, categories, exams, exam_questions |
| 4 | واجهة الامتحان (عداد/حفظ تلقائي/تسليم) + التصحيح | attempts, attempt_answers, attempt_answer_options, results + JS |
| 5 | التقارير والرسوم (Chart.js) وتصدير CSV/PDF + شارات | استعلامات تجميعية على كل الجداول |
| 6 | تحصين أمان + RTL كامل + بيانات تجريبية (مدير، مدرّبان، 10 طلاب، 3 مقررات، 30 سؤال، امتحانين، محاولات) | استعراض شامل |
| 7 | اختبار وظيفي/أمني + توثيق نهائي (use cases, ERD, لقطات) | docs |

---

## القسم 10: بنك أسئلة المناقشة المتوقعة (Q&A)

**س: لماذا Joomla وليس Laravel أو Django؟**
ج: متطلبات المشروع تعتمد أصلاً على نظام مستخدمين وصلاحيات وقوالب جاهزة؛ Joomla يوفر هذه البنية التحتية الأمنية المجرّبة (جلسات، bcrypt، CSRF، ACL) ويتيح التركيز على منطق الأعمال — وهذا صراحة مطلوب في المواصفة: "Component مخصص يدوي" فوق Joomla.

**س: ما نمط الـ MVC ووظيفة كل طبقة في مشروعنا تحديداً؟**
ج: Controller يستقبل الطلب ويفحص الصلاحيات والتوكن ثم يستدعي الموديل؛ Model يملك منطق البيانات (استعلامات Query Builder، التحقق، جدول Table)؛ View تجمع البيانات وتختار القالب؛ tmpl يطبع HTML فقط. الفائدة: فصل الاهتمامات — تغيير الشكل لا يمس المنطق، والاختبار ممكن لكل طبقة.

**س: كيف يعرف Joomla أي كلاس يشغّله من الرابط؟**
ج: الرابط يحمل option=view/task؛ Dispatcher يقرأها ويطلب الكلاس من MVCFactory التي تركّب الاسم بالـ namespace وتتحقق من وجود الملف بخرائط PSR-4 المسجلة أثناء التثبيت.

**س: ما وظيفة provider.php؟**
ج: تسجيل خدمات المكوّن في حاوية DI (MVCFactory, DispatcherFactory, RouterFactory) وربط كائن الإضافة بها — أول ما يُقلع المكوّن في كل طلب.

**س: كيف تضمن أن الطالب لا يرى نتائج غيره؟**
ج: لا نثق بأي معرف قادم من الرابط؛ كل استعلام يُقيَّد `WHERE user_id = :current` المأخوذ من الجلسة، والفحص المزدوج على مستوى المحاولة (التحميل عبر model يتحقق من الملكية قبل إرجاع البيانات).

**س: كيف تفرض وقت الامتحان؟**
ج: expires_at يُحسب ويُخزن عند بدء المحاولة؛ كل حفظ وتسليم يقارن بوقت السيرفر؛ نهاية العداد بالمتصفح مجرد تحسين تجربة يطلق التسليم مبكراً، لكن القرار النهائي سيرفري.

**س: ما الفرق بين CASCADE و RESTRICT و SET NULL وأين استخدمت كل واحدة؟**
ج: راجع جدول 4.3 — الخلاصة: CASCADE للبيانات الملحقة بمالكها، RESTRICT لحماية السجل التاريخي والمسؤوليات، SET NULL عندما تكون العلاقة اختيارية.

**س: لماذا int موقّع لمفاتيح المستخدمين؟**
ج: قرأت تعريف `#__users` في مخطط Joomla 5 الرسمي: id موقّع؛ ومحرك InnoDB يرفض FK بين أنواع مختلفة الإشارة — خطأ واجهناه بالفعل عند الاختبار.

**س: لماذا جدول results منفصل عن attempts؟**
ج: فصل الاهتمامات: المحاولة تشغيلية قابلة للتعدد، النتيجة كيان تقاريري له دورة نشر (published) وفهارس تقارير خاصة — ومنع تعديل محاولات تاريخية عند نشر النتيجة.

**س: كيف يعمل التصحيح التلقائي؟**
ج: للأسئلة الموضوعية نقارن الخيارات المختارة (attempt_answer_options) بمجموعة الخيارات الصحيحة (is_correct=1) — مساواة كاملة = صحيح للنوع multiple، وصح/خطأ حالة خاصة منه؛ الإجابات القصيرة تبقى is_correct=NULL لتُصحح يدوياً بشاشة المدرّب.

**س: كيف يمنع النظام تجاوز عدد المحاولات؟**
ج: طبقتان: فحص عداد المحاولات في الموديل قبل الإنشاء، وقيود قاعدة بيانات UNIQUE(exam_id,user_id,attempt_number) — حتى مع طلبين متزامنين يرفض الثانية قاعدة البيانات.

**س: ما وظيفة ملفات index.html في كل مجلد؟**
ج: منع عرض قوائم المجلدات إن فتحها أحدهم مباشرة (ممارسة Joomla القياسية).

**س: ما وظيفة access.xml ومتى يُقرأ؟**
ج: يعرّف الإجراءات القابلة للمنح (core.* + مخصصة) بمستويات المكوّن والعناصر؛ يُقرأ بشاشة الصلاحيات وبواجهات البرمجة، لكن الفحص الفعلي يتم في كود الـ Controller بـ authorise() — التعريف وحده لا يحمي.

**س: شو يعني method="upgrade" بالـ manifest؟**
ج: يسمح بتثبيت نسخة أحدث فوق الموجودة (تحديث ملفات دون فقدان البيانات) — نستخدمه دورياً لتثبيت تطورات المكوّن أثناء التطوير.

**س: كيف تُبنى الروابط الودية SEF؟**
ج: عبر RouterFactory المسجل بمزوّد الموقع؛ Joomla يحوّل المسار إلى متغيرات option/view/id والعكس عند توليد الروابط.

**س: ما دور ملف اللغة .sys.ini مقابل .ini؟**
ج: .sys.ini لشاشات النظام (إدارة الإضافات/القوائم) و.ini لصفحات المكوّن نفسه.

**س: كيف حافظت على RTL؟**
ج: ملفات ترجمة عربية كاملة + CSS بمسارات منطقية (padding-inline/margin-block) تتكيف مع الاتجاه تلقائياً + قالب Cassiopeia/Atum يدعم dir=rtl أصلاً.

**س: لماذا خزنت معرفات المجموعات في params؟**
ج: حتى لا تنكسر فحوصات ACL لو غيّر المدير أسماء المجموعات — المعرّف مستقر والاسم غير مضمون.

**س: كيف تستقبل إجابات AJAX بأمان؟**
ج: كل طلب يحمل توكن الجلسة، الـ Controller يفحصه بـ checkToken()، والمدخلات تُتحقق كأرقام/نصوص مقيّدة، والاستعلام محضّر — وأي انتهاء وقت أو عدم ملكية يرفض العملية.

**س: ما أفضل ما يُقال عند سؤال "شو الجديد بمشروعك مقارنة بحل جاهز؟"**
ج: لا نقارن بالميزات فقط بل بالتصميم: نموذج بيانات مُطبَّع بقيود سلامة على مستوى قاعدة البيانات (مثال: منع حذف سؤال أُجيب عليه RESTRICT)، فرض زمني مركزي للامتحانات، وطبقة صلاحيات مخصصة — أشياء تندر توفيرها بلا تعديل في الحلول الجاهزة، والهدف التعليمي أولاً.

---

## القسم 11: أرقام وحقائق سريعة للحفظ

- Namespace: `Modar\Component\Trainingeval` — البادئتان: `...\Administrator` → `admin/src` و `...\Site` → `site/src`
- الجداول: **14** ببادئة `te_` الفعلية
- المجموعات المُنشأة: Instructor=10، Student=11 (تحت Registered=2)
- معرّف المكوّن في #__extensions: 249 — params يحوي معرّفي المجموعتين
- Joomla 5.4.12 / MariaDB 10.4.28 / PHP 8.2.4 / Apache 2.4.56 — قاعدة `trainingeval`
- حزمة التثبيت: `build/build-zip.php` → `com_trainingeval.zip` → `cli/joomla.php extension:install`
- إعدادات config.xml: pass_score=60، attempts=1، csv_max_rows=1000، إشعارات مفعلة
