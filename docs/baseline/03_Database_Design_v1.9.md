# تصميم قاعدة البيانات — Database Design & ERD

**المرجع المعتمد: FMS v1.9 | مراجعة الوثائق: 10 ديسمبر 2026 | الحالة: معتمد من طالب التطوير كنطاق وتصميم MVP، وليس قبول إنتاج.**

## 1. مبادئ التصميم
13 جدول نطاق أعمال: 13 جدولًا سابقًا ناقص projects زائد settings. مخزن مركزي مشتق من مجموع الحسابات، لا جدول رصيد مركزي مستقل. الحساب فريد بالجهة والنوع فقط. تخزن الكميات بالأجزاء المئوية من اللتر (cl) كأعداد صحيحة، لا float. Laravel migrations / SQLite dev / MySQL production. جداول الجلسات والوظائف الفنية خارج العدد.

![ERD](FMS_ERD_v1.9.svg)

## 2. قاموس البيانات
ID/FK: BIGINT؛ INT64 عدد صحيح موقّع؛ DATE تاريخ العمل؛ DATETIME UTC؛ BOOL؛ JSON. FK مع RESTRICT؛ created_at وupdated_at للكيانات المتغيرة؛ السجلات غير القابلة للتعديل created_at فقط. الحقول إلزامية إلا ما عُلّم اختياريًا.

### 5.1 roles / users

| الجدول والحقل | النوع | القيد |
|---|---|---|
| roles.id | ID | PK |
| roles.code | VARCHAR(30) | UNIQUE؛ ثلاثة أدوار ثابتة |
| roles.name | VARCHAR(100) | اسم العرض |
| users.id | ID | PK |
| users.role_id | FK | roles.id؛ مطلوب |
| users.name | VARCHAR(150) | الاسم |
| users.email | VARCHAR(254) | UNIQUE؛ مفتاح دخول موحد |
| users.password | VARCHAR(255) | تجزئة كلمة المرور؛ لا نص صريح |
| users.is_active | BOOL | افتراضي true |
| users.remember_token | VARCHAR(100) | اختياري، إن استخدم Laravel remember me |

تطبق الصلاحيات بخادم Laravel والسياسات؛ لا تسجيل ذاتي عام. لا تحذف الحسابات ذات التاريخ. لا يسجل سجل التدقيق كلمات المرور أو الرموز السرية.

### 5.2 fuel_types / locations

| الجدول والحقل | النوع | القيد |
|---|---|---|
| fuel_types.id | ID | PK |
| fuel_types.code | VARCHAR(20) | UNIQUE؛ diesel أو petrol |
| fuel_types.name | VARCHAR(50) | سولار أو بنزين |
| locations.id | ID | PK |
| locations.name | VARCHAR(150) | اسم النقطة |
| locations.name_key | VARCHAR(150) | UNIQUE؛ مفتاح اسم موحد |
| locations.address | VARCHAR(255) | الموقع أو العنوان |
| locations.is_active | BOOL | افتراضي true |

تثبت أنواع الوقود عبر Seeder. لا يحتاج الموظف لتعديلها. يفحص التطبيق أسماء النقاط المتشابهة قبل الإضافة.

### 5.3 vehicles

| الحقل | النوع | القيد |
|---|---|---|
| id | ID | PK |
| location_id | FK | locations.id |
| fuel_type_id | FK | fuel_types.id |
| plate_number | VARCHAR(50) | رقم اللوحة كما يعرض للمستخدم؛ يحفظ الأصفار |
| plate_key | VARCHAR(50) | UNIQUE؛ صيغة موحدة للوحة لمنع التكرار |
| responsible_person | VARCHAR(150) | اسم المسؤول مطلوب |
| is_active | BOOL | افتراضي true |

عند الاختيار تظهر بيانات السيارة تلقائيًا. تغيير النقطة أو المسؤول يؤثر في العمليات الجديدة فقط. التطبيع المقترح للأسماء واللوحات: إزالة المسافات الطرفية، توحيد الأرقام العربية/اللاتينية وحالة الأحرف حيث تنطبق؛ لا إزالة حروف أو فواصل ذات معنى إلا وفق سياسة المؤسسة. استخدام مفتاح موحد وفهرس فريد يمنع الاعتماد على collation مختلفة بين SQLite وMySQL.

### 5.4 generators

| الحقل | النوع | القيد |
|---|---|---|
| id | ID | PK |
| location_id | FK | locations.id |
| fuel_type_id | FK | fuel_types.id |
| name | VARCHAR(150) | اسم المولد أو نوعه |
| name_key | VARCHAR(150) | UNIQUE مركب مع location_id |
| is_active | BOOL | افتراضي true |

