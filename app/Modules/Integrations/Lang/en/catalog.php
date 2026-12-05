<?php

return [
    'google_gmail' => [
        'name' => 'Gmail',
        'description' => 'Send, receive, and manage emails through Google Gmail.',
        'actions' => [
            'send_email' => [
                'label' => 'Send Email',
                'description' => 'Send a new email message.',
                'fields' => [
                    'to' => ['label' => 'To', 'description' => 'Recipient email address. Accepts a dynamic value such as {{ trigger.output.email }}.'],
                    'cc' => ['label' => 'CC', 'description' => 'Optional comma-separated CC addresses, e.g. a@example.com, b@example.com. Accepts dynamic values.'],
                    'bcc' => ['label' => 'BCC', 'description' => 'Optional comma-separated BCC addresses. Accepts dynamic values.'],
                    'is_html' => ['label' => 'HTML body', 'description' => 'When true (default) the body is sent as HTML; when false it is sent as plain text.'],
                    'subject' => ['label' => 'Subject'],
                    'body' => ['label' => 'Body'],
                ],
            ],
            'reply_to_email' => [
                'label' => 'Reply to Email',
                'description' => 'Reply to an existing email thread.',
                'fields' => [
                    'to' => [
                        'label' => 'To',
                        'description' => 'Recipient email address. Typically the sender of the original email: {{ trigger.from }}.',
                    ],
                    'subject' => [
                        'label' => 'Subject',
                        'description' => 'Reply subject. Typically "Re: " followed by the original subject: Re: {{ trigger.subject }}.',
                    ],
                    'body' => ['label' => 'Body', 'description' => 'Reply body.'],
                    'thread_id' => [
                        'label' => 'Thread ID',
                        'description' => 'Gmail thread ID. Typically {{ trigger.thread_id }}.',
                    ],
                ],
            ],
            'create_draft' => [
                'label' => 'Create Draft',
                'description' => 'Create a new email draft without sending it.',
                'fields' => [
                    'to' => ['label' => 'To'],
                    'subject' => ['label' => 'Subject'],
                    'body' => ['label' => 'Body'],
                ],
            ],
            'mark_as_read' => [
                'label' => 'Mark as Read',
                'description' => 'Mark an email message as read.',
                'fields' => [
                    'message_id' => [
                        'label' => 'Message ID',
                        'description' => 'Gmail message ID. Typically {{ trigger.message_id }}.',
                    ],
                ],
            ],
            'mark_as_unread' => [
                'label' => 'Mark as Unread',
                'description' => 'Mark an email message as unread.',
                'fields' => [
                    'message_id' => [
                        'label' => 'Message ID',
                        'description' => 'Gmail message ID. Typically {{ trigger.message_id }}.',
                    ],
                ],
            ],
            'archive' => [
                'label' => 'Archive Email',
                'description' => 'Remove an email message from the inbox.',
                'fields' => [
                    'message_id' => [
                        'label' => 'Message ID',
                        'description' => 'Gmail message ID. Typically {{ trigger.message_id }}.',
                    ],
                ],
            ],
            'trash' => [
                'label' => 'Move to Trash',
                'description' => 'Move an email message to the trash.',
                'fields' => [
                    'message_id' => [
                        'label' => 'Message ID',
                        'description' => 'Gmail message ID. Typically {{ trigger.message_id }}.',
                    ],
                ],
            ],
            'add_label' => [
                'label' => 'Add Label',
                'description' => 'Add a Gmail label to an email message.',
                'fields' => [
                    'message_id' => [
                        'label' => 'Message ID',
                        'description' => 'Gmail message ID. Typically {{ trigger.message_id }}.',
                    ],
                    'label_id' => [
                        'label' => 'Label',
                        'description' => 'Gmail label ID to add.',
                    ],
                ],
            ],
            'remove_label' => [
                'label' => 'Remove Label',
                'description' => 'Remove a Gmail label from an email message.',
                'fields' => [
                    'message_id' => [
                        'label' => 'Message ID',
                        'description' => 'Gmail message ID. Typically {{ trigger.message_id }}.',
                    ],
                    'label_id' => [
                        'label' => 'Label',
                        'description' => 'Gmail label ID to remove.',
                    ],
                ],
            ],
            'create_label' => [
                'label' => 'Create Label',
                'description' => 'Create a new Gmail label.',
                'fields' => [
                    'name' => [
                        'label' => 'Label Name',
                        'description' => 'The name of the new Gmail label.',
                    ],
                ],
            ],
            'send_attachment_links_email' => [
                'label' => 'Send Attachment Links Email',
                'description' => 'Send an email containing a clickable Drive link for each materialized attachment. Only available with the "New Email Received With Attachment" trigger.',
                'fields' => [
                    'to' => [
                        'label' => 'To',
                        'description' => 'Recipient email address. Typically {{ trigger.from }}.',
                    ],
                    'subject' => [
                        'label' => 'Subject',
                        'description' => 'Subject of the outgoing email.',
                    ],
                    'intro_text' => [
                        'label' => 'Intro Text',
                        'description' => 'Optional sentence shown above the list of attachment links.',
                    ],
                    'attachments' => [
                        'label' => 'Attachments',
                        'description' => 'The attachment metadata from the trigger payload. Leave as {{ trigger.attachments }}.',
                    ],
                ],
            ],
        ],
        'triggers' => [
            'new_email_received' => [
                'label' => 'New Email Received',
                'description' => 'Trigger when a new email is received.',
                'fields' => [
                    'label_id' => [
                        'label' => 'Label',
                        'description' => 'Only trigger for emails with this Gmail label. Leave empty to match all mail.',
                    ],
                    'from' => [
                        'label' => 'From',
                        'description' => 'Only trigger for emails whose sender matches this filter. Uses Gmail search syntax (for example user@example.com).',
                    ],
                    'subject' => [
                        'label' => 'Subject',
                        'description' => 'Only trigger for emails whose subject matches this filter. Multi-word values are matched as a phrase.',
                    ],
                    'has_attachment' => [
                        'label' => 'Has Attachment',
                        'description' => 'Only trigger for emails that carry an attachment.',
                    ],
                    'query' => [
                        'label' => 'Advanced Query',
                        'description' => 'Optional raw Gmail search query, for example "is:unread larger:5M". Advanced users only.',
                    ],
                ],
            ],
            'new_email_received_with_attachment' => [
                'label' => 'New Email Received With Attachment',
                'description' => 'Trigger when a new email with at least one attachment is received.',
                'fields' => [
                    'label_id' => [
                        'label' => 'Label',
                        'description' => 'Only trigger for emails with this Gmail label. Leave empty to match all mail.',
                    ],
                    'from' => [
                        'label' => 'From',
                        'description' => 'Only trigger for emails whose sender matches this filter. Uses Gmail search syntax (for example user@example.com).',
                    ],
                    'subject' => [
                        'label' => 'Subject',
                        'description' => 'Only trigger for emails whose subject matches this filter. Multi-word values are matched as a phrase.',
                    ],
                    'query' => [
                        'label' => 'Advanced Query',
                        'description' => 'Optional raw Gmail search query, for example "is:unread larger:5M". Advanced users only.',
                    ],
                ],
            ],
        ],
    ],
    'google_calendar' => [
        'name' => 'Google Calendar',
        'description' => 'Manage events, calendars, and attendees through Google Calendar.',
        'actions' => [
            'create_event' => [
                'label' => 'Create Event',
                'description' => 'Create a new event in the primary calendar.',
            ],
            'update_event' => [
                'label' => 'Update Event',
                'description' => 'Update an existing event in the primary calendar.',
            ],
            'delete_event' => [
                'label' => 'Delete Event',
                'description' => 'Delete an event from the primary calendar.',
            ],
            'list_events' => [
                'label' => 'List Events',
                'description' => 'List upcoming events from the primary calendar.',
            ],
            'get_event' => [
                'label' => 'Get Event',
                'description' => 'Retrieve a specific event from the primary calendar.',
            ],
        ],
    ],
    'google_sheets' => [
        'name' => 'Google Sheets',
        'description' => 'Manage spreadsheets and data in Google Sheets.',
        'actions' => [
            'create_spreadsheet' => ['label' => 'Create Spreadsheet', 'description' => 'Create a new spreadsheet.'],
            'get_spreadsheet_details' => ['label' => 'Get Spreadsheet Details', 'description' => 'Retrieve metadata and sheets of a spreadsheet.'],
            'list_spreadsheet_tabs' => ['label' => 'List Spreadsheet Tabs', 'description' => 'List all tabs in a spreadsheet.'],
            'create_sheet' => ['label' => 'Create Sheet', 'description' => 'Add a new tab to a spreadsheet.'],
            'rename_sheet' => ['label' => 'Rename Sheet', 'description' => 'Rename an existing tab.'],
            'delete_sheet' => ['label' => 'Delete Sheet', 'description' => 'Delete a tab from a spreadsheet.'],
            'read_rows' => ['label' => 'Read Rows', 'description' => 'Read rows from a specific range (e.g., Sheet1!A1:C10).'],
            'get_row_details' => ['label' => 'Get Row Details', 'description' => 'Read a single row by index.'],
            'get_rows_from_range' => ['label' => 'Get Rows From Range', 'description' => 'Batch read multiple ranges.'],
            'lookup_spreadsheet_rows' => ['label' => 'Lookup Spreadsheet Rows', 'description' => 'Filter rows by column match.'],
            'add_new_row' => ['label' => 'Add New Row', 'description' => 'Append a single row to a sheet.'],
            'add_multiple_rows' => ['label' => 'Add Multiple Rows', 'description' => 'Append multiple rows to a sheet.'],
            'update_spreadsheet_row' => ['label' => 'Update Spreadsheet Row', 'description' => 'Update values in a specific range.'],
            'update_multiple_rows' => ['label' => 'Update Multiple Rows', 'description' => 'Batch update values in multiple ranges.'],
            'batch_update_cell_values' => ['label' => 'Batch Update Cell Values', 'description' => 'Batch update cells using the batchUpdate endpoint.'],
            'clear_spreadsheet_row' => ['label' => 'Clear Spreadsheet Row', 'description' => 'Clear values in a range.'],
            'delete_rows' => ['label' => 'Delete Rows', 'description' => 'Delete rows by dimension index.'],
            'add_conditional_formatting_rule' => ['label' => 'Add Conditional Formatting Rule', 'description' => 'Add a conditional formatting rule.'],
            'format_spreadsheet_row' => ['label' => 'Format Spreadsheet Row', 'description' => 'Format a row using repeatCell.'],
            'copy_sheet_to_spreadsheet' => ['label' => 'Copy Sheet To Spreadsheet', 'description' => 'Copy a tab to another spreadsheet.'],
            'create_spreadsheet_from_template' => ['label' => 'Create Spreadsheet From Template', 'description' => 'Create a new spreadsheet by copying an existing one.'],
        ],
        'triggers' => [
            'spreadsheet_changed' => ['label' => 'Spreadsheet Changed', 'description' => 'Trigger when the spreadsheet is modified.'],
            'new_row_detected' => ['label' => 'New Row Detected', 'description' => 'Trigger when a new row is added.'],
            'row_updated' => ['label' => 'Row Updated', 'description' => 'Trigger when an existing row is modified.'],
        ],
    ],
    'google_docs' => [
        'name' => 'Google Docs',
        'description' => 'Create and edit documents through Google Docs.',
        'actions' => [
            'create_document' => [
                'label' => 'Create Document',
                'description' => 'Create a new Google Doc.',
            ],
            'get_document' => [
                'label' => 'Get Document',
                'description' => 'Retrieve the content and metadata of a Google Doc.',
            ],
            'append_text' => [
                'label' => 'Append Text',
                'description' => 'Append text to the end of a Google Doc.',
            ],
            'update_document' => [
                'label' => 'Update Document',
                'description' => 'Replace the entire content of a Google Doc.',
            ],
            'delete_document' => [
                'label' => 'Delete Document',
                'description' => 'Move a Google Doc to trash.',
            ],
            'download_pdf' => [
                'label' => 'Download As PDF',
                'description' => 'Export a Google Doc as a PDF.',
            ],
            'generate_from_template' => [
                'label' => 'Generate From Template',
                'description' => 'Create a new document by copying a template and replacing placeholders.',
            ],
        ],
    ],
    'google_analytics' => [
        'name' => 'Google Analytics',
        'description' => 'Access Google Analytics data and reports.',
        'actions' => [
            'list_properties' => [
                'label' => 'List Properties',
                'description' => 'List GA4 properties accessible to the connected account.',
            ],
            'get_report' => [
                'label' => 'Get Report',
                'description' => 'Run a report for a GA4 property.',
            ],
            'get_realtime_overview' => [
                'label' => 'Get Realtime Overview',
                'description' => 'Fetch realtime metrics for a GA4 property.',
            ],
            'get_home_screen_metrics' => [
                'label' => 'Get Home Screen Metrics',
                'description' => 'Fetch summarized home-screen metrics for a GA4 property.',
            ],
            'get_top_pages_by_views' => [
                'label' => 'Get Top Pages By Views',
                'description' => 'Fetch top pages by page views for a GA4 property.',
            ],
        ],
    ],
    'google_drive' => [
        'name' => 'Google Drive',
        'description' => 'Manage files and folders in Google Drive.',
        'actions' => [
            'create_file' => ['label' => 'Create File', 'description' => 'Create a new file in Drive with provided content.'],
            'upload_file' => ['label' => 'Upload File', 'description' => 'Upload a file from BrooklynAI storage to Google Drive.'],
            'get_file_details' => ['label' => 'Get File Details', 'description' => 'Retrieve metadata for a Drive file.'],
            'download_file' => ['label' => 'Download File', 'description' => 'Download a Drive file to BrooklynAI internal storage.'],
            'update_file_metadata' => ['label' => 'Update File Metadata', 'description' => 'Update description or properties of a Drive file. Does not rename or move.'],
            'copy_file' => ['label' => 'Copy File', 'description' => 'Copy a Drive file to a new file.'],
            'move_file' => ['label' => 'Move File', 'description' => 'Move a Drive file to a different folder.'],
            'rename_file' => ['label' => 'Rename File', 'description' => 'Rename a Drive file.'],
            'delete_file' => ['label' => 'Delete File', 'description' => 'Permanently delete a Drive file.'],
            'create_folder' => ['label' => 'Create Folder', 'description' => 'Create a new folder in Drive.'],
            'list_accessible_files' => ['label' => 'List Accessible Files', 'description' => 'List files accessible to BrooklynAI under drive.file scope. Not the entire Drive.'],
            'search_accessible_files' => ['label' => 'Search Accessible Files', 'description' => 'Search files accessible to BrooklynAI under drive.file scope.'],
            'share_file' => ['label' => 'Share File', 'description' => 'Share a Drive file with a user, group, or domain. Public sharing (type:anyone) is not permitted in this phase.'],
            'export_workspace_file' => ['label' => 'Export Google Workspace Files', 'description' => 'Export a Google Workspace file (Docs/Sheets/Slides) to a downloadable format. 10 MB export limit applies.'],
        ],
        'triggers' => [
            'new_or_updated_file_in_folder' => ['label' => 'New or Updated File in Folder', 'description' => 'Trigger when a file is added to or updated within a specific folder.'],
            'file_created' => ['label' => 'File Created', 'description' => 'Trigger when a file is created in a specific folder. A file counts as created when its created time equals its modified time, or when it was created within the last polling interval.'],
            'file_updated' => ['label' => 'File Updated', 'description' => 'Trigger when an existing file in a specific folder is updated (its modified time is later than its created time).'],
        ],
    ],
    'google_forms' => [
        'name' => 'Google Forms',
        'description' => 'Read forms and responses in Google Forms.',
        'actions' => [
            'get_form_details' => ['label' => 'Get Form Details', 'description' => 'Retrieve a form\'s title, description and questions.'],
            'add_questions' => ['label' => 'Add Questions', 'description' => 'Add questions to a form. Questions is a JSON array of {title, type, required, paragraph, options, choice_type, shuffle, low, high, low_label, high_label}.'],
            'update_form' => ['label' => 'Update Form', 'description' => 'Update a form\'s title, description and/or questions.'],
            'read_form_responses' => ['label' => 'Read Form Responses', 'description' => 'List responses submitted to a form.'],
            'get_response_details' => ['label' => 'Get Response Details', 'description' => 'Retrieve a single submitted response.'],
        ],
        'triggers' => [
            'new_form_response' => ['label' => 'New Form Response', 'description' => 'Trigger when a new response is submitted to the form.'],
        ],
    ],
];
