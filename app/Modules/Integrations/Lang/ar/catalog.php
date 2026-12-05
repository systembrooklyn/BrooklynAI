<?php

return [
    'google_gmail' => [
        'name' => 'Gmail',
        'description' => 'إرسال واستقبال وإدارة البريد الإلكتروني عبر Google Gmail.',
        'actions' => [
            'send_email' => [
                'label' => 'إرسال بريد إلكتروني',
                'description' => 'إرسال رسالة بريد إلكتروني جديدة.',
                'fields' => [
                    'to' => ['label' => 'إلى', 'description' => 'عنوان بريد المستلم. يقبل قيمة ديناميكية مثل {{ trigger.output.email }}.'],
                    'cc' => ['label' => 'نسخة كربونية (CC)', 'description' => 'عناوين CC اختيارية مفصولة بفواصل، مثال: a@example.com, b@example.com. تقبل قيمًا ديناميكية.'],
                    'bcc' => ['label' => 'نسخة مخفية (BCC)', 'description' => 'عناوين BCC اختيارية مفصولة بفواصل. تقبل قيمًا ديناميكية.'],
                    'is_html' => ['label' => 'محتوى HTML', 'description' => 'عند التفعيل (الافتراضي) يُرسل المحتوى بصيغة HTML؛ وعند الإيقاف يُرسل كنص عادي.'],
                    'subject' => ['label' => 'الموضوع'],
                    'body' => ['label' => 'المحتوى'],
                ],
            ],
            'reply_to_email' => [
                'label' => 'الرد على البريد الإلكتروني',
                'description' => 'الرد على سلسلة بريد إلكتروني موجودة.',
                'fields' => [
                    'to' => [
                        'label' => 'إلى',
                        'description' => 'عنوان بريد المستلم. عادةً مرسل البريد الأصلي: {{ trigger.from }}.',
                    ],
                    'subject' => [
                        'label' => 'الموضوع',
                        'description' => 'موضوع الرد. عادةً "Re: " متبوعًا بالموضوع الأصلي: Re: {{ trigger.subject }}.',
                    ],
                    'body' => ['label' => 'المحتوى', 'description' => 'نص الرد.'],
                    'thread_id' => [
                        'label' => 'معرّف السلسلة',
                        'description' => 'معرّف سلسلة Gmail. عادةً {{ trigger.thread_id }}.',
                    ],
                ],
            ],
            'create_draft' => [
                'label' => 'إنشاء مسودة',
                'description' => 'إنشاء مسودة بريد إلكتروني جديدة دون إرسالها.',
                'fields' => [
                    'to' => ['label' => 'إلى'],
                    'subject' => ['label' => 'الموضوع'],
                    'body' => ['label' => 'المحتوى'],
                ],
            ],
            'mark_as_read' => [
                'label' => 'وضع علامة مقروء',
                'description' => 'وضع علامة مقروء على رسالة بريد إلكتروني.',
                'fields' => [
                    'message_id' => [
                        'label' => 'معرّف الرسالة',
                        'description' => 'معرّف رسالة Gmail. عادةً {{ trigger.message_id }}.',
                    ],
                ],
            ],
            'mark_as_unread' => [
                'label' => 'وضع علامة غير مقروء',
                'description' => 'وضع علامة غير مقروء على رسالة بريد إلكتروني.',
                'fields' => [
                    'message_id' => [
                        'label' => 'معرّف الرسالة',
                        'description' => 'معرّف رسالة Gmail. عادةً {{ trigger.message_id }}.',
                    ],
                ],
            ],
            'archive' => [
                'label' => 'أرشفة البريد',
                'description' => 'إزالة رسالة بريد إلكتروني من صندوق الوارد.',
                'fields' => [
                    'message_id' => [
                        'label' => 'معرّف الرسالة',
                        'description' => 'معرّف رسالة Gmail. عادةً {{ trigger.message_id }}.',
                    ],
                ],
            ],
            'trash' => [
                'label' => 'نقل إلى المهملات',
                'description' => 'نقل رسالة بريد إلكتروني إلى المهملات.',
                'fields' => [
                    'message_id' => [
                        'label' => 'معرّف الرسالة',
                        'description' => 'معرّف رسالة Gmail. عادةً {{ trigger.message_id }}.',
                    ],
                ],
            ],
            'add_label' => [
                'label' => 'إضافة تسمية',
                'description' => 'إضافة تسمية Gmail إلى رسالة بريد إلكتروني.',
                'fields' => [
                    'message_id' => [
                        'label' => 'معرّف الرسالة',
                        'description' => 'معرّف رسالة Gmail. عادةً {{ trigger.message_id }}.',
                    ],
                    'label_id' => [
                        'label' => 'التسمية',
                        'description' => 'معرّف تسمية Gmail المراد إضافتها.',
                    ],
                ],
            ],
            'remove_label' => [
                'label' => 'إزالة تسمية',
                'description' => 'إزالة تسمية Gmail من رسالة بريد إلكتروني.',
                'fields' => [
                    'message_id' => [
                        'label' => 'معرّف الرسالة',
                        'description' => 'معرّف رسالة Gmail. عادةً {{ trigger.message_id }}.',
                    ],
                    'label_id' => [
                        'label' => 'التسمية',
                        'description' => 'معرّف تسمية Gmail المراد إزالتها.',
                    ],
                ],
            ],
            'create_label' => [
                'label' => 'إنشاء تسمية',
                'description' => 'إنشاء تسمية Gmail جديدة.',
                'fields' => [
                    'name' => [
                        'label' => 'اسم التسمية',
                        'description' => 'اسم تسمية Gmail الجديدة.',
                    ],
                ],
            ],
            'send_attachment_links_email' => [
                'label' => 'إرسال بريد بروابط المرفقات',
                'description' => 'إرسال بريد إلكتروني يحتوي على رابط Drive قابل للنقر لكل مرفق تم تحضيره. متاح فقط مع مشغل "استلام بريد إلكتروني جديد بمرفق".',
                'fields' => [
                    'to' => [
                        'label' => 'إلى',
                        'description' => 'عنوان بريد المستلم. عادةً {{ trigger.from }}.',
                    ],
                    'subject' => [
                        'label' => 'الموضوع',
                        'description' => 'موضوع البريد الإلكتروني الصادر.',
                    ],
                    'intro_text' => [
                        'label' => 'نص تمهيدي',
                        'description' => 'جملة اختيارية تُعرض أعلى قائمة روابط المرفقات.',
                    ],
                    'attachments' => [
                        'label' => 'المرفقات',
                        'description' => 'بيانات المرفقات الوصفية من حمولة المشغل. اتركها كما هي: {{ trigger.attachments }}.',
                    ],
                ],
            ],
        ],
        'triggers' => [
            'new_email_received' => [
                'label' => 'استلام بريد إلكتروني جديد',
                'description' => 'يُشغَّل عند استلام بريد إلكتروني جديد.',
                'fields' => [
                    'label_id' => [
                        'label' => 'التسمية',
                        'description' => 'يُشغَّل فقط للرسائل التي تحمل تسمية Gmail هذه. اتركه فارغًا لمطابقة كل البريد.',
                    ],
                    'from' => [
                        'label' => 'من',
                        'description' => 'يُشغَّل فقط للرسائل التي يطابق مرسلها هذا المرشح. يستخدم صيغة بحث Gmail (مثال user@example.com).',
                    ],
                    'subject' => [
                        'label' => 'الموضوع',
                        'description' => 'يُشغَّل فقط للرسائل التي يطابق موضوعها هذا المرشح. تُطابَق القيم متعددة الكلمات كعبارة واحدة.',
                    ],
                    'has_attachment' => [
                        'label' => 'يحتوي على مرفق',
                        'description' => 'يُشغَّل فقط للرسائل التي تحمل مرفقًا.',
                    ],
                    'query' => [
                        'label' => 'استعلام متقدم',
                        'description' => 'استعلام بحث Gmail خام اختياري، مثال "is:unread larger:5M". للمستخدمين المتقدمين فقط.',
                    ],
                ],
            ],
            'new_email_received_with_attachment' => [
                'label' => 'استلام بريد إلكتروني جديد بمرفق',
                'description' => 'يُشغَّل عند استلام بريد إلكتروني جديد يحتوي على مرفق واحد على الأقل.',
                'fields' => [
                    'label_id' => [
                        'label' => 'التسمية',
                        'description' => 'يُشغَّل فقط للرسائل التي تحمل تسمية Gmail هذه. اتركه فارغًا لمطابقة كل البريد.',
                    ],
                    'from' => [
                        'label' => 'من',
                        'description' => 'يُشغَّل فقط للرسائل التي يطابق مرسلها هذا المرشح. يستخدم صيغة بحث Gmail (مثال user@example.com).',
                    ],
                    'subject' => [
                        'label' => 'الموضوع',
                        'description' => 'يُشغَّل فقط للرسائل التي يطابق موضوعها هذا المرشح. تُطابَق القيم متعددة الكلمات كعبارة واحدة.',
                    ],
                    'query' => [
                        'label' => 'استعلام متقدم',
                        'description' => 'استعلام بحث Gmail خام اختياري، مثال "is:unread larger:5M". للمستخدمين المتقدمين فقط.',
                    ],
                ],
            ],
        ],
    ],
    'google_calendar' => [
        'name' => 'تقويم Google',
        'description' => 'إدارة الأحداث والتقويمات والمدعوين عبر تقويم Google.',
        'actions' => [
            'create_event' => [
                'label' => 'إنشاء حدث',
                'description' => 'إنشاء حدث جديد في التقويم الأساسي.',
            ],
            'update_event' => [
                'label' => 'تحديث حدث',
                'description' => 'تحديث حدث موجود في التقويم الأساسي.',
            ],
            'delete_event' => [
                'label' => 'حذف حدث',
                'description' => 'حذف حدث من التقويم الأساسي.',
            ],
            'list_events' => [
                'label' => 'سرد الأحداث',
                'description' => 'سرد الأحداث القادمة من التقويم الأساسي.',
            ],
            'get_event' => [
                'label' => 'استرجاع حدث',
                'description' => 'استرجاع حدث معيّن من التقويم الأساسي.',
            ],
        ],
    ],
    'google_sheets' => [
        'name' => 'Google Sheets',
        'description' => 'إدارة جداول البيانات والبيانات في Google Sheets.',
        'actions' => [
            'create_spreadsheet' => ['label' => 'إنشاء جدول بيانات', 'description' => 'إنشاء جدول بيانات جديد.'],
            'get_spreadsheet_details' => ['label' => 'جلب تفاصيل جدول البيانات', 'description' => 'استرجاع البيانات الوصفية وأوراق جدول البيانات.'],
            'list_spreadsheet_tabs' => ['label' => 'قائمة أوراق جدول البيانات', 'description' => 'عرض كل الأوراق في جدول البيانات.'],
            'create_sheet' => ['label' => 'إنشاء ورقة', 'description' => 'إضافة ورقة جديدة إلى جدول البيانات.'],
            'rename_sheet' => ['label' => 'إعادة تسمية ورقة', 'description' => 'إعادة تسمية ورقة موجودة.'],
            'delete_sheet' => ['label' => 'حذف ورقة', 'description' => 'حذف ورقة من جدول البيانات.'],
            'read_rows' => ['label' => 'قراءة الصفوف', 'description' => 'قراءة الصفوف من نطاق محدد (مثال: Sheet1!A1:C10).'],
            'get_row_details' => ['label' => 'جلب تفاصيل صف', 'description' => 'قراءة صف واحد برقمه.'],
            'get_rows_from_range' => ['label' => 'جلب الصفوف من نطاق', 'description' => 'قراءة عدة نطاقات دفعة واحدة.'],
            'lookup_spreadsheet_rows' => ['label' => 'البحث في صفوف جدول البيانات', 'description' => 'تصفية الصفوف بمطابقة عمود.'],
            'add_new_row' => ['label' => 'إضافة صف جديد', 'description' => 'إلحاق صف واحد بورقة.'],
            'add_multiple_rows' => ['label' => 'إضافة عدة صفوف', 'description' => 'إلحاق عدة صفوف بورقة.'],
            'update_spreadsheet_row' => ['label' => 'تحديث صف في جدول البيانات', 'description' => 'تحديث القيم في نطاق محدد.'],
            'update_multiple_rows' => ['label' => 'تحديث عدة صفوف', 'description' => 'تحديث القيم في عدة نطاقات دفعة واحدة.'],
            'batch_update_cell_values' => ['label' => 'تحديث قيم الخلايا دفعة واحدة', 'description' => 'تحديث الخلايا دفعة واحدة باستخدام نقطة النهاية batchUpdate.'],
            'clear_spreadsheet_row' => ['label' => 'مسح صف في جدول البيانات', 'description' => 'مسح القيم في نطاق.'],
            'delete_rows' => ['label' => 'حذف صفوف', 'description' => 'حذف الصفوف برقم البُعد.'],
            'add_conditional_formatting_rule' => ['label' => 'إضافة قاعدة تنسيق شرطي', 'description' => 'إضافة قاعدة تنسيق شرطي.'],
            'format_spreadsheet_row' => ['label' => 'تنسيق صف في جدول البيانات', 'description' => 'تنسيق صف باستخدام repeatCell.'],
            'copy_sheet_to_spreadsheet' => ['label' => 'نسخ ورقة إلى جدول بيانات', 'description' => 'نسخ ورقة إلى جدول بيانات آخر.'],
            'create_spreadsheet_from_template' => ['label' => 'إنشاء جدول بيانات من قالب', 'description' => 'إنشاء جدول بيانات جديد بنسخ جدول موجود.'],
        ],
        'triggers' => [
            'spreadsheet_changed' => ['label' => 'تم تغيير جدول البيانات', 'description' => 'يعمل عند تعديل جدول البيانات.'],
            'new_row_detected' => ['label' => 'تم رصد صف جديد', 'description' => 'يعمل عند إضافة صف جديد.'],
            'row_updated' => ['label' => 'تم تحديث صف', 'description' => 'يعمل عند تعديل صف موجود.'],
        ],
    ],
    'google_docs' => [
        'name' => 'مستندات Google',
        'description' => 'إنشاء وتحرير المستندات عبر مستندات Google.',
        'actions' => [
            'create_document' => [
                'label' => 'إنشاء مستند',
                'description' => 'إنشاء مستند Google جديد.',
            ],
            'get_document' => [
                'label' => 'استرجاع المستند',
                'description' => 'استرجاع محتوى وبيانات مستند Google.',
            ],
            'append_text' => [
                'label' => 'إضافة نص',
                'description' => 'إضافة نص إلى نهاية مستند Google.',
            ],
            'update_document' => [
                'label' => 'تحديث المستند',
                'description' => 'استبدال كامل محتوى مستند Google.',
            ],
            'delete_document' => [
                'label' => 'حذف المستند',
                'description' => 'نقل مستند Google إلى المهملات.',
            ],
            'download_pdf' => [
                'label' => 'تنزيل بصيغة PDF',
                'description' => 'تصدير مستند Google بصيغة PDF.',
            ],
            'generate_from_template' => [
                'label' => 'إنشاء من قالب',
                'description' => 'إنشاء مستند جديد بنسخ قالب واستبدال العناصر النائبة.',
            ],
        ],
    ],
    'google_analytics' => [
        'name' => 'تحليلات Google',
        'description' => 'الوصول إلى بيانات وتقارير تحليلات Google.',
        'actions' => [
            'list_properties' => [
                'label' => 'سرد الخصائص',
                'description' => 'سرد خصائص GA4 المتاحة للحساب المتصل.',
            ],
            'get_report' => [
                'label' => 'استرجاع تقرير',
                'description' => 'تشغيل تقرير لخاصية GA4.',
            ],
            'get_realtime_overview' => [
                'label' => 'النظرة الفورية',
                'description' => 'جلب مقاييس فورية لخاصية GA4.',
            ],
            'get_home_screen_metrics' => [
                'label' => 'مقاييس الشاشة الرئيسية',
                'description' => 'جلب مقاييس ملخّصة للشاشة الرئيسية لخاصية GA4.',
            ],
            'get_top_pages_by_views' => [
                'label' => 'أعلى الصفحات بالمشاهدات',
                'description' => 'جلب أعلى الصفحات حسب مشاهدات الصفحة لخاصية GA4.',
            ],
        ],
    ],
    'google_drive' => [
        'name' => 'Google Drive',
        'description' => 'إدارة الملفات والمجلدات في Google Drive.',
        'actions' => [
            'create_file' => ['label' => 'إنشاء ملف', 'description' => 'إنشاء ملف جديد في Drive بالمحتوى المقدم.'],
            'upload_file' => ['label' => 'رفع ملف', 'description' => 'رفع ملف من مساحة تخزين BrooklynAI إلى Google Drive.'],
            'get_file_details' => ['label' => 'جلب تفاصيل الملف', 'description' => 'استرجاع البيانات الوصفية لملف في Drive.'],
            'download_file' => ['label' => 'تنزيل ملف', 'description' => 'تنزيل ملف من Drive إلى مساحة تخزين BrooklynAI الداخلية.'],
            'update_file_metadata' => ['label' => 'تحديث البيانات الوصفية للملف', 'description' => 'تحديث وصف ملف في Drive أو خصائصه. لا يقوم بإعادة التسمية أو النقل.'],
            'copy_file' => ['label' => 'نسخ ملف', 'description' => 'نسخ ملف في Drive إلى ملف جديد.'],
            'move_file' => ['label' => 'نقل ملف', 'description' => 'نقل ملف في Drive إلى مجلد مختلف.'],
            'rename_file' => ['label' => 'إعادة تسمية ملف', 'description' => 'إعادة تسمية ملف في Drive.'],
            'delete_file' => ['label' => 'حذف ملف', 'description' => 'حذف ملف في Drive نهائيًا.'],
            'create_folder' => ['label' => 'إنشاء مجلد', 'description' => 'إنشاء مجلد جديد في Drive.'],
            'list_accessible_files' => ['label' => 'قائمة الملفات المتاحة', 'description' => 'عرض الملفات المتاحة لـ BrooklynAI ضمن نطاق drive.file. ليست كل ملفات Drive.'],
            'search_accessible_files' => ['label' => 'البحث في الملفات المتاحة', 'description' => 'البحث في الملفات المتاحة لـ BrooklynAI ضمن نطاق drive.file.'],
            'share_file' => ['label' => 'مشاركة ملف', 'description' => 'مشاركة ملف في Drive مع مستخدم أو مجموعة أو نطاق. المشاركة العامة (type:anyone) غير مسموحة في هذه المرحلة.'],
            'export_workspace_file' => ['label' => 'تصدير ملفات Google Workspace', 'description' => 'تصدير ملف Google Workspace (Docs/Sheets/Slides) إلى صيغة قابلة للتنزيل. يسري حد تصدير 10 MB.'],
        ],
        'triggers' => [
            'new_or_updated_file_in_folder' => ['label' => 'ملف جديد أو محدّث في مجلد', 'description' => 'يعمل عند إضافة ملف إلى مجلد محدد أو تحديثه داخله.'],
            'file_created' => ['label' => 'تم إنشاء ملف', 'description' => 'يعمل عند إنشاء ملف في مجلد محدد. يُعد الملف منشأً عندما يتساوى وقت إنشائه مع وقت تعديله، أو عندما أُنشئ خلال فترة الاستطلاع الأخيرة.'],
            'file_updated' => ['label' => 'تم تحديث ملف', 'description' => 'يعمل عند تحديث ملف موجود في مجلد محدد (وقت تعديله أحدث من وقت إنشائه).'],
        ],
    ],
    'google_forms' => [
        'name' => 'Google Forms',
        'description' => 'قراءة النماذج والردود في Google Forms.',
        'actions' => [
            'get_form_details' => ['label' => 'جلب تفاصيل النموذج', 'description' => 'استرجاع عنوان النموذج ووصفه وأسئلته.'],
            'add_questions' => ['label' => 'إضافة أسئلة', 'description' => 'إضافة أسئلة إلى نموذج. الأسئلة عبارة عن مصفوفة JSON من {title, type, required, paragraph, options, choice_type, shuffle, low, high, low_label, high_label}.'],
            'update_form' => ['label' => 'تحديث النموذج', 'description' => 'تحديث عنوان النموذج و/أو وصفه و/أو أسئلته.'],
            'read_form_responses' => ['label' => 'قراءة ردود النموذج', 'description' => 'عرض الردود المقدمة إلى نموذج.'],
            'get_response_details' => ['label' => 'جلب تفاصيل الرد', 'description' => 'استرجاع رد واحد مقدم.'],
        ],
        'triggers' => [
            'new_form_response' => ['label' => 'رد جديد على النموذج', 'description' => 'يعمل عند تقديم رد جديد إلى النموذج.'],
        ],
    ],
];