لا حقل مسؤول. يمكن استخدام CAT-01 وCAT-02 عند وجود مولدين متشابهين في النقطة نفسها. يمكن تكرار النوع في نقاط مختلفة.

### 5.5 funding_sources
| الحقل | النوع | القيد |
|---|---|---|
| id | ID | PK |
| name | VARCHAR(150) | الاسم |
| name_key | VARCHAR(150) | UNIQUE |
| is_self | BOOL | جهة التمويل الذاتي الوحيدة، محمية عبر Seeder وخدمة |
| is_active | BOOL | نشط افتراضيًا |

### 5.6 funding_balances
| الحقل | النوع | القيد |
|---|---|---|
| id | ID | PK |
| funding_source_id | FK | funding_sources |
| fuel_type_id | FK | fuel_types |
| balance_cl | INT64 | >=0؛ يبدأ صفرًا |

UNIQUE(funding_source_id, fuel_type_id). أنشئ حسابين عند إضافة جهة ضمن معاملة واحدة. لا تغير هوية الحساب. لا تعديل مباشر للرصيد. التعطيل لا يخفي الرصيد من المركزي؛ لا صرف عادي من جهة معطلة؛ تنبيه قبل تعطيل جهة لها رصيد.

### 5.7 fuel_operations
| الحقل | النوع | القيد |
|---|---|---|
| id | ID | PK |
| operation_no | VARCHAR(40) | UNIQUE؛ IN-/OUT- من معرف آمن لا COUNT+1 |
| kind | VARCHAR(12) | receipt / issue |
| created_by | FK | users |
| creator_snapshot | VARCHAR(150) | اسم المسجل وقت العملية |
| created_at | DATETIME | وقت التسجيل الأصلي |

### 5.8 operation_versions
| الحقل | النوع | القيد |
|---|---|---|
| id | ID | PK |
| operation_id | FK | fuel_operations |
| revision | INT | يبدأ 1؛ UNIQUE(operation_id,revision) |
| request_key | VARCHAR(36) | UNIQUE، UUID لكل طلب منطقي |
| request_hash | VARCHAR(64) | بصمة المستخدم والمدخلات |
| funding_balance_id | FK | funding_balances |
| effective_date | DATE | تاريخ العمل |
| quantity_cl | INT64 | >0 |
| supply_method | VARCHAR(12) | donation/purchase للوارد؛ NULL للصرف |
| location_id | FK | للصرف فقط؛ NULL للوارد |
| vehicle_id | FK | اختياري؛ XOR مع generator_id للصرف |
| generator_id | FK | اختياري؛ XOR مع vehicle_id للصرف |
| location_snapshot | VARCHAR(150) | للصرف؛ NULL للوارد |
| asset_snapshot | VARCHAR(150) | للصرف؛ NULL للوارد |
| responsible_snapshot | VARCHAR(150) | للسيارة فقط؛ NULL لغيرها |
| source_snapshot | VARCHAR(150) | اسم الجهة وقت التسجيل |
| notes | TEXT | اختياري |
| correction_reason | TEXT | إلزامي للتصحيح؛ NULL للأصل |
| duplicate_confirmed | BOOL | true عند تأكيد تحذير |
| duplicate_refs | JSON | اختياري؛ معرفات العمليات ونسخها المؤكدة |
| posted_by | FK | users |
| poster_snapshot | VARCHAR(150) | اسم منفذ النسخة |
| created_at | DATETIME | وقت إدراج النسخة |

آخر revision هي الفعالة. نوع الوقود من الحساب الثابت. قيود XOR وتوافق الأصل والنقطة والنوع في الخدمة وفي CHECK عند الإمكان. نسخ التصحيح لا تعيد كتابة تاريخ المستخدم أو المستفيد غير المعدل. التعديل المتزامن يتطلب مطابقة revision الحالية. طلب مكرر بنفس المفتاح والبصمة يعيد النتيجة؛ اختلاف البصمة يرفض.

### 5.9 stock_movements
| الحقل | النوع | القيد |
|---|---|---|
| id | ID | PK |
| version_id | FK | operation_versions |
| funding_balance_id | FK | funding_balances |
| movement_kind | VARCHAR(12) | posting / reversal |
| reversal_of_id | FK | stock_movements؛ NULL أو UNIQUE |
| delta_cl | INT64 | غير صفر، موجب للوارد وسالب للصرف |
| effective_date | DATE | تاريخ الأثر؛ العكس بتاريخ الأثر المعكوس |
| created_at | DATETIME | وقت القيد |

