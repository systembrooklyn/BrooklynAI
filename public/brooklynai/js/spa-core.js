/* BrooklynAI SPA — core: router, store, helpers, token field, variable picker.
   The backend API is untouched: every call goes through BrooklynApi
   (public/brooklynai/js/api.js) and responses stay JSON.
   Variable values are shown to the user as friendly labels (chips);
   the saved config value remains the exact {{ template }} string. */
(function () {
    "use strict";
    var Vue = window.Vue;
    var createApp = Vue.createApp,
        ref = Vue.ref,
        reactive = Vue.reactive,
        computed = Vue.computed,
        watch = Vue.watch,
        onMounted = Vue.onMounted,
        nextTick = Vue.nextTick;

    /* ---------------- i18n (en / ar) ----------------
     UI strings live here; catalog labels/descriptions and API
     messages are localized by the backend via the Accept-Language
     header (api.js sends the selected language). Switching language
     flips dir to rtl for Arabic, invalidates the session catalog /
     connections caches, and notifies pages via 'brooklynai:lang' so
     they refetch localized data. */
    var LANG_KEY = "brooklynai_lang";
    var I18N = {
        en: {
            "nav.dashboard": "Dashboard",
            "nav.workflows": "Workflows",
            "nav.catalog": "Catalog",
            "nav.connections": "Connections",
            "nav.executions": "Executions",
            "nav.activity": "API Activity",
            "shell.tagline": "Automation platform",
            "shell.devConsole": "Dev verification console.",
            "shell.realApi": "Real API only — no mock data.",
            "shell.notConfigured": "not configured",
            "shell.notSignedIn": "Not signed in",
            "shell.logout": "Log out",
            "common.cancel": "Cancel",
            "common.confirm": "Confirm",
            "common.close": "Close",
            "common.remove": "Remove",
            "common.loading": "Loading…",
            "common.step": "Step",
            "common.trigger": "Trigger",
            "common.yes": "Yes",
            "common.no": "No",
            "common.none": "None",
            "common.noRedirect": "Backend returned no redirect_url.",
            "common.back": "Back",
            "common.delete": "Delete",
            "status.active": "active",
            "status.draft": "draft",
            "status.paused": "paused",
            "status.completed": "completed",
            "status.failed": "failed",
            "status.running": "running",
            "status.pending": "pending",
            "status.skipped": "skipped",
            "status.needs_reauth": "needs reconnect",
            "status.revoked": "revoked",
            "status.test": "test",
            "status.poll": "poll",
            "status.manual": "manual",
            "status.schedule": "schedule",
            "values.search": "Search values…",
            "values.noneYet":
                "No values available here yet. Save the trigger (and earlier steps) first.",
            "values.noneYetPanel":
                "No values yet. Save the trigger first; step values appear after earlier steps are saved.",
            "values.mayBeEmpty": "may be empty",
            "values.noteShort":
                "Values are inserted as labels. The saved setting keeps the exact template behind the label.",
            "values.noteLong":
                "Labels are readable for users. The saved config still sends the exact template behind the label. Object values are shown for reference and cannot be placed inside text.",
            "values.pick": "Pick a value",
            "values.values": "values",
            "values.loading": "Loading values…",
            "values.copied":
                "Copied {label} — paste it into a later step, or use Pick a value there.",
            "values.clickFieldFirst":
                "Click a text or email field first, then pick a value.",
            "values.pickSpecificField":
                "Pick a specific field of the trigger instead.",
            "values.objectCant":
                "Object value — it can’t be placed inside text. Pick one of its fields instead.",
            "array.addValue": "+ Add value",
            "array.hint":
                "One value per slot, in order. Click a slot, then pick a value from the panel — brackets and commas are handled for you.",
            "array.moveUp": "Move up",
            "array.moveDown": "Move down",
            "array.legacyNote":
                "This value is not a simple list, so it is edited as text.",
            "field.labelsOnly":
                "Readable labels only — labels can’t be edited, only removed.",
            "field.typeOrPick": "Type text, or insert a value…",
            "field.typeOrPick2": "Type text, or pick a value…",
            "field.emailPlaceholder": "name@example.com or pick a value…",
            "field.unknownValue": "Unknown value — kept exactly as saved.",
            "field.notSelected": "Not selected yet",
            "field.selectPicker": "Select via Picker",
            "field.yesTrue": "Yes (true)",
            "field.noFalse": "No (false)",
            "field.select": "— select —",
            "field.directValue":
                "Readable values can be inserted into text/email fields; this field uses a direct value.",
            "field.optionsSource":
                "Options source {op} has no live endpoint — enter a value manually.",
            "guard.noConnection": "No {cap} connection yet",
            "guard.mustConnect": "You must connect {cap} before using {label}.",
            "guard.connect": "Connect {cap}",
            "guard.thisStep": "this step",
            "guard.thisTrigger": "this trigger",
            "guard.thisAction": "this action",
            "login.tagline": "Automation platform — sign in to continue",
            "login.email": "Email",
            "login.password": "Password",
            "login.login": "Log in",
            "login.signingIn": "Signing in…",
            "login.sessionExpired":
                "Your session expired. Please sign in again.",
            "login.noToken":
                "Login succeeded but the backend returned no token.",
            "login.welcomeBack": "Welcome back",
            "login.welcomeBackName": "Welcome back, {name}",
            "login.tooMany": "Too many attempts. Please try again later.",
            "login.devConsole": "Dev verification console · Real API only",
            "login.google": "Continue with Google",
            "login.or": "or",
            "login.googleNote": "For accounts that already have access",
            "login.googleNoAccess":
                "This Google account has no access yet. Sign in with email, or ask for access first.",
            "login.googleFailed":
                "Google sign-in did not complete. Please try again or sign in with email.",
            "dash.subtitle": "Your automations at a glance.",
            "dash.newWorkflow": "New workflow",
            "dash.countsLine": "{a} active · {d} draft · {p} paused",
            "dash.manageConnections": "Manage connections",
            "dash.viewExecutions": "View executions",
            "dash.browseIntegrations": "Browse integrations",
            "dash.viewAll": "View all",
            "dash.noWorkflows": "No workflows yet. Create your first one.",
            "dash.noDescription": "No description",
            "dash.noExecutions": "No executions yet.",
            "dash.recentExecutions": "Recent executions",
            "conn.subtitle":
                "Google accounts BrooklynAI can act through. Scopes stay minimal: gmail.send and drive.file only.",
            "conn.backBanner":
                "You came from the workflow editor. Your trigger and steps are saved there.",
            "conn.backButton": "Back to your workflow",
            "conn.connect": "Connect",
            "conn.reconnectAdd": "Reconnect / add scope",
            "conn.noConnections":
                "No connections yet. Connect a Google capability above.",
            "conn.needsReconnect": "Needs reconnect",
            "conn.incomplete": "Incomplete",
            "conn.details": "Details",
            "conn.reconnect": "Reconnect",
            "conn.disconnect": "Disconnect",
            "conn.disconnectTitle": "Disconnect this connection?",
            "conn.disconnectBody":
                "The connection is hard-deleted. Workflows using it will fail with a capability error until you reconnect.",
            "conn.disconnected": "Connection disconnected.",
            "conn.connectionN": "Connection #{id}",
            "conn.capabilities": "Capabilities",
            "conn.refreshToken": "Refresh token",
            "conn.present": "Present",
            "conn.missingRefresh": "Missing — reconnect to obtain one",
            "conn.tokenExpires": "Access token expires",
            "conn.yesRejected": "Yes — Google rejected the saved grant",
            "conn.grantedScopes": "Granted scopes",
            "conn.backToConnections": "← Connections",
            "conn.note.gmail": "Send email (gmail.send)",
            "conn.note.drive": "Files via Picker (drive.file)",
            "conn.note.sheets": "Spreadsheets via Picker (drive.file)",
            "conn.note.forms": "Forms via Picker (drive.file)",
            "conn.connected": "Google account connected.",
            "conn.connectFailed": "Connection failed ({code}). Try again.",
            "catalog.subtitle":
                "Every trigger and action the backend exposes. Nodes marked “Not implemented” have catalog entries but no execution handler yet — they cannot be saved into a workflow.",
            "catalog.notImplemented": "Not implemented",
            "catalog.triggers": "Triggers",
            "catalog.actions": "Actions",
            "catalog.noTriggers": "No triggers.",
            "catalog.noActions": "No actions.",
            "catalog.needsCap": "needs {cap}",
            "catalog.countsLine": "{t} triggers · {a} actions",
            "wf.subtitle": "Build automations on the canvas.",
            "wf.activeTab": "Active",
            "wf.trashed": "Trashed",
            "wf.newWorkflow": "New workflow",
            "wf.name": "Name *",
            "wf.namePlaceholder": "e.g. Form response → welcome email",
            "wf.description": "Description",
            "wf.descPlaceholder": "Purpose of this flow",
            "wf.createOpen": "Create & open canvas",
            "wf.noTrashed": "No trashed workflows.",
            "wf.noWorkflows":
                "No workflows yet. Create your first workflow above.",
            "wf.updated": "Updated {date}",
            "wf.openCanvas": "Open canvas",
            "wf.runTest": "Run test",
            "wf.activate": "Activate",
            "wf.pause": "Pause",
            "wf.restore": "Restore",
            "wf.created": "Workflow created.",
            "wf.activated": "Workflow activated.",
            "wf.paused": "Workflow paused.",
            "wf.restored": "Workflow restored.",
            "wf.deleted": "Workflow deleted.",
            "wf.deleteTitle": "Delete this workflow?",
            "wf.deleteBody":
                "The workflow is soft-deleted. You can restore it from the Trashed view.",
            "exec.subtitle":
                "Runs are listed per workflow (the API has no global executions list).",
            "exec.selectWorkflow": "Select a workflow…",
            "exec.refresh": "Refresh",
            "exec.noExecutions": "No executions for this workflow yet.",
            "exec.back": "← Executions",
            "exec.executionN": "Execution #{id}",
            "exec.openWorkflow": "Open workflow",
            "exec.started": "Started {date}",
            "exec.finished": "Finished {date}",
            "exec.triggerValues": "Trigger values",
            "exec.showReadable": "Show readable",
            "exec.showRaw": "Show raw JSON",
            "exec.noPayload": "No trigger payload (manual run).",
            "exec.steps": "Steps",
            "exec.emailSent": "Email sent",
            "exec.messageId": "Message ID",
            "exec.rawOutput": "Raw output",
            "exec.noSteps": "No steps recorded.",
            "activity.subtitle":
                "Every request this console makes, newest first. Secrets are redacted. Use Copy for Muse to share a test result.",
            "activity.filterPlaceholder": "Filter by method, path, status…",
            "activity.copyForClaude": "Copy for Muse",
            "activity.downloadJson": "Download JSON",
            "activity.clear": "Clear",
            "activity.noCalls": "No API calls recorded yet.",
            "activity.request": "Request",
            "activity.response": "Response",
            "activity.copy": "Copy",
            "activity.copyTitle": "Copy this call for Muse",
            "activity.copyFailed": "Copy failed — use Download JSON instead.",
            "activity.noCallsCopy": "No API calls to copy yet.",
            "activity.noCallsDownload": "No API calls to download yet.",
            "activity.copiedCalls":
                "Copied {n} API call(s) — paste them to Muse.",
            "activity.downloaded":
                "Downloaded brooklynai-api-activity.json — send the file to Muse.",
            "activity.copiedOne": "Copied this API call — paste it to Muse.",
            "editor.buildingRoute": "Building your route…",
            "editor.stageWorkflow": "Loading workflow",
            "editor.stageCatalog": "Loading catalog",
            "editor.stageConnections": "Checking connections",
            "editor.stageResources": "Resolving picked files",
            "editor.backToWorkflows": "Back to workflows",
            "editor.flows": "Flows",
            "editor.changesUnsaved": "● Changes — not saved yet",
            "editor.savedNotLive": "Saved — not live yet",
            "editor.checking": "Checking…",
            "editor.validate": "Validate",
            "editor.runTest": "Run test",
            "editor.goLive": "Go live",
            "editor.pause": "Pause",
            "editor.goal": "Goal",
            "editor.purposeOfFlow": "Purpose of this flow",
            "editor.routeCaption": "Brooklyn route",
            "editor.routeSub": "Trigger station → action stations",
            "editor.everyMin": "every {n} min",
            "editor.poll": "poll",
            "editor.addTrigger": "Add a trigger",
            "editor.chooseStart": "Choose what starts this flow",
            "editor.moveLeft": "Move left",
            "editor.moveRight": "Move right",
            "editor.configure": "Configure",
            "editor.deleteStep": "Delete step",
            "editor.addStepTitle": "Add a step",
            "editor.addStep": "Add step",
            "editor.executions": "Executions",
            "editor.workflowGoal": "Workflow goal",
            "editor.goalSub": "Name and purpose of this flow.",
            "editor.name": "Name *",
            "editor.purposeLabel": "Purpose of this flow",
            "editor.purposePlaceholder": "What should this automation achieve?",
            "editor.saveGoal": "Save goal",
            "editor.status": "Status",
            "editor.steps": "Steps",
            "editor.updated": "Updated",
            "editor.goalHint":
                "Click the trigger or a step on the canvas to configure it. Drag steps to reorder them. Values from earlier steps can be inserted into fields as readable labels.",
            "editor.editTrigger": "Edit trigger",
            "editor.addTriggerBtn": "Add trigger",
            "editor.triggerSub": "What starts this flow.",
            "editor.integration": "Integration",
            "editor.connection": "Connection",
            "editor.noneOption": "— none —",
            "editor.pollInterval": "Poll interval (minutes)",
            "editor.pollIntervalHint":
                "Minimum 1, maximum 1440. The trigger runs on the first scheduler tick at or after this interval.",
            "editor.pollRecommended":
                "Recommended: 5 min for normal flows. With a 5-minute scheduler tick, 1–5 min behave the same.",
            "editor.preset5": "5 min",
            "editor.preset10": "10 min",
            "editor.preset60": "1 hr",
            "editor.preset1440": "1 day",
            "editor.presetRecommended": "Recommended",
            "editor.presetLighter": "Lighter",
            "editor.presetHourly": "Hourly",
            "editor.presetDaily": "Daily",
            "editor.triggerValuesTitle": "Values this trigger provides",
            "editor.triggerValuesSub":
                "These readable values will be available in later steps. Click one to copy the template behind the label.",
            "editor.saveTriggerFirstValues":
                "Save the trigger first to load its output values.",
            "editor.savedTriggerValues":
                "Values below are for the saved trigger. Save changes to refresh them.",
            "editor.saveTriggerFirstPick":
                "Save the trigger first, then pick its resource.",
            "editor.saveTrigger": "Save trigger",
            "editor.removeTrigger": "Remove trigger",
            "editor.notImplementedBanner":
                "This action is marked not implemented by the backend — it cannot run.",
            "editor.pickValueStep": "Pick a value for this step",
            "editor.pickValueNewStep": "Pick a value for the new step",
            "editor.pickValueSub":
                "Click a text/email field below first, then click a value here — or use Pick a value inside the field.",
            "editor.noConfigFields": "No configuration fields.",
            "editor.saveStep": "Save step {n}",
            "editor.addStepSub": "Choose an action to append to this flow.",
            "editor.action": "Action",
            "editor.addStepFirstPick":
                "Add the step first, then pick its resource.",
            "editor.validTitle": "Workflow is valid.",
            "editor.validBody": "It can be activated.",
            "editor.invalidTitle": "Not valid yet — {n} error(s)",
            "editor.recentExecutions": "Recent executions",
            "editor.noExecutions": "No executions yet.",
            "editor.stNotImplemented": "Not implemented",
            "editor.stUnsaved": "Unsaved changes",
            "editor.stConnectFirst": "Connect first",
            "editor.stConfigure": "Configure",
            "editor.stConfigured": "Configured",
            "editor.workflowUpdated": "Workflow updated.",
            "editor.connectFirstTrigger":
                "Connect {cap} first, then save this trigger.",
            "editor.triggerSaved": "Trigger saved.",
            "editor.removeTriggerTitle": "Remove the trigger?",
            "editor.removeTriggerBody":
                "The workflow cannot be activated without a trigger.",
            "editor.triggerRemoved": "Trigger removed.",
            "editor.connectFirstStep":
                "Connect {cap} first, then save this step.",
            "editor.stepSaved": "Step {n} saved.",
            "editor.deleteStepTitle": "Delete step {n}?",
            "editor.deleteStepBody":
                "Positions are NOT renumbered — the remaining steps keep their positions, and references to this step will stop resolving.",
            "editor.stepDeleted": "Step {n} deleted.",
            "editor.connectFirstAdd":
                "Connect {cap} first, then add this step.",
            "editor.stepAdded": "Step {n} added.",
            "editor.saveTriggerFirstPicker":
                "Save the trigger first, then pick a resource for it.",
            "editor.addStepFirstPicker":
                "Add the step first, then pick a resource for it.",
            "editor.connectDriveFirst":
                "Connect Google with the Drive capability first, then pick a resource.",
            "editor.pickerUrlMissing": "Backend returned no picker_url.",
            "editor.pickerOriginMismatch":
                "Picker origin mismatch: open the app from {origin} instead of {current}, then try again.",
            "editor.popupBlocked":
                "Popup blocked — allow popups for this site and try again.",
            "editor.pickerFailed": "Picker failed: {error}",
            "editor.pickerCancelled": "cancelled",
            "editor.pickerClosed": "Picker window closed without a selection.",
            "editor.driveRequiredSuffix":
                " — connect Google with the Drive capability first.",
            "editor.picked": "Picked: {name}",
            "editor.resourceAttached": "resource attached",
            "editor.reorderDone":
                "Step order updated. Positions stay the same — step contents moved, and value references followed their steps.",
            "editor.reorderFailed": "Reorder failed: {error}",
            "editor.workflowValid": "Workflow is valid.",
            "editor.workflowLive": "Workflow is live.",
            "editor.workflowPaused": "Workflow paused.",
            "editor.noConnection": "No connection",
            "test.title": "Run test",
            "test.sub":
                "test runs never activate the workflow and never touch production polling.",
            "test.realStrong": "Actions execute for real.",
            "test.realBody":
                " Preview first to see the exact payload and the values each step will receive. Draft and paused workflows can be tested.",
            "test.unsavedStrong": "Unsaved changes.",
            "test.unsavedBody":
                " Test runs use the saved workflow, so save your changes first — Preview and Run are disabled until then.",
            "test.notTestableStrong": "Not testable yet.",
            "test.notTestableBody":
                " Add a trigger and at least one step, save them, then run a test.",
            "test.latest": "Latest real data",
            "test.latestDesc":
                "Newest real event — latest form response, last sheet row, or newest file in the folder. Read-only; the real event is not consumed.",
            "test.sample": "Sample data",
            "test.sampleDesc":
                "Generated from the trigger output shape. Email fields sample to your connected account where possible — safest first test.",
            "test.custom": "Custom JSON",
            "test.customDesc":
                "Paste the exact trigger payload to test edge cases, empty values, or a specific person.",
            "test.payloadLabel": "Trigger payload (JSON object)",
            "test.loadSample": "Load sample",
            "test.format": "Format",
            "test.useMode": "Use {mode} data",
            "test.executionN": "Test execution #{id}",
            "test.openExecution": "Open execution",
            "test.recordedNote":
                "Recorded as a test execution. Production polling, cursors, and snapshots were not touched.",
            "test.payloadTitle": "Trigger payload",
            "test.copyJson": "Copy JSON",
            "test.warningsTitle": "{n} warning(s) before running",
            "test.noWarnings":
                "No preview warnings. Values that use an earlier step output still resolve while the test runs.",
            "test.copyValues": "Copy values",
            "test.unresolved":
                "Values could not be resolved in preview — see the warning above.",
            "test.previewHint":
                "Preview resolves every step against the chosen payload without invoking actions. Run executes the steps for real and records a test execution.",
            "test.preview": "Preview",
            "test.previewing": "Previewing…",
            "test.running": "Running…",
            "test.run": "Run test",
            "test.warn.empty_value": "Empty value",
            "test.warn.unresolved_variable": "Missing value",
            "test.warn.step_output_pending": "Uses earlier step output",
            "test.warn.invalid_template": "Invalid template",
            "test.customEmpty":
                "Paste a JSON object payload, or load the sample payload.",
            "test.customInvalid": "Invalid JSON: {msg}",
            "test.customNotObject": "Custom payload must be a JSON object.",
            "test.customTooBig": "Custom payload is larger than 64 KB.",
            "test.confirmTitle": "Run test now?",
            "test.confirmLatest":
                "Latest mode uses the newest real event (for example the latest form response), so actions can reach real people.",
            "test.confirmSample":
                "Sample mode uses generated values; email fields sample to your connected account where possible.",
            "test.confirmCustom":
                "Custom mode uses exactly the JSON payload you pasted.",
            "test.confirmWarnings":
                " The preview shows {n} warning(s) — empty or missing values will reach the steps as shown.",
            "test.confirmNoWarnings": " The preview shows no warnings.",
            "test.confirmNotPreviewed":
                " You have not previewed this payload yet — Preview is recommended first.",
            "test.confirmTail":
                " The workflow is not activated and production polling is not touched.",
            "test.confirmReal": "Actions execute for real. ",
            "test.toastExecution": "Test execution #{id} {status}.",
            "test.started": "started",
            "test.copied": "{label} copied.",
            "test.payload": "Payload",
            "test.stepValues": "Step {n} values",
            "test.missingField": " Missing field: {field}.",
            "landing.navFeatures": "Features",
            "landing.navHow": "How it works",
            "landing.navIntegrations": "Integrations",
            "landing.navFaq": "FAQ",
            "landing.signIn": "Sign in",
            "landing.openConsole": "Open console",
            "landing.badge": "Google Workspace automation",
            "landing.h1a": "Your Google Workspace,",
            "landing.h1b": "on autopilot.",
            "landing.sub":
                "BrooklynAI connects your forms, sheets, files and email into flows that run themselves. Build on a visual route map, test safely, then go live — no code, no copy-paste.",
            "landing.ctaSecondary": "See how it works",
            "landing.heroNote":
                "In active development — built for Google Workspace teams.",
            "landing.stationTrigger": "Trigger",
            "landing.stationAction": "Action",
            "landing.flowForms": "New form response",
            "landing.flowSheets": "Add row to sheet",
            "landing.flowDrive": "Create file",
            "landing.flowGmail": "Send email",
            "landing.chipEmail": "Respondent email",
            "landing.chipName": "Respondent name",
            "landing.chipPhone": "Respondent phone",
            "landing.cardTestTitle": "Test before you trust",
            "landing.cardTestBody":
                "Preview the exact values every step will receive — before anything runs.",
            "landing.cardPickTitle": "Pick values, not code",
            "landing.cardPickBody":
                "Values appear as readable labels. Lists are built by picking — brackets and commas are handled for you.",
            "landing.featuresTitle": "Built for real operations",
            "landing.featuresSub":
                "Everything an ops team needs to automate the busywork between Google apps.",
            "landing.f1t": "Visual route builder",
            "landing.f1b":
                "Your automation is a route: one trigger station, then action stations in order. Drag to reorder — value references follow their steps.",
            "landing.f2t": "Values you can read",
            "landing.f2b":
                "Insert respondent email, name, or any earlier step output as a readable label. The saved flow keeps the exact template behind it.",
            "landing.f3t": "Safe test runs",
            "landing.f3b":
                "Preview with latest, sample, or custom data. Test runs are recorded separately and never touch production polling.",
            "landing.f4t": "Google Picker built in",
            "landing.f4b":
                "Pick real spreadsheets, forms, and folders with Google’s own picker. Minimal scopes: gmail.send and drive.file only.",
            "landing.f5t": "Runs on schedule",
            "landing.f5b":
                "Triggers poll on your interval and every run is logged step by step — inputs, outputs, and errors you can inspect.",
            "landing.f6t": "English and Arabic",
            "landing.f6b":
                "The full interface works in English and Arabic with proper right-to-left layout — your team works in its own language.",
            "landing.howTitle": "From idea to live in three steps",
            "landing.s1t": "Connect Google",
            "landing.s1b":
                "Link your Google account with minimal permissions. BrooklynAI can send email and work with files you pick — nothing more.",
            "landing.s2t": "Build your route",
            "landing.s2b":
                "Choose a trigger, add actions, and pick the values each step needs. Lists and templates are handled behind the scenes.",
            "landing.s3t": "Test, then go live",
            "landing.s3b":
                "Preview exact values, run a safe test, and activate when it looks right. Every live run is logged.",
            "landing.exampleTitle": "One flow, four apps",
            "landing.exampleSub":
                "An example flow: a form response becomes a sheet row, a saved file, and a confirmation email — automatically.",
            "landing.exampleBadge": "Example flow",
            "landing.ex1": "A visitor submits the sign-up form.",
            "landing.ex2":
                "Their details land in your sheet, one row per response.",
            "landing.ex3":
                "A file is created with the full response for your records.",
            "landing.ex4":
                "The respondent gets a confirmation email right away.",
            "landing.intTitle": "Integrations",
            "landing.intSub":
                "Google Workspace first. More apps join as BrooklynAI grows.",
            "landing.intPlanned": "Planned for v1",
            "landing.intForms": "React to every new form response.",
            "landing.intSheets":
                "Read and write rows, ranges, and whole sheets.",
            "landing.intDrive": "Create, copy, and organize files and folders.",
            "landing.intGmail": "Send personalized email from your flows.",
            "landing.intCalendar": "Schedule events from your automations.",
            "landing.intDocs": "Generate documents from templates.",
            "landing.intAnalytics": "Pull traffic and conversion reports.",
            "landing.triggersActions": "{t} triggers · {a} actions",
            "landing.actionsOnly": "{a} action",
            "landing.safeTitle": "Minimal access, by design",
            "landing.safeSub":
                "BrooklynAI asks Google for the smallest permissions that can do the job — and proves it in the open.",
            "landing.safe1t": "Send-only email",
            "landing.safe1b":
                "The Gmail permission can send mail. It cannot read your inbox.",
            "landing.safe2t": "Files you pick",
            "landing.safe2b":
                "Drive access covers files you select with the Picker — not your whole Drive.",
            "landing.safe3t": "Tokens stay secret",
            "landing.safe3b":
                "Google tokens are encrypted at rest and never shown in the interface or logs.",
            "landing.faqTitle": "Questions",
            "landing.q1": "What do I need to start?",
            "landing.a1":
                "A Google account. Connect Google, build a route, and test it — most first flows take minutes.",
            "landing.q2": "Can BrooklynAI read my email?",
            "landing.a2":
                "No. The Gmail permission is send-only (gmail.send). BrooklynAI cannot open, search, or forward your inbox.",
            "landing.q3": "Can I test without affecting live data?",
            "landing.a3":
                "Yes. Preview resolves every value without running anything, and test runs are recorded separately — production polling and cursors are never touched.",
            "landing.q4": "Which apps are supported?",
            "landing.a4":
                "Google Forms, Sheets, Drive, and Gmail are available now. Calendar, Docs, and Analytics are planned for v1.",
            "landing.q5": "Is Arabic supported?",
            "landing.a5":
                "Yes — the interface is fully bilingual with right-to-left layout, and API messages localize too.",
            "landing.ctaTitle": "Put your busywork on the route.",
            "landing.ctaSub":
                "Connect your Google account and build your first route in minutes.",
            "landing.footerNote":
                "BrooklynAI is in active development. Features shown are part of the current build.",
            "landing.footerSignIn": "Sign in",
        },
        ar: {
            "nav.dashboard": "لوحة التحكم",
            "nav.workflows": "سير العمل",
            "nav.catalog": "الكتالوج",
            "nav.connections": "الاتصالات",
            "nav.executions": "التنفيذات",
            "nav.activity": "نشاط API",
            "shell.tagline": "منصة الأتمتة",
            "shell.devConsole": "وحدة تحقق للمطوّر.",
            "shell.realApi": "API حقيقي فقط — بدون بيانات وهمية.",
            "shell.notConfigured": "غير مُهيّأ",
            "shell.notSignedIn": "غير مسجّل الدخول",
            "shell.logout": "تسجيل الخروج",
            "common.cancel": "إلغاء",
            "common.confirm": "تأكيد",
            "common.close": "إغلاق",
            "common.remove": "إزالة",
            "common.loading": "جارٍ التحميل…",
            "common.step": "خطوة",
            "common.trigger": "المشغّل",
            "common.yes": "نعم",
            "common.no": "لا",
            "common.none": "لا شيء",
            "common.noRedirect": "لم يُرجع الخادم redirect_url.",
            "common.back": "رجوع",
            "common.delete": "حذف",
            "status.active": "نشط",
            "status.draft": "مسودة",
            "status.paused": "متوقف مؤقتًا",
            "status.completed": "اكتمل",
            "status.failed": "فشل",
            "status.running": "قيد التشغيل",
            "status.pending": "قيد الانتظار",
            "status.skipped": "تم تخطيه",
            "status.needs_reauth": "يحتاج إعادة اتصال",
            "status.revoked": "ملغي",
            "status.test": "اختبار",
            "status.poll": "استطلاع",
            "status.manual": "يدوي",
            "status.schedule": "مجدول",
            "values.search": "ابحث في القيم…",
            "values.noneYet":
                "لا توجد قيم متاحة هنا بعد. احفظ المشغّل (والخطوات السابقة) أولًا.",
            "values.noneYetPanel":
                "لا توجد قيم بعد. احفظ المشغّل أولًا؛ وتظهر قيم الخطوات بعد حفظ الخطوات السابقة.",
            "values.mayBeEmpty": "قد تكون فارغة",
            "values.noteShort":
                "تُدرج القيم كعناوين مقروءة. ويحتفظ الإعداد المحفوظ بالقالب الدقيق خلف العنوان.",
            "values.noteLong":
                "العناوين مقروءة للمستخدمين. وما زالت الإعدادات المحفوظة ترسل القالب الدقيق خلف العنوان. وتظهر قيم الكائنات للمرجعية فقط ولا يمكن وضعها داخل نص.",
            "values.pick": "اختر قيمة",
            "values.values": "قيمة",
            "values.loading": "جارٍ تحميل القيم…",
            "values.copied":
                "تم نسخ {label} — الصقها في خطوة لاحقة، أو استخدم «اختر قيمة» هناك.",
            "values.clickFieldFirst":
                "انقر حقل نص أو بريد إلكتروني أولًا، ثم اختر قيمة.",
            "values.pickSpecificField":
                "اختر حقلًا محددًا من المشغّل بدلًا من ذلك.",
            "values.objectCant":
                "قيمة كائن — لا يمكن وضعها داخل نص. اختر أحد حقولها بدلًا من ذلك.",
            "array.addValue": "+ إضافة قيمة",
            "array.hint":
                "قيمة واحدة في كل خانة، بالترتيب. انقر خانة ثم اختر قيمة من اللوحة — الأقواس والفواصل تتم تلقائيًا.",
            "array.moveUp": "نقل لأعلى",
            "array.moveDown": "نقل لأسفل",
            "array.legacyNote": "هذه القيمة ليست قائمة بسيطة، لذا تُحرَّر كنص.",
            "field.labelsOnly":
                "عناوين مقروءة فقط — لا يمكن تعديل العناوين، فقط إزالتها.",
            "field.typeOrPick": "اكتب نصًا، أو أدرج قيمة…",
            "field.typeOrPick2": "اكتب نصًا، أو اختر قيمة…",
            "field.emailPlaceholder": "name@example.com أو اختر قيمة…",
            "field.unknownValue": "قيمة غير معروفة — محفوظة كما هي تمامًا.",
            "field.notSelected": "لم يتم الاختيار بعد",
            "field.selectPicker": "اختر عبر Picker",
            "field.yesTrue": "نعم (true)",
            "field.noFalse": "لا (false)",
            "field.select": "— اختر —",
            "field.directValue":
                "يمكن إدراج القيم المقروءة في حقول النص/البريد؛ وهذا الحقل يستخدم قيمة مباشرة.",
            "field.optionsSource":
                "مصدر الخيارات {op} ليس له نقطة نهاية حية — أدخل قيمة يدويًا.",
            "guard.noConnection": "لا يوجد اتصال {cap} بعد",
            "guard.mustConnect": "يجب توصيل {cap} قبل استخدام {label}.",
            "guard.connect": "توصيل {cap}",
            "guard.thisStep": "هذه الخطوة",
            "guard.thisTrigger": "هذا المشغّل",
            "guard.thisAction": "هذا الإجراء",
            "login.tagline": "منصة الأتمتة — سجّل الدخول للمتابعة",
            "login.email": "البريد الإلكتروني",
            "login.password": "كلمة المرور",
            "login.login": "تسجيل الدخول",
            "login.signingIn": "جارٍ تسجيل الدخول…",
            "login.sessionExpired": "انتهت جلستك. يرجى تسجيل الدخول مرة أخرى.",
            "login.noToken": "نجح تسجيل الدخول لكن الخادم لم يُرجع رمزًا.",
            "login.welcomeBack": "مرحبًا بعودتك",
            "login.welcomeBackName": "مرحبًا بعودتك، {name}",
            "login.tooMany": "محاولات كثيرة جدًا. يرجى المحاولة لاحقًا.",
            "login.devConsole": "وحدة تحقق للمطوّر · API حقيقي فقط",
            "login.google": "المتابعة باستخدام Google",
            "login.or": "أو",
            "login.googleNote": "للحسابات التي لديها صلاحية وصول بالفعل",
            "login.googleNoAccess":
                "هذا الحساب من Google ليس لديه صلاحية وصول بعد. سجّل الدخول بالبريد الإلكتروني، أو اطلب الصلاحية أولًا.",
            "login.googleFailed":
                "لم يكتمل تسجيل الدخول باستخدام Google. يرجى المحاولة مرة أخرى أو تسجيل الدخول بالبريد الإلكتروني.",
            "dash.subtitle": "أتمتتك في لمحة.",
            "dash.newWorkflow": "سير عمل جديد",
            "dash.countsLine": "{a} نشط · {d} مسودة · {p} متوقف",
            "dash.manageConnections": "إدارة الاتصالات",
            "dash.viewExecutions": "عرض التنفيذات",
            "dash.browseIntegrations": "تصفح التكاملات",
            "dash.viewAll": "عرض الكل",
            "dash.noWorkflows": "لا توجد سير عمل بعد. أنشئ أول سير عمل لك.",
            "dash.noDescription": "بدون وصف",
            "dash.noExecutions": "لا توجد تنفيذات بعد.",
            "dash.recentExecutions": "أحدث التنفيذات",
            "conn.subtitle":
                "حسابات Google التي يمكن لـ BrooklynAI العمل من خلالها. تبقى الصلاحيات في الحد الأدنى: gmail.send و drive.file فقط.",
            "conn.backBanner":
                "جئت من محرر سير العمل. المشغّل والخطوات محفوظة هناك.",
            "conn.backButton": "العودة إلى سير العمل",
            "conn.connect": "توصيل",
            "conn.reconnectAdd": "إعادة توصيل / إضافة صلاحية",
            "conn.noConnections":
                "لا توجد اتصالات بعد. وصّل إحدى قدرات Google أعلاه.",
            "conn.needsReconnect": "يحتاج إعادة توصيل",
            "conn.incomplete": "غير مكتمل",
            "conn.details": "التفاصيل",
            "conn.reconnect": "إعادة توصيل",
            "conn.disconnect": "قطع الاتصال",
            "conn.disconnectTitle": "قطع هذا الاتصال؟",
            "conn.disconnectBody":
                "سيتم حذف الاتصال نهائيًا. وستفشل سير العمل التي تستخدمه بخطأ قدرة حتى تعيد التوصيل.",
            "conn.disconnected": "تم قطع الاتصال.",
            "conn.connectionN": "اتصال #{id}",
            "conn.capabilities": "القدرات",
            "conn.refreshToken": "رمز التحديث",
            "conn.present": "موجود",
            "conn.missingRefresh": "مفقود — أعد التوصيل للحصول على واحد",
            "conn.tokenExpires": "تنتهي صلاحية رمز الوصول",
            "conn.yesRejected": "نعم — رفضت Google المنحة المحفوظة",
            "conn.grantedScopes": "الصلاحيات الممنوحة",
            "conn.backToConnections": "← الاتصالات",
            "conn.note.gmail": "إرسال بريد (gmail.send)",
            "conn.note.drive": "ملفات عبر Picker (drive.file)",
            "conn.note.sheets": "جداول عبر Picker (drive.file)",
            "conn.note.forms": "نماذج عبر Picker (drive.file)",
            "conn.connected": "تم توصيل حساب Google.",
            "conn.connectFailed": "فشل التوصيل ({code}). حاول مرة أخرى.",
            "catalog.subtitle":
                "كل المشغّلات والإجراءات التي يعرضها الخادم. العقد المعلّمة بـ«غير مُنفّذ» لها إدخالات كتالوج لكن لا يوجد معالج تنفيذ بعد — ولا يمكن حفظها في سير عمل.",
            "catalog.notImplemented": "غير مُنفّذ",
            "catalog.triggers": "المشغّلات",
            "catalog.actions": "الإجراءات",
            "catalog.noTriggers": "لا توجد مشغّلات.",
            "catalog.noActions": "لا توجد إجراءات.",
            "catalog.needsCap": "يحتاج {cap}",
            "catalog.countsLine": "{t} مشغّل · {a} إجراء",
            "wf.subtitle": "ابنِ الأتمتة على لوحة الرسم.",
            "wf.activeTab": "نشطة",
            "wf.trashed": "المحذوفة",
            "wf.newWorkflow": "سير عمل جديد",
            "wf.name": "الاسم *",
            "wf.namePlaceholder": "مثال: رد نموذج ← بريد ترحيب",
            "wf.description": "الوصف",
            "wf.descPlaceholder": "الغرض من هذا التدفق",
            "wf.createOpen": "إنشاء وفتح لوحة الرسم",
            "wf.noTrashed": "لا توجد سير عمل محذوفة.",
            "wf.noWorkflows": "لا توجد سير عمل بعد. أنشئ أول سير عمل أعلاه.",
            "wf.updated": "حُدّث {date}",
            "wf.openCanvas": "فتح لوحة الرسم",
            "wf.runTest": "تشغيل اختبار",
            "wf.activate": "تفعيل",
            "wf.pause": "إيقاف مؤقت",
            "wf.restore": "استعادة",
            "wf.created": "تم إنشاء سير العمل.",
            "wf.activated": "تم تفعيل سير العمل.",
            "wf.paused": "تم إيقاف سير العمل مؤقتًا.",
            "wf.restored": "تمت استعادة سير العمل.",
            "wf.deleted": "تم حذف سير العمل.",
            "wf.deleteTitle": "حذف سير العمل هذا؟",
            "wf.deleteBody":
                "سيتم حذف سير العمل حذفًا مؤقتًا. ويمكنك استعادته من عرض المحذوفة.",
            "exec.subtitle":
                "تُعرض التشغيلات لكل سير عمل (لا توجد قائمة تنفيذات عامة في API).",
            "exec.selectWorkflow": "اختر سير عمل…",
            "exec.refresh": "تحديث",
            "exec.noExecutions": "لا توجد تنفيذات لسير العمل هذا بعد.",
            "exec.back": "← التنفيذات",
            "exec.executionN": "تنفيذ #{id}",
            "exec.openWorkflow": "فتح سير العمل",
            "exec.started": "بدأ {date}",
            "exec.finished": "انتهى {date}",
            "exec.triggerValues": "قيم المشغّل",
            "exec.showReadable": "عرض مقروء",
            "exec.showRaw": "عرض JSON الخام",
            "exec.noPayload": "لا توجد حمولة مشغّل (تشغيل يدوي).",
            "exec.steps": "الخطوات",
            "exec.emailSent": "تم إرسال البريد",
            "exec.messageId": "معرّف الرسالة",
            "exec.rawOutput": "المخرجات الخام",
            "exec.noSteps": "لا توجد خطوات مسجلة.",
            "activity.subtitle":
                "كل طلب ترسله هذه الوحدة، الأحدث أولًا. الأسرار محجوبة. استخدم «نسخ لـ Muse» لمشاركة نتيجة اختبار.",
            "activity.filterPlaceholder": "تصفية حسب الطريقة، المسار، الحالة…",
            "activity.copyForClaude": "نسخ لـ Muse",
            "activity.downloadJson": "تنزيل JSON",
            "activity.clear": "مسح",
            "activity.noCalls": "لا توجد طلبات API مسجلة بعد.",
            "activity.request": "الطلب",
            "activity.response": "الرد",
            "activity.copy": "نسخ",
            "activity.copyTitle": "نسخ هذا الطلب لـ Muse",
            "activity.copyFailed":
                "فشل النسخ — استخدم تنزيل JSON بدلًا من ذلك.",
            "activity.noCallsCopy": "لا توجد طلبات API لنسخها بعد.",
            "activity.noCallsDownload": "لا توجد طلبات API لتنزيلها بعد.",
            "activity.copiedCalls": "تم نسخ {n} طلب API — الصقها لـ Muse.",
            "activity.downloaded":
                "تم تنزيل brooklynai-api-activity.json — أرسل الملف إلى Muse.",
            "activity.copiedOne": "تم نسخ طلب API هذا — الصقه لـ Muse.",
            "editor.buildingRoute": "جارٍ بناء مسارك…",
            "editor.stageWorkflow": "تحميل سير العمل",
            "editor.stageCatalog": "تحميل الكتالوج",
            "editor.stageConnections": "التحقق من الاتصالات",
            "editor.stageResources": "حلّ الملفات المختارة",
            "editor.backToWorkflows": "العودة إلى سير العمل",
            "editor.flows": "التدفقات",
            "editor.changesUnsaved": "● تغييرات — لم تُحفظ بعد",
            "editor.savedNotLive": "محفوظ — ليس حيًا بعد",
            "editor.checking": "جارٍ التحقق…",
            "editor.validate": "التحقق",
            "editor.runTest": "تشغيل اختبار",
            "editor.goLive": "النشر",
            "editor.pause": "إيقاف مؤقت",
            "editor.goal": "الهدف",
            "editor.purposeOfFlow": "الغرض من هذا التدفق",
            "editor.routeCaption": "مسار Brooklyn",
            "editor.routeSub": "محطة المشغّل ← محطات الإجراءات",
            "editor.everyMin": "كل {n} دقيقة",
            "editor.poll": "استطلاع",
            "editor.addTrigger": "إضافة مشغّل",
            "editor.chooseStart": "اختر ما يبدأ هذا التدفق",
            "editor.moveLeft": "نقل لليسار",
            "editor.moveRight": "نقل لليمين",
            "editor.configure": "إعداد",
            "editor.deleteStep": "حذف الخطوة",
            "editor.addStepTitle": "إضافة خطوة",
            "editor.addStep": "إضافة خطوة",
            "editor.executions": "التنفيذات",
            "editor.workflowGoal": "هدف سير العمل",
            "editor.goalSub": "اسم هذا التدفق والغرض منه.",
            "editor.name": "الاسم *",
            "editor.purposeLabel": "الغرض من هذا التدفق",
            "editor.purposePlaceholder": "ما الذي يجب أن تحققه هذه الأتمتة؟",
            "editor.saveGoal": "حفظ الهدف",
            "editor.status": "الحالة",
            "editor.steps": "الخطوات",
            "editor.updated": "آخر تحديث",
            "editor.goalHint":
                "انقر المشغّل أو خطوة على لوحة الرسم لإعدادها. اسحب الخطوات لإعادة ترتيبها. ويمكن إدراج قيم الخطوات السابقة في الحقول كعناوين مقروءة.",
            "editor.editTrigger": "تعديل المشغّل",
            "editor.addTriggerBtn": "إضافة مشغّل",
            "editor.triggerSub": "ما يبدأ هذا التدفق.",
            "editor.integration": "التكامل",
            "editor.connection": "الاتصال",
            "editor.noneOption": "— لا شيء —",
            "editor.pollInterval": "فترة الاستطلاع (دقائق)",
            "editor.pollIntervalHint":
                "الحد الأدنى 1 والحد الأقصى 1440. يعمل المشغّل في أول نبضة مجدول عند هذه الفترة أو بعدها.",
            "editor.pollRecommended":
                "موصى به: 5 دقائق للتدفقات العادية. ومع نبضة مجدول كل 5 دقائق، تتصرف 1–5 دقائق بالطريقة نفسها.",
            "editor.preset5": "5 دقائق",
            "editor.preset10": "10 دقائق",
            "editor.preset60": "ساعة",
            "editor.preset1440": "يوم",
            "editor.presetRecommended": "موصى به",
            "editor.presetLighter": "أخف",
            "editor.presetHourly": "كل ساعة",
            "editor.presetDaily": "يوميًا",
            "editor.triggerValuesTitle": "القيم التي يقدمها هذا المشغّل",
            "editor.triggerValuesSub":
                "ستكون هذه القيم المقروءة متاحة في الخطوات اللاحقة. انقر واحدة لنسخ القالب خلف العنوان.",
            "editor.saveTriggerFirstValues":
                "احفظ المشغّل أولًا لتحميل قيم مخرجاته.",
            "editor.savedTriggerValues":
                "القيم أدناه للمشغّل المحفوظ. احفظ التغييرات لتحديثها.",
            "editor.saveTriggerFirstPick":
                "احفظ المشغّل أولًا، ثم اختر موارده.",
            "editor.saveTrigger": "حفظ المشغّل",
            "editor.removeTrigger": "إزالة المشغّل",
            "editor.notImplementedBanner":
                "هذا الإجراء معلّم كغير مُنفّذ من الخادم — ولا يمكن تشغيله.",
            "editor.pickValueStep": "اختر قيمة لهذه الخطوة",
            "editor.pickValueNewStep": "اختر قيمة للخطوة الجديدة",
            "editor.pickValueSub":
                "انقر حقل نص/بريد أدناه أولًا، ثم انقر قيمة هنا — أو استخدم «اختر قيمة» داخل الحقل.",
            "editor.noConfigFields": "لا توجد حقول إعداد.",
            "editor.saveStep": "حفظ الخطوة {n}",
            "editor.addStepSub": "اختر إجراءً لإلحاقه بهذا التدفق.",
            "editor.action": "الإجراء",
            "editor.addStepFirstPick": "أضف الخطوة أولًا، ثم اختر موارده.",
            "editor.validTitle": "سير العمل صالح.",
            "editor.validBody": "يمكن تفعيله.",
            "editor.invalidTitle": "غير صالح بعد — {n} خطأ",
            "editor.recentExecutions": "أحدث التنفيذات",
            "editor.noExecutions": "لا توجد تنفيذات بعد.",
            "editor.stNotImplemented": "غير مُنفّذ",
            "editor.stUnsaved": "تغييرات غير محفوظة",
            "editor.stConnectFirst": "وصّل أولًا",
            "editor.stConfigure": "يحتاج إعدادًا",
            "editor.stConfigured": "مُعدّ",
            "editor.workflowUpdated": "تم تحديث سير العمل.",
            "editor.connectFirstTrigger":
                "وصّل {cap} أولًا، ثم احفظ هذا المشغّل.",
            "editor.triggerSaved": "تم حفظ المشغّل.",
            "editor.removeTriggerTitle": "إزالة المشغّل؟",
            "editor.removeTriggerBody": "لا يمكن تفعيل سير العمل بدون مشغّل.",
            "editor.triggerRemoved": "تمت إزالة المشغّل.",
            "editor.connectFirstStep": "وصّل {cap} أولًا، ثم احفظ هذه الخطوة.",
            "editor.stepSaved": "تم حفظ الخطوة {n}.",
            "editor.deleteStepTitle": "حذف الخطوة {n}؟",
            "editor.deleteStepBody":
                "لن يُعاد ترقيم المواضع — ستحتفظ الخطوات المتبقية بمواضعها، وستتوقف الإشارات إلى هذه الخطوة عن الحل.",
            "editor.stepDeleted": "تم حذف الخطوة {n}.",
            "editor.connectFirstAdd": "وصّل {cap} أولًا، ثم أضف هذه الخطوة.",
            "editor.stepAdded": "تمت إضافة الخطوة {n}.",
            "editor.saveTriggerFirstPicker":
                "احفظ المشغّل أولًا، ثم اختر موارده.",
            "editor.addStepFirstPicker": "أضف الخطوة أولًا، ثم اختر موارده.",
            "editor.connectDriveFirst":
                "وصّل Google بقدرة Drive أولًا، ثم اختر موردًا.",
            "editor.pickerUrlMissing": "لم يُرجع الخادم picker_url.",
            "editor.pickerOriginMismatch":
                "عدم تطابق أصل Picker: افتح التطبيق من {origin} بدلًا من {current}، ثم حاول مرة أخرى.",
            "editor.popupBlocked":
                "تم حظر النافذة المنبثقة — اسمح بالنوافذ المنبثقة لهذا الموقع وحاول مرة أخرى.",
            "editor.pickerFailed": "فشل Picker: {error}",
            "editor.pickerCancelled": "أُلغي",
            "editor.pickerClosed": "أُغلقت نافذة Picker دون اختيار.",
            "editor.driveRequiredSuffix": " — وصّل Google بقدرة Drive أولًا.",
            "editor.picked": "تم الاختيار: {name}",
            "editor.resourceAttached": "تم إرفاق المورد",
            "editor.reorderDone":
                "تم تحديث ترتيب الخطوات. تبقى المواضع كما هي — انتقلت محتويات الخطوات، وتبعت إشارات القيم خطواتها.",
            "editor.reorderFailed": "فشلت إعادة الترتيب: {error}",
            "editor.workflowValid": "سير العمل صالح.",
            "editor.workflowLive": "سير العمل حي الآن.",
            "editor.workflowPaused": "تم إيقاف سير العمل مؤقتًا.",
            "editor.noConnection": "لا يوجد اتصال",
            "test.title": "تشغيل اختبار",
            "test.sub":
                "تشغيلات الاختبار لا تفعّل سير العمل أبدًا ولا تلمس استطلاع الإنتاج.",
            "test.realStrong": "تُنفّذ الإجراءات فعليًا.",
            "test.realBody":
                " عاين أولًا لرؤية الحمولة الدقيقة والقيم التي ستتلقاها كل خطوة. ويمكن اختبار سير العمل المسودة والمتوقفة.",
            "test.unsavedStrong": "تغييرات غير محفوظة.",
            "test.unsavedBody":
                " تستخدم تشغيلات الاختبار سير العمل المحفوظ، لذا احفظ تغييراتك أولًا — المعاينة والتشغيل معطّلان حتى ذلك الحين.",
            "test.notTestableStrong": "غير قابل للاختبار بعد.",
            "test.notTestableBody":
                " أضف مشغّلًا وخطوة واحدة على الأقل، احفظهما، ثم شغّل اختبارًا.",
            "test.latest": "أحدث بيانات حقيقية",
            "test.latestDesc":
                "أحدث حدث حقيقي — أحدث رد نموذج، أو آخر صف في الجدول، أو أحدث ملف في المجلد. للقراءة فقط؛ ولا يُستهلك الحدث الحقيقي.",
            "test.sample": "بيانات تجريبية",
            "test.sampleDesc":
                "مُولّدة من شكل مخرجات المشغّل. حقول البريد تُعيّن لحسابك المتصل حيثما أمكن — الاختبار الأول الأكثر أمانًا.",
            "test.custom": "JSON مخصص",
            "test.customDesc":
                "الصق حمولة المشغّل الدقيقة لاختبار الحالات الحدّية أو القيم الفارغة أو شخص محدد.",
            "test.payloadLabel": "حمولة المشغّل (كائن JSON)",
            "test.loadSample": "تحميل التجريبي",
            "test.format": "تنسيق",
            "test.useMode": "استخدام بيانات {mode}",
            "test.executionN": "تنفيذ اختبار #{id}",
            "test.openExecution": "فتح التنفيذ",
            "test.recordedNote":
                "سُجّل كتنفيذ اختبار. لم تُلمس استطلاعات الإنتاج أو المؤشرات أو اللقطات.",
            "test.payloadTitle": "حمولة المشغّل",
            "test.copyJson": "نسخ JSON",
            "test.warningsTitle": "{n} تحذير قبل التشغيل",
            "test.noWarnings":
                "لا توجد تحذيرات معاينة. القيم التي تستخدم مخرجات خطوة سابقة تُحلّ أثناء تشغيل الاختبار.",
            "test.copyValues": "نسخ القيم",
            "test.unresolved":
                "تعذّر حلّ القيم في المعاينة — راجع التحذير أعلاه.",
            "test.previewHint":
                "تحلّ المعاينة كل خطوة مقابل الحمولة المختارة دون استدعاء الإجراءات. ويُنفّذ التشغيل الخطوات فعليًا ويسجل تنفيذ اختبار.",
            "test.preview": "معاينة",
            "test.previewing": "جارٍ المعاينة…",
            "test.running": "جارٍ التشغيل…",
            "test.run": "تشغيل اختبار",
            "test.warn.empty_value": "قيمة فارغة",
            "test.warn.unresolved_variable": "قيمة مفقودة",
            "test.warn.step_output_pending": "يستخدم مخرجات خطوة سابقة",
            "test.warn.invalid_template": "قالب غير صالح",
            "test.customEmpty":
                "الصق حمولة كائن JSON، أو حمّل الحمولة التجريبية.",
            "test.customInvalid": "JSON غير صالح: {msg}",
            "test.customNotObject": "يجب أن تكون الحمولة المخصصة كائن JSON.",
            "test.customTooBig": "الحمولة المخصصة أكبر من 64 كيلوبايت.",
            "test.confirmTitle": "تشغيل الاختبار الآن؟",
            "test.confirmLatest":
                "يستخدم وضع الأحدث أحدث حدث حقيقي (على سبيل المثال أحدث رد نموذج)، لذا يمكن أن تصل الإجراءات إلى أشخاص حقيقيين.",
            "test.confirmSample":
                "يستخدم الوضع التجريبي قيمًا مُولّدة؛ حقول البريد تُعيّن لحسابك المتصل حيثما أمكن.",
            "test.confirmCustom":
                "يستخدم الوضع المخصص حمولة JSON التي لصقتها تمامًا.",
            "test.confirmWarnings":
                " تعرض المعاينة {n} تحذير — ستصل القيم الفارغة أو المفقودة إلى الخطوات كما هو معروض.",
            "test.confirmNoWarnings": " لا تعرض المعاينة أي تحذيرات.",
            "test.confirmNotPreviewed":
                " لم تعاين هذه الحمولة بعد — يُنصح بالمعاينة أولًا.",
            "test.confirmTail":
                " لن يتم تفعيل سير العمل ولن يُلمس استطلاع الإنتاج.",
            "test.confirmReal": "تُنفّذ الإجراءات فعليًا. ",
            "test.toastExecution": "تنفيذ اختبار #{id} {status}.",
            "test.started": "بدأ",
            "test.copied": "تم نسخ {label}.",
            "test.payload": "الحمولة",
            "test.stepValues": "قيم الخطوة {n}",
            "test.missingField": " الحقل المفقود: {field}.",
            "landing.navFeatures": "المزايا",
            "landing.navHow": "كيف يعمل",
            "landing.navIntegrations": "التكاملات",
            "landing.navFaq": "الأسئلة الشائعة",
            "landing.signIn": "تسجيل الدخول",
            "landing.openConsole": "فتح الوحدة",
            "landing.badge": "أتمتة Google Workspace",
            "landing.h1a": "مساحة عمل Google الخاصة بك،",
            "landing.h1b": "تعمل تلقائيًا.",
            "landing.sub":
                "يربط BrooklynAI النماذج والجداول والملفات والبريد في تدفقات تعمل بنفسها. ابنِ على خريطة مسار مرئية، واختبر بأمان، ثم انشر — بدون كود وبدون نسخ ولصق.",
            "landing.ctaSecondary": "شاهد كيف يعمل",
            "landing.heroNote":
                "قيد التطوير النشط — مصمم لفرق Google Workspace.",
            "landing.stationTrigger": "المشغّل",
            "landing.stationAction": "الإجراء",
            "landing.flowForms": "رد نموذج جديد",
            "landing.flowSheets": "إضافة صف إلى الجدول",
            "landing.flowDrive": "إنشاء ملف",
            "landing.flowGmail": "إرسال بريد",
            "landing.chipEmail": "بريد المستجيب",
            "landing.chipName": "اسم المستجيب",
            "landing.chipPhone": "هاتف المستجيب",
            "landing.cardTestTitle": "اختبر قبل أن تثق",
            "landing.cardTestBody":
                "عاين القيم الدقيقة التي ستتلقاها كل خطوة — قبل تشغيل أي شيء.",
            "landing.cardPickTitle": "اختر قيمًا، لا كودًا",
            "landing.cardPickBody":
                "تظهر القيم كعناوين مقروءة. وتُبنى القوائم بالاختيار — الأقواس والفواصل تتم تلقائيًا.",
            "landing.featuresTitle": "مصمم للعمليات الحقيقية",
            "landing.featuresSub":
                "كل ما يحتاجه فريق العمليات لأتمتة العمل المتكرر بين تطبيقات Google.",
            "landing.f1t": "منشئ مسار مرئي",
            "landing.f1b":
                "أتمتتك عبارة عن مسار: محطة مشغّل واحدة، ثم محطات إجراءات بالترتيب. اسحب لإعادة الترتيب — وتبع إشارات القيم خطواتها.",
            "landing.f2t": "قيم يمكنك قراءتها",
            "landing.f2b":
                "أدرج بريد المستجيب أو اسمه أو مخرجات أي خطوة سابقة كعنوان مقروء. ويحتفظ التدفق المحفوظ بالقالب الدقيق خلفه.",
            "landing.f3t": "تشغيلات اختبار آمنة",
            "landing.f3b":
                "عاين بأحدث البيانات أو بيانات تجريبية أو مخصصة. تُسجّل تشغيلات الاختبار بشكل منفصل ولا تلمس استطلاع الإنتاج أبدًا.",
            "landing.f4t": "Google Picker مدمج",
            "landing.f4b":
                "اختر جداول ونماذج ومجلدات حقيقية عبر منتقي Google نفسه. صلاحيات دنيا: gmail.send و drive.file فقط.",
            "landing.f5t": "يعمل وفق جدول",
            "landing.f5b":
                "تستطلع المشغّلات وفق الفترة التي تحددها، ويُسجّل كل تشغيل خطوة بخطوة — مدخلات ومخرجات وأخطاء يمكنك فحصها.",
            "landing.f6t": "الإنجليزية والعربية",
            "landing.f6b":
                "تعمل الواجهة كاملة بالإنجليزية والعربية مع تخطيط صحيح من اليمين لليسار — يعمل فريقك بلغته.",
            "landing.howTitle": "من الفكرة إلى النشر في ثلاث خطوات",
            "landing.s1t": "وصّل Google",
            "landing.s1b":
                "اربط حساب Google الخاص بك بصلاحيات دنيا. يمكن لـ BrooklynAI إرسال البريد والعمل مع الملفات التي تختارها — لا أكثر.",
            "landing.s2t": "ابنِ مسارك",
            "landing.s2b":
                "اختر مشغّلًا، وأضف إجراءات، واختر القيم التي تحتاجها كل خطوة. القوائم والقوالب تتم خلف الكواليس.",
            "landing.s3t": "اختبر، ثم انشر",
            "landing.s3b":
                "عاين القيم الدقيقة، وشغّل اختبارًا آمنًا، وفعّل عندما يبدو كل شيء صحيحًا. كل تشغيل حي يُسجّل.",
            "landing.exampleTitle": "تدفق واحد، أربعة تطبيقات",
            "landing.exampleSub":
                "مثال على تدفق: يصبح رد النموذج صفًا في جدول وملفًا محفوظًا وبريد تأكيد — تلقائيًا.",
            "landing.exampleBadge": "مثال على تدفق",
            "landing.ex1": "يقدّم زائر نموذج التسجيل.",
            "landing.ex2": "تصل بياناته إلى جدولك، صفًا لكل رد.",
            "landing.ex3": "يُنشأ ملف بالرد الكامل لسجلاتك.",
            "landing.ex4": "يتلقى المستجيب بريد تأكيد على الفور.",
            "landing.intTitle": "التكاملات",
            "landing.intSub":
                "Google Workspace أولًا. وتنضم تطبيقات أخرى مع نمو BrooklynAI.",
            "landing.intPlanned": "مخطط للإصدار الأول",
            "landing.intForms": "تفاعل مع كل رد نموذج جديد.",
            "landing.intSheets": "اقرأ واكتب الصفوف والنطاقات والجداول كاملة.",
            "landing.intDrive": "أنشئ الملفات والمجلدات وانسخها ونظّمها.",
            "landing.intGmail": "أرسل بريدًا مخصصًا من تدفقاتك.",
            "landing.intCalendar": "جدول الأحداث من أتمتتك.",
            "landing.intDocs": "أنشئ مستندات من قوالب.",
            "landing.intAnalytics": "اسحب تقارير الزيارات والتحويلات.",
            "landing.triggersActions": "{t} مشغّل · {a} إجراء",
            "landing.actionsOnly": "{a} إجراء",
            "landing.safeTitle": "وصول أدنى، بالتصميم",
            "landing.safeSub":
                "يطلب BrooklynAI من Google أصغر الصلاحيات التي تنجز المهمة — ويثبت ذلك علنًا.",
            "landing.safe1t": "بريد للإرسال فقط",
            "landing.safe1b":
                "صلاحية Gmail تستطيع إرسال البريد. ولا تستطيع قراءة صندوق الوارد.",
            "landing.safe2t": "الملفات التي تختارها",
            "landing.safe2b":
                "يغطي وصول Drive الملفات التي تحددها عبر Picker — لا Drive كاملًا.",
            "landing.safe3t": "الرموز تبقى سرية",
            "landing.safe3b":
                "رموز Google مشفرة عند التخزين ولا تظهر أبدًا في الواجهة أو السجلات.",
            "landing.faqTitle": "الأسئلة",
            "landing.q1": "ما الذي أحتاجه للبدء؟",
            "landing.a1":
                "حساب Google. وصّل Google، وابنِ مسارًا، واختبره — معظم التدفقات الأولى تستغرق دقائق.",
            "landing.q2": "هل يستطيع BrooklynAI قراءة بريدي؟",
            "landing.a2":
                "لا. صلاحية Gmail للإرسال فقط (gmail.send). لا يستطيع BrooklynAI فتح صندوق الوارد أو البحث فيه أو إعادة توجيهه.",
            "landing.q3": "هل أستطيع الاختبار دون التأثير على البيانات الحية؟",
            "landing.a3":
                "نعم. تحلّ المعاينة كل قيمة دون تشغيل أي شيء، وتُسجّل تشغيلات الاختبار بشكل منفصل — لا يُلمس استطلاع الإنتاج أو مؤشراته أبدًا.",
            "landing.q4": "ما التطبيقات المدعومة؟",
            "landing.a4":
                "نماذج Google وSheets وDrive وGmail متاحة الآن. والتقويم والمستندات والتحليلات مخططة للإصدار الأول.",
            "landing.q5": "هل العربية مدعومة؟",
            "landing.a5":
                "نعم — الواجهة ثنائية اللغة كاملة مع تخطيط من اليمين لليسار، ورسائل API محلية أيضًا.",
            "landing.ctaTitle": "ضع عملك المتكرر على المسار.",
            "landing.ctaSub":
                "وصّل حساب Google الخاص بك وابنِ أول مسار لك في دقائق.",
            "landing.footerNote":
                "BrooklynAI قيد التطوير النشط. المزايا المعروضة جزء من الإصدار الحالي.",
            "landing.footerSignIn": "تسجيل الدخول",
        },
    };
    function initialLang() {
        try {
            var l = localStorage.getItem(LANG_KEY);
            if (l === "ar" || l === "en") return l;
        } catch (e) {}
        return "en";
    }
    var langState = reactive({ lang: initialLang() });
    function applyLangToDocument() {
        document.documentElement.lang = langState.lang;
        document.documentElement.dir = langState.lang === "ar" ? "rtl" : "ltr";
    }
    function t(key, params) {
        var dict = I18N[langState.lang] || I18N.en;
        var str =
            dict[key] !== undefined
                ? dict[key]
                : I18N.en[key] !== undefined
                  ? I18N.en[key]
                  : key;
        if (params) {
            Object.keys(params).forEach(function (k) {
                str = str.split("{" + k + "}").join(String(params[k]));
            });
        }
        return str;
    }
    function getLang() {
        return langState.lang;
    }
    function setLang(l) {
        if (l !== "ar" && l !== "en") return;
        if (langState.lang === l) return;
        langState.lang = l;
        try {
            localStorage.setItem(LANG_KEY, l);
        } catch (e) {}
        applyLangToDocument();
        catalogPromise = null;
        connectionsPromise = null;
        document.dispatchEvent(
            new CustomEvent("brooklynai:lang", { detail: { lang: l } }),
        );
    }
    function toggleLang() {
        setLang(langState.lang === "ar" ? "en" : "ar");
    }
    function statusLabel(s) {
        if (!s) return "";
        var key = "status." + s;
        var v = t(key);
        return v === key ? s : v;
    }
    applyLangToDocument();

    /* ---------------- helpers ---------------- */
    function fmtDate(s) {
        if (!s) return "—";
        try {
            return new Date(s).toLocaleString(
                langState.lang === "ar" ? "ar-EG-u-nu-latn" : undefined,
            );
        } catch (e) {
            return s;
        }
    }
    function fmtTime(s) {
        if (!s) return "—";
        try {
            return new Date(s).toLocaleTimeString(
                langState.lang === "ar" ? "ar-EG-u-nu-latn" : [],
                { hour: "2-digit", minute: "2-digit" },
            );
        } catch (e) {
            return s;
        }
    }
    function statusClass(s) {
        var map = {
            active: "bg-emerald-500/15 text-emerald-300 border-emerald-500/30",
            completed:
                "bg-emerald-500/15 text-emerald-300 border-emerald-500/30",
            draft: "bg-zinc-500/15 text-zinc-300 border-zinc-500/30",
            paused: "bg-amber-500/15 text-amber-300 border-amber-500/30",
            failed: "bg-red-500/15 text-red-300 border-red-500/30",
            running: "bg-sky-500/15 text-sky-300 border-sky-500/30",
            pending: "bg-zinc-500/15 text-zinc-300 border-zinc-500/30",
            skipped: "bg-zinc-500/15 text-zinc-400 border-zinc-500/30",
            needs_reauth: "bg-red-500/15 text-red-300 border-red-500/30",
            revoked: "bg-red-500/15 text-red-300 border-red-500/30",
        };
        return map[s] || map.draft;
    }
    var CAP_LABELS = {
        gmail: "Gmail",
        drive: "Google Drive",
        sheets: "Google Sheets",
        forms: "Google Forms",
        calendar: "Google Calendar",
        docs: "Google Docs",
        analytics: "Google Analytics",
    };
    function capabilityLabel(cap) {
        if (!cap) return "Google";
        return CAP_LABELS[cap] || cap.charAt(0).toUpperCase() + cap.slice(1);
    }
    var IG_META = {
        "google.gmail": {
            color: "#ea4335",
            short: "Gm",
            icon: "/brooklynai/images/apps/gmail.svg",
        },
        "google.drive": {
            color: "#34a853",
            short: "Dr",
            icon: "/brooklynai/images/apps/drive.svg",
        },
        "google.sheets": {
            color: "#0f9d58",
            short: "Sh",
            icon: "/brooklynai/images/apps/sheets.svg",
        },
        "google.forms": {
            color: "#673ab7",
            short: "Fo",
            icon: "/brooklynai/images/apps/forms.svg",
        },
        "google.docs": {
            color: "#4285f4",
            short: "Do",
            icon: "/brooklynai/images/apps/docs.svg",
        },
        "google.calendar": {
            color: "#4285f4",
            short: "Ca",
            icon: "/brooklynai/images/apps/calendar.svg",
        },
        "google.analytics": {
            color: "#e8710a",
            short: "An",
            icon: "/brooklynai/images/apps/analytics.svg",
        },
    };
    function igMeta(key) {
        return (
            IG_META[key] || {
                color: "#7c6cff",
                short: (key || "?").slice(-2).toUpperCase(),
                icon: "/brooklynai/images/apps/generic.svg",
            }
        );
    }
    function igByKey(catalog, key) {
        return (catalog || []).find(function (i) {
            return i.integration_key === key;
        });
    }
    function igName(catalog, key) {
        var ig = igByKey(catalog, key);
        return ig ? ig.name || key : key || "";
    }
    function nodeLabel(catalog, igKey, opKey, kind) {
        var ig = igByKey(catalog, igKey);
        if (!ig) return opKey || "";
        var list = kind === "trigger" ? ig.triggers || [] : ig.actions || [];
        var def = list.find(function (x) {
            return (x.trigger_key || x.action_key) === opKey;
        });
        return def ? def.label || opKey : opKey || "";
    }
    function nodeDef(catalog, igKey, opKey, kind) {
        var ig = igByKey(catalog, igKey);
        if (!ig) return null;
        var list = kind === "trigger" ? ig.triggers || [] : ig.actions || [];
        return (
            list.find(function (x) {
                return (x.trigger_key || x.action_key) === opKey;
            }) || null
        );
    }
    function capableConnections(connections, capability) {
        return (connections || []).filter(function (c) {
            return (
                !capability || (c.capabilities || []).indexOf(capability) !== -1
            );
        });
    }
    function hasDriveConnection(connections) {
        return (connections || []).some(function (c) {
            return (
                (c.capabilities || []).indexOf("drive") !== -1 ||
                (c.scopes || []).indexOf(
                    "https://www.googleapis.com/auth/drive.file",
                ) !== -1
            );
        });
    }
    function clone(o) {
        return o == null ? o : JSON.parse(JSON.stringify(o));
    }
    var LOGO_URL =
        "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAACgAAAAoCAIAAAADnC86AAAACXBIWXMAAA7EAAAOxAGVKw4bAAAEyGlUWHRYTUw6Y29tLmFkb2JlLnhtcAAAAAAAPD94cGFja2V0IGJlZ2luPSfvu78nIGlkPSdXNU0wTXBDZWhpSHpyZVN6TlRjemtjOWQnPz4KPHg6eG1wbWV0YSB4bWxuczp4PSdhZG9iZTpuczptZXRhLyc+CjxyZGY6UkRGIHhtbG5zOnJkZj0naHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyc+CgogPHJkZjpEZXNjcmlwdGlvbiByZGY6YWJvdXQ9JycKICB4bWxuczpBdHRyaWI9J2h0dHA6Ly9ucy5hdHRyaWJ1dGlvbi5jb20vYWRzLzEuMC8nPgogIDxBdHRyaWI6QWRzPgogICA8cmRmOlNlcT4KICAgIDxyZGY6bGkgcmRmOnBhcnNlVHlwZT0nUmVzb3VyY2UnPgogICAgIDxBdHRyaWI6Q3JlYXRlZD4yMDI1LTEwLTE3PC9BdHRyaWI6Q3JlYXRlZD4KICAgICA8QXR0cmliOkV4dElkPmZlZGRjNzNiLTk4ODYtNDZjYi04MDc5LTM4YzFkZjAzYTU0NDwvQXR0cmliOkV4dElkPgogICAgIDxBdHRyaWI6RmJJZD41MjUyNjU5MTQxNzk1ODA8L0F0dHJpYjpGYklkPgogICAgIDxBdHRyaWI6VG91Y2hUeXBlPjI8L0F0dHJpYjpUb3VjaFR5cGU+CiAgICA8L3JkZjpsaT4KICAgPC9yZGY6U2VxPgogIDwvQXR0cmliOkFkcz4KIDwvcmRmOkRlc2NyaXB0aW9uPgoKIDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PScnCiAgeG1sbnM6ZGM9J2h0dHA6Ly9wdXJsLm9yZy9kYy9lbGVtZW50cy8xLjEvJz4KICA8ZGM6dGl0bGU+CiAgIDxyZGY6QWx0PgogICAgPHJkZjpsaSB4bWw6bGFuZz0neC1kZWZhdWx0Jz7Yqti12YXZitmFINio2K/ZiNmGINi52YbZiNin2YYgLSAxPC9yZGY6bGk+CiAgIDwvcmRmOkFsdD4KICA8L2RjOnRpdGxlPgogPC9yZGY6RGVzY3JpcHRpb24+CgogPHJkZjpEZXNjcmlwdGlvbiByZGY6YWJvdXQ9JycKICB4bWxuczpwZGY9J2h0dHA6Ly9ucy5hZG9iZS5jb20vcGRmLzEuMy8nPgogIDxwZGY6QXV0aG9yPkdlaGFkIFNhZWQ8L3BkZjpBdXRob3I+CiA8L3JkZjpEZXNjcmlwdGlvbj4KCiA8cmRmOkRlc2NyaXB0aW9uIHJkZjphYm91dD0nJwogIHhtbG5zOnhtcD0naHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyc+CiAgPHhtcDpDcmVhdG9yVG9vbD5DYW52YSAoUmVuZGVyZXIpIGRvYz1EQUcxbFQtaUVNUSB1c2VyPVVBRmdxLUpDYnRjIGJyYW5kPUJBRmdxM3RxMVdFIHRlbXBsYXRlPTwveG1wOkNyZWF0b3JUb29sPgogPC9yZGY6RGVzY3JpcHRpb24+CjwvcmRmOlJERj4KPC94OnhtcG1ldGE+Cjw/eHBhY2tldCBlbmQ9J3InPz4VybxpAAAEA0lEQVR4nO2YX0xbVRzHf7/bS0txlLL+T/eHxIUwx59t6FgVBizbGiPjYZk4Eh8Wt/jsg28+GPVJoyFZYkyQRDOnLzp9ANnimGWDFjYkYVkGC2GwMsHSdi20q6W0vT8f2p57Ka20bGaJ6X0633N+53zO/X17f+ekSETwPB7uuVAL4AK4AP5fgPnNQ4jCLo930L666BZiMQDgeJnCqNc2W0rMRkDMMokWfuoLzc4npEKvrTjbIQ3eBEzx+N33P5776iJFYwDriivy/K53ztRd+IQrKspInv/usvvXgYQqO1BdcbZDOv5v4HgkcuvUefdVG2Qq5xSNObsvhaYfWHovykqUWTaedfGsHhPR1Edd7iuZqWxdj21k8sPPt3DSZAWHF1yzF3pEjSDXa9QN+9UN++UGLYndMPflN6uLrmcEJnr0/c9CeJUtv/vdt63OsRZHb4uj1zo7aj7TzmKF1bWZrq8hz5fODCZBcPb8wJLMFSuqP/1AppADIiDKlMUHe77gFHIW7+q/nm+2M4MjnsehBw+ZNLaf4Eu3SQNkymLN0deYDN2fCc3NPwOw+/owYmoIQX2wJu1rRURT2zFgvcj5HH88LZiI3NduSjxDvbV1Y6HQNB6Szln67UZe2c4ARgD/yDiTCoNWXbt3Y5iqukq5eyeTXpsjcw3LHfxk1ik1uNxSn+1VNI2vsHbE5Xny8NFTgIm8N0bEPCMarC2YqSAjgKapQbSAhMUf+3L/qNLBBOC/NSFWKxI0Rw5nnopoOnlcAobA3ancTd4AjscXLvcxKTfqtr1YkRwiAiIgYplX6DQKk44Fu/oGhLXoFsHhP/+K+QNMGt84zvEyAIj9HbZbO/uNdf3GuqHmU9GVIAAAx+3oEEtYbCUYnJzeCpiIFn+5Ip4pCKqaqkQzODntHRha8/jWPD7f8Jh3aBQAEFFdXyvOR/QMOnK0Of2NfSPjosGczPxmW8JFigvrtpiS2tZXgZel9i0sXR3M0eb1YCKffYwp5U6T0mRItGUvlAArVAh8WWkyxqhX7atMdePK+J3cuOsvAssT9yIud3IPALqjjSQIyHEAoNpXWdf92fLtCQBQ1VTpjlhYWPnhlwN3phIy6l/xDt/WNTXkB/aPigULEXTHmhJUAEDEinOdcK6TSdYwvN7q7L6UtJbAa7PrpNV0UzARLV27yQwmou2WemloxjICANrGQ9I7zmP7WC42ix5TLOb93c5k6UuVJbvMOawARWpVaerHDwBemyMWCOYBDtyfEULhxFEPHGqbLTkWfUQ0n24DDhNzURCWJ+6xsWQnpC8mpprj+QPfdjFZVrs32515I9n8VrtSkh6Fdjsi7nnv/I6Ok4keeXlZ+qTCXxEF8H/1/ANCNYqv8Hu+pQAAAABJRU5ErkJggg==";
    var activeTokenInsert = null;
    function registerActiveTokenField(fn) {
        activeTokenInsert = fn;
    }
    function insertIntoActiveTokenField(path) {
        if (activeTokenInsert) {
            activeTokenInsert(path);
            return true;
        }
        toast(t("values.clickFieldFirst"), "error");
        return false;
    }

    /* Draft <-> config conversion (mirrors the previous editor's readConfig). */
    function draftFromConfig(defs, cfg) {
        var draft = {};
        Object.keys(defs || {}).forEach(function (k) {
            var def = defs[k],
                v = cfg ? cfg[k] : undefined;
            if (v === undefined || v === null)
                v = def.default !== undefined ? def.default : "";
            if (def.type === "boolean")
                draft[k] =
                    v === true || v === "true"
                        ? "true"
                        : v === false || v === "false"
                          ? "false"
                          : "";
            else
                draft[k] =
                    typeof v === "object" ? JSON.stringify(v) : String(v);
        });
        return draft;
    }
    function configFromDraft(defs, draft) {
        var cfg = {};
        Object.keys(defs || {}).forEach(function (k) {
            var def = defs[k],
                raw = draft ? draft[k] : "";
            if (raw === "" || raw === null || raw === undefined) {
                if (def.required) cfg[k] = "";
                return;
            }
            if (def.type === "boolean") cfg[k] = raw === "true";
            else if (def.type === "integer") cfg[k] = parseInt(raw, 10);
            else cfg[k] = raw;
        });
        return cfg;
    }

    /* ---------------- friendly variable labels ---------------- */
    var FRIENDLY = {
        trigger: "Trigger payload",
        "trigger.respondent_email": "Respondent email",
        "trigger.response_id": "Response ID",
        "trigger.create_time": "Submitted at",
        "trigger.last_submitted_time": "Last submitted at",
        "trigger.answers": "All answers",
        "trigger.output.email": "Respondent email",
        "trigger.output.name": "Respondent name",
        "trigger.output.phone": "Respondent phone",
        "trigger.output.answers": "All answers",
        "trigger.file_id": "File ID",
        "trigger.file_name": "File name",
        "trigger.mime_type": "File type",
        "trigger.change_type": "Change type",
        "trigger.created_time": "File created at",
        "trigger.modified_time": "File modified at",
        "trigger.spreadsheet_id": "Spreadsheet ID",
        "trigger.row_key": "Row key",
        "trigger.row": "Changed row",
    };
    var FRIENDLY_AR = {
        trigger: "حمولة المشغّل",
        "trigger.respondent_email": "بريد المجيب",
        "trigger.response_id": "معرّف الرد",
        "trigger.create_time": "وقت الإرسال",
        "trigger.last_submitted_time": "آخر وقت إرسال",
        "trigger.answers": "كل الإجابات",
        "trigger.output.email": "بريد المجيب",
        "trigger.output.name": "اسم المجيب",
        "trigger.output.phone": "هاتف المجيب",
        "trigger.output.answers": "كل الإجابات",
        "trigger.file_id": "معرّف الملف",
        "trigger.file_name": "اسم الملف",
        "trigger.mime_type": "نوع الملف",
        "trigger.change_type": "نوع التغيير",
        "trigger.created_time": "وقت إنشاء الملف",
        "trigger.modified_time": "وقت تعديل الملف",
        "trigger.spreadsheet_id": "معرّف الجدول",
        "trigger.row_key": "مفتاح الصف",
        "trigger.row": "الصف المتغير",
    };
    function humanizeSegment(seg) {
        var special =
            langState.lang === "ar"
                ? {
                      id: "ID",
                      url: "URL",
                      email: "البريد",
                      sent: "تم إرسال البريد",
                      message_id: "معرّف الرسالة",
                  }
                : {
                      id: "ID",
                      url: "URL",
                      email: "email",
                      sent: "Email sent",
                      message_id: "Message ID",
                  };
        if (special[seg]) return special[seg];
        return seg.replace(/_/g, " ").replace(/\b\w/g, function (c) {
            return c.toUpperCase();
        });
    }
    function humanizePath(path) {
        var m = /^steps\.(\d+)\.output(?:\.(.+))?$/.exec(path || "");
        if (m) {
            if (!m[2]) return t("common.step") + " " + m[1] + " output";
            return (
                t("common.step") +
                " " +
                m[1] +
                " · " +
                m[2].split(".").map(humanizeSegment).join(" · ")
            );
        }
        if ((path || "").indexOf("trigger.") === 0) {
            return path
                .slice("trigger.".length)
                .split(".")
                .map(humanizeSegment)
                .join(" · ");
        }
        return (path || "").split(".").map(humanizeSegment).join(" · ");
    }
    function friendlyLabel(path, entry) {
        if (langState.lang === "ar" && FRIENDLY_AR[path])
            return FRIENDLY_AR[path];
        if (FRIENDLY[path]) return FRIENDLY[path];
        var m = /^steps\.(\d+)\.output(?:\.(.+))?$/.exec(path || "");
        if (m && entry && entry.label && m[2])
            return t("common.step") + " " + m[1] + " · " + entry.label;
        if (entry && entry.label) return entry.label;
        return humanizePath(path);
    }
    function varInsertable(path, entry) {
        if (path === "trigger")
            return { ok: false, reason: t("values.pickSpecificField") };
        var type = entry ? entry.type : null;
        if (!type) return { ok: true, reason: "" };
        if (["string", "boolean", "integer", "number"].indexOf(type) !== -1)
            return { ok: true, reason: "" };
        return { ok: false, reason: t("values.objectCant") };
    }
    function groupVariables(variables, stepLabels) {
        var groups = [],
            byKey = {};
        (variables || []).forEach(function (v) {
            var key, title;
            if (v.source && v.source.type === "step") {
                key = "step-" + v.source.position;
                title =
                    t("common.step") +
                    " " +
                    v.source.position +
                    (stepLabels && stepLabels[v.source.position]
                        ? " — " + stepLabels[v.source.position]
                        : "");
            } else {
                key = "trigger";
                title =
                    t("common.trigger") +
                    (stepLabels && stepLabels.trigger
                        ? " — " + stepLabels.trigger
                        : "");
            }
            if (!byKey[key]) {
                byKey[key] = { key: key, title: title, items: [] };
                groups.push(byKey[key]);
            }
            byKey[key].items.push(v);
        });
        return groups;
    }

    /* ---------------- store: toasts + confirm ---------------- */
    var store = reactive({ toasts: [], confirm: null });
    var confirmResolve = null;
    function toast(msg, kind) {
        var id = Date.now() + "-" + Math.random().toString(36).slice(2, 6);
        store.toasts.push({ id: id, msg: msg, kind: kind || "info" });
        setTimeout(function () {
            var i = store.toasts.findIndex(function (t) {
                return t.id === id;
            });
            if (i !== -1) store.toasts.splice(i, 1);
        }, 4600);
    }
    function confirmDialog(opts) {
        return new Promise(function (resolve) {
            confirmResolve = resolve;
            store.confirm = {
                title: opts.title,
                body: opts.body,
                okLabel: opts.okLabel || t("common.confirm"),
                danger: !!opts.danger,
            };
        });
    }
    function settleConfirm(v) {
        store.confirm = null;
        if (confirmResolve) {
            confirmResolve(v);
            confirmResolve = null;
        }
    }
    async function startConnect(capability, returnHash) {
        try {
            if (returnHash) {
                try {
                    localStorage.setItem("brooklynai.returnTo", returnHash);
                } catch (e) {}
            }
            var res = await BrooklynApi.post(
                "/connections/google/start",
                { capability: capability },
                { headers: { "X-Client-Platform": "spa" } },
            );
            if (res && res.redirect_url) {
                location.href = res.redirect_url;
                return;
            }
            toast(t("common.noRedirect"), "error");
        } catch (err) {
            toast(BrooklynApi.errMessage(err), "error");
        }
    }

    /* ---------------- variable picker dropdown ---------------- */
    var VarPicker = {
        props: {
            variables: {
                type: Array,
                default: function () {
                    return [];
                },
            },
            stepLabels: {
                type: Object,
                default: function () {
                    return {};
                },
            },
        },
        emits: ["insert", "close"],
        setup: function (props, ctx) {
            var q = ref("");
            var groups = computed(function () {
                var all = groupVariables(props.variables, props.stepLabels);
                if (!q.value) return all;
                var needle = q.value.toLowerCase();
                return all
                    .map(function (g) {
                        return {
                            key: g.key,
                            title: g.title,
                            items: g.items.filter(function (v) {
                                return (
                                    (friendlyLabel(v.path, v) + " " + v.path)
                                        .toLowerCase()
                                        .indexOf(needle) !== -1
                                );
                            }),
                        };
                    })
                    .filter(function (g) {
                        return g.items.length;
                    });
            });
            function pick(v) {
                var ins = varInsertable(v.path, v);
                if (!ins.ok) {
                    toast(ins.reason, "error");
                    return;
                }
                ctx.emit("insert", v.path);
                ctx.emit("close");
            }
            return {
                q: q,
                groups: groups,
                pick: pick,
                friendlyLabel: friendlyLabel,
                varInsertable: varInsertable,
                t: t,
            };
        },
        template:
            '<div class="absolute z-40 mt-2 w-[340px] max-w-[90vw] rounded-xl border border-line bg-panel2 shadow-pop pop-in overflow-hidden">' +
            '<div class="p-2 border-b border-line">' +
            '<input v-model="q" type="text" :placeholder="t(\'values.search\')" class="w-full rounded-lg bg-ink/60 border border-line px-3 py-2 text-sm outline-none focus:border-accent/60" @click.stop>' +
            "</div>" +
            '<div class="max-h-[320px] overflow-y-auto p-2">' +
            '<p v-if="!groups.length" class="px-2 py-3 text-sm text-zinc-400">{{ t(\'values.noneYet\') }}</p>' +
            '<div v-for="g in groups" :key="g.key" class="mb-2">' +
            '<p class="px-2 pt-1 pb-1 text-[11px] font-bold uppercase tracking-wider text-zinc-500">{{ g.title }}</p>' +
            '<button v-for="v in g.items" :key="v.path" type="button" @click.stop="pick(v)" ' +
            ":class=\"['w-full text-left rounded-lg px-2 py-1.5 flex items-start gap-2', varInsertable(v.path, v).ok ? 'hover:bg-white/5 cursor-pointer' : 'opacity-45 cursor-not-allowed']\">" +
            "<span class=\"mt-0.5 h-2 w-2 shrink-0 rounded-full\" :class=\"v.availability === 'optional' ? 'bg-amber-400' : 'bg-emerald-400'\"></span>" +
            '<span class="min-w-0">' +
            '<span class="block text-sm font-medium text-zinc-100 truncate">{{ friendlyLabel(v.path, v) }}</span>' +
            "<span class=\"block text-[11px] text-zinc-500 truncate\">{{ v.description || v.type }}<span v-if=\"v.availability === 'optional'\"> · {{ t('values.mayBeEmpty') }}</span></span>" +
            "</span>" +
            "</button>" +
            "</div>" +
            "</div>" +
            "<p class=\"px-3 py-2 text-[11px] text-zinc-500 border-t border-line\">{{ t('values.noteShort') }}</p>" +
            "</div>",
    };

    /* ---------------- visible variables panel ---------------- */
    var VariablesPanel = {
        props: {
            variables: {
                type: Array,
                default: function () {
                    return [];
                },
            },
            stepLabels: {
                type: Object,
                default: function () {
                    return {};
                },
            },
            mode: { type: String, default: "insert" },
            title: { type: String, default: "" },
            subtitle: { type: String, default: "" },
            note: { type: String, default: "" },
            loading: { type: Boolean, default: false },
        },
        setup: function (props) {
            var q = ref("");
            var groups = computed(function () {
                var all = groupVariables(props.variables, props.stepLabels);
                if (!q.value) return all;
                var needle = q.value.toLowerCase();
                return all
                    .map(function (g) {
                        return {
                            key: g.key,
                            title: g.title,
                            items: g.items.filter(function (v) {
                                return (
                                    (
                                        friendlyLabel(v.path, v) +
                                        " " +
                                        v.path +
                                        " " +
                                        (v.description || "")
                                    )
                                        .toLowerCase()
                                        .indexOf(needle) !== -1
                                );
                            }),
                        };
                    })
                    .filter(function (g) {
                        return g.items.length;
                    });
            });
            var insertableCount = computed(function () {
                return (props.variables || []).filter(function (v) {
                    return varInsertable(v.path, v).ok;
                }).length;
            });
            function pick(v) {
                var ins = varInsertable(v.path, v);
                if (props.mode === "outputs") {
                    var tpl = "{{ " + v.path + " }}";
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(tpl).then(
                            function () {
                                toast(
                                    t("values.copied", {
                                        label: friendlyLabel(v.path, v),
                                    }),
                                    "success",
                                );
                            },
                            function () {
                                toast(tpl, "info");
                            },
                        );
                    } else {
                        toast(tpl, "info");
                    }
                    return;
                }
                if (!ins.ok) {
                    toast(ins.reason, "error");
                    return;
                }
                insertIntoActiveTokenField(v.path);
            }
            return {
                q: q,
                groups: groups,
                insertableCount: insertableCount,
                pick: pick,
                friendlyLabel: friendlyLabel,
                varInsertable: varInsertable,
                t: t,
            };
        },
        template:
            '<section class="var-panel mb-4 rounded-2xl border border-route/25 p-3">' +
            '<div class="mb-2 flex items-start gap-2">' +
            '<span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-route/15 text-route"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 3H7a2 2 0 0 0-2 2v4a2 2 0 0 1-2 2 2 2 0 0 1 2 2v4a2 2 0 0 0 2 2h1M16 3h1a2 2 0 0 1 2 2v4a2 2 0 0 0 2 2 2 2 0 0 0-2 2v4a2 2 0 0 1-2 2h-1"/></svg></span>' +
            '<div class="min-w-0 flex-1">' +
            "<p class=\"text-sm font-extrabold text-zinc-100\">{{ title || t('values.pick') }} <span class=\"ml-1 rounded-full bg-route/15 px-2 py-0.5 text-[11px] font-bold text-cyan-200\">{{ mode === 'outputs' ? variables.length : insertableCount }} {{ t('values.values') }}</span></p>" +
            '<p v-if="subtitle" class="mt-0.5 text-xs leading-relaxed text-zinc-400">{{ subtitle }}</p>' +
            "</div>" +
            "</div>" +
            '<p v-if="note" class="mb-2 rounded-xl border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-xs text-amber-200">{{ note }}</p>' +
            '<input v-model="q" type="text" :placeholder="t(\'values.search\')" class="mb-2 w-full rounded-xl border border-line bg-ink/60 px-3 py-2 text-sm outline-none focus:border-route/60">' +
            '<p v-if="loading" class="py-2 text-xs text-zinc-500"><span class="spin"></span> {{ t(\'values.loading\') }}</p>' +
            '<p v-else-if="!groups.length" class="py-2 text-xs leading-relaxed text-zinc-500">{{ t(\'values.noneYetPanel\') }}</p>' +
            '<div v-else class="max-h-[260px] space-y-3 overflow-y-auto pr-1">' +
            '<div v-for="g in groups" :key="g.key">' +
            '<p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-zinc-500">{{ g.title }}</p>' +
            '<div class="flex flex-wrap gap-1.5">' +
            "<button v-for=\"v in g.items\" :key=\"v.path\" type=\"button\" @click=\"pick(v)\" :title=\"(v.description || '') + ' · ' + v.type + ' · ' + v.availability\" :class=\"['var-chip inline-flex max-w-full items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold', varInsertable(v.path, v).ok || mode === 'outputs' ? 'border-route/40 bg-route/10 text-cyan-100 hover:bg-route/20' : 'border-line bg-white/[0.03] text-zinc-500 opacity-60']\">" +
            "<span class=\"h-1.5 w-1.5 shrink-0 rounded-full\" :class=\"v.availability === 'optional' ? 'bg-amber-400' : 'bg-emerald-400'\"></span>" +
            '<span class="truncate">{{ friendlyLabel(v.path, v) }}</span>' +
            "<span v-if=\"v.availability === 'optional'\" class=\"shrink-0 text-[10px] text-amber-300\">{{ t('values.mayBeEmpty') }}</span>" +
            "</button>" +
            "</div>" +
            "</div>" +
            "</div>" +
            "<p class=\"mt-2 text-[11px] leading-relaxed text-zinc-500\">{{ t('values.noteLong') }}</p>" +
            "</section>",
    };

    /* ---------------- token field (friendly chips, exact templates) ---------------- */
    var TEMPLATE_RE = /\{\{\s*([^{}]+?)\s*\}\}/g;
    function escapeHtml(s) {
        return String(s == null ? "" : s).replace(/[&<>"]/g, function (c) {
            return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c];
        });
    }

    /* -------- caret-offset helpers (serialized-text coordinates) --------
     A caret is tracked as a character offset into the serialized template
     string, never as a live DOM range: re-renders (blur, language switch,
     variables reload) replace DOM nodes and would silently kill a saved
     range, which is how picked values used to land in the wrong place. */
    function nodeContainsNode(a, b) {
        if (!a || !b) return false;
        if (a === b) return true;
        if (!a.childNodes) return false;
        for (var i = 0; i < a.childNodes.length; i++)
            if (nodeContainsNode(a.childNodes[i], b)) return true;
        return false;
    }
    function chipTemplateText(node) {
        return "{{ " + node.getAttribute("data-path") + " }}";
    }
    function isChipNode(node) {
        return (
            node.nodeType === 1 &&
            node.classList &&
            node.classList.contains("vtok")
        );
    }
    function isBlockNode(node) {
        return (
            node.nodeType === 1 &&
            (node.tagName === "DIV" || node.tagName === "P")
        );
    }

    function serializeNodeText(root) {
        var out = "";
        function walk(n) {
            n.childNodes.forEach(function (c) {
                if (c.nodeType === 3) out += c.textContent;
                else if (c.nodeType === 1) {
                    if (isChipNode(c)) out += chipTemplateText(c);
                    else if (c.tagName === "BR") out += "\n";
                    else if (isBlockNode(c)) {
                        if (out && !/\n$/.test(out)) out += "\n";
                        walk(c);
                    } else walk(c);
                }
            });
        }
        if (root) walk(root);
        return out;
    }

    /* Serialized length of everything before (targetNode, targetOffset). */
    function serializedPrefixLength(root, targetNode, targetOffset) {
        var out = "",
            done = false;
        function addNode(c) {
            if (c.nodeType === 3) {
                out += c.textContent;
                return;
            }
            if (c.nodeType !== 1) return;
            if (isChipNode(c)) {
                out += chipTemplateText(c);
                return;
            }
            if (c.tagName === "BR") {
                out += "\n";
                return;
            }
            if (isBlockNode(c) && out && !/\n$/.test(out)) out += "\n";
            c.childNodes.forEach(addNode);
        }
        function addChildrenBefore(node, count) {
            for (var i = 0; i < count && i < node.childNodes.length; i++)
                addNode(node.childNodes[i]);
        }
        function walk(n) {
            if (done) return;
            if (n === targetNode) {
                if (n.nodeType === 3)
                    out += n.textContent.slice(
                        0,
                        Math.max(
                            0,
                            Math.min(targetOffset, n.textContent.length),
                        ),
                    );
                else if (n.nodeType === 1) {
                    if (isBlockNode(n) && out && !/\n$/.test(out)) out += "\n";
                    addChildrenBefore(n, targetOffset);
                }
                done = true;
                return;
            }
            if (n.nodeType === 1 && nodeContainsNode(n, targetNode)) {
                if (isChipNode(n)) {
                    out += chipTemplateText(n);
                    done = true;
                    return;
                }
                if (isBlockNode(n) && out && !/\n$/.test(out)) out += "\n";
                n.childNodes.forEach(walk);
                return;
            }
            addNode(n);
        }
        if (!root || !targetNode) return 0;
        if (targetNode === root) addChildrenBefore(root, targetOffset);
        else root.childNodes.forEach(walk);
        return out.replace(/\u00a0/g, " ").length;
    }

    /* Flat leaf segments with serialized offsets; DIV/P newlines are virtual
     segments so offsets line up exactly with serializeNodeText. */
    function buildSegments(root) {
        var segs = [],
            acc = "";
        function walkChildren(parent) {
            parent.childNodes.forEach(function (c, idx) {
                if (c.nodeType === 3) {
                    segs.push({
                        kind: "text",
                        node: c,
                        parent: parent,
                        index: idx,
                        start: acc.length,
                        len: c.textContent.length,
                    });
                    acc += c.textContent;
                } else if (c.nodeType === 1) {
                    if (isChipNode(c)) {
                        var tpl = chipTemplateText(c);
                        segs.push({
                            kind: "chip",
                            node: c,
                            parent: parent,
                            index: idx,
                            start: acc.length,
                            len: tpl.length,
                        });
                        acc += tpl;
                    } else if (c.tagName === "BR") {
                        segs.push({
                            kind: "br",
                            node: c,
                            parent: parent,
                            index: idx,
                            start: acc.length,
                            len: 1,
                        });
                        acc += "\n";
                    } else if (isBlockNode(c)) {
                        var nl = acc && !/\n$/.test(acc) ? 1 : 0;
                        segs.push({
                            kind: "block",
                            node: c,
                            parent: parent,
                            index: idx,
                            start: acc.length,
                            len: nl,
                        });
                        if (nl) acc += "\n";
                        walkChildren(c);
                    } else {
                        walkChildren(c);
                    }
                }
            });
        }
        if (root) walkChildren(root);
        return { segs: segs, total: acc.length };
    }

    /* Map a serialized offset back to a DOM position {node, offset}. */
    function locateOffset(root, target) {
        var built = buildSegments(root);
        var t = Math.max(0, Math.min(target, built.total));
        if (!built.segs.length) return { node: root, offset: 0 };
        if (t >= built.total)
            return { node: root, offset: root.childNodes.length };
        for (var i = 0; i < built.segs.length; i++) {
            var s = built.segs[i];
            if (t < s.start + s.len || (s.len === 0 && t === s.start)) {
                if (s.kind === "text")
                    return { node: s.node, offset: t - s.start };
                if (s.kind === "block") return { node: s.node, offset: 0 };
                /* chip / br are atomic: at their start go before, otherwise after */
                if (t === s.start) return { node: s.parent, offset: s.index };
                return { node: s.parent, offset: s.index + 1 };
            }
        }
        return { node: root, offset: root.childNodes.length };
    }

    function spliceTemplate(value, start, end, path) {
        var tpl = "{{ " + path + " }}";
        return {
            value: value.slice(0, start) + tpl + " " + value.slice(end),
            caret: start + tpl.length + 1,
        };
    }

    /* -------- JSON-array (list) fields --------
     Some config fields hold a JSON array of scalars (Sheets row values,
     ranges). Users must never type brackets/quotes/commas: ArrayField edits
     one slot per element and serializes back to the exact same JSON string
     shape the backend already expects. Nested arrays/objects are excluded
     and keep the plain text editor. */
    var JSON_ARRAY_FIELDS = {
        "google.sheets": {
            get_rows_from_range: ["ranges"],
            add_new_row: ["values"],
            update_spreadsheet_row: ["values"],
        },
    };
    function parseJsonScalarArray(value) {
        if (typeof value !== "string") return null;
        var v = value.trim();
        if (!v) return null;
        var parsed;
        try {
            parsed = JSON.parse(v);
        } catch (e) {
            return null;
        }
        if (!Array.isArray(parsed)) return null;
        for (var i = 0; i < parsed.length; i++) {
            if (parsed[i] !== null && typeof parsed[i] === "object")
                return null;
        }
        return parsed.map(function (el) {
            return el === null ? "" : String(el);
        });
    }
    function isJsonArrayField(integrationKey, nodeKey, fieldKey, value) {
        var byNode = (JSON_ARRAY_FIELDS[integrationKey] || {})[nodeKey] || [];
        if (byNode.indexOf(fieldKey) !== -1) return true;
        if (fieldKey === "values" || fieldKey === "ranges")
            return parseJsonScalarArray(value) !== null;
        return false;
    }

    var TokenField = {
        props: {
            modelValue: { type: String, default: "" },
            variables: {
                type: Array,
                default: function () {
                    return [];
                },
            },
            stepLabels: {
                type: Object,
                default: function () {
                    return {};
                },
            },
            multiline: { type: Boolean, default: false },
            placeholder: { type: String, default: "" },
            disabled: { type: Boolean, default: false },
            hidePicker: { type: Boolean, default: false },
            manageActive: { type: Boolean, default: true },
        },
        emits: ["update:modelValue", "focus"],
        components: { VarPicker: VarPicker },
        setup: function (props, ctx) {
            var editor = ref(null);
            var pickerOpen = ref(false);
            var caretStart = null,
                caretEnd = null;

            function entryFor(path) {
                return (
                    (props.variables || []).find(function (v) {
                        return v.path === path;
                    }) || null
                );
            }
            function chipHtml(path) {
                var entry = entryFor(path);
                var label = friendlyLabel(path, entry);
                var cls =
                    "vtok" +
                    (!entry
                        ? " unknown"
                        : entry.availability === "optional"
                          ? " optional"
                          : "");
                var title = entry
                    ? (entry.description || "") +
                      " · " +
                      entry.type +
                      " · " +
                      entry.availability
                    : t("field.unknownValue");
                return (
                    '<span class="' +
                    cls +
                    '" contenteditable="false" data-path="' +
                    escapeHtml(path) +
                    '" title="' +
                    escapeHtml(title) +
                    '">' +
                    '<span class="vtok-dot"></span><span>' +
                    escapeHtml(label) +
                    "</span>" +
                    '<span class="vtok-x" data-remove="1" title="' +
                    escapeHtml(t("common.remove")) +
                    '">×</span></span>'
                );
            }
            function valueToHtml(value) {
                var html = "",
                    last = 0,
                    m;
                TEMPLATE_RE.lastIndex = 0;
                var v = value || "";
                while ((m = TEMPLATE_RE.exec(v)) !== null) {
                    html += escapeHtml(v.slice(last, m.index)).replace(
                        /\n/g,
                        "<br>",
                    );
                    html += chipHtml(m[1].trim());
                    last = m.index + m[0].length;
                }
                html += escapeHtml(v.slice(last)).replace(/\n/g, "<br>");
                return html;
            }
            function serialize() {
                if (!editor.value) return props.modelValue || "";
                return serializeNodeText(editor.value).replace(/\u00a0/g, " ");
            }
            function render(value) {
                if (!editor.value) return;
                editor.value.innerHTML = valueToHtml(value);
            }
            function emit() {
                ctx.emit("update:modelValue", serialize());
            }
            function saveCaret() {
                var sel = window.getSelection();
                if (!sel || !sel.rangeCount || !editor.value) return;
                var r = sel.getRangeAt(0);
                if (
                    !editor.value.contains(r.startContainer) ||
                    !editor.value.contains(r.endContainer)
                )
                    return;
                // A selection anchored on the editor root while the editor is
                // not focused is the browser's reset position after a DOM
                // replacement, not the user's caret — keep the last real one.
                if (
                    r.startContainer === editor.value &&
                    document.activeElement !== editor.value
                )
                    return;
                caretStart = serializedPrefixLength(
                    editor.value,
                    r.startContainer,
                    r.startOffset,
                );
                caretEnd = serializedPrefixLength(
                    editor.value,
                    r.endContainer,
                    r.endOffset,
                );
                if (caretEnd < caretStart) {
                    var tmp = caretStart;
                    caretStart = caretEnd;
                    caretEnd = tmp;
                }
            }
            function placeCaretAtOffset(offset) {
                if (!editor.value) return;
                var loc = locateOffset(editor.value, offset);
                var sel = window.getSelection(),
                    range = document.createRange();
                range.setStart(loc.node, loc.offset);
                range.collapse(true);
                sel.removeAllRanges();
                sel.addRange(range);
            }
            function focusEditor() {
                if (!editor.value) return;
                editor.value.focus();
                placeCaretAtOffset(serialize().length);
                saveCaret();
            }
            function insertVariable(path) {
                if (!editor.value) return;
                var value = serialize();
                var start =
                    caretStart === null
                        ? value.length
                        : Math.min(caretStart, value.length);
                var end =
                    caretEnd === null
                        ? start
                        : Math.min(Math.max(caretEnd, start), value.length);
                var res = spliceTemplate(value, start, end, path);
                render(res.value);
                editor.value.focus();
                placeCaretAtOffset(res.caret);
                saveCaret();
                emit();
            }
            function onInput() {
                emit();
                saveCaret();
            }
            function onFocus() {
                if (props.manageActive)
                    registerActiveTokenField(insertVariable);
                ctx.emit("focus");
                saveCaret();
            }
            function onClick(e) {
                onFocus();
                saveCaret();
                var x = e.target.closest
                    ? e.target.closest("[data-remove]")
                    : null;
                if (x) {
                    var chip = x.closest(".vtok");
                    if (chip) {
                        chip.remove();
                        emit();
                    }
                }
            }
            function onPaste(e) {
                e.preventDefault();
                var text = (e.clipboardData || window.clipboardData).getData(
                    "text",
                );
                document.execCommand("insertText", false, text);
                var v = serialize();
                render(v);
                placeCaretAtOffset(serialize().length);
                saveCaret();
                emit();
            }
            function onKeydown(e) {
                if (!props.multiline && e.key === "Enter") e.preventDefault();
            }
            function onBlur() {
                // No re-render on blur: replacing innerHTML destroys the
                // browser selection (Chrome resets it to the field start),
                // which would make the next picked value land at the top
                // instead of at the caret. serialize() reads browser markup
                // correctly, and render() still normalizes on insert and on
                // external value changes.
                emit();
            }
            onMounted(function () {
                render(props.modelValue || "");
            });
            watch(
                function () {
                    return props.modelValue;
                },
                function (v) {
                    if (v !== serialize()) render(v || "");
                },
            );
            watch(
                function () {
                    return props.variables;
                },
                function () {
                    render(serialize());
                },
                { deep: true },
            );
            watch(
                function () {
                    return langState.lang;
                },
                function () {
                    render(serialize());
                },
            );
            return {
                editor: editor,
                pickerOpen: pickerOpen,
                emit: emit,
                onClick: onClick,
                onPaste: onPaste,
                onKeydown: onKeydown,
                onBlur: onBlur,
                onInput: onInput,
                onFocus: onFocus,
                saveCaret: saveCaret,
                insertVariable: insertVariable,
                focusEditor: focusEditor,
                t: t,
            };
        },
        template:
            '<div class="relative">' +
            '<div v-if="!hidePicker" class="mb-1.5 flex items-center gap-2">' +
            '<button type="button" :disabled="disabled" @click.stop="onFocus(); pickerOpen = !pickerOpen" class="inline-flex items-center gap-1.5 rounded-lg bg-accent px-3 py-1.5 text-xs font-extrabold text-white shadow-node hover:bg-accent/85 disabled:opacity-40">' +
            '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg> {{ t(\'values.pick\') }} <span class="rounded-full bg-white/20 px-1.5 py-0.5 text-[10px]">{{ variables.length }}</span>' +
            "</button>" +
            "<span class=\"text-[11px] text-zinc-500\">{{ t('field.labelsOnly') }}</span>" +
            "</div>" +
            '<div ref="editor" :contenteditable="!disabled" :data-placeholder="placeholder || t(\'field.typeOrPick\')" spellcheck="false" ' +
            ":class=\"['token-field w-full rounded-xl border border-line bg-ink/60 px-3 py-2 text-sm text-zinc-100 focus:border-accent/60', multiline ? 'multiline' : '', disabled ? 'opacity-50 pointer-events-none' : '']\" " +
            '@input="onInput" @focus="onFocus" @click="onClick" @keyup="saveCaret" @paste="onPaste" @keydown="onKeydown" @blur="onBlur"></div>' +
            '<VarPicker v-if="pickerOpen" :variables="variables" :step-labels="stepLabels" @insert="insertVariable" @close="pickerOpen = false"></VarPicker>' +
            "</div>",
    };

    /* ---------------- array (list) field: one slot per element ----------------
     Edits a JSON-array config value as ordered slots so users only pick or
     type values; brackets, quotes and commas are produced by JSON.stringify
     behind the scenes. Empty slots stay empty strings so cell positions are
     preserved. Values that are not a simple scalar list fall back to the
     plain TokenField untouched. */
    var ArrayField = {
        props: {
            modelValue: { type: String, default: "" },
            variables: {
                type: Array,
                default: function () {
                    return [];
                },
            },
            stepLabels: {
                type: Object,
                default: function () {
                    return {};
                },
            },
            disabled: { type: Boolean, default: false },
        },
        emits: ["update:modelValue"],
        components: { TokenField: TokenField },
        setup: function (props, ctx) {
            var slots = ref([""]);
            var fallback = ref(false);
            var lastSlot = ref(null);
            var slotRefs = ref([]);

            function parse(v) {
                var parsed = parseJsonScalarArray(v);
                if (parsed !== null) {
                    fallback.value = false;
                    return parsed.length ? parsed : [""];
                }
                if (!v || !String(v).trim()) {
                    fallback.value = false;
                    return [""];
                }
                fallback.value = true;
                return [];
            }
            slots.value = parse(props.modelValue);

            function serializeSlots() {
                return JSON.stringify(slots.value);
            }
            function emitSlots() {
                ctx.emit("update:modelValue", serializeSlots());
            }
            function setFallback(v) {
                ctx.emit("update:modelValue", v);
            }

            watch(
                function () {
                    return props.modelValue;
                },
                function (v) {
                    if (fallback.value) {
                        var parsed = parseJsonScalarArray(v);
                        if (parsed !== null) {
                            fallback.value = false;
                            slots.value = parsed.length ? parsed : [""];
                        }
                        return;
                    }
                    if (serializeSlots() !== v) slots.value = parse(v);
                },
            );

            function setSlot(i, v) {
                slots.value[i] = v;
                emitSlots();
            }
            function focusSlot(i) {
                var el = slotRefs.value[i];
                if (el && el.focusEditor) el.focusEditor();
            }
            function addSlot() {
                slots.value.push("");
                emitSlots();
                nextTick(function () {
                    focusSlot(slots.value.length - 1);
                });
            }
            function removeSlot(i) {
                if (slots.value.length === 1) slots.value[0] = "";
                else slots.value.splice(i, 1);
                if (
                    lastSlot.value !== null &&
                    lastSlot.value >= slots.value.length
                )
                    lastSlot.value = slots.value.length - 1;
                emitSlots();
            }
            function moveSlot(i, dir) {
                var j = i + dir;
                if (j < 0 || j >= slots.value.length) return;
                var tmp = slots.value[i];
                slots.value[i] = slots.value[j];
                slots.value[j] = tmp;
                lastSlot.value = j;
                emitSlots();
            }
            function builderInsert(path) {
                var idx = lastSlot.value;
                if (idx === null || idx >= slots.value.length) {
                    idx = slots.value.findIndex(function (s) {
                        return !s || !String(s).trim();
                    });
                    if (idx === -1) {
                        slots.value.push("");
                        idx = slots.value.length - 1;
                        emitSlots();
                        nextTick(function () {
                            var el = slotRefs.value[idx];
                            if (el && el.insertVariable)
                                el.insertVariable(path);
                        });
                        return;
                    }
                }
                var el = slotRefs.value[idx];
                if (el && el.insertVariable) el.insertVariable(path);
            }
            function onSlotFocus(i) {
                lastSlot.value = i;
                registerActiveTokenField(builderInsert);
            }

            return {
                slots: slots,
                fallback: fallback,
                slotRefs: slotRefs,
                setSlot: setSlot,
                setFallback: setFallback,
                addSlot: addSlot,
                removeSlot: removeSlot,
                moveSlot: moveSlot,
                onSlotFocus: onSlotFocus,
                t: t,
            };
        },
        template:
            "<div>" +
            '<div v-if="fallback">' +
            '<TokenField :model-value="modelValue" :variables="variables" :step-labels="stepLabels" :disabled="disabled" @update:model-value="setFallback"></TokenField>' +
            "<p class=\"mt-1.5 text-[11px] text-zinc-500\">{{ t('array.legacyNote') }}</p>" +
            "</div>" +
            "<div v-else>" +
            "<p class=\"mb-2 text-[11px] leading-relaxed text-zinc-500\">{{ t('array.hint') }}</p>" +
            '<div v-for="(slot, i) in slots" :key="i" class="mb-2 flex items-start gap-2">' +
            '<span class="mt-2.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-white/5 text-[11px] font-bold text-zinc-400">{{ i + 1 }}</span>' +
            '<div class="min-w-0 flex-1">' +
            '<TokenField :ref="function (el) { slotRefs[i] = el; }" :model-value="slot" :variables="variables" :step-labels="stepLabels" :disabled="disabled" hide-picker :manage-active="false" :placeholder="t(\'field.typeOrPick2\')" @focus="onSlotFocus(i)" @update:model-value="setSlot(i, $event)"></TokenField>' +
            "</div>" +
            '<div class="flex shrink-0 flex-col gap-1">' +
            '<button type="button" :disabled="disabled || i === 0" :title="t(\'array.moveUp\')" @click="moveSlot(i, -1)" class="grid h-6 w-7 place-items-center rounded-lg border border-line bg-white/[0.03] text-zinc-300 hover:bg-white/10 disabled:opacity-30"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>' +
            '<button type="button" :disabled="disabled || i === slots.length - 1" :title="t(\'array.moveDown\')" @click="moveSlot(i, 1)" class="grid h-6 w-7 place-items-center rounded-lg border border-line bg-white/[0.03] text-zinc-300 hover:bg-white/10 disabled:opacity-30"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M19 12l-7 7-7-7"/></svg></button>' +
            "</div>" +
            '<button type="button" :disabled="disabled" :title="t(\'common.remove\')" @click="removeSlot(i)" class="mt-1.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg border border-line bg-white/[0.03] text-zinc-300 hover:bg-red-500/15 hover:text-red-300 disabled:opacity-30"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M18 6 6 18M6 6l12 12"/></svg></button>' +
            "</div>" +
            '<button type="button" :disabled="disabled" @click="addSlot" class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-line px-3 py-1.5 text-xs font-bold text-zinc-200 hover:bg-white/5 disabled:opacity-40">{{ t(\'array.addValue\') }}</button>' +
            "</div>" +
            "</div>",
    };

    /* ---------------- connection guard ---------------- */
    var ConnGuard = {
        props: {
            capability: { type: String, default: null },
            label: { type: String, default: "" },
            hasCapable: { type: Boolean, default: true },
        },
        emits: ["connect"],
        setup: function () {
            return { capabilityLabel: capabilityLabel, t: t };
        },
        template:
            '<div v-if="capability && !hasCapable" class="mb-3 flex items-start gap-3 rounded-xl border border-amber-500/40 bg-amber-500/10 px-3 py-2.5">' +
            '<svg class="mt-0.5 shrink-0 text-amber-300" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>' +
            '<div class="min-w-0 flex-1">' +
            "<p class=\"text-sm font-semibold text-amber-200\">{{ t('guard.noConnection', { cap: capabilityLabel(capability) }) }}</p>" +
            "<p class=\"text-xs text-amber-200/70\">{{ t('guard.mustConnect', { cap: capabilityLabel(capability), label: label || t('guard.thisStep') }) }}</p>" +
            "</div>" +
            '<button type="button" @click="$emit(\'connect\', capability)" class="shrink-0 rounded-lg bg-amber-400 px-3 py-1.5 text-xs font-bold text-zinc-900 hover:bg-amber-300">{{ t(\'guard.connect\', { cap: capabilityLabel(capability) }) }}</button>' +
            "</div>",
    };

    /* ---------------- catalog field input ---------------- */
    var FieldInput = {
        props: {
            def: { type: Object, required: true },
            fieldKey: { type: String, required: true },
            integrationKey: { type: String, default: "" },
            nodeKey: { type: String, default: "" },
            modelValue: { type: String, default: "" },
            variables: {
                type: Array,
                default: function () {
                    return [];
                },
            },
            stepLabels: {
                type: Object,
                default: function () {
                    return {};
                },
            },
            resourceName: { type: String, default: "" },
            resourceError: { type: String, default: "" },
            pickBusy: { type: Boolean, default: false },
            canPick: { type: Boolean, default: true },
            error: { type: String, default: "" },
        },
        emits: ["update:modelValue", "pick"],
        components: { TokenField: TokenField, ArrayField: ArrayField },
        setup: function (props, ctx) {
            var kind = computed(function () {
                if (props.def.picker) return "picker";
                if (props.def.type === "boolean") return "boolean";
                if (props.def.type === "select" && props.def.options)
                    return "select";
                if (props.def.type === "integer") return "integer";
                if (
                    isJsonArrayField(
                        props.integrationKey,
                        props.nodeKey,
                        props.fieldKey,
                        props.modelValue,
                    )
                )
                    return "array";
                return "token";
            });
            function set(v) {
                ctx.emit("update:modelValue", v);
            }
            return { kind: kind, set: set, t: t };
        },
        template:
            '<div class="mb-4">' +
            '<label class="mb-1.5 block text-[13px] font-semibold text-zinc-200">{{ def.label || fieldKey }}<span v-if="def.required" class="text-red-400"> *</span></label>' +
            '<div v-if="kind === \'picker\'" class="flex items-center gap-2">' +
            '<div class="min-w-0 flex-1 rounded-xl border border-line bg-ink/60 px-3 py-2">' +
            "<p class=\"truncate text-sm\" :class=\"modelValue ? 'text-zinc-100' : 'text-zinc-500'\">{{ resourceName || modelValue || t('field.notSelected') }}</p>" +
            '<p v-if="modelValue && resourceName" class="truncate font-mono text-[11px] text-zinc-500">{{ modelValue }}</p>' +
            '<p v-if="resourceError" class="text-[11px] text-red-300">{{ resourceError }}</p>' +
            "</div>" +
            '<button type="button" :disabled="pickBusy || !canPick" @click="$emit(\'pick\', fieldKey)" class="shrink-0 rounded-xl bg-accent px-3 py-2 text-sm font-semibold text-white hover:bg-accent/85 disabled:opacity-40">' +
            '<span v-if="pickBusy" class="spin"></span><span v-else>{{ t(\'field.selectPicker\') }}</span>' +
            "</button>" +
            "</div>" +
            '<select v-else-if="kind === \'boolean\'" :value="modelValue" @change="set($event.target.value)" class="w-full rounded-xl border border-line bg-ink/60 px-3 py-2 text-sm outline-none focus:border-accent/60">' +
            '<option value="">—</option><option value="true">{{ t(\'field.yesTrue\') }}</option><option value="false">{{ t(\'field.noFalse\') }}</option>' +
            "</select>" +
            '<select v-else-if="kind === \'select\'" :value="modelValue" @change="set($event.target.value)" class="w-full rounded-xl border border-line bg-ink/60 px-3 py-2 text-sm outline-none focus:border-accent/60">' +
            "<option value=\"\">{{ t('field.select') }}</option>" +
            '<option v-for="o in def.options" :key="o.value" :value="o.value">{{ o.label || o.value }}</option>' +
            "</select>" +
            '<input v-else-if="kind === \'integer\'" type="number" step="1" :value="modelValue" @input="set($event.target.value)" class="w-full rounded-xl border border-line bg-ink/60 px-3 py-2 text-sm outline-none focus:border-accent/60">' +
            '<ArrayField v-else-if="kind === \'array\'" :model-value="modelValue" :variables="variables" :step-labels="stepLabels" @update:model-value="set"></ArrayField>' +
            '<TokenField v-else :model-value="modelValue" :variables="variables" :step-labels="stepLabels" :multiline="def.type === \'text\'" :placeholder="def.type === \'email\' ? t(\'field.emailPlaceholder\') : t(\'field.typeOrPick2\')" @update:model-value="set"></TokenField>' +
            "<p v-if=\"kind !== 'token' && kind !== 'array' && variables.length\" class=\"mt-1.5 text-[11px] text-zinc-600\">{{ t('field.directValue') }}</p>" +
            '<p v-if="def.description" class="mt-1.5 text-xs leading-relaxed text-zinc-500">{{ def.description }}</p>' +
            '<p v-if="def.options_source" class="mt-1 text-xs text-zinc-500">{{ t(\'field.optionsSource\', { op: def.options_source.operation_id }) }}</p>' +
            '<p v-if="error" class="mt-1.5 text-xs font-medium text-red-300">{{ error }}</p>' +
            "</div>",
    };

    /* ---------------- router ---------------- */
    function parseHash() {
        var h = (location.hash || "").replace(/^#/, "");
        if (!h || h === "/") return { name: "dashboard", params: {} };
        var parts = h.split("/").filter(Boolean);
        if (parts[0] === "login") return { name: "login", params: {} };
        if (parts[0] === "landing") return { name: "landing", params: {} };
        if (parts[0] === "connections" && parts[1])
            return { name: "connection", params: { id: parts[1] } };
        if (parts[0] === "connections")
            return { name: "connections", params: {} };
        if (parts[0] === "catalog") return { name: "catalog", params: {} };
        if (parts[0] === "workflows" && parts[1])
            return { name: "editor", params: { id: parts[1] } };
        if (parts[0] === "workflows") return { name: "workflows", params: {} };
        if (parts[0] === "executions" && parts[1])
            return { name: "execution", params: { id: parts[1] } };
        if (parts[0] === "executions")
            return { name: "executions", params: {} };
        if (parts[0] === "activity") return { name: "activity", params: {} };
        return { name: "dashboard", params: {} };
    }
    function hashFromPathname() {
        var p = location.pathname;
        var m;
        if (/\/app\/login$/.test(p)) return "#/login";
        if (/\/app\/landing$/.test(p)) return "#/landing";
        if ((m = /\/app\/workflows\/(\d+)\/editor$/.exec(p)))
            return "#/workflows/" + m[1];
        if ((m = /\/app\/connections\/(\d+)$/.exec(p)))
            return "#/connections/" + m[1];
        if ((m = /\/app\/executions\/(\d+)$/.exec(p)))
            return "#/executions/" + m[1];
        if (/\/app\/connections$/.test(p)) return "#/connections";
        if (/\/app\/catalog$/.test(p)) return "#/catalog";
        if (/\/app\/workflows$/.test(p)) return "#/workflows";
        if (/\/app\/executions$/.test(p)) return "#/executions";
        if (/\/app\/activity$/.test(p)) return "#/activity";
        return null;
    }
    function go(hash) {
        if (location.hash !== hash) location.hash = hash;
    }

    /* ---------------- shell + root app ---------------- */
    var NAV = [
        {
            name: "dashboard",
            labelKey: "nav.dashboard",
            hash: "#/",
            icon: "M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z",
        },
        {
            name: "workflows",
            labelKey: "nav.workflows",
            hash: "#/workflows",
            icon: "M6 3v12M6 15a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm12-9a3 3 0 1 0 0 6 3 3 0 0 0 0-6ZM18 9v3a3 3 0 0 1-3 3H9",
        },
        {
            name: "catalog",
            labelKey: "nav.catalog",
            hash: "#/catalog",
            icon: "M4 7h16M4 12h16M4 17h16",
        },
        {
            name: "connections",
            labelKey: "nav.connections",
            hash: "#/connections",
            icon: "M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1.5 1.5M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7L12.5 18.5",
        },
        {
            name: "executions",
            labelKey: "nav.executions",
            hash: "#/executions",
            icon: "M6 4l14 8-14 8z",
        },
        {
            name: "activity",
            labelKey: "nav.activity",
            hash: "#/activity",
            icon: "M8 9l-4 3 4 3M16 9l4 3-4 3M13 5l-2 14",
        },
    ];

    function mount() {
        var Pages = window.BKPages || {};
        var app = createApp({
            components: {
                LandingPage: Pages.landing,
                LoginPage: Pages.login,
                DashboardPage: Pages.dashboard,
                ConnectionsPage: Pages.connections,
                ConnectionPage: Pages.connection,
                CatalogPage: Pages.catalog,
                WorkflowsPage: Pages.workflows,
                EditorPage: Pages.editor,
                ExecutionsPage: Pages.executions,
                ExecutionPage: Pages.execution,
                ActivityPage: Pages.activity,
            },
            setup: function () {
                // Map path-style URLs (/app/login, /app/connections, ...) to
                // hash routes BEFORE the first render. Mapping in onMounted
                // let the dashboard mount and fire API calls on /app/login,
                // whose 401s then reload-looped the page.
                if (!location.hash) {
                    var mapped = hashFromPathname();
                    if (mapped)
                        history.replaceState(
                            null,
                            "",
                            "/app" + location.search + mapped,
                        );
                }
                var route = ref(parseHash());
                var user = ref(BrooklynApi.currentUser());
                function sync() {
                    route.value = parseHash();
                    user.value = BrooklynApi.currentUser();
                    if (
                        route.value.name !== "login" &&
                        route.value.name !== "landing" &&
                        !BrooklynApi.getToken()
                    ) {
                        go("#/landing");
                        return;
                    }
                    if (
                        route.value.name === "login" &&
                        BrooklynApi.getToken()
                    ) {
                        go("#/");
                        return;
                    }
                    window.scrollTo(0, 0);
                }
                onMounted(function () {
                    window.addEventListener("hashchange", sync);
                    sync();
                });
                function logout() {
                    BrooklynApi.post("/logout", {})
                        .catch(function () {})
                        .then(function () {
                            BrooklynApi.clearSession();
                            user.value = null;
                            go("#/login");
                        });
                }
                var navActive = function (n) {
                    if (n === "workflows")
                        return (
                            route.value.name === "workflows" ||
                            route.value.name === "editor"
                        );
                    if (n === "connections")
                        return (
                            route.value.name === "connections" ||
                            route.value.name === "connection"
                        );
                    if (n === "executions")
                        return (
                            route.value.name === "executions" ||
                            route.value.name === "execution"
                        );
                    return route.value.name === n;
                };
                return {
                    route: route,
                    user: user,
                    store: store,
                    NAV: NAV,
                    navActive: navActive,
                    logout: logout,
                    go: go,
                    settleConfirm: settleConfirm,
                    apiBase: BrooklynApi.apiBase,
                    LOGO_URL: LOGO_URL,
                    t: t,
                    langState: langState,
                    toggleLang: toggleLang,
                };
            },
            template:
                "<div>" +
                "<LandingPage v-if=\"route.name === 'landing'\"></LandingPage>" +
                "<LoginPage v-else-if=\"route.name === 'login'\"></LoginPage>" +
                '<div v-else class="flex min-h-screen">' +
                '<aside v-if="route.name !== \'editor\'" class="sticky top-0 hidden h-screen w-[248px] shrink-0 flex-col border-r border-line bg-panel/70 md:flex">' +
                '<div class="flex items-center gap-3 px-5 py-5">' +
                '<span class="logo-tile grid h-11 w-11 place-items-center overflow-hidden rounded-xl"><img :src="LOGO_URL" alt="BrooklynAI logo" class="brand-logo h-9 w-9"></span>' +
                '<span><span class="block text-[15px] font-bold leading-tight">BrooklynAI</span><span class="block text-[11px] text-zinc-500">{{ t(\'shell.tagline\') }}</span></span>' +
                "</div>" +
                '<nav class="flex-1 space-y-1 px-3">' +
                '<a v-for="n in NAV" :key="n.name" :href="n.hash" :class="[\'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium\', navActive(n.name) ? \'bg-accent/15 text-accent2\' : \'text-zinc-400 hover:bg-white/5 hover:text-zinc-100\']">' +
                '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path :d="n.icon"/></svg>{{ t(n.labelKey) }}' +
                "</a>" +
                "</nav>" +
                '<div class="border-t border-line px-5 py-4 text-[11px] leading-relaxed text-zinc-500">' +
                "API: <span class=\"font-mono text-zinc-400\">{{ apiBase || t('shell.notConfigured') }}</span><br>{{ t('shell.devConsole') }}<br>{{ t('shell.realApi') }}" +
                "<button type=\"button\" @click=\"toggleLang\" class=\"mt-3 w-full rounded-lg border border-line px-3 py-1.5 text-xs font-bold text-zinc-200 hover:bg-white/5\">{{ langState.lang === 'ar' ? 'English' : 'العربية' }}</button>" +
                "</div>" +
                "</aside>" +
                '<div class="min-w-0 flex-1">' +
                '<header v-if="route.name !== \'editor\'" class="sticky top-0 z-30 flex items-center gap-3 border-b border-line bg-ink/85 px-4 py-3 backdrop-blur md:px-7">' +
                '<span class="logo-tile grid h-9 w-9 place-items-center overflow-hidden rounded-lg md:hidden"><img :src="LOGO_URL" alt="BrooklynAI logo" class="brand-logo h-7 w-7"></span>' +
                '<nav class="flex gap-1 overflow-x-auto md:hidden">' +
                '<a v-for="n in NAV" :key="n.name" :href="n.hash" :class="[\'whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs font-medium\', navActive(n.name) ? \'bg-accent/15 text-accent2\' : \'text-zinc-400\']">{{ t(n.labelKey) }}</a>' +
                "</nav>" +
                '<div class="flex-1"></div>' +
                '<div class="flex items-center gap-2.5">' +
                "<span class=\"grid h-8 w-8 place-items-center rounded-full bg-accent/20 text-sm font-bold text-accent2\">{{ user && user.name ? user.name.trim().charAt(0).toUpperCase() : '?' }}</span>" +
                "<span class=\"hidden text-sm text-zinc-300 sm:block\">{{ user ? (user.name || user.email) : t('shell.notSignedIn') }}</span>" +
                "<button type=\"button\" @click=\"toggleLang\" class=\"rounded-lg border border-line px-3 py-1.5 text-xs font-bold text-zinc-200 hover:bg-white/5\">{{ langState.lang === 'ar' ? 'English' : 'العربية' }}</button>" +
                '<button type="button" @click="logout" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-zinc-300 hover:bg-white/5">{{ t(\'shell.logout\') }}</button>' +
                "</div>" +
                "</header>" +
                "<main :class=\"route.name === 'editor' ? '' : 'mx-auto w-full max-w-6xl px-4 py-6 md:px-7'\">" +
                "<DashboardPage v-if=\"route.name === 'dashboard'\"></DashboardPage>" +
                "<ConnectionsPage v-else-if=\"route.name === 'connections'\"></ConnectionsPage>" +
                '<ConnectionPage v-else-if="route.name === \'connection\'" :id="route.params.id" :key="route.params.id"></ConnectionPage>' +
                "<CatalogPage v-else-if=\"route.name === 'catalog'\"></CatalogPage>" +
                "<WorkflowsPage v-else-if=\"route.name === 'workflows'\"></WorkflowsPage>" +
                '<EditorPage v-else-if="route.name === \'editor\'" :id="route.params.id" :key="route.params.id"></EditorPage>' +
                "<ExecutionsPage v-else-if=\"route.name === 'executions'\"></ExecutionsPage>" +
                '<ExecutionPage v-else-if="route.name === \'execution\'" :id="route.params.id" :key="route.params.id"></ExecutionPage>' +
                "<ActivityPage v-else-if=\"route.name === 'activity'\"></ActivityPage>" +
                "</main>" +
                "</div>" +
                "</div>" +
                '<div class="toast-wrap pointer-events-none fixed bottom-5 right-5 z-[60] flex w-[360px] max-w-[92vw] flex-col gap-2">' +
                "<div v-for=\"t in store.toasts\" :key=\"t.id\" :class=\"['toast-in pointer-events-auto rounded-xl border px-4 py-3 text-sm shadow-pop', t.kind === 'error' ? 'border-red-500/40 bg-red-950/90 text-red-100' : t.kind === 'success' ? 'border-emerald-500/40 bg-emerald-950/90 text-emerald-100' : 'border-line bg-panel2 text-zinc-100']\">{{ t.msg }}</div>" +
                "</div>" +
                '<div v-if="store.confirm" class="fixed inset-0 z-[70] grid place-items-center bg-black/60 p-4" @click.self="settleConfirm(false)">' +
                '<div class="pop-in w-full max-w-md rounded-2xl border border-line bg-panel2 p-5 shadow-pop">' +
                '<h3 class="text-base font-bold">{{ store.confirm.title }}</h3>' +
                '<p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ store.confirm.body }}</p>' +
                '<div class="mt-5 flex justify-end gap-2">' +
                '<button type="button" @click="settleConfirm(false)" class="rounded-xl border border-line px-4 py-2 text-sm font-semibold hover:bg-white/5">{{ t(\'common.cancel\') }}</button>' +
                "<button type=\"button\" @click=\"settleConfirm(true)\" :class=\"['rounded-xl px-4 py-2 text-sm font-bold text-white', store.confirm.danger ? 'bg-red-500 hover:bg-red-400' : 'bg-accent hover:bg-accent/85']\">{{ store.confirm.okLabel }}</button>" +
                "</div>" +
                "</div>" +
                "</div>" +
                "</div>",
        });
        app.mount("#app");
    }

    /* ---------------- Session data caches ----------------
     The catalog is static per deploy and connections change only on
     connect/reconnect/disconnect, so refetching them on every page
     and every editor reload is pure latency. These helpers fetch
     once per session and share the in-flight promise. */
    function unwrap(res) {
        return res && res.data !== undefined ? res.data : res;
    }
    var catalogPromise = null;
    function fetchCatalog(force) {
        if (!catalogPromise || force) {
            catalogPromise = BrooklynApi.get("/catalog")
                .then(function (res) {
                    return (unwrap(res) && unwrap(res).integrations) || [];
                })
                .catch(function (err) {
                    catalogPromise = null;
                    throw err;
                });
        }
        return catalogPromise;
    }
    var connectionsPromise = null;
    function fetchConnections(force) {
        if (!connectionsPromise || force) {
            connectionsPromise = BrooklynApi.get("/connections")
                .then(function (res) {
                    return unwrap(res) || [];
                })
                .catch(function (err) {
                    connectionsPromise = null;
                    throw err;
                });
        }
        return connectionsPromise;
    }
    function invalidateConnections() {
        connectionsPromise = null;
    }

    /* ---------------- RouteLoader ----------------
     Brooklyn route-map loader: logo tile, animated route track with
     stations, and honest stage states (pending/active/done) driven
     by the real requests. */
    var RouteLoader = {
        props: {
            title: { type: String, default: "" },
            stages: {
                type: Array,
                default: function () {
                    return [];
                },
            },
        },
        computed: {
            doneCount: function () {
                return this.stages.filter(function (st) {
                    return st.state === "done";
                }).length;
            },
            pct: function () {
                return this.stages.length
                    ? Math.round((this.doneCount / this.stages.length) * 100)
                    : 0;
            },
        },
        template:
            '<div class="route-loader" role="status" aria-live="polite">' +
            '<div class="rl-logo"><img :src="LOGO_URL" alt="BrooklynAI logo"></div>' +
            "<div class=\"rl-title\">{{ title || t('common.loading') }}</div>" +
            '<div class="rl-track" aria-hidden="true">' +
            '<span class="rl-line"></span><span class="rl-fill" :style="{ width: pct + \'%\' }"></span><span class="rl-dot"></span>' +
            '<span v-for="(st, i) in stages" :key="st.key" :class="[\'rl-station\', st.state]" :style="{ left: (stages.length > 1 ? (i / (stages.length - 1)) * 100 : 50) + \'%\' }"></span>' +
            "</div>" +
            '<ul v-if="stages.length" class="rl-stages">' +
            '<li v-for="st in stages" :key="st.key" :class="[\'rl-stage\', st.state]">' +
            '<span class="rl-mark"><svg v-if="st.state === \'done\'" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2"><path d="m4 12.5 5 5L20 6.5"/></svg><span v-else-if="st.state === \'active\'" class="spin"></span><span v-else class="rl-pending-dot"></span></span>' +
            "<span>{{ st.labelKey ? t(st.labelKey) : st.label }}</span>" +
            "</li>" +
            "</ul>" +
            "</div>",
        data: function () {
            return { LOGO_URL: LOGO_URL, t: t };
        },
    };

    window.BK = {
        toast: toast,
        confirmDialog: confirmDialog,
        startConnect: startConnect,
        go: go,
        fmtDate: fmtDate,
        fmtTime: fmtTime,
        statusClass: statusClass,
        statusLabel: statusLabel,
        t: t,
        setLang: setLang,
        getLang: getLang,
        toggleLang: toggleLang,
        langState: langState,
        capabilityLabel: capabilityLabel,
        igMeta: igMeta,
        igByKey: igByKey,
        igName: igName,
        nodeLabel: nodeLabel,
        nodeDef: nodeDef,
        capableConnections: capableConnections,
        hasDriveConnection: hasDriveConnection,
        clone: clone,
        draftFromConfig: draftFromConfig,
        configFromDraft: configFromDraft,
        friendlyLabel: friendlyLabel,
        humanizePath: humanizePath,
        varInsertable: varInsertable,
        groupVariables: groupVariables,
        LOGO_URL: LOGO_URL,
        insertIntoActiveTokenField: insertIntoActiveTokenField,
        fetchCatalog: fetchCatalog,
        fetchConnections: fetchConnections,
        invalidateConnections: invalidateConnections,
        components: {
            TokenField: TokenField,
            ArrayField: ArrayField,
            VarPicker: VarPicker,
            VariablesPanel: VariablesPanel,
            FieldInput: FieldInput,
            ConnGuard: ConnGuard,
            RouteLoader: RouteLoader,
        },
    };
    window.BKPages = window.BKPages || {};
    document.addEventListener("DOMContentLoaded", mount);
})();
