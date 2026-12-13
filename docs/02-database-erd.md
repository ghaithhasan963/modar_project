# مخطط قاعدة البيانات (ERD) وتصميم الجداول

بادئة كل الجداول: `#__trainingeval_` (تُستبدل `#__` ببادئة الموقع عند التثبيت).
المحرك: InnoDB، الترميز: utf8mb4_unicode_ci.

## مخطط ERD

```mermaid
erDiagram
    JOOMLA_USERS["#__users (Joomla)"] ||--o{ COURSES : "instructor_id"
    JOOMLA_USERS ||--o{ ENROLLMENTS : "user_id"
    JOOMLA_USERS ||--o{ ATTEMPTS : "user_id"
    JOOMLA_USERS ||--o{ RESULTS : "user_id"
    JOOMLA_USERS ||--o{ NOTIFICATIONS : "user_id"

    PACKAGES ||--o{ PACKAGE_COURSES : ""
    COURSES ||--o{ PACKAGE_COURSES : ""
    PACKAGES ||--o{ ENROLLMENTS : "package_id (اختياري)"
    COURSES ||--o{ ENROLLMENTS : "course_id"
    COURSES ||--o{ QUESTION_CATEGORIES : ""
    COURSES ||--o{ QUESTIONS : ""
    QUESTION_CATEGORIES ||--o{ QUESTIONS : ""
    QUESTIONS ||--o{ QUESTION_OPTIONS : ""
    COURSES ||--o{ EXAMS : ""
    EXAMS ||--o{ EXAM_QUESTIONS : ""
    QUESTIONS ||--o{ EXAM_QUESTIONS : ""
    EXAMS ||--o{ ATTEMPTS : ""
    ATTEMPTS ||--o{ ATTEMPT_ANSWERS : ""
    QUESTIONS ||--o{ ATTEMPT_ANSWERS : ""
    ATTEMPT_ANSWERS ||--o{ ATTEMPT_ANSWER_OPTIONS : ""
    QUESTION_OPTIONS ||--o{ ATTEMPT_ANSWER_OPTIONS : ""
    ATTEMPTS ||--o| RESULTS : "attempt_id (1:1)"

    COURSES {
        int_unsigned id PK
        int_unsigned asset_id
        varchar_255 title
        varchar_32 code UK "رمز فريد"
        text description
        int instructor_id FK "→ #__users"
        date start_date
        date end_date
        int_unsigned capacity "0 = غير محدودة"
        tinyint state
        int_unsigned access
        int created_by
        datetime created
        datetime modified
    }
    PACKAGES {
        int_unsigned id PK
        int_unsigned asset_id
        varchar_255 title
        text description
        int_unsigned duration_days
        decimal_10_2 price
        tinyint state
        int_unsigned access
    }
    PACKAGE_COURSES {
        int_unsigned id PK
        int_unsigned package_id FK "CASCADE"
        int_unsigned course_id FK "CASCADE"
        int ordering
    }
    ENROLLMENTS {
        int_unsigned id PK
        int_unsigned course_id FK "CASCADE"
        int user_id FK "→ #__users CASCADE"
        int_unsigned package_id FK "SET NULL"
        varchar_20 status "pending|approved|completed|withdrawn"
        datetime requested_at
        int approved_by
        datetime approved_at
        decimal_5_2 final_grade
    }
    QUESTION_CATEGORIES {
        int_unsigned id PK
        int_unsigned course_id FK "CASCADE"
        varchar_255 title
        text description
        tinyint state
    }
    QUESTIONS {
        int_unsigned id PK
        int_unsigned asset_id
        int_unsigned course_id FK "CASCADE"
        int_unsigned category_id FK "SET NULL"
        varchar_20 type "single|multiple|truefalse|short"
        text question_text
        varchar_10 difficulty "easy|medium|hard"
        decimal_5_2 points
        text explanation
        tinyint state
        int created_by
    }
    QUESTION_OPTIONS {
        int_unsigned id PK
        int_unsigned question_id FK "CASCADE"
        text option_text
        tinyint_1 is_correct
        int ordering
    }
    EXAMS {
        int_unsigned id PK
        int_unsigned asset_id
        int_unsigned course_id FK "CASCADE"
        varchar_255 title
        text description
        varchar_10 selection_mode "manual|random"
        int_unsigned random_count
        int_unsigned time_limit_minutes
        tinyint_unsigned attempts_allowed
        datetime open_at
        datetime close_at
        decimal_5_2 pass_score "نسبة 0-100"
        tinyint_1 shuffle_questions
        tinyint_1 shuffle_answers
        tinyint show_correct_answers "0|1|2"
        tinyint_1 publish_results
        tinyint state
    }
    EXAM_QUESTIONS {
        int_unsigned id PK
        int_unsigned exam_id FK "CASCADE"
        int_unsigned question_id FK "CASCADE"
        int ordering
        decimal_5_2 points "تجاوز درجة السؤال"
    }
    ATTEMPTS {
        int_unsigned id PK
        int_unsigned exam_id FK "CASCADE"
        int user_id FK "→ #__users CASCADE"
        tinyint_unsigned attempt_number
        varchar_20 status "in_progress|submitted|graded|expired"
        text question_ids "JSON لقطة ترتيب الأسئلة"
        datetime started_at
        datetime expires_at "يُحسب من السيرفر"
        datetime submitted_at
        datetime graded_at
        decimal_6_2 score
        decimal_6_2 max_score
        decimal_5_2 percentage
        tinyint_1 passed
    }
    ATTEMPT_ANSWERS {
        int_unsigned id PK
        int_unsigned attempt_id FK "CASCADE"
        int_unsigned question_id FK "RESTRICT"
        text answer_text "للإجابة القصيرة"
        tinyint_1 is_correct "NULL = غير مصحح"
        decimal_5_2 points_awarded
        datetime answered_at
        int graded_by
        datetime graded_at
    }
    ATTEMPT_ANSWER_OPTIONS {
        int_unsigned id PK
        int_unsigned attempt_answer_id FK "CASCADE"
        int_unsigned option_id FK "RESTRICT"
    }
    RESULTS {
        int_unsigned id PK
        int_unsigned attempt_id FK "UNIQUE CASCADE"
        int user_id FK "CASCADE"
        int_unsigned exam_id FK "CASCADE"
        int_unsigned course_id FK "CASCADE"
        decimal_6_2 score
        decimal_6_2 max_score
        decimal_5_2 percentage
        tinyint_1 passed
        tinyint_1 published "نشر النتيجة للطالب"
        datetime computed_at
        datetime published_at
    }
    NOTIFICATIONS {
        int_unsigned id PK
        int user_id FK "→ #__users CASCADE"
        varchar_32 type "enrollment_approved|exam_available|result_published"
        varchar_255 title
        text message
        varchar_255 link
        tinyint_1 is_read
        datetime created
    }
```

