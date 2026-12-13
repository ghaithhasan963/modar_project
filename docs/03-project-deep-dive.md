# الفهم العميق للمشروع — المرجع الكامل

> هدف هالملف: إنو كلنا نعرف **كل قطعة** بالمشروع، ليش موجودة، وكيف بتشتغل، حتى نقدر نجاوب على أي سؤال بالمناقشة بدون تلعثم. مرتب من الصورة الكبيرة للتفاصيل الدقيقة.

---

## القسم 1: الصورة الكبيرة

### 1.1 شو بنينا؟

نظام ويب متكامل لإدارة **الحزم التدريبية والمقررات الأكاديمية**: المدرّب بيعمل مقررات وبنك أسئلة وامتحانات، الطالب بينسجل وبقدم الامتحانات وبشوف نتائجه وتقدمه، والمدير بيتابع الإحصائيات العامة — مع تقارير ورسوم بيانية وإشعارات داخلية.

### 1.2 شو بنيناه بأنفسنا وشو أخدناه جاهز؟ (سؤال متوقع بالمناقشة)

| بنيناه بأنفسنا (Component مخصص) | أخدناه جاهز من Joomla |
|---|---|
| منطق المقررات والتسجيل | نظام المستخدمين (تسجيل، دخول، كلمات مرور مشفرة bcrypt) |
| بنك الأسئلة والامتحانات | مجموعات المستخدمين والصلاحيات ACL |
| واجهة الامتحان التفاعلية (JS) | الجلسات والأمان (توكنات CSRF) |
| التصحيح التلقائي واليدوي | نظام القوالب (Atum للإدارة، Cassiopeia للموقع) |
| التقارير والرسوم (Chart.js) | نظام اللغات والترجمة (INI) |
| الإشعارات الداخلية | قاعدة البيانات Query Builder والجداول API |

**السبب**: المواصفة بتمنع الإضافات الجاهزة (LMS/اختبارات) لأن الهدف إظهار مهارة بناء المنطق يدوياً بنمط MVC، مع الاستفادة من البنية التحتية المجرّبة أمنياً بجوملا.

### 1.3 أنواع الإضافات بجوملا (الفرق مهم للمناقشة)

| النوع | شو بيعمل | مثال عندنا |
|---|---|---|
| **Component** | تطبيق كامل بينفذ بوسط الصفحة، إلو إدارة خلفية وقاعدة بيانات خاصة | `com_trainingeval` — قلب المشروع كله |
| Module | صندوق صغير بموضع محدد من القالب | مستقبلاً: وحدة "الإشعارات غير المقروءة" (اختياري) |
| Plugin | هوك بيتفاعل مع أحداث النظام | مستقبلاً: إرسال بريد عند الموافقة |
| Template | الشكل العام (HTML/CSS للنظام كله) | منستخدم Atum/Cassiopeia متل ما هنن |
| Package | حزمة بتضم كذا إضافة سوا | ما منحتاجه |

**ليش Component مش Module؟** لأن المنطق الكامل (نماذج، جداول، صلاحيات، إدارة خلفية، تدفقات كذا صفحة) بيحتاج تطبيق كامل؛ الـ Module مجرد صندوق عرض.

---

## القسم 2: دورة حياة الطلب — من URL لحد HTML

هاد التسلسل هو **أهم شي نفهمه**، لأن أي سؤال "كيف بيشتغل؟" بيبلش من هون:

```mermaid
flowchart TD
    A[المتصفح بيطلب URL<br>index.php?option=com_trainingeval&view=courses] --> B[Apache بيستقبل على المنفذ 80<br>وبيمرر الطلب لـ PHP عبر mod_php]
    B --> C[ملف index.php الجذري لجوملا<br>بيعرف الثوابت ويحمل الإطار]
    C --> D[حاوية الخدمات DI Container<br>تتبني وتنسجل الخدمات الأساسية]
    D --> E[تطبيق الموقع CMSApplication<br>يحلل الـ SEF Router ويفك option/view/task]
    E --> F[ExtensionManager بيققلع المكوّن:<br>بيقرا سجل المكوّن من #__extensions<br>ويحمل services/provider.php]
    F --> G[provider.php بيسجل بالمصانعيات:<br>MVCFactory + DispatcherFactory + RouterFactory]
    G --> H[الـ Dispatcher بيقرا اسم الـ Controller من الطلب<br>ويطلبه من MVCFactory]
    H --> I[MVCFactory بيبني اسم الكلاس بالـ namespace:<br>...Site\Controller\CoursesController وبينشئ نسخة]
    I --> J[Controller.execute: بيفحص الصلاحيات ACL + توكن CSRF<br>وبعدين بيستدعي الموديل]
    J --> K[Model: بيبني استعلامات عبر Query Builder<br>Prepared Statements وبرجع بيانات نظيفة]
    K --> L[View بتجمع البيانات وبتحدد القالب tmpl]
    L --> M[ملف tmpl/courses/default.php<br>بطبع HTML مع Escape ضد XSS]
    M --> N[القالب العام Cassiopeia بيغلّف المخرجات<br>وبيرجع HTML كامل للمتصفح]
```

