# تصميم المكونات والواجهات — Component & Interface Design

**المرجع المعتمد: FMS v1.9 | مراجعة الوثائق: 10 ديسمبر 2026 | الحالة: معتمد من طالب التطوير كنطاق وتصميم MVP، وليس قبول إنتاج.**

## 1. البنية التقنية
Laravel modular monolith؛ Livewire + Blade + Tailwind، Eloquent، Policies، Services، MySQL/SQLite. واجهة RTL؛ لوحة جانبية يمين، 4 بطاقات ملخص، رسم مصروف وعمليات سريعة، عمليات حديثة وأرصدة الجهات. تصميم Petroleum Dark: الخلفية #181C20، النص #F4F5F6، السولار #F5B942، البنزين #84939E، التنبيه #E88D24، البطاقات #252A30. IBM Plex Sans Arabic/Inter، أيقونات Lucide. التقارير المطبوعة بيضاء A4.

## 2. المكونات والمسارات
| Component | Route | الوظائف |
|---|---|---|
| Dashboard | /dashboard | ملخص الرصيد والوارد والمصروف والتنبيهات |
| ReceivingForm / List | /receipts | الجهة، النوع، الكمية، التوريد، التاريخ، البحث |
| DispensingForm / List | /issues | النقطة، الأصل، الوقود تلقائي، الجهة، الرصيد والبدائل |
| InventoryOverview / FundingBalances | /inventory | إجمالي مركزي ورصيد كل جهة لكل نوع |
| LocationManager | /master/locations | إضافة/تعديل/تعطيل النقاط |
| VehicleManager | /master/vehicles | اللوحة والمسؤول والنوع والنقطة |
| GeneratorManager | /master/generators | اسم/نوع المولد والنقطة والوقود |
| FundingSourceManager | /master/sources | الجهات المانحة والتمويل الذاتي |
| ReportCenter | /reports | سبعة تقارير وفلاتر وتصدير |
| CorrectionForm / History | /corrections | أصل وحالي وحقول معبأة وأثر وسبب وسجل نسخ |
| UserManager | /users | أسماء وحسابات وأدوار وحفظ |
| AuditLogViewer | /audit | أحداث للقراءة والفلترة |
| SettingsManager | /settings | هوية المؤسسة والتنبيهات والتقارير والأمان |

صلاحيات المسارات حسب SRS؛ Admin وحده التصحيح والإعدادات والحسابات. الإدارة قراءة فقط. جميع استدعاءات Livewire تخضع للتحقق والسياسات.

## 3. عقود الخدمات المقترحة
| Service | Responsibility |
|---|---|
| FuelReceivingService | receive(dto, requestKey, confirmation) |
| FuelDispensingService | dispense(dto, requestKey, confirmation) |
| DuplicateDetectionService | matches(dto, excludeId), confirmationFingerprint؛ يتحقق من نسخ السجلات |
| FundingBalanceService | get(source,fuel), alternatives(fuel,quantity), lockAccounts |
| InventoryService | ledgerPosting, historicalValidation, reconciliation |
| CorrectionService | preview(operation, changes), correct(operation, expectedRevision, changes, reason, requestKey, confirmation) |
| MasterDataService | create/update/disable/reactivate مع تطبيع المفاتيح |
| ReportService / ExportService | build(filters), renderPdf, exportXlsx؛ مصدر نتائج موحد |
| UserManagementService | accounts, rename, roles, disable, reset credentials |
| SettingsService | validateAndSave, uploadLogo, branding, thresholds |
| AuditService | append، لا update/delete |

النتائج: success برقم ونسخة؛ validation_error؛ insufficient_balance مع بدائل؛ duplicate_confirmation_required مع تفاصيل وبصمة؛ stale_revision؛ forbidden؛ retryable_failure. لا تعدل حالة الواجهة المخزون قبل نجاح الخادم.

## 4. سلوك الواجهات
- اختيار سيارة/مولد يحدد النوع تلقائيًا؛ لا افتراضي عند إنشاء أصل. القوائم قابلة للبحث وتصفى بالنقطة؛ إضافة من داخل النموذج دون فقد الحقول. تعطيل بدل حذف.
- الرصيد يعرض للجهة والنوع؛ إظهار المتبقي المتوقع؛ عند العجز منع الحفظ وتوفير بدائل لنفس النوع تكفي الطلب. لا اختيار تلقائي.
- DuplicateWarningModal: رقم وتاريخ ووقت ومسجل وجهة وكمية العمليات السابقة؛ إجمالي سابق وبعد الحفظ للنوع نفسه؛ تأكيد أو إلغاء. الصرف لنفس النقطة لمستفيد مختلف معلومة فقط. لا تحفظ المسودة عند الإلغاء.
- التصحيح: قائمة بحث بالرقم؛ بيانات أصلية وحالية؛ نموذج معبأ؛ قبل/بعد لكل حساب متأثر؛ سبب إلزامي؛ عرض التاريخ؛ لا تعديل رقم/نوع العملية أو المنشئ.
- الإعدادات: حقول حقيقية وحفظ؛ شعار PNG/JPEG/WebP بعد التحقق؛ تحديث الترويسة والتقارير؛ حدود التنبيه؛ مدة الجلسة؛ النسخ الاحتياطي الفعلي في الإنتاج؛ audit.
- أسماء المستخدمين قابلة للتعديل والحفظ؛ أدوار ثابتة، اللقطات القديمة لا تتغير. لا محاكاة لتبديل الدور في التطبيق الفعلي.

## 5. التقارير
سبعة أنواع: شامل، جهة، وارد، مصروف، نقطة، سيارة/مولد، أرصدة. فلاتر from/to, source_id, fuel_type, location_id, asset_kind, asset_id. تقرير الجهة يظهر مجاميع النوع والرصيد وتوزيع النقاط والمستفيدين والتفاصيل. تقرير نقطة/أصل لا يعرض رصيدًا محاسبيًا خاصًا بها. نفس الفلاتر للعرض والطباعة وPDF وXLSX. الترويسة والهوية والعنوان والفترة، تكرار رؤوس الجداول وخانات الاعتماد وفق الإعدادات، فصل الوقودين. لا تقارير أو فلاتر مشاريع.

## 6. تنظيم التطبيق
app/Livewire/{Dashboard,Receipts,Issues,Inventory,Master,Reports,Corrections,Users,Settings,Audit}; app/Services؛ app/Models؛ app/Policies؛ database/migrations؛ resources/views؛ tests/Feature وtests/Unit؛ exports وjobs للنسخ. لا API عام ولا Flutter في MVP.

## 7. الفرق بين النموذج والتنفيذ
FMS_19.html نسخة التصميم المعتمدة، محاكاة HTML/JS محلية. تبديل الأدوار ليس مصادقة، والتخزين المحلي ليس قاعدة بيانات مركزية. CSV وطباعة المتصفح لا تعادل XLSX/PDF خادم. الحسابات الكاملة والتعديل/التعطيل للبيانات الأساسية والإضافة المباشرة والنسخ الاحتياطي والقفل والصلاحيات الحقيقية تُنفذ وتختبر في Laravel. لا يُعد أي منها منجزًا بالإنتاج الآن.