## مبادئ التصميم

| القرار | التعليل |
|---|---|
| FK نحو `#__users` بنوع `int` موقّع | Joomla يعرّف `users.id` كـ `int` موقّع؛ عدم التطابق يمنع إنشاء القيد |
| `instructor_id` مع `ON DELETE RESTRICT` | منع حذف مستخدم عليه مقررات قبل إعادة إسنادها |
| `user_id` مع `ON DELETE CASCADE` | حذف مستخدم ينظف تسجيلاته ومحاولاته ونتائجه وإشعاراته (متسق مع الخصوصية) |
| `questions` بـ `state` (حذف منطقي) | لا يُحذف السؤال المستخدم في محاولات سابقة؛ الـ FK بـ `RESTRICT` يفرض ذلك |
| `attempt_answer_options` جدول ربط | أسئلة متعددة الإجابات: صفر أو أكثر من خيارات مختارة لكل سؤال بمحاولة |
| `attempts.question_ids` (JSON snapshot) | الامتحان العشوائي: لقطة ثابتة للأسئلة المعروضة وترتيبها وقت البدء |
| `results` منفصلة عن `attempts` | طبقة تقارير: نشر النتيجة، حساب المعدل، دون لمس جدول المحاولات |
| `checked_out/checked_out_time` | قفل التحرير المتزامن بنمط Joomla |

## حالات القيم (Value Sets)

| العمود | القيم |
|---|---|
| `enrollments.status` | `pending` قيد الانتظار، `approved` مقبول، `completed` مكتمل، `withdrawn` منسحب |
| `questions.type` | `single` اختيار واحد، `multiple` إجابة أو أكثر، `truefalse` صح/خطأ، `short` إجابة قصيرة |
| `questions.difficulty` | `easy`، `medium`، `hard` |
| `exams.selection_mode` | `manual` يدوي، `random` عشوائي حصص الصعوبة/الموضوع |
| `exams.show_correct_answers` | `0` أبداً، `1` فور التسليم، `2` بعد إغلاق نافذة الامتحان |
| `attempts.status` | `in_progress`، `submitted` بانتظار التصحيح، `graded` مصحح، `expired` انتهى وقته |
| `notifications.type` | `enrollment_approved`، `exam_available`، `result_published` |