### 2.1 كيف بيتشتق اسم كل كلاس؟ (قواعد MVCFactory)

لما منطلب `view=courses` بالواجهة الخلفية (Administrator):

| الطبقة | الكلاس المتوقع | مسار الملف |
|---|---|---|
| Controller | `Modar\Component\Trainingeval\Administrator\Controller\CoursesController` | `admin/src/Controller/CoursesController.php` |
| Model | `Modar\Component\Trainingeval\Administrator\Model\CoursesModel` | `admin/src/Model/CoursesModel.php` |
| Table | `Modar\Component\Trainingeval\Administrator\Table\CourseTable` | `admin/src/Table/CourseTable.php` |
| View | `Modar\Component\Trainingeval\Administrator\View\Courses\HtmlView` | `admin/src/View/Courses/HtmlView.php` |
| القالب | — | `admin/tmpl/courses/default.php` |

ملاحظات ذكية نحكيها بالمناقشة:
- اسم الـ **Table** بالمفرد (CourseTable) والـ Model/View/Controller بالجمع (CoursesModel) للقوائم، وبالمفرد لشاشات التحرير (CourseModel + view=course + forms/course.xml).
- الجداول بتنتي دايماً لقسم **Administrator** بالـ namespace حتى لو استخدمناها بكود الموقع — لأن MVCFactory بيعرف يجيبها لحالها.
- ملفات الـ tmpl بأسماء صغيرة (lowercase) — جوملا بتحتفظ بالأحرف الكبيرة لملفات كلاسات PHP بس.

---

## القسم 3: تشريح ملفات المشروع — ملف ملف

### 3.1 `trainingeval.xml` — ملف الـ Manifest (بطاقة هوية المكوّن)

هاد الملف "بطاقة تعريف" بيقراه مثبت جوملا. وسم بوسم:

| الوسم | المعنى |
|---|---|
| `<extension type="component" method="upgrade">` | النوع component، وmethod=upgrade يعني التنصيب فوق نسخة قديمة بيحدثها بدل ما يرفض |
| `<name>COM_TRAININGEVAL</name>` | اسم العرض، مفتاح ترجمة بينحل من ملفات اللغة |
| `<element>com_trainingeval</element>` | المعرّف الفريد بجدول `#__extensions` (لو حذفناه بينشتق من اسم الملف trainingeval.xml) |
| `<namespace path="src">Modar\Component\Trainingeval</namespace>` | **سطر جوهري**: بيولد بادئتين تلقائياً — `\Site` بتشار لـ `components/com_trainingeval/src` و`\Administrator` بتشار لـ `administrator/components/com_trainingeval/src`. جوملا بيسجلهم بخريطة التحميل `autoload_psr4.php` |
| `<scriptfile>script.php</scriptfile>` | سكربت التنصيب (بينفذ عند install/update/uninstall) |
| `<install><sql><file driver="mysql" charset="utf8">sql/install.mysql.utf8.sql</file>` | ملف SQL بينفذ وقت التنصيب؛ `#__` بتستبدل ببادئة الموقع `te_` |
| `<uninstall>...` | ملف SQL وقت الإزالة |
| `<files folder="site">...</files>` | ملفات الواجهة الأمامية بتنسخ من مجلد `site/` بالحزمة لـ `components/com_trainingeval/` |
| `<media folder="media" destination="com_trainingeval">` | ملفات css/js بينسخوا لـ `media/com_trainingeval/` (أصول ثابتة برة كود PHP) |
| `<administration><menu view="dashboard">` | عنصر القائمة الرئيسي بلوحة الإدارة |
| `<administration><submenu><menu view="courses">` | عناصر القائمة الفرعية — كل واحد بيفتح view معين |
| `<administration><files folder="admin">` | ملفات الخلفية بينسخوا لـ `administrator/components/com_trainingeval/` (شامل access.xml و config.xml) |

### 3.2 `script.php` — سكربت التنصيب

- **تسمية الكلاس إلزامية**: `Com_TrainingevalInstallerScript` — جوملا بتشتق الاسم من الـ element (com_ → Com_ + CamelCase + InstallerScript) وبتحمل الملف قبل/بعد خطوات التنصيب.
- **دورات الحياة**: `install()` / `update()` / `uninstall()` / `preflight()` / `postflight($type, $parent)` — نحنا منستخدم `postflight` لأنها بتشتغل **بعد** ما الجداول تنعمل والملفات تنسخ والمكوّن ينسجل، يعني البيئة جاهزة.
- **شو بيعمل؟**
  1. بيدور على مجموعة **Registered** (الأب المنطقي).
  2. بيعمل مجموعتي **Instructor** و **Student** إذا مش موجودين: يكفي نحط `title` و `parent_id` وبعدين `store()` — لأن جدول Usergroup بجوملا **مش** Nested Table بكلاسه، بس `store()` بتنادي `rebuild()` يلي بتعيد بناء قيم `lft/rgt` للشجرة كلها لحالها. (مشكلة حقيقية وقفت معنا وحليناها — القصة بالقسم 7).
  3. بيخزن معرّفين المجموعتين بـ **إعدادات المكوّن** (عمود params بـ `#__extensions` بصيغة JSON): `{"instructor_group_id":10,"student_group_id":11}`.