UNIQUE(version_id,movement_kind). النسخة الأولى posting؛ التصحيح reversal للقيد الفعال السابق ثم posting للقيمة الجديدة. لا عكس لقيد عكس ولا عكس مرتين. المجموع لكل حساب = balance_cl. لا تعديل أو حذف للحركات.

### 5.10 audit_logs
| الحقل | النوع | القيد |
|---|---|---|
| id | ID | PK |
| actor_id | FK | users؛ NULL للأحداث النظامية |
| actor_snapshot | VARCHAR(150) | اسم المنفذ أو النظام |
| event | VARCHAR(60) | تسجيل/تصحيح/تجاوز تحذير/إعدادات/حسابات |
| entity_type | VARCHAR(60) | الكيان |
| entity_id | ID | اختياري |
| before_data | JSON | اختياري |
| after_data | JSON | اختياري |
| reason | TEXT | إلزامي للتصحيح |
| created_at | DATETIME | الوقت |

لا تسجل كلمات المرور والرموز أو محتوى شعار كامل في التدقيق؛ يكفي المرجع/البصمة. سجل append-only.

### 5.11 settings
| الحقل | النوع | القيد |
|---|---|---|
| id | ID | PK |
| key | VARCHAR(100) | UNIQUE |
| value | JSON | قيمة متحققة حسب المفتاح |
| category | VARCHAR(40) | organization / stock / report / security |
| updated_by | FK | users؛ NULL عند Seeder |
| created_at / updated_at | DATETIME | أوقات الحفظ |

مفاتيح: org_name_ar, org_name_en, logo_path, address, phone, email, min_diesel_cl, min_petrol_cl, show_logo, show_employee, show_date, show_signature, report_footer, session_timeout_minutes. حالة النسخ الاحتياطي تأتي من مهمة فعلية لا من مفتاح نجاح يدوي. تخزين الشعار في مساحة محمية مع تحقق النوع والحجم. لا مفاتيح لتعطيل ضوابط المخزون أو التكرار.

## 3. الفهارس والتزامن
- UNIQUE على اللوحة، مفاتيح الأسماء، اسم المولد والنقطة، حساب الجهة والنوع، رقم العملية، request_key و(operation_id,revision).
- فهارس operation_versions على (funding_balance_id,effective_date)، (location_id,effective_date)، (vehicle_id,effective_date)، (generator_id,effective_date)، stock_movements على (funding_balance_id,effective_date,id)، audit على actor/date وentity.
- استراتيجية MVP المقترحة: قفل صف fuel_types ثابت لكل نوع متأثر قبل فحص التكرار، ثم قفل الأصل الثابت للصرف والحسابات المعنية بترتيب ID؛ لتسلسل عمليات النوع/الأصل وضمان عدم مرور طلبين متطابقين. التصحيح يقفل العملية ويعيد قراءة النسخة بعد الأقفال. استخدم ترتيب أقفال واحدًا لجميع الخدمات (أنواع مرتبة، أصول مرتبة، عمليات مرتبة، حسابات مرتبة)، وإعادة محاولة deadlock محدودة. SQLite يستخدم معاملة كتابة متسلسلة؛ اختبر MySQL فعليًا. لا كتابة من خارج الخدمات.
- قبل الحفظ افحص رصيد اليوم وتتابع مجموع الآثار حسب يوم العمل للحسابات المتأثرة، بما فيها التاريخ الماضي. هذا يضمن نهاية اليوم غير سالبة؛ لا يدعي ضمان ترتيب زمني داخل اليوم عند عدم توفر وقت عمل.

## 4. ترتيب migrations
roles → users → fuel_types → locations → vehicles / generators → funding_sources → funding_balances → fuel_operations → operation_versions → stock_movements → audit_logs → settings. Seed للأدوار والنوعين والتمويل الذاتي والحسابين والإعدادات؛ لا بيانات تجريبية في الإنتاج.

## 5. ما يلزم قبل الإنتاج
الافتتاحي الحقيقي يحتاج إجراء تهيئة موثقًا (لا أرصدة مباشرة أو دفعات وهمية). إن اعتمد إلغاء الأثر لاحقًا، يضاف وضع void صريح مع نسخة وعكس موثق. لا migration من بيانات HTML. لا تنفيذ لـ projects أو project_id أو project_snapshot. راجع قيود MySQL ونسخ الاستعادة قبل الإطلاق.