- **ليش منخزن المعرّفات مش مندور بالاسم وقت الشغل؟** لأن المدير ممكن يغير اسم المجموعة من لوحة جوملا؛ المعرّف ثابت ففحوصات ACL بضل صحيحة. وما منكتب فوق القيم وقت التحديث (منفحص `empty($params[$key])` قبل الكتابة).

### 3.3 `admin/services/provider.php` و `site/services/provider.php` — حاويات الخدمات

جوملا 4/5 بتمشي على مبدأ **Dependency Injection**: بدل ما الكلاسات "ملزوقة" ببعض (new جوا new)، المصانع بتنسجل بحاوية، وكل كلاس بيستلم اعتمادياته جاهزة.

- `MVCFactoryServiceProvider('\\Modar\\Component\\Trainingeval')`: مسجل مصنع إنشاء كلاسات MVC — بيعرف يركب الـ namespace الصح حسب القسم (Site/Administrator).
- `ComponentDispatcherFactoryServiceProvider`: مصنع الـ Dispatcher — الكائن يلي بيقرا الطلب وبيقرر أي Controller بيشتغل.
- `RouterFactoryServiceProvider` (الموقع بس): مصنع روابط SEF لتحويل الروابط الودية.
- `MVCComponent`: كائن الإضافة نفسها، منربطه بالمصانع عبر `setMVCFactory()` و `setRouter()`.
- الملفين **متطابقين تقريباً** — الفرق الوحيد: نسخة الموقع بتضيف RouterFactory لأن الواجهة الأمامية بتحتاج توليد روابط SEF، أما الخلفية فرابطها مباشرة.

### 3.4 `admin/access.xml` — خريطة الصلاحيات ACL

- `<section name="component">`: صلاحيات على مستوى المكوّن كله.
- `<section name="course">` و `exam` و `question`: صلاحيات على مستوى العنصر الواحد (المدير بيقدر مثلاً يعطي مجموعة معينة صلاحية تعديل مقرر محدد بس).
- الإجراءات `core.*` هي إجراءات جوملا القياسية (manage/create/edit/delete/edit.state/admin)، وضفنا إجراءين خاصين فينا:
  - `trainingeval.grade`: تصحيح الإجابات ونشر النتائج.
  - `trainingeval.reports`: عرض التقارير.
- **القاعدة الذهبية أمنياً**: التعريفات هون ما بتخفي أزرار بس — كود الـ Controller **بفحصها عالسيرفر** عبر `$this->app->getIdentity()->authorise('core.edit', 'com_trainingeval.course.' . $id)` قبل تنفيذ أي شي. إخفاء الزر بالواجهة مش حماية.

### 3.5 `admin/config.xml` — إعدادات المكوّن

- أي مكوّن إلو config.xml بتطلعلو صفحة إعدادات تلقائياً عبر `com_config` (بدون كود إضافي).
- إعداداتنا: `default_pass_score` (60%)، `default_attempts` (1)، `csv_max_rows` (1000)، `notify_enrollment`، `notify_result`.
- بتتنقرا وقت الشغل بـ `$this->getParams()` أو `ComponentHelper::getParams('com_trainingeval')`.

### 3.6 ملفات اللغة (INI)

- `com_trainingeval.ini`: بيتحمل بصفحات المكوّن.
- `com_trainingeval.sys.ini`: بيتحمل بشاشات إدارة الإضافات والقوائم.
- الصيغة: `KEY="القيمة"` بترميز UTF-8. بنبني الواجهة كلها على **مفاتيح ترجمة** — تغيير اللغة ما بيحتاج لمس الكود (عربية RTL أساسية + إنجليزية).
- جوملا بتجيب اللغة من مجلد اللغة العام وبعدين من مجلد المكوّن نفسه (`language/ar-AA/`).

### 3.7 `media/` — الأصول الثابتة

- بتنسخ لـ `media/com_trainingeval/` — منفصلة عن الكود، وبتتحمل بالمتصفح مباشرة (كاش أسرع).
- `css/site.css`: أنماط واجهة الموقع بمسارات CSS منطقية (`padding-inline`, `margin-block`) — بتشتغل تلقائياً مع RTL وLTR.
- `js/`: فيها سكربتات الامتحان والرسوم بالمراحل 3–5.
- **ملف `index.html` الفاضي بكل مجلد**: ممارسة جوملا قياسية لمنع عرض قوائم الملفات (Directory Listing) لو انفتح مسار المجلد بالمتصفح مباشرة — طبقة أمان صغيرة. (وكمان حلّت مشكلة تانية: أدوات الضغط بتجاهل المجلدات الفاضية فكان المثبّت بيفشل).

### 3.8 `admin/sql/install.mysql.utf8.sql` و `uninstall...sql`

- التسمية القياسية: `install.<driver>.<charset>.sql` ولازم تنطابق مع إعلان الـ manifest.
- **قاعدة `#__`**: جوملا بستبدلها ببادئة الموقع وقت التنفيذ — لهيك المكوّنات بتشتغل مع أي بادئة (عندنا `te_`).
- المحرك InnoDB إلزامي لأنه الوحيد يلي بيدعم المفاتيح الأجنبية والمعاملات (Transactions).
- utf8mb4 مش utf8: بيدعم كل رموز يونيكود (إيموجي، رموز رياضية) — utf8 القديم بMySQL بيحفظ 3 بايتات بس للحرف.

---

## القسم 4: قاعدة البيانات — القرارات والتفاصيل

### 4.1 ليش 14 جدول والمواصفة طلبت 13؟

الجدول الإضافي `attempt_answer_options`. السبب: سؤال "اختيار من متعدد بإجابة **أو أكثر**" يعني الطالب بيقدر يختار 0..N خيار لكل سؤال — هاي علاقة متعدد-إلى-متعدد بين الإجابة والخيارات، وكل خيار مختار بينخزن **بصف مستقل** بجدول ربط. تخزينها JSON/نص كان رح يكسر التطبيع ويمنع الفهرسة والتقارير الدقيقة.

### 4.2 قاعدة أنواع المفاتيح (اكتشفناها من كود جوملا الفعلي)

- `#__users.id` بجوملا 5 هي `int` **موقعة** (signed).
- المفاتيح الأجنبية بMySQL بترفض إنشاء القيد إذا اختلف النوع/الإشارة → كل عمود بيشار لمستخدم (user_id, instructor_id...) هو `int NOT NULL` موقعة، وكل مفتاح داخلي بين جداولنا هو `int unsigned` مطابق لمفاتيحنا الأساسية.

### 4.3 سياسة حذف المفاتيح الأجنبية (سؤال بيتكر بالمناقشة)

| العلاقة | القاعدة | التبرير |
|---|---|---|
| `courses.instructor_id → users` | **RESTRICT** | ما بينحذف مدرّب إله مقررات قبل إعادة إسنادها — منع فقدان بيانات صامت |
| `enrollments.user_id / attempts.user_id / notifications.user_id → users` | **CASCADE** | حذف حساب المستخدم بينضف آثاره كلها (متسق مع الخصوصية) |
| `questions → courses` | CASCADE | المقرر ابن الأصل |
| `attempts.question_id → questions` | **RESTRICT** | سؤال انستخدم بمحاولة امتحان **ما بينحذف نهائياً** — حماية السجل التاريخي (الحذف بينصير منطقياً عبر state=-2) |
| `attempt_answer_options.option_id → question_options` | RESTRICT | نفس المنطق للخيارات يلي انجاوب عليها |
| `enrollments.package_id → packages` | **SET NULL** | حذف الحزمة ما بيلغي التسجيل نفسه — التسجيل بالمقرر بيضل |
| `results → attempts/exams/courses` | CASCADE | النتيجة مشتقة من المحاولة |

### 4.4 الجداول الـ 14 — الغرض من كل واحد

| الجدول | الغرض | أهم الأعمدة |
|---|---|---|
| `packages` | الحزم التدريبية (مجموعة مقررات + مدة + سعر اختياري) | duration_days, price |
| `courses` | المقررات | code فريد، instructor_id، start/end_date، capacity (0=بدون حد) |
| `package_courses` | ربط M:N بين الحزم والمقررات | UNIQUE(package_id, course_id) بيمنع التكرار |
| `enrollments` | تسجيل الطالب بموافقة | status آلة حالات، UNIQUE(course_id,user_id) بيمنع تسجيل مزدوج |
| `question_categories` | مواضيع/تصنيفات الأسئلة لكل مقرر | UNIQUE(course_id,title) |
| `questions` | بنك الأسئلة | type (single/multiple/truefalse/short)، difficulty، points، explanation |
| `question_options` | خيارات الأسئلة الموضوعية | is_correct للتصحيح التلقائي |
| `exams` | إعدادات الامتحان | selection_mode، time_limit، attempts_allowed، open/close_at، pass_score، shuffle، show_correct_answers، publish_results |
| `exam_questions` | أسئلة كل امتحان | points اختيارية لتجاوز درجة السؤال، UNIQUE بيمنع تكرار السؤال بالامتحان |
| `attempts` | محاولات الطالب | attempt_number، status، **question_ids JSON snapshot**، **expires_at من السيرفر**، score/percentage/passed |
| `attempt_answers` | إجابة الطالب لكل سؤال | answer_text للقصيرة، is_correct (NULL=مش مصحح)، graded_by/graded_at |
| `attempt_answer_options` | الخيارات المختارة لكل إجابة (جدول ربط) | UNIQUE(attempt_answer_id, option_id) |
| `results` | النتائج النهائية (طبقة التقارير) | published (النشر للطالب)، فهرس (course_id, passed) لتقارير النجاح |
| `notifications` | إشعارات داخلية | type + is_read + فهرس (user_id, is_read) |

### 4.5 قرارات تصميم متعمدة (نقاط قوة بالمناقشة)

1. **لقطة JSON لأسئلة المحاولة** (`attempts.question_ids`): وقت ما بيبلش امتحان عشوائي منثبت أسئلة المحاولة وترتيبها وقت البدء. لو انعدل الامتحان أو بنك الأسئلة وأثناء ما طالب بيقدمه، محاولته بضل متسقة وقابلة للتصحيح. (استثناء متعمد من التطبيع منشان "ما يلي انعرض ما بيتغير").
2. **جدول results منفصل**: المحاولة = كيان تشغيلي؛ النتيجة = كيان تقاريري إلو حالة نشر. نشر النتيجة للطالب ما بيلعب بجدول المحاولات، وفهرسة التقارير أنظف.
3. **آلات حالات صريحة** بعمود status نصي موثق بالقيم: enrollments: pending→approved→completed/withdrawn؛ attempts: in_progress→submitted→graded أو expired.
4. **فهارس مركبة مدروسة حسب الاستعلامات المتوقعة**: (user_id, status) لقائمة مقررات الطالب، (course_id, passed) لنسبة النجاح، (user_id, is_read) للإشعارات غير المقروءة، UNIQUE(exam_id,user_id,attempt_number) يلي **بتمنع قاعدة بياناتياً** تجاوز عدد المحاولات حتى لو غلط كودنا أو صار طلبين متزامنين.
5. **أعمدة جوملا القياسية** بكل جدول رئيسي: state (1/0/-2 حذف منطقي)، access، asset_id (ربط ACL)، created/modified/created_by، checked_out/checked_out_time (قفل تحرير متزامن).

### 4.6 معلومة التطبيع (Normalization)

التصميم محقق 3NF: ما في مجموعات متكررة (1NF)، ما في اعتماد جزئي على مفتاح مركب (2NF — لاحظوا exam_questions مفصولة عن exams والأسئلة مفصولة عن المقررات)، ما في اعتماد متعد (3NF — بيانات المدرّب بusers ما بتتكرر). الاستثناءين المتعمدين (snapshot JSON و results كطبقة cache تقاريرية) إلهم مبرر موثق فوق.

---

## القسم 5: الصلاحيات ACL — كيف بتشتغل فعلياً

### 5.1 بنية المجموعات

```
Public (1)
├── Guest (9)
├── Manager (6) → Administrator (7)
└── Registered (2)
    ├── Instructor (10)   ← عاملينها script.php
    └── Student (11)      ← عاملينها script.php
    └── Author → Editor → Publisher (افتراضية بجوملا)
```

- الصلاحية **بتورث للأبناء** تلقائياً (Registered بيقدر يدخل الموقع → أبناؤه كذلك).
- **User Group ≠ Access Level**: المجموعة بتنعطى صلاحيات (يعمل شو)، ومستوى الوصول بتنعطى لمحتوى (مين يشوف شو). المقرر إلو عمود access بيحدد مستوى الرؤية.

### 5.2 جدول `#__assets` وقواعد JSON

كل مكوّن وعنصر إلو سجل asset بشجرة هرمية (root.1 فوق). قواعد الصلاحيات JSON متل `{"core.manage":{"10":1}}` يعني: المجموعة 10 (Instructor) مسموحلة manage. الفحص بيطلع بالشجرة وبيدمج القواعد، وبعدين بينظر لمجموعات المستخدم كلها.

### 5.3 كيف منطبق الدور الثلاثة عملياً (المرحلة 2+)

| الدور | من وين صلاحيته | حماية إضافية بالكود |
|---|---|---|
| المدير | Super Users أو core.manage على المكوّن | بشوف كل شي |
| المدرّب | core.manage + core.create على المكوّن | **فحص ملكية**: كل استعلام تحرير منضيف `AND instructor_id = currentUser` — ما منعتمد عالواجهة |
| الطالب | عضوية مجموعة Student + صلاحيات الموقع | استعلاماته مقيدين دايماً `WHERE user_id = currentUser` (ضد IDOR) |

---

## القسم 6: متطلبات الأمان — كل بند وميكانيزمه جوا جوملا

| المتطلب | الميكانيزم | وين بينحقق |
|---|---|---|
| Prepared Statements | Query Builder: `->where('id = :id')->bind(':id', $id, ParameterType::INTEGER)` — ما في دمج نصوص أبداً | كل Model (المرحلة 2+) |
| CSRF | كل نموذج بطبع `<input name="token">` بقيمة `Session::getFormToken()` (هاش مربوط بمعرف الجلسة)؛ كل Controller بينفذ `Session::checkToken()` وإلا برفض | كل حفظ/حذف/AJAX |
| XSS | الطباعة عبر `htmlspecialchars` عبر مساعدات القوالب (Text::_، $this->escape) — مدخلات المستخدم ما بتطبع خاماً | كل tmpl |
| IDOR | كل استعلام بيانات طالب بينقيده بمعرفه من الجلسة — ما منثق أبداً بـ attempt_id جاي من الرابط بدون تحقق ملكية | Attempts/Results |
| وقت الامتحان من السيرفر | `expires_at = started_at + time_limit` بينحسب وبينخزن عند البدء؛ أي تسليم بعد expires_at برفض **من السيرفر**؛ العداد بالمتصفح عرض بس | محرك الامتحان (المرحلة 4) |
| حد المحاولات | UNIQUE(exam_id,user_id,attempt_number) + فحص attempts_allowed قبل الإنشاء | قاعدة البيانات + Model |
| رفع CSV آمن | فحص الامتداد (.csv بس) والحجم وحد الصفوف من الإعدادات، قراءة سطرية، تحقق كل صف، ما في تنفيذ أي محتوى | استيراد الأسئلة (المرحلة 3) |
| حد تسجيل الدخول | جوملا مدمج: قفل مؤقت بعد محاولات فاشلة + bcrypt لكلمات مرور + جلسات موقعة | النظام الأساسي |
| التحقق من المدخلات | طبقتين: Forms validation (XML rules: required, unique...) + Table::check() عالسيرفر | كل النماذج |

---

## القسم 7: بيئة التشغيل (XAMPP) — شو منحكي لو انسألنا

- **Apache** (منفذ 80): بيستقبل HTTP وبشغل PHP كوحدة `mod_php` — ما في خادم تطبيق منفصل.
- **MariaDB** (منفذ 3306): خادم قاعدة البيانات؛ XAMPP الافتراضي root بدون كلمة مرور — مقبول محلياً بس.
- **PHP 8.2**: ملاحظة موثقة — دعمها الأمني بيخلص 2026-12-31؛ كافية لمشروع تخرج محلي.
- **الأدوات CLI يلي استخدمناها** (بتظهر إتقان بالمناقشة):
  - `php installation/joomla.php install ...` — تنصيب جوملا كامل بدون متصفح.
  - `php cli/joomla.php extension:install --path=...zip` — تنصيب إضافة بدون متصفح.
  - `build/build-zip.php` — بناء الحزمة بـ ZipArchive (مسارات `/` قياسية).

### قصتنا الحقيقية: 3 مشاكل وقفت معنا وقت التنصيب (مهمة للمناقشة — بتثبت إنو الشغل عميل بإيدنا)

1. **`extension:install --path` بمجلد فشل**: قرينا كود الأمر الرسمي فلقينا إنو بينادي `InstallerHelper::unpack()` يلي بتتعامل مع أرشيفات بس → الحل: نبني zip أولاً.
2. **فشل نسخ الملفات وقت التنصيب**: فحصنا إدخالات الـ zip فلقينا الباورشل 5.1 بيكتبها بفواصل `\` غير قياسية → بنينا `build-zip.php` بـ PHP يكتب فاصلة `/`.
3. **`Call to undefined method Usergroup::setLocation()`**: افترضنا إنو جدول المستخدمين Nested Table — قراءة الكلاس أظهرت إنو `store()` بتنادي `rebuild()` لحالها → شلنا النداء وخلينا title+parent_id بس.

**الدرس يلي طلع معنا**: قراءة الكود المصدري أسرع وأدق من التخمين، وكل حل موثق بـ `docs/01-setup-guide.md`.

---

## القسم 8: تدفق الامتحان المستقبلي (المرحلة 4) — خططناه من وقت التصميم

```mermaid
sequenceDiagram
    participant S as الطالب (متصفح)
    participant C as Controller (سيرفر)
    participant D as قاعدة البيانات

    S->>C: GET exam.view + زر "بدء المحاولة"
    C->>C: فحص: مسجل؟ النافذة مفتوحة؟ محاولات متاحة؟
    C->>D: INSERT attempt (status=in_progress, question_ids=JSON, expires_at=NOW()+المدة)
    C-->>S: صفحة الأسئلة + العداد (من expires_at بس!)
    loop حفظ تلقائي كل 15-30 ثانية
        S->>C: POST AJAX إجابة (توكن CSRF جوا الطلب)
        C->>C: تحقق ملكية المحاولة + مش منتهية
        C->>D: UPSERT attempt_answers
    end
    S->>C: زر تسليم (أو انتهاء expires_at عالسيرفر)
    C->>D: تحديث status=submitted + تصحيح موضوعي فوري
    C->>D: INSERT results (published حسب إعداد الامتحان)
    C->>D: INSERT notification "result_published"
    C-->>S: النتيجة الفورية (إذا سمح الامتحان) أو "بانتظار التصحيح"
```

نقاط أمنية مدمجة بالتصميم: العداد بينحسب من `expires_at` المخزنة (السيرفر هو المرجع)، التصحيح اليدوي للإجابات القصيرة عبر شاشة المدرّب المقيدين بـ `trainingeval.grade`، وIDOR مستحيل لأن كل قراءة/كتابة بتتقيّد بـ `attempt.user_id = current user`.

---

## القسم 9: خريطة المراحل ↔ المتطلبات

| المرحلة | شو بينسلّم | جداول/أجزاء معنية |
|---|---|---|
| 1 (خلصت) | البنية + manifest + SQL + تنصيب فعلي | كل الجداول، المجموعات، القوائم |
| 2 | إدارة المقررات والحزم + التسجيل والموافقة + ACL | courses, packages, package_courses, enrollments + Forms/Controllers خلفية + واجهة طالب |
| 3 | بنك الأسئلة + استيراد CSV + منشئ الامتحانات | questions, options, categories, exams, exam_questions |
| 4 | واجهة الامتحان (عداد/حفظ تلقائي/تسليم) + التصحيح | attempts, attempt_answers, attempt_answer_options, results + JS |
| 5 | التقارير والرسوم (Chart.js) وتصدير CSV/PDF + شارات | استعلامات تجميعية على كل الجداول |
| 6 | تحصين أمان + RTL كامل + بيانات تجريبية (مدير، مدرّبان، 10 طلاب، 3 مقررات، 30 سؤال، امتحانين، محاولات) | استعراض شامل |
| 7 | اختبار وظيفي/أمني + توثيق نهائي (use cases, ERD, لقطات) | docs |

---

## القسم 10: بنك أسئلة المناقشة المتوقعة (منراجعو قبل المناقشة)

**س: ليش Joomla وليس Laravel أو Django؟**
ج: متطلبات المشروع أساساً بيعتمدوا على نظام مستخدمين وصلاحيات وقوالب جاهزة؛ جوملا بتوفر هاي البنية التحتية الأمنية المجرّبة (جلسات، bcrypt، CSRF، ACL) وبتخليانا نركز على منطق الأعمال — وهاي صراحة مطلوبة بالمواصفة: "Component مخصص يدوي" فوق جوملا.

**س: شو نمط الـ MVC ووظيفة كل طبقة بمشروعنا تحديداً؟**
ج: Controller بيستقبل الطلب وبيفحص الصلاحيات والتوكن وبعدين بينادي الموديل؛ Model بيملك منطق البيانات (استعلامات Query Builder، التحقق، جدول Table)؛ View بتجمع البيانات وبتختار القالب؛ tmpl بطبع HTML بس. الفايدة: فصل الاهتمامات — تغيير الشكل ما بيلمس المنطق، والاختبار ممكن لكل طبقة لحالها.

**س: كيف بيعرف Joomla أي كلاس يشغلو من الرابط؟**
ج: الرابط بيعمل option=view/task؛ Dispatcher بيقراها وبيطلب الكلاس من MVCFactory يلي بتركب الاسم بالـ namespace وبتتحقق من وجود الملف بخرائط PSR-4 يلي انسجلت وقت التنصيب.

**س: شو وظيفة provider.php؟**
ج: تسجيل خدمات المكوّن بحاوية DI (MVCFactory, DispatcherFactory, RouterFactory) وربط كائن الإضافة فيها — أول شي بينقلع بالمكوّن بكل طلب.

**س: كيف نضمن إنو الطالب ما يشوف نتائج غيره؟**
ج: ما منثق بأي معرف جاي من الرابط؛ كل استعلام بينقيّد `WHERE user_id = :current` الماخود من الجلسة، والفحص المزدوج على مستوى المحاولة (التحميل عبر model بيتحقق من الملكية قبل إرجاع البيانات).

**س: كيف منفرض وقت الامتحان؟**
ج: expires_at بينحسب وبينخزن وقت بدء المحاولة؛ كل حفظ وتسليم بيقارن بوقت السيرفر؛ نهاية العداد بالمتصفح مجرد تحسين تجربة بيطلق التسليم بدري، بس القرار النهائي سيرفري.

**س: شو الفرق بين CASCADE و RESTRICT و SET NULL وشو استخدمنا كل وحدة وين؟**
ج: راجعوا جدول 4.3 — الخلاصة: CASCADE للبيانات الملحقة بمالكها، RESTRICT لحماية السجل التاريخي والمسؤوليات، SET NULL لما تكون العلاقة اختيارية.

**س: ليش int موقعة لمفاتيح المستخدمين؟**
ج: قرينا تعريف `#__users` بمخطط جوملا 5 الرسمي: id موقعة؛ ومحرك InnoDB بيرفض FK بين أنواع مختلفة الإشارة — خطأ وقف معنا فعلاً وقت الاختبار.

**س: ليش جدول results منفصل عن attempts؟**
ج: فصل الاهتمامات: المحاولة تشغيلية قابلة للتعدد، النتيجة كيان تقاريري إلو دورة نشر (published) وفهارس تقارير خاصة — ومنع تعديل محاولات تاريخية وقت نشر النتيجة.

**س: كيف بيشتغل التصحيح التلقائي؟**
ج: للأسئلة الموضوعية منقارن الخيارات المختارة (attempt_answer_options) بمجموعة الخيارات الصحيحة (is_correct=1) — تساوي كامل = صح للنوع multiple، وصح/خطأ حالة خاصة منو؛ الإجابات القصيرة بضل is_correct=NULL لتصحح يدوياً بشاشة المدرّب.

**س: كيف بيمنع النظام تجاوز عدد المحاولات؟**
ج: طبقتين: فحص عداد المحاولات بالموديل قبل الإنشاء، وقيد قاعدة البيانات UNIQUE(exam_id,user_id,attempt_number) — حتى مع طلبين متزامنين بيرفض التانية قاعدة البيانات.

**س: شو وظيفة ملفات index.html بكل مجلد؟**
ج: منع عرض قوائم المجلدات إذا فتحها حدا مباشرة (ممارسة جوملا القياسية).

**س: شو وظيفة access.xml ومتى بينقرا؟**
ج: بيعرف الإجراءات القابلة للمنح (core.* + خاصين فينا) بمستويات المكوّن والعناصر؛ بينقرا بشاشة الصلاحيات وبواجهات البرمجة، بس الفحص الفعلي بينعمل بكود الـ Controller بـ authorise() — التعريف لحاله ما بيحمي.

**س: شو يعني method="upgrade" بالـ manifest؟**
ج: بيسمح بتنصيب نسخة أحدث فوق الموجودة (تحديث ملفات بدون فقدان بيانات) — منستخدمو دورياً لتنصيب تطورات المكوّن وقت التطوير.

**س: كيف تبنى الروابط الودية SEF؟**
ج: عبر RouterFactory المسجل بمزود الموقع؛ جوملا بتحول المسار لمتغيرات option/view/id والعكس عند توليد الروابط.

**س: شو دور ملف اللغة .sys.ini مقابل .ini؟**
ج: .sys.ini لشاشات النظام (إدارة الإضافات/القوائم) و.ini لصفحات المكوّن نفسه.

**س: كيف حافظنا على RTL؟**
ج: ملفات ترجمة عربية كاملة + CSS بمسارات منطقية (padding-inline/margin-block) بتتأقلم مع الاتجاه لحالها + قالب Cassiopeia/Atum بيدعم dir=rtl أصلاً.

**س: ليش خزننا معرفات المجموعات بـ params؟**
ج: حتى فحوصات ACL ما تنكسر لو المدير غير أسماء المجموعات — المعرّف مستقر والاسم مش مضمون.

**س: كيف منستقبل إجابات AJAX بأمان؟**
ج: كل طلب بيحمل توكن الجلسة، الـ Controller بيفحصه بـ checkToken()، والمدخلات بتنتحقق كأرقام/نصوص مقيدين، والاستعلام محضّر — وأي انتهاء وقت أو عدم ملكية برفض العملية.

**س: شو أحسن جواب على سؤال "شو الجديد بمشروعك مقارنة بحل جاهز؟"**
ج: ما منقارن بالميزات بس، منقارن بالتصميم: نموذج بيانات مُطبَّع بقيود سلامة على مستوى قاعدة البيانات (مثال: منع حذف سؤال انجاوب عليه RESTRICT)، فرض زمني مركزي للامتحانات، وطبقة صلاحيات مخصصة — أشياء بندر تتوفر بدون تعديل بالحلول الجاهزة، والهدف التعليمي أولاً.

---

## القسم 11: أرقام وحقائق سريعة للحفظ

- Namespace: `Modar\Component\Trainingeval` — البادئتين: `...\Administrator` → `admin/src` و `...\Site` → `site/src`
- الجداول: **14** ببادئة `te_` الفعلية
- المجموعات العاملة: Instructor=10، Student=11 (تحت Registered=2)
- معرف المكوّن بجدول #__extensions: 249 — params فيه معرف المجموعتين
- Joomla 5.4.12 / MariaDB 10.4.28 / PHP 8.2.4 / Apache 2.4.56 — قاعدة `trainingeval`
- حزمة التنصيب: `build/build-zip.php` → `com_trainingeval.zip` → `cli/joomla.php extension:install`
- إعدادات config.xml: pass_score=60، attempts=1، csv_max_rows=1000، إشعارات مفعلة
