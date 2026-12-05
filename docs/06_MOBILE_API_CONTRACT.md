# BrooklynAi — Mobile App Implementation Guide

This file tells you exactly what to build.
Follow the steps in order.
Copy the request blocks exactly as written.
Do not invent fields. Do not invent endpoints.

> **Status box — read once:** The APIs are built and checked against the backend code. A sample test run passed on 2026-12-01. The final live test is still pending (planned Saturday). If a response on staging looks different from this file, stop and ask the backend team. Do not guess.

---

## 0. Read this first — 10 rules

**Rule 1 — Base URL.**
Every URL in this file starts with `{BASE_URL}`.
`{BASE_URL}` means the server address, for example `https://staging.example.com`.
Ask the backend team for the real value. Do not hardcode a guess.

**Rule 2 — Send these headers on every request.**

Copy-paste block (requests with a body):

```http
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

Copy-paste block (requests with no body, e.g. GET):

```http
Authorization: Bearer {token}
Accept: application/json
```

- `{token}` = the value of `data.token` from the Login response (Request #2).
- Save the token in secure storage on the device after login.
- Send the same token on every request until logout.
- Public requests (Register, Login, Forgot password, Reset password) do NOT send the `Authorization` line. Each Request card says if it is public.

**Rule 3 — The mobile header. Do not forget it.**
Three requests also need this extra header line:

```http
X-Client-Platform: mobile
```

The three requests are: Connect Google (Request #19), Reconnect (Request #21), Picker start (Request #23).
If you forget this header, the server treats the app like a website.
The Google page then redirects to a web page, not back into the app.
The user gets stuck in the browser. This is the number one mobile bug. Check it first.

**Rule 4 — All bodies are JSON.**
Send JSON text. Read JSON text.
One exception only: Request #67 (Docs PDF) returns a PDF file, not JSON.

**Rule 5 — IDs come from responses. Never type an ID by hand.**
Example: `{workflow_id}` in a URL means "the `data.id` value from the Create flow response (Request #32)".
Every placeholder in this file says where its value comes from.
If you do not have the value, you missed an earlier step. Go back.

**Rule 6 — Empty object means `{}`.**
When a body field is an empty object, send `{}`.
Never send `[]` instead. The server will reject it.

**Rule 7 — Check the HTTP status AND the body.**
Status `200` does not always mean success.
Picker responses can return `200` with `"status": "failed"` in the body.
Always read the body fields this file tells you to read.

**Rule 8 — Error `401` anywhere means: token is dead.**
Do this, in order:
1. Delete the saved token from the device.
2. Go to the Login screen.
3. Show the message: "Your session expired. Please log in again."
Do this for every `401`, on every screen. No exceptions.

**Rule 9 — Error `429` means: slow down.**
Read the `Retry-After` response header. It is a number of seconds.
Disable the button for that many seconds.
Show the message: "Too many attempts. Please wait and try again."

**Rule 10 — Error `422` means: a field is wrong.**
The body contains `errors`. Example: `"errors": { "email": ["The email field is required."] }`.
Show each message under its field on the screen.
Show the first message of each field only.

Other error rules used in this file:

- `404` → show: "Not found. It may have been deleted." Then reload the current list.
- `409` with `not_implemented` → show: "This feature is not available yet." Then reload the catalog (Request #16).
- `500` → show: "Something went wrong on the server. Please try again."
- No internet / timeout → show: "No connection. Check your internet and tap Retry." Show a Retry button that sends the same request again.

---

## 1. Words used in this file

| Word | Meaning (one line) |
|---|---|
| Token | A secret text from Login. It proves who the user is. Sent in the `Authorization` header. |
| Connection | One linked Google account. It has an `id`, an email, and a list of capabilities. |
| Capability | One thing a connection is allowed to do: `gmail`, `drive`, `sheets`, or `forms`. |
| Workflow / Flow | One automation the user builds. "Flow" in the app = "workflow" in the API. Same thing. |
| Trigger | The event that starts a flow. Example: "New Form Response". |
| Step / Action | One job inside a flow. Example: "Send Email". "Step" and "action" mean the same node. |
| Execution | One run of a flow. It has a status and a list of step results. |
| Picker | Google's file-choosing page. The user picks a file, form, sheet, or folder there. |
| Deeplink | A link like `brooklynai://...` that opens your app from the browser. |
| Draft | Flow status: saved, not running automatically. |
| Active | Flow status: running automatically when the trigger event happens. |
| Paused | Flow status: saved, automatic runs are stopped. |
| Catalog | The server's list of all apps, triggers, and actions. The app renders from it. Never hardcode it. |
| Template | Text like `{{ trigger.output.email }}`. The server replaces it with a real value at run time. |
| Variable | One value you can insert into a field, e.g. `trigger.output.email`. Comes from Request #42. |
| Poll | The server checks Google every few minutes for new events. Results are not instant. |

Placeholders used in URLs and bodies:

| Placeholder | Where the value comes from |
|---|---|
| `{BASE_URL}` | Ask the backend team. |
| `{token}` | Login response (Request #2), field `data.token`. |
| `{workflow_id}` | Create flow response (Request #32), field `data.id`. Or the `id` of the tapped flow card. |
| `{connection_id}` | Connections list (Request #17), field `data[].id`. |
| `{trigger_row_id}` | Get flow response (Request #33), field `data.trigger.id`. |
| `{position}` | Step position number, starting at 1. From Get flow response, field `data.steps[].position`. |
| `{execution_id}` | Executions list (Request #49), field `data[].id`. Or the run response. |
| `{ticket}` | The Picker deeplink, query value `ticket`. |
| `{spreadsheet_id}` / `{documentId}` / `{eventId}` / `{propertyId}` | Google IDs (text, not numbers). From Picker attach (Request #26) or the direct list requests. |
| `{leadId}` | Facebook leads response (Request #13), field `id` of a lead. |

---

## 2. The whole app in 12 steps

**Step 1 — Log in.**
You are on the Login screen.
The user types email and password and taps "Login".
You send Request #2.
You get back a token. Save it.
Next: go to Step 2.

**Step 2 — Load the Flows list.**
You are on the Flows screen.
When the screen opens, send Request #31 (flows), Request #16 (catalog), and Request #17 (connections).
You show the flow cards, the Total count, and the active count badge.
Next: Step 3 or Step 4.

**Step 3 — Connect Google.**
The user taps "Connect your apps", then taps the Gmail row.
You send Request #19 with `capability: "gmail"` and the mobile header.
You open the returned `redirect_url` in the browser.
The user approves on Google's page.
Your app receives the deeplink `brooklynai://connections/google?status=success`.
You send Request #17 again and show the connected account.
Repeat with `capability: "drive"` for Drive, Sheets, and Forms.
Next: Step 4.

**Step 4 — Create a flow.**
The user taps "+ Create new flow".
You ask for a name. You send Request #32.
You get back the new flow with `status: "draft"`.
Next: open the Editor screen (Step 5).

**Step 5 — Choose the trigger app.**
You are on the Editor screen.
The user taps the Trigger card "Choose an app".
You show the trigger list from the catalog (Request #16). Show only triggers with `executable: true`.
The user taps one trigger, e.g. "New Form Response".
Next: Step 6.

**Step 6 — Configure the trigger.**
You show the trigger form. The fields come from the catalog.
If a field has a `picker` block, show a "Select" button. Never a text box. Use the Picker recipe (Section 5.2).
The user picks a connection from the list (Request #17). Show only connections whose `capabilities` list contains the trigger's capability.
The user taps Save. You send Request #35.
Next: Step 7.

**Step 7 — Add an action.**
The user taps "+ Add action".
You show the action list from the catalog. Show only actions with `executable: true`.
The user taps one action, e.g. "Send Email".
You send Request #37 with an empty `config` object `{}`.
Next: Step 8.

**Step 8 — Configure the action.**
You show the action form. Fields come from the catalog.
For text fields, show a "Pick a value" button.
When tapped, send Request #42 and show the variable list.
The user taps a variable. You insert `{{ path }}` into the field text.
The user taps Save. You send Request #38.
Repeat Steps 7–8 for more actions.
Next: Step 9.

**Step 9 — Validate.**
The user taps "Validate".
You send Request #43.
If `data.valid` is `true`, show: "This flow is ready."
If `false`, show every error in `data.errors` as a list. The user fixes them. Then validate again.
Next: Step 10.

**Step 10 — Test.**
The user taps "Test".
You send Request #47 (preview). You show the preview values and warnings.
The user taps "Run test". You send Request #48.
You show the execution result.
Next: Step 11.

**Step 11 — Activate.**
The user taps "Activate".
You send Request #44.
The flow status becomes `active`. The server now runs it automatically.
Next: Step 12.

**Step 12 — History.**
The user taps the clock (History) icon.
You send Request #49. You show one card per execution.
The user taps a card. You send Request #50.
You show the trigger data and one card per step with its result.
Done. The journey ends here.

---

## 3. Screens

Screens are in journey order.
Screens with a screenshot show the real app screen.
Screens without a screenshot say so. Build them as described in words.

### Screen 1 — Login

No screenshot — build as described.
Layout: app logo at top. Email field. Password field. "Login" button (full width). Below it: "Forgot password?" link. Below it: "Create account" link.

**When this screen opens:** send nothing.

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| Login | 1. Check email is not empty. If empty, show under the field: "Email is required." Stop. 2. Check password is not empty. If empty, show: "Password is required." Stop. 3. Send Request #2. 4. On success: save `data.token`. Save `data.user`. Go to the Flows screen. |
| Forgot password? | Open the Forgot password screen (Screen 3). Send nothing yet. |
| Create account | Open the Register screen (Screen 2). Send nothing yet. |

**Request #2 (send this):**

```http
POST {BASE_URL}/api/login
Accept: application/json
Content-Type: application/json
```

Body (copy-paste; replace the two values with what the user typed):

```json
{ "email": "amr@example.com", "password": "secret123" }
```

**The response looks like this:**

```json
{
  "message": "Logged in successfully.",
  "data": {
    "token": "12|abc123tokenvalue",
    "user": { "id": 20, "name": "Amr", "email": "amr@example.com", "avatar": null, "has_bot_access": true, "access_expiry": "2027-01-01" }
  }
}
```

**Save these values:** `data.token` → secure storage. This is `{token}` for all later requests.

**If the request fails:**

| Status | Do this |
|---|---|
| `401` | Show under the password field: "Wrong email or password." Do not say which one is wrong. |
| `422` | Show `errors.email` / `errors.password` messages under their fields. |
| `429` | Disable the Login button for `Retry-After` seconds. Show: "Too many attempts. Please wait and try again." |
| No internet | Show: "No connection. Check your internet and tap Retry." |

Note: Do NOT add a "Login with Google" button. The backend Google login has no mobile return yet (see Request #8). Email + password only.

### Screen 2 — Register

No screenshot — build as described.
Layout: Name field. Email field. Password field. "Create account" button. "Already have an account? Log in" link.

**When this screen opens:** send nothing.

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| Create account | 1. Check name, email, password are not empty. Show "This field is required." under any empty field. Stop if any is empty. 2. Check password length is at least 8 characters. If shorter, show: "Password must be at least 8 characters." Stop. 3. Send Request #1. 4. On success: the response has NO token. Immediately send Request #2 with the same email and password. Save the token. Go to the Flows screen. |
| Log in link | Go back to the Login screen. |

**Request #1 (send this):**

```http
POST {BASE_URL}/api/register
Accept: application/json
Content-Type: application/json
```

Body: `access_expiry` is required by the backend. Send a date one year from today, format `YYYY-MM-DD`. Example for today 2026-12-03: `"2027-12-03"`. Ask the backend team if they want a different rule.

```json
{ "name": "Amr", "email": "amr@example.com", "password": "secret123", "access_expiry": "2027-12-03" }
```

**The response looks like this (status 201):**

```json
{ "message": "Registered successfully.", "data": { "id": 20, "name": "Amr", "email": "amr@example.com", "st_num": null, "access_expiry": "2027-12-03", "has_bot_access": true } }
```

**If the request fails:**

| Status | Do this |
|---|---|
| `422` | Show each `errors` message under its field. Duplicate email also returns `422` (message under `email`). |
| `429` | Show: "Too many attempts. Please wait and try again." |
| No internet | Show: "No connection. Check your internet and tap Retry." |

### Screen 3 — Forgot password, then Reset password

No screenshot — build as described.
Part A layout: Email field. "Send code" button.
Part B layout (after the code is sent): Code field (6 digits). New password field. "Reset password" button.

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| Send code | 1. Check email is not empty. 2. Send Request #6. 3. On success: show Part B. Show message: "If this email is registered, a code was sent." (Always show this exact message, even if the email does not exist. The server hides this on purpose.) |
| Reset password | 1. Check code and new password are not empty. 2. Check new password length is at least 6 characters. 3. Send Request #7. 4. On success: show "Password changed. Please log in." Go to the Login screen. |

**Request #6 (send this):**

```http
POST {BASE_URL}/api/password/forgot
Accept: application/json
Content-Type: application/json
```

```json
{ "email": "amr@example.com" }
```

**Request #7 (send this):**

```http
POST {BASE_URL}/api/password/reset
Accept: application/json
Content-Type: application/json
```

```json
{ "email": "amr@example.com", "code": "123456", "password": "newsecret123" }
```

**If the requests fail:**

| Status | Do this |
|---|---|
| `422` on Reset | Show: "This code is wrong or expired. Request a new code." |
| `429` | Show: "Too many attempts. Please wait and try again." The code is valid 15 minutes. Max 5 tries. |
| No internet | Show: "No connection. Check your internet and tap Retry." |


### Screen 4 — Flows list (home screen)

![Flows list, empty](mobile-ui/01-flows-list-empty.jpg)

![Flows list with one draft flow](mobile-ui/03-flows-list-draft.jpg)

**When this screen opens, send these three requests:**

1. Request #31 — the flows list.
2. Request #16 — the catalog. Save the whole response in memory. Later screens need it.
3. Request #17 — the connections. Save the whole response in memory.

**Request #31 (send this):**

```http
GET {BASE_URL}/api/workflows
Authorization: Bearer {token}
Accept: application/json
```

No body.

**The response looks like this:**

```json
{
  "message": "Workflows retrieved successfully.",
  "data": [
    { "id": 12, "name": "test", "description": "test", "status": "draft", "created_at": "2026-11-29T14:00:00+00:00", "updated_at": "2026-11-29T14:05:00+00:00", "deleted_at": null }
  ]
}
```

**Put these values on screen:**

| UI element | Value |
|---|---|
| "Total N" text | Count the items in `data`. N = that count. |
| "N active" badge | Count items where `status` is `"active"`. |
| Flow card title | `data[].name` |
| Flow card subtitle | `data[].description` |
| Flow card badge | `data[].status`: show "Draft", "Active", or "Paused". |
| Empty list | If `data` is `[]`, show: "No flows yet. Tap Create new flow to start." |

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| "+ Create new flow" (big blue button) | Open the Create flow dialog (Screen 7). Send nothing yet. |
| "Connect your apps" link | Open Screen 5. Send nothing new (catalog + connections are already loaded). |
| "Deleted" pill (top-right) | Open Screen 6 (Deleted flows). |
| Globe icon (top-right) | Change the app language. This is inside the app only. Send nothing. |
| Play icon on a flow card | Open the Editor for that flow, then start the Test flow (Section 5.3). Do NOT run anything directly from this icon. |
| Pencil icon on a flow card | Open the Editor for that flow (Screen 8). |
| Trash icon on a flow card | 1. Show a confirm dialog: "Delete this flow? You can restore it later from Deleted." Buttons: "Cancel" and "Delete". 2. If the user taps Delete, send Request #40 with that card's `id`. 3. On success, send Request #31 again and redraw the list. |
| Flow card itself (tap anywhere else) | Open the Editor for that flow (Screen 8). |
| Pull down to refresh | Send Requests #31, #16, #17 again. Redraw everything. |

**If the requests fail:**

| Status | Do this |
|---|---|
| `401` | Rule 8: delete token, go to Login, show "Your session expired. Please log in again." |
| `500` / no internet | Show: "Could not load your flows. Tap Retry." Retry button sends the three requests again. |

### Screen 5 — Choose a program / Connect your apps

![Choose a program and Connect your apps sheet](mobile-ui/02-choose-program-connect-apps.jpg)

This screen has two parts: the program list behind, and the "Connect your apps" sheet in front.

**When this screen opens:** send nothing new. Use the catalog (Request #16) and connections (Request #17) already loaded on Screen 4. If they are not loaded, send those two requests now.

**Put these values on screen:**

| UI element | Value |
|---|---|
| Program list rows | One row per item in catalog `data.integrations`. Row title = `name`. Row subtitle = `description`. |
| "Connected accounts" section | One row per item in connections `data`. Row title = `email`. Under it, show one chip per value in `capabilities` (e.g. "Gmail", "Drive"). |
| "No connected accounts" text | Show this text when connections `data` is `[]`. |
| "Reconnect" button on an account row | Show this button only when that connection has `needs_reauth: true`. Also show red text: "Reconnect needed". |

**Important — which programs to show:**
Show a program as tappable only when its catalog item has `executable: true`.
Today that is: Google Gmail, Google Drive, Google Sheets, Google Forms.
Hide Google Docs and Google Calendar, or show them greyed out with the text "Coming soon".
Hide Google Analytics the same way. Its catalog flag is wrong today; treat it as "Coming soon" until the backend team says otherwise.

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| Gmail row in the sheet | Start the Google connect recipe (Section 5.1) with capability `gmail`. |
| Google Drive row in the sheet | Start the Google connect recipe (Section 5.1) with capability `drive`. This one connection also covers Sheets and Forms. |
| A program row (e.g. Google Forms) | 1. Check connections: is there a connection whose `capabilities` contains this program's capability? 2. If NO: show message "Connect your Google account first." and open the Connect sheet. 3. If YES: go to Screen 7 (Create flow), then the Editor with this program's trigger list open. |
| "Reconnect" button | Start the Reconnect recipe (Section 5.1, part B) with that connection's `id`. |
| "Disconnect" (add this button on each account row) | 1. Show confirm dialog: "Disconnect this account? Flows using it will stop working." 2. If confirmed, send Request #22. 3. Send Request #17 again and redraw. |

**Fix the Gmail row text.** The screenshot says "Send, receive, and manage emails". That is wrong. The backend can only SEND email. Change the text to: "Send emails through Google Gmail."

**If the requests fail:**

| Status | Do this |
|---|---|
| `401` | Rule 8 (Login screen). |
| `422` on connect start | Show: "This app cannot be connected yet." (This means the capability value was wrong. Tell the backend team.) |
| No internet | Show: "No connection. Check your internet and tap Retry." |

### Screen 6 — Deleted flows

No screenshot — build as described.
Layout: same as the Flows list, but title "Deleted". Each card has a "Restore" button instead of play/edit/trash.

**When this screen opens, send this request:**

**Request #31 with the trashed flag (send this):**

```http
GET {BASE_URL}/api/workflows?trashed=true
Authorization: Bearer {token}
Accept: application/json
```

No body. The response shape is the same as Screen 4.

**Put these values on screen:** one card per item in `data`. Card title = `name`. Card subtitle = `description`.
If `data` is `[]`, show: "No deleted flows."

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| Restore | 1. Send Request #41 with that card's `id`. 2. On success, remove the card from this list. Show message: "Flow restored." |
| Back arrow | Go back to the Flows list. Send Request #31 again there. |

There is NO "delete forever" button. The backend has no permanent-delete endpoint. Do not add one.

**If the requests fail:**

| Status | Do this |
|---|---|
| `409` on Restore | Show: "This flow cannot be restored." Reload the list. |
| `404` on Restore | Show: "Not found. It may have been deleted." Reload the list. |
| `401` | Rule 8 (Login screen). |

### Screen 7 — Create flow dialog

No screenshot — build as described.
Layout: a dialog or small screen. One text field "Flow name". One optional text field "Description". Buttons: "Cancel" and "Create".

**When this screen opens:** send nothing.

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| Create | 1. Check name is not empty. If empty, show: "Flow name is required." Stop. 2. Check name length is 120 characters or less. 3. Send Request #32. 4. On success: save `data.id` as `{workflow_id}`. Open the Editor (Screen 8). |
| Cancel | Close the dialog. Send nothing. |

**Request #32 (send this):**

```http
POST {BASE_URL}/api/workflows
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

Body (`description` is optional; omit it if the user left it empty):

```json
{ "name": "T-Shirt orders", "description": "Form to Sheet and email" }
```

**The response looks like this (status 201):**

```json
{ "message": "Workflow created successfully.", "data": { "id": 12, "name": "T-Shirt orders", "description": "Form to Sheet and email", "status": "draft", "created_at": "2026-12-03T10:00:00+00:00", "updated_at": "2026-12-03T10:00:00+00:00", "deleted_at": null } }
```

**Save these values:** `data.id` → `{workflow_id}` for every Editor request.

**If the request fails:**

| Status | Do this |
|---|---|
| `422` | Show `errors.name` under the name field. |
| `401` | Rule 8 (Login screen). |
| No internet | Show: "No connection. Check your internet and tap Retry." |


### Screen 8 — Workflow editor

![Workflow editor](mobile-ui/04-workflow-editor.jpg)

**When this screen opens, send these two requests:**

1. Request #33 — the flow with its trigger and steps.
2. Request #27 — the picked-file labels for Picker fields.

**Request #33 (send this):**

```http
GET {BASE_URL}/api/workflows/{workflow_id}
Authorization: Bearer {token}
Accept: application/json
```

`{workflow_id}` = the `id` of the flow the user opened.

**The response looks like this:**

```json
{
  "message": "Workflow retrieved successfully.",
  "data": {
    "id": 12, "name": "test", "description": "test", "status": "draft",
    "trigger": { "id": 5, "integration_key": "google.forms", "trigger_key": "new_form_response", "connection_id": 7, "strategy": "poll", "config": { "form_id": "1AbC..." }, "interval_minutes": 5 },
    "steps": [
      { "id": 21, "position": 1, "integration_key": "google.gmail", "action_key": "send_email", "connection_id": 7, "config": { "to": "{{ trigger.output.email }}", "subject": "Thanks", "body": "Hi" } }
    ]
  }
}
```

`data.trigger` is `null` when no trigger is set yet. `data.steps` is `[]` when there are no steps yet.

**Request #27 (send this):**

```http
GET {BASE_URL}/api/workflows/{workflow_id}/picker-resources
Authorization: Bearer {token}
Accept: application/json
```

Use its response to label Picker fields with file names. Example: a field with `"resource": { "name": "T-Shirt Sign Up" }` shows the text "T-Shirt Sign Up" on the field. If `resource` is `null`, show "Not selected yet". If `resource` contains `"error": "resource_unavailable"`, show "File unavailable".

**Put these values on screen:**

| UI element | Value |
|---|---|
| Top bar title | `data.name` |
| Status badge (top-right) | `data.status`: "Draft", "Active", or "Paused". |
| Trigger card | If `data.trigger` is `null`: show "+ Trigger / Choose an app". Else: show the trigger `label` from the catalog (find the catalog trigger where `trigger_key` equals `data.trigger.trigger_key`). |
| Step cards | One card per item in `data.steps`, in `position` order. Card title = catalog action `label` for `action_key`. |
| "+ Add action" button | Always visible under the last card. |

**Buttons you must ADD to this screen (they are missing in the screenshot):**
Add three buttons in the top bar or bottom bar: "Validate", "Activate" (or "Pause" when status is `active`), and keep "Test".

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| Trigger card | Open the Trigger config screen (Screen 9). |
| "+ Add action" | 1. Show the action list from the catalog (only `executable: true`). 2. User taps an action. 3. Send Request #37 with that `integration_key` and `action_key`, `config: {}`. 4. On success, send Request #33 again. 5. Open the Step config screen (Screen 10) for the new step's `position`. |
| A step card | Open the Step config screen (Screen 10) for that `position`. |
| Delete icon on a step card (add this) | 1. Confirm dialog: "Delete this step?" 2. Send Request #39 with that `position`. 3. Send Request #33 again and redraw. Note: positions do not renumber. A gap is normal. Do not "fix" it. |
| "Validate" | Send Request #43. Show the result on Screen 11. |
| "Activate" (when status is draft or paused) | 1. First send Request #43. 2. If `data.valid` is `false`, show Screen 11 and stop. 3. If `true`, send Request #44. 4. On success, set the badge to "Active". Show: "Flow is live." |
| "Pause" (when status is active) | Send Request #45. On success, set the badge to "Paused". Show: "Flow paused." |
| "Test" | Start the Test flow (Section 5.3). |
| Clock (History) icon | Open the History screen (Screen 13). |
| Back arrow | Go to the Flows list. Send Request #31 there. |

**If the requests fail:**

| Status | Do this |
|---|---|
| `404` | Show: "Not found. It may have been deleted." Go back to the Flows list. |
| `409` on Activate | The flow is not valid. Send Request #43 and show Screen 11 with the errors. |
| `409` on Add action (`not_implemented`) | Show: "This feature is not available yet." Send Request #16 again (your catalog is old). Hide that action. |
| `401` | Rule 8 (Login screen). |

### Screen 9 — Trigger config

No screenshot — build as described.
Layout: top section "Choose an app": list of trigger apps from the catalog. After the user picks a trigger: a form with the trigger's fields. A "Connection" dropdown. A "Check every" interval picker with 4 choices: 5 min, 10 min, 1 hour, 1 day. A "Save trigger" button. A "Remove trigger" button (only when a trigger already exists).

**When this screen opens:** send nothing new. Use the catalog and connections already loaded.

**Put these values on screen:**

| UI element | Value |
|---|---|
| Trigger app list | From catalog: for each integration, its `triggers` where `executable: true`. Row title = trigger `label`. Row subtitle = integration `name`. |
| Form fields | From the chosen trigger's `config` object in the catalog. One field per key. Label = `label`. If the field has a `picker` block, show a "Select" button (Picker recipe, Section 5.2). Else show a text field. |
| Connection dropdown | Connections whose `capabilities` contains the trigger's `capability`. Row text = connection `email`. If the list is empty, show: "No connected account for this app." and a "Connect" button that starts Section 5.1. |
| Interval choices | 5 → `interval_minutes: 5`. 10 → `10`. 1 hour → `60`. 1 day → `1440`. Default selected: 5. |

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| A trigger row | Show that trigger's form (fields above). |
| "Select" on a Picker field | Run the Picker recipe (Section 5.2). After attach succeeds, the field shows the file name. The field value is saved by the attach call itself. Still tap Save after, to save the rest of the form. |
| "Save trigger" | 1. Check every required field is filled. If a required Picker field is empty, show: "Please select a file first." Stop. 2. Send Request #35. 3. On success, go back to the Editor. Send Request #33 there. |
| "Remove trigger" | 1. Confirm dialog: "Remove this trigger?" 2. Send Request #36. 3. Go back to the Editor. Send Request #33 there. |

**Request #35 (send this on Save):**

```http
PUT {BASE_URL}/api/workflows/{workflow_id}/trigger
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

Body example (Forms trigger). `config` keys = the catalog field keys. Picker field values = the resource `id` from the Picker attach response (Request #26):

```json
{ "integration_key": "google.forms", "trigger_key": "new_form_response", "connection_id": 7, "interval_minutes": 5, "config": { "form_id": "1AbC..." } }
```

For Drive folder triggers, `config` must contain `folder_id`. Same rule: value comes from Picker attach.

**If the request fails:**

| Status | Do this |
|---|---|
| `422` | Show each `errors` message under its field. |
| `409` (`not_implemented`) | Show: "This feature is not available yet." Reload catalog (Request #16). |
| `404` | Show: "Not found. It may have been deleted." Go to Flows list. |

### Screen 10 — Step (action) config

No screenshot — build as described.
Layout: action title at top. A "Connection" dropdown. One field per catalog `config` key. Each text field has a "Pick a value" button under it. A "Save" button. A "Delete step" button.

**When this screen opens, send this request:**

**Request #42 (send this):**

```http
GET {BASE_URL}/api/workflows/{workflow_id}/variables?for_step={position}
Authorization: Bearer {token}
Accept: application/json
```

`{position}` = the position of the step being edited (1, 2, 3...). This returns only values from the trigger and earlier steps. Save the response. The "Pick a value" sheet uses it.

**The response looks like this:**

```json
{
  "data": {
    "workflow_id": 12, "for_step": 1,
    "variables": [
      { "path": "trigger.output.email", "label": "Email (normalized)", "type": "string", "availability": "optional", "description": "Email of the respondent." },
      { "path": "trigger.output.name", "label": "Name (normalized)", "type": "string", "availability": "optional", "description": "Name of the respondent." },
      { "path": "trigger.response_id", "label": "Response ID", "type": "string", "availability": "guaranteed", "description": "Unique response id." }
    ]
  }
}
```

Note: this response has NO `message` field. That is normal.

**Put these values on screen:**

| UI element | Value |
|---|---|
| Field list | One field per key in the catalog action's `config`. Label = `label`. Required fields show a red `*`. |
| Field starting value | From Get flow (Request #33): `data.steps[position-1].config[<key>]`. Show the text exactly as saved, including `{{ ... }}` templates. |
| Connection dropdown | Connections whose `capabilities` contains the action's `capability`. Selected = the step's `connection_id`. |
| "Pick a value" sheet rows | One row per item in variables `data.variables`. Row title = `label`. If `availability` is `"optional"`, add small text: "may be empty". |
| Picker fields | Fields with a `picker` block show a "Select" button and the file name from Request #27. |

**Field types — build each type like this:**

| Catalog `type` | Build this control |
|---|---|
| `string` | One-line text field + "Pick a value" button. |
| `text` | Multi-line text field + "Pick a value" button. |
| `email` | One-line text field + "Pick a value" button. |
| `integer` | Number field. No "Pick a value" button. |
| `boolean` | Switch (on/off). No "Pick a value" button. |
| `select` | Dropdown. Choices from the field's `options` list (`value` is sent, `label` is shown). |

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| "Pick a value" | 1. Open the variables sheet (rows above). 2. User taps a row. 3. Insert the text `{{ <path> }}` at the cursor in that field. Example: path `trigger.output.email` inserts `{{ trigger.output.email }}`. 4. Close the sheet. Send nothing yet. |
| A variable row with `type` = `object` or `array` | Show it greyed out. Do not insert it. Under it show: "This value cannot be placed inside text." |
| "Select" on a Picker field | Run the Picker recipe (Section 5.2) with `node_type: "action"` and `node_id` = this step's `position`. |
| "Save" | 1. Check required fields are not empty. Show "This field is required." under empty ones. Stop if any. 2. Send Request #38. 3. On success, go back to the Editor. Send Request #33 there. |
| "Delete step" | Confirm dialog, then Request #39, then back to Editor. |

**Request #38 (send this on Save):**

```http
PUT {BASE_URL}/api/workflows/{workflow_id}/steps/{position}
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

Body example (Gmail Send Email step). Send ALL fields, even unchanged ones. This request replaces the whole step:

```json
{ "integration_key": "google.gmail", "action_key": "send_email", "connection_id": 7, "config": { "to": "{{ trigger.output.email }}", "subject": "Thanks for signing up", "body": "Hi {{ trigger.output.name }}, your registration is confirmed.", "is_html": false } }
```

Gmail fields: `to` (required), `subject` (required), `body` (required), `cc` (optional), `bcc` (optional), `is_html` (optional switch, default on).

Warning to show the user: if `to` contains only `{{ trigger.output.email }}` and that variable is `optional`, add small text under the field: "This value may be empty. If it is empty, the email will fail."

**If the request fails:**

| Status | Do this |
|---|---|
| `422` | Show each `errors` message under its field. A template error means the `{{ ... }}` text is wrong. Show: "Check the inserted values. Use the Pick a value button." |
| `409` (`not_implemented`) | Show: "This feature is not available yet." Reload catalog. |
| `404` | Show: "Not found. It may have been deleted." Go to Flows list. |

### Screen 11 — Validate result

No screenshot — build as described. This can be a dialog or a small screen.
Layout: title "Check result". If valid: green check + text "This flow is ready." + "Activate" button + "Close" button. If not valid: list of errors + "Close" button.

**When this screen opens:** it already has the Request #43 response. Send nothing.

**Put these values on screen:**

| UI element | Value |
|---|---|
| Valid state | `data.valid` is `true`. |
| Error rows | One row per item in `data.errors`. Row text = `message`. Small text above it: `location` translated: `"trigger"` → "Trigger", `"step:1"` → "Step 1", `"step:2"` → "Step 2", and so on. |

**Error codes → exact text to show the user:**

| `code` | Show this text |
|---|---|
| `missing_trigger` | "Choose a trigger first." |
| `missing_required_field` | "A required field is empty: " + the server `message`. |
| `missing_connection` | "Choose a connected account." |
| `connection_not_found_or_not_owned` | "The chosen account is not available. Choose another account." |
| `missing_scopes` | "This account needs more permission. Reconnect it." |
| `unsupported_capability` | "This account cannot do this step. Choose another account." |
| `invalid_template` | "An inserted value is wrong. Re-pick it with the Pick a value button." |
| `not_implemented` | "This feature is not available yet." |
| `unknown_integration` / `unknown_trigger` / `unknown_action` | "This item is no longer available. Reload and choose again." |
| `incompatible_trigger` | "This trigger does not work with the steps. Change the trigger or the steps." |
| Any other code | Show the server `message` text as-is. |

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| "Activate" (valid state only) | Send Request #44. On success close this screen, set Editor badge to "Active", show "Flow is live." |
| "Close" | Close. Go back to the Editor. Send nothing. |
| An error row | Go to the Editor and open the node named in `location` (Trigger screen or that Step config screen). |

### Screen 12 — Test (preview, then run)

No screenshot — build as described.
Layout, part 1 (choose + preview): title "Test flow". Three radio choices: "Latest real data", "Sample data", "Custom data". A "Preview" button. Under it: preview area. A "Run test" button (disabled until preview succeeds).
Layout, part 2 (result): after Run, show the execution result (same layout as Screen 14).

**When this screen opens:** send nothing. Default radio choice: "Sample data" (safest).

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| "Preview" | 1. Read the selected radio: Latest → `mode: "latest"`. Sample → `mode: "sample"`. Custom → `mode: "custom"` and show a JSON text box for `payload`. 2. Send Request #47. 3. Show the preview (values below). 4. Enable "Run test". |
| "Run test" | 1. If mode is Latest, first show a warning dialog: "Running with Latest data will really send emails and write files using the newest real response. Continue?" Buttons: "Cancel" and "Run". Only continue if the user taps Run. 2. Send Request #48. 3. Show the result (part 2). |
| "Close" | Close. Go back to the Editor. |

**Put these preview values on screen (from Request #47 response):**

| UI element | Value |
|---|---|
| "Trigger data" box | `data.payload`, shown as readable JSON text. |
| One box per step | `data.steps[]`: title "Step {position}". Body: `resolved_config` as readable text. |
| Warning rows | One row per item in `data.warnings` and per-step `warnings`. Text by code: `empty_value` → "A value is empty." `unresolved_variable` → "A value could not be filled." `step_output_pending` → "This value comes from an earlier step and will fill during the run." `invalid_template` → "An inserted value is wrong." |
| If `resolved_config` is `null` for a step | Show red text: "This step could not be prepared. Fix its fields and preview again." Disable "Run test". |

**Request #47 (send this on Preview):**

```http
POST {BASE_URL}/api/workflows/{workflow_id}/test-run/preview
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

Body (Sample): `{ "mode": "sample" }`
Body (Latest): `{ "mode": "latest" }`
Body (Custom): `{ "mode": "custom", "payload": { "email": "a@b.com" } }` — `payload` is what the user typed in the JSON box. Check it is valid JSON before sending. If not valid JSON, show: "Custom data must be valid JSON." and stop.

**Request #48 (send this on Run test):** same URL pattern with `/test-run`, same headers, same body as the preview.

**The run response looks like this (status 201):**

```json
{ "message": "Test run completed.", "data": { "execution": { "id": 9, "status": "completed", "trigger_source": "test", "steps": [] }, "test": { "mode": "sample" } } }
```

Show the result from `data.execution` exactly like Screen 14.

**If the requests fail:**

| Status / code | Do this |
|---|---|
| `422` `test_requires_trigger` | Show: "Choose a trigger first." Go to Trigger config. |
| `422` `test_requires_steps` | Show: "Add at least one action first." |
| `422` `test_trigger_incomplete` | Show: "The trigger is missing a selected file." Open Trigger config. The missing field name is in `context.field`. |
| `422` `test_data_unavailable` or `test_latest_unsupported` | Show: "No real data yet. Try Sample data." Switch the radio to Sample. |
| `403` `credentials_unavailable` | Show: "The connected account cannot be used. Reconnect it." |
| `409` | Show: "A run is already in progress. Wait a moment and try again." |

### Screen 13 — History list

![History list](mobile-ui/06-history-list.jpg)

**When this screen opens, send this request:**

**Request #49 (send this):**

```http
GET {BASE_URL}/api/workflows/{workflow_id}/executions?limit=50
Authorization: Bearer {token}
Accept: application/json
```

**The response looks like this:**

```json
{ "message": "Executions retrieved successfully.", "data": [ { "id": 9, "workflow_id": 12, "status": "completed", "trigger_source": "manual", "started_at": "2026-11-29T14:19:00+00:00", "finished_at": "2026-11-29T14:19:00+00:00", "steps": [] } ] }
```

**Put these values on screen:**

| UI element | Value |
|---|---|
| Card title | From `trigger_source`: `manual` → "Manual". `test` → "Test". `poll` → "Automatic". `schedule` → "Scheduled". |
| Card badge | From `status`: `completed` → "Succeeded" (green). `failed` → "Failed" (red). `running` → "Running" (blue). `pending` → "Waiting" (grey). |
| Card date | `started_at`, formatted like "Nov 29, 2026 · 4:19 PM" in device time. |
| Card duration | Compute: `finished_at` minus `started_at`. Show like "Duration · 5 s". If `finished_at` is `null`, show "Duration · —". |
| Empty list | If `data` is `[]`, show: "No runs yet." |

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| A history card | Open Screen 14 with that card's `id` as `{execution_id}`. |
| Pull down to refresh | Send Request #49 again. |
| Back arrow | Go back to the Editor. |

Note: "Manual" here is NOT a trigger. It means the run was started by the Execute request. Do not offer "Manual" in the trigger picker.

### Screen 14 — Execution detail

![Execution detail](mobile-ui/05-execution-detail.jpg)

**When this screen opens, send this request:**

**Request #50 (send this):**

```http
GET {BASE_URL}/api/executions/{execution_id}
Authorization: Bearer {token}
Accept: application/json
```

**The response looks like this:**

```json
{
  "message": "Execution retrieved successfully.",
  "data": {
    "id": 9, "workflow_id": 12, "status": "completed", "trigger_source": "test",
    "trigger_payload": { "email": "a@b.com", "name": "Amr" },
    "error_message": null,
    "started_at": "2026-12-01T18:05:42+00:00", "finished_at": "2026-12-01T18:05:55+00:00",
    "steps": [
      { "id": 31, "position": 1, "status": "completed", "input": { "to": "a@b.com" }, "output": { "sent": true, "message_id": "1a232c8a17adfb56" }, "error_message": null }
    ]
  }
}
```

**Put these values on screen:**

| UI element | Value |
|---|---|
| Title | Same `trigger_source` label as Screen 13. |
| Status badge | Same `status` mapping as Screen 13. |
| Started row | `data.started_at` formatted. |
| Finished row | `data.finished_at` formatted. If `null`, show "—". |
| Duration row | `finished_at` minus `started_at`, computed on device. |
| Error box (only if `data.error_message` is not null) | Red box. Text = `data.error_message`. |
| Trigger card | Title "Trigger". Body: if `data.trigger_payload` is `null` or `{}`, show "No data". Else show each key and value as rows. |
| Step cards | One expandable card per item in `data.steps`, in `position` order. Title: "Step {position}". Badge: step `status` (`completed`→Succeeded, `failed`→Failed, `skipped`→Skipped, `running`→Running). Expanded body: "Input" = `input` as readable text. "Output" = `output` as readable text. If `error_message` is not null, show it in red. |

**Live update rule:** if `data.status` is `running` or `pending`, send Request #50 again every 3 seconds. Stop when status is `completed` or `failed`. Stop after 20 tries and show: "Still running. Pull to refresh."

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| Step card header | Expand or collapse that card. Send nothing. |
| Pull down to refresh | Send Request #50 again. |
| Back arrow | Go back to History. |

### Screen 15 — Profile / Settings

No screenshot — build as described.
Layout: user name and email at top. Buttons: "Log out", "Deactivate account" (red).

**When this screen opens, send this request:**

**Request #3 (send this):**

```http
GET {BASE_URL}/api/user
Authorization: Bearer {token}
Accept: application/json
```

Show `data.name` and `data.email`.

**Every button on this screen:**

| Button | What happens when tapped |
|---|---|
| Log out | 1. Send Request #4. 2. Delete the saved token (even if the request fails). 3. Go to the Login screen. |
| Deactivate account | 1. Confirm dialog: "Deactivate your account? You will be logged out and your account will be deleted." Buttons: "Cancel" and "Deactivate". 2. If confirmed, send Request #5 with body `{}`. 3. Delete the saved token. Go to the Login screen. |


---

## 4. Request reference — every request, numbered

Header sets. Each card names one set. Copy the set exactly.

**Set A — Public, with body:**
```http
Accept: application/json
Content-Type: application/json
```

**Set B — Logged in, no body:**
```http
Authorization: Bearer {token}
Accept: application/json
```

**Set C — Logged in, with body:**
```http
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

**Set D — Logged in, with body, mobile:**
```http
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
X-Client-Platform: mobile
```

Global error behaviour for every card: `401` → Rule 8. `429` → Rule 9. `422` → Rule 10. `500` → "Something went wrong on the server. Please try again." No internet → "No connection. Check your internet and tap Retry." Card error tables list only the special cases on top of these.

### Auth requests

#### Request #1 — Register
- **Purpose:** Create a new user account.
- **Method + URL:** `POST {BASE_URL}/api/register`
- **Headers:** Set A.
- **Body:**

| Field | Type | Required? | Where the value comes from |
|---|---|---|---|
| `name` | text, max 255 | Yes | Register screen, Name field. |
| `email` | email, max 255 | Yes | Register screen, Email field. |
| `password` | text, 8–255 chars | Yes | Register screen, Password field. |
| `access_expiry` | date `YYYY-MM-DD` | Yes | One year from today (see Screen 2). |
| `st_num` | number | No | Only if the app asks for a student number. Else omit. |

- **Copy-paste body:** `{ "name": "Amr", "email": "amr@example.com", "password": "secret123", "access_expiry": "2027-12-03" }`
- **Success (201):** `{ "message": "...", "data": { "id": 20, "name": "Amr", "email": "amr@example.com", "st_num": null, "access_expiry": "2027-12-03", "has_bot_access": true } }`
- **Save these values:** nothing. No token is returned. Send Request #2 next.
- **Errors:** `422` field errors (duplicate email is also `422`).

#### Request #2 — Login
- **Purpose:** Log in and get the token.
- **Method + URL:** `POST {BASE_URL}/api/login`
- **Headers:** Set A.
- **Body:**

| Field | Type | Required? | Where the value comes from |
|---|---|---|---|
| `email` | email | Yes | Login screen. |
| `password` | text | Yes | Login screen. |

- **Copy-paste body:** `{ "email": "amr@example.com", "password": "secret123" }`
- **Success (200):** `{ "message": "...", "data": { "token": "12|abc123", "user": { "id": 20, "name": "Amr", "email": "amr@example.com", "avatar": null, "has_bot_access": true, "access_expiry": "2027-12-03" } } }`
- **Save these values:** `data.token` → secure storage = `{token}`. `data.user` → show on Profile screen.
- **Errors:** `401` wrong email or password → "Wrong email or password." `429` after 5 failed tries in 60 seconds → Rule 9.

#### Request #3 — Current user
- **Purpose:** Get the logged-in user's profile.
- **Method + URL:** `GET {BASE_URL}/api/user`
- **Headers:** Set B. **Body:** none.
- **Success (200):** `{ "message": "...", "data": { "id": 20, "name": "Amr", "avatar": null, "email": "amr@example.com", "has_bot_access": true, "access_expiry": "2027-12-03" } }`
- **Save these values:** show `data.name`, `data.email` on Profile.
- **Errors:** `401` → Rule 8.

#### Request #4 — Logout
- **Purpose:** Log out this device. Kills the current token.
- **Method + URL:** `POST {BASE_URL}/api/logout`
- **Headers:** Set C. **Body:** `{}`.
- **Success (200):** `{ "message": "..." }`
- **Save these values:** delete the saved token. Go to Login.
- **Errors:** `401` → still delete the token and go to Login.

#### Request #5 — Deactivate account
- **Purpose:** Delete (soft-delete) the user's account and kill all tokens.
- **Method + URL:** `POST {BASE_URL}/api/account/deactivate`
- **Headers:** Set C.
- **Body:** `{}` — or `{ "reason": "text" }` if the app asks why. `reason` is optional text.
- **Success (200):** `{ "message": "..." }`
- **Save these values:** delete the saved token. Go to Login.
- **Errors:** `401` → Rule 8. Always confirm with the user before sending.

#### Request #6 — Forgot password (send code)
- **Purpose:** Email a numeric reset code to the user.
- **Method + URL:** `POST {BASE_URL}/api/password/forgot`
- **Headers:** Set A.
- **Body:** `email` (email, required) — from the Forgot screen.
- **Copy-paste body:** `{ "email": "amr@example.com" }`
- **Success (200):** `{ "message": "..." }` — same response even if the email does not exist.
- **Save these values:** keep the typed email for Request #7.
- **Errors:** `429` → Rule 9 (limits: 5 per email per hour).

#### Request #7 — Reset password
- **Purpose:** Set a new password using the emailed code.
- **Method + URL:** `POST {BASE_URL}/api/password/reset`
- **Headers:** Set A.
- **Body:**

| Field | Type | Required? | Where the value comes from |
|---|---|---|---|
| `email` | email | Yes | Same email as Request #6. |
| `code` | text, 4–10 chars | Yes | The code from the user's email inbox. |
| `password` | text, 6–255 chars | Yes | Reset screen, New password field. |

- **Copy-paste body:** `{ "email": "amr@example.com", "code": "123456", "password": "newsecret123" }`
- **Success (200):** `{ "message": "..." }` → go to Login.
- **Errors:** `422` wrong/expired code → "This code is wrong or expired. Request a new code." Code lives 15 minutes, max 5 tries.

#### Request #8 — Google social login start (DO NOT USE in the app yet)
- **Purpose:** Starts web Google login. It has NO mobile return. Do not put a Google login button in the app.
- **Method + URL:** `GET {BASE_URL}/api/auth/google/redirect` (browser flow, public).
- **What happens:** Google → server callback → browser redirects to a web page with `?token=...`. Your app never receives it. Wait for the backend team to add a mobile deeplink.

#### Request #9 — Google social login callback (never call)
- **Purpose:** Server endpoint Google redirects to. The app never calls it.
- **Method + URL:** `GET {BASE_URL}/api/auth/google/callback`

#### Request #10 — Facebook link start (backend gap — ask before using)
- **Purpose:** Link a Facebook account to the logged-in user.
- **Method + URL:** `GET {BASE_URL}/api/auth/facebook/redirect`
- **Headers:** needs the bearer token in practice (returns `401` without a user). Open in a webview that sends the `Authorization` header, or ask the backend team for the supported mobile pattern.
- **What happens:** redirects to facebook.com. After approval, Facebook returns to Request #11.

#### Request #11 — Facebook link callback (never call directly)
- **Purpose:** Server endpoint Facebook redirects to.
- **Method + URL:** `GET {BASE_URL}/api/auth/facebook/callback?code=...&state=...`
- **Success (200):** JSON `{ "message": "Facebook account linked successfully", "facebook_user_id": "..." }` — no deeplink. If you open this flow in a webview, watch for this JSON text, then close the webview.
- **Errors:** `400` bad code/state → "Linking failed. Please try again."

#### Request #12 — Facebook pages
- **Purpose:** List Facebook Pages of the linked account.
- **Method + URL:** `GET {BASE_URL}/api/facebook/pages`
- **Headers:** Set B. **Body:** none.
- **Success (200):** raw array (no envelope): `[ { "id": "123", "name": "My Page", "category": "Brand" } ]`
- **Save these values:** `id` of the chosen page → `{page_id}` for Requests #13 and #15.
- **Errors:** `400` no linked account or fetch failed → "No Facebook account linked."

#### Request #13 — Facebook leads for a page
- **Purpose:** Get leads collected by a Page's forms.
- **Method + URL:** `POST {BASE_URL}/api/facebook/leads`
- **Headers:** Set C.
- **Body:** `page_id` (text, required) — from Request #12, field `id`.
- **Copy-paste body:** `{ "page_id": "123" }`
- **Success (200):** raw array of lead objects. Each lead also has `form_name`.
- **Save these values:** lead `id` → `{leadId}` for Request #14.
- **Errors:** `403` page not accessible → "You do not have access to this page."

#### Request #14 — One Facebook lead
- **Purpose:** Get one lead's full details.
- **Method + URL:** `GET {BASE_URL}/api/facebook/leads/{leadId}` — `{leadId}` from Request #13.
- **Headers:** Set B. **Body:** none.
- **Success (200):** raw lead object.
- **Errors:** `404` → "Lead not found."

#### Request #15 — Facebook page insights
- **Purpose:** Get 30 days of daily Page statistics.
- **Method + URL:** `POST {BASE_URL}/api/facebook/insights`
- **Headers:** Set C.
- **Body:** `page_id` (text, required) — from Request #12.
- **Copy-paste body:** `{ "page_id": "123" }`
- **Success (200):** raw Meta insights payload. Show the numbers it contains; field names come from Meta.
- **Errors:** `403` no access → "You do not have access to this page." `400` Meta error → "Facebook could not load insights. Try again."

### Catalog request

#### Request #16 — Catalog (all apps, triggers, actions)
- **Purpose:** Get everything the app can offer. All lists and forms render from this.
- **Method + URL:** `GET {BASE_URL}/api/catalog`
- **Headers:** Set B. **Body:** none.
- **Success (200):** `{ "message": "...", "data": { "integrations": [ ... ] } }` — full example in the Screen 5 notes and below.
- **Save these values:** the whole `data.integrations` array, in memory. Re-send this request when the app starts and after any `409 not_implemented`.
- **Errors:** `401` → Rule 8.

How to read the catalog (exact rules):
1. Each integration has `integration_key`, `name`, `description`, `implemented`, `executable`, `triggers`, `actions`.
2. Show an integration as usable only if `executable` is `true`.
3. Each trigger has `trigger_key`, `label`, `capability`, `executable`, `config`.
4. Each action has `action_key`, `label`, `capability`, `executable`, `config`.
5. Show a trigger/action only if its `executable` is `true`.
6. `config` is the form definition: one entry per field. Field keys: `label`, `type`, `required`, optional `description`, `default`, `options`, `picker`.
7. If a field has `picker`, build a "Select" button. `picker.resource_type` tells the Picker recipe which type to request.
8. The field's key (e.g. `form_id`) is the key you send inside `config` bodies.
9. Exception today: `google.analytics` says `executable: true` but does not run. Hide Analytics until the backend team confirms the fix.

Example (trimmed):

```json
{ "integration_key": "google.forms", "name": "Google Forms", "executable": true,
  "triggers": [ { "trigger_key": "new_form_response", "label": "New Form Response", "capability": "forms", "executable": true,
    "config": { "form_id": { "label": "Form ID", "type": "string", "required": true, "picker": { "resource_type": "form", "mime_type": "application/vnd.google-apps.form" } } } } ],
  "actions": [ { "action_key": "get_form_details", "label": "Get Form Details", "capability": "forms", "executable": true, "config": { "form_id": { "label": "Form ID", "type": "string", "required": true, "picker": { "resource_type": "form" } } } } ] }
```

### Connection requests

#### Request #17 — List connections
- **Purpose:** Get the user's linked Google accounts.
- **Method + URL:** `GET {BASE_URL}/api/connections`
- **Headers:** Set B. **Body:** none.
- **Success (200):** `{ "message": "...", "data": [ { "id": 7, "provider": "google", "email": "amr@example.com", "display_name": "Amr", "status": "active", "capabilities": ["drive", "sheets", "forms"], "has_refresh_token": true, "token_expires_at": "2026-12-03T13:00:00+00:00", "needs_reauth": false, "incomplete": false } ] }`
- **Save these values:** whole `data` array. Each `id` → `{connection_id}`. Use `capabilities` to fill connection dropdowns. Use `needs_reauth` to show Reconnect buttons.
- **Errors:** `401` → Rule 8.

#### Request #18 — Get one connection
- **Purpose:** Refresh one account's status (e.g. after reconnect).
- **Method + URL:** `GET {BASE_URL}/api/connections/{connection_id}` — id from Request #17.
- **Headers:** Set B. **Body:** none.
- **Success (200):** `{ "message": "...", "data": { ...one connection object, same shape as #17... } }`
- **Errors:** `404` → "Account not found." Reload Request #17.

#### Request #19 — Connect Google (start)
- **Purpose:** Start linking a Google account for one capability.
- **Method + URL:** `POST {BASE_URL}/api/connections/google/start`
- **Headers:** Set D (mobile header required).
- **Body:** `capability` (text, required in practice): one of `gmail`, `drive`, `sheets`, `forms`. Value comes from which row the user tapped.
- **Copy-paste body:** `{ "capability": "gmail" }`
- **Success (200):** `{ "redirect_url": "https://accounts.google.com/..." }` — open in browser (recipe 5.1).
- **Save these values:** nothing yet. After the deeplink returns, send Request #17.
- **Errors:** `422` unknown capability → "This app cannot be connected yet."

#### Request #20 — Google connect callback (never call)
- **Purpose:** Server endpoint Google redirects to after approval.
- **Method + URL:** `GET {BASE_URL}/api/connections/google/callback`
- **Your job:** only handle the deeplink it produces: `brooklynai://connections/google?status=success` or `?status=failed&error=<code>`.

#### Request #21 — Reconnect a connection
- **Purpose:** Fix a connection with `needs_reauth: true`, or refresh its permission.
- **Method + URL:** `POST {BASE_URL}/api/connections/{connection_id}/reconnect` — id from Request #17.
- **Headers:** Set D (mobile header required).
- **Body:** `{}`. Optional: `{ "capability": "drive" }` to force a capability.
- **Success (200):** `{ "connection_id": 7, "redirect_url": "...", "capability": "drive" }` — open `redirect_url` (recipe 5.1 Part B).
- **Errors:** `422` `no_reconnectable_capability` → run Request #19 instead. `404` → reload Request #17.

#### Request #22 — Disconnect
- **Purpose:** Remove a linked Google account from BrooklynAi.
- **Method + URL:** `DELETE {BASE_URL}/api/connections/{connection_id}` — id from Request #17.
- **Headers:** Set B. **Body:** none.
- **Success (200):** `{ "message": "..." }` → send Request #17 again.
- **Errors:** `404` → reload Request #17. Warn the user first: flows using this account will fail validation afterwards.

### Picker requests

#### Request #23 — Picker start
- **Purpose:** Start choosing a Google file/form/sheet/folder.
- **Method + URL:** `POST {BASE_URL}/api/picker/start`
- **Headers:** Set D (mobile header required).
- **Body:** `resource_type` (text, optional): `drive_file`, `spreadsheet`, `form`, or `folder`. Value comes from the catalog field's `picker.resource_type`. Default `drive_file`.
- **Copy-paste body:** `{ "resource_type": "form" }`
- **Success (200):** `{ "picker_url": "...", "resource_type": "form", "expires_at": "..." }` — open `picker_url` in browser (recipe 5.2). Session lives 300 seconds.
- **Errors:** `409` `drive_connection_required` → connect Drive first (recipe 5.1). `422` bad type. `429` → Rule 9 (limit 10/min).

#### Request #24 — Picker mobile callback (never call)
- **Purpose:** Server endpoint Google redirects to after the user picks.
- **Method + URL:** `GET {BASE_URL}/api/picker/mobile/callback?state=...&code=...&picked_file_ids=...`
- **Your job:** none. The server continues to Request #25's page, which deeplinks to your app.

#### Request #25 — Picker mobile return page (never call)
- **Purpose:** Server page that fires the deeplink into your app.
- **Method + URL:** `GET {BASE_URL}/picker/mobile/return?rt=<token>`
- **Your job:** handle the deeplink: `brooklynai://picker/result?status=success&ticket=<ticket>` or `?status=failed&error=<code>`. Save `ticket` for Request #26.

#### Request #26 — Picker attach (save the picked file into the node)
- **Purpose:** Attach the picked file to a trigger or step. This saves it on the server.
- **Method + URL:** `POST {BASE_URL}/api/picker/attach`
- **Headers:** Set C.
- **Body:**

| Field | Type | Required? | Where the value comes from |
|---|---|---|---|
| `ticket` | text | Yes | Deeplink query `ticket` (Request #25). |
| `workflow_id` | number | Yes | The flow being edited, `data.id`. |
| `node_type` | `trigger` or `action` | Yes | Which screen the field is on. |
| `node_id` | number | Yes | Trigger: `data.trigger.id` from Request #33. Action: step `position`. |

- **Copy-paste body:** `{ "ticket": "abc123ticket", "workflow_id": 12, "node_type": "trigger", "node_id": 5 }`
- **Success (200):** `{ "status": "ok", "workflow_id": 12, "node_type": "trigger", "node_id": 5, "resource": { "id": "1AbC...", "name": "T-Shirt Sign Up", "mime_type": "application/vnd.google-apps.form", "web_view_link": "...", "resource_type": "form" }, "config_key": "form_id" }`
- **Save these values:** show `resource.name` on the field. The server already saved `resource.id`. Ticket is now used up.
- **Errors:** see recipe 5.2 error table.

#### Request #27 — Picker resources of a flow (file labels)
- **Purpose:** Get the picked-file names to label Picker fields in the Editor.
- **Method + URL:** `GET {BASE_URL}/api/workflows/{workflow_id}/picker-resources`
- **Headers:** Set B. **Body:** none.
- **Success (200):** `{ "status": "ok", "workflow_id": 12, "trigger": { "node_type": "trigger", "node_id": 5, "config_key": "form_id", "resource": { "id": "1AbC...", "name": "T-Shirt Sign Up" } }, "steps": [ { "node_type": "action", "node_id": 1, "config_key": "spreadsheet_id", "resource": { "id": "1XyZ...", "name": "BrooklynAI Responses" } } ] }`
- **Save these values:** match by `node_type` + `node_id`. Show `resource.name`. `resource: null` → "Not selected yet". `resource.error: "resource_unavailable"` → "File unavailable".
- **Errors:** `403` `workflow_not_owned` → go to Flows list. `404` → go to Flows list.

#### Request #28 — Picker redeem (preview only — do not use in flows)
- **Purpose:** Preview a picked file without attaching. It DESTROYS the ticket.
- **Method + URL:** `POST {BASE_URL}/api/picker/redeem`
- **Headers:** Set C. **Body:** `{ "ticket": "abc123ticket" }` (ticket from deeplink).
- **Success (200):** `{ "status": "ok", "resource_type": "form", "file": { "file_id": "1AbC...", "name": "T-Shirt Sign Up", "mime_type": "...", "resource_type": "form", "web_view_link": "..." } }`
- **Warning:** never call this before Request #26. Attach will fail afterwards.

#### Request #29 — Picker hosted page (web only — never call)
- **Purpose:** The web Picker page. Mobile uses Requests #23–#26 instead.
- **Method + URL:** `GET {BASE_URL}/picker/hosted?state=...`

#### Request #30 — Picker complete (web only — never call)
- **Purpose:** Called by the web Picker page, not by the app.
- **Method + URL:** `POST {BASE_URL}/api/picker/complete`
- **Note for you:** this endpoint can return HTTP `200` with `{ "status": "failed" }`. That is why Rule 7 exists.

### Workflow requests

#### Request #31 — List flows
- **Purpose:** Get the user's flows for the home screen. With `?trashed=true`, get deleted flows.
- **Method + URL:** `GET {BASE_URL}/api/workflows` — deleted view: `GET {BASE_URL}/api/workflows?trashed=true`
- **Headers:** Set B. **Body:** none.
- **Success (200):** see Screen 4 example.
- **Save these values:** each item's `id` → `{workflow_id}` when tapped. Count items for Total. Count `status == "active"` for the badge.
- **Errors:** `422` bad `trashed` value (only send `true` or omit the parameter).

#### Request #32 — Create flow
- **Purpose:** Create a new draft flow.
- **Method + URL:** `POST {BASE_URL}/api/workflows`
- **Headers:** Set C.
- **Body:** `name` (text ≤120, required, from Create dialog). `description` (text ≤5000, optional).
- **Copy-paste body:** `{ "name": "T-Shirt orders", "description": "Form to Sheet and email" }`
- **Success (201):** `{ "message": "...", "data": { "id": 12, "name": "T-Shirt orders", "status": "draft", ... } }`
- **Save these values:** `data.id` → `{workflow_id}`.
- **Errors:** `422` → show `errors.name` under the name field.

#### Request #33 — Get one flow (editor load)
- **Purpose:** Load a flow with its trigger and steps.
- **Method + URL:** `GET {BASE_URL}/api/workflows/{workflow_id}`
- **Headers:** Set B. **Body:** none.
- **Success (200):** see Screen 8 example.
- **Save these values:** `data.trigger.id` → `{trigger_row_id}` for Picker attach. Each `data.steps[].position` → `{position}` for step requests. Show `config` values exactly as saved.
- **Errors:** `404` → "Not found. It may have been deleted." Go to Flows list.

#### Request #34 — Rename flow
- **Purpose:** Change a flow's name/description.
- **Method + URL:** `PUT {BASE_URL}/api/workflows/{workflow_id}`
- **Headers:** Set C.
- **Body:** `name` (text ≤120, required — always send the full current name). `description` (optional).
- **Copy-paste body:** `{ "name": "T-Shirt orders v2", "description": "Form to Sheet and email" }`
- **Success (200):** `{ "message": "...", "data": { ...updated flow... } }`
- **Errors:** `404`, `422` (show field errors).

#### Request #35 — Set or replace trigger
- **Purpose:** Save the trigger choice and its settings.
- **Method + URL:** `PUT {BASE_URL}/api/workflows/{workflow_id}/trigger`
- **Headers:** Set C.
- **Body:**

| Field | Type | Required? | Where the value comes from |
|---|---|---|---|
| `integration_key` | text | Yes | Catalog: chosen trigger's integration, e.g. `google.forms`. |
| `trigger_key` | text | Yes | Catalog: chosen trigger, e.g. `new_form_response`. |
| `connection_id` | number | For Google triggers, yes | Connection dropdown (Request #17 `id`). |
| `interval_minutes` | number 1–1440 | No | Interval picker: 5, 10, 60, or 1440. Omit = server default 5. |
| `config` | object | When the trigger has fields | One entry per catalog field. Picker fields: value = `resource.id` from Request #26. Drive folder triggers must include `folder_id`. |

- **Copy-paste body:** `{ "integration_key": "google.forms", "trigger_key": "new_form_response", "connection_id": 7, "interval_minutes": 5, "config": { "form_id": "1AbC..." } }`
- **Success (200):** `{ "message": "...", "data": { "id": 5, "integration_key": "google.forms", "trigger_key": "new_form_response", "connection_id": 7, "config": { "form_id": "1AbC..." }, "interval_minutes": 5 } }`
- **Save these values:** `data.id` → `{trigger_row_id}`.
- **Errors:** `422` unknown keys / missing `folder_id` / bad template → show field errors. `409` `not_implemented` → "This feature is not available yet."

#### Request #36 — Remove trigger
- **Purpose:** Delete the flow's trigger.
- **Method + URL:** `DELETE {BASE_URL}/api/workflows/{workflow_id}/trigger`
- **Headers:** Set B. **Body:** none.
- **Success (200):** `{ "message": "..." }` → reload Request #33.
- **Errors:** `404` → reload Request #33.

#### Request #37 — Add step
- **Purpose:** Add a new action at the end of the flow.
- **Method + URL:** `POST {BASE_URL}/api/workflows/{workflow_id}/steps`
- **Headers:** Set C.
- **Body:** `integration_key` (yes, catalog), `action_key` (yes, catalog), `connection_id` (number, send when known), `config` (object, send `{}` first, fill it on the Step screen).
- **Copy-paste body:** `{ "integration_key": "google.gmail", "action_key": "send_email", "connection_id": 7, "config": {} }`
- **Success (201):** `{ "message": "...", "data": { "id": 21, "position": 1, "integration_key": "google.gmail", "action_key": "send_email", "connection_id": 7, "config": {} } }`
- **Save these values:** `data.position` → open Step config for that position.
- **Errors:** `409` `not_implemented` → hide that action, reload catalog. `422` → show field errors.

#### Request #38 — Save step (replace step settings)
- **Purpose:** Save a step's full settings. This replaces the step completely.
- **Method + URL:** `PUT {BASE_URL}/api/workflows/{workflow_id}/steps/{position}` — `{position}` from Request #33.
- **Headers:** Set C.
- **Body:** same fields as Request #37. Send ALL of them every time, including unchanged ones. `config` = one entry per catalog field. Text values may contain `{{ ... }}` templates inserted via Request #42.
- **Copy-paste body:** `{ "integration_key": "google.gmail", "action_key": "send_email", "connection_id": 7, "config": { "to": "{{ trigger.output.email }}", "subject": "Thanks", "body": "Hi {{ trigger.output.name }}", "is_html": false } }`
- **Success (200):** `{ "message": "...", "data": { ...saved step... } }`
- **Errors:** `404` step gone → reload Request #33. `422` → field errors. `409` `not_implemented` → hide action, reload catalog.
- **Reorder note:** there is no reorder request. To reorder: rewrite each step's contents with this request, fix any `{{ steps.N.output }}` texts to the new numbers, then validate (Request #43).

#### Request #39 — Delete step
- **Purpose:** Remove one step.
- **Method + URL:** `DELETE {BASE_URL}/api/workflows/{workflow_id}/steps/{position}`
- **Headers:** Set B. **Body:** none.
- **Success (200):** `{ "message": "..." }` → reload Request #33. Positions keep their numbers (a gap remains). That is correct.
- **Errors:** `404` → reload Request #33.

#### Request #40 — Delete flow (soft delete)
- **Purpose:** Move a flow to Deleted.
- **Method + URL:** `DELETE {BASE_URL}/api/workflows/{workflow_id}`
- **Headers:** Set B. **Body:** none.
- **Success (200):** `{ "message": "..." }` → reload Request #31.
- **Errors:** `404` → reload Request #31. Always confirm with the user first.

#### Request #41 — Restore flow
- **Purpose:** Bring a deleted flow back.
- **Method + URL:** `POST {BASE_URL}/api/workflows/{workflow_id}/restore`
- **Headers:** Set C. **Body:** `{}`.
- **Success (200):** `{ "message": "...", "data": { ...flow... } }`
- **Errors:** `409` flow is not deleted → "This flow cannot be restored." `404` → reload the deleted list.

### Variables, validate, run requests

#### Request #42 — Variables for the value picker
- **Purpose:** List values the user can insert into a step's fields.
- **Method + URL:** `GET {BASE_URL}/api/workflows/{workflow_id}/variables?for_step={position}` — `{position}` = step being edited. Omit `?for_step=` only when editing outside a step context.
- **Headers:** Set B. **Body:** none.
- **Success (200):** see Screen 10 example. No `message` field. Normal.
- **Save these values:** for each variable: `path` (insert as `{{ path }}`), `label` (row title), `type`, `availability` (`optional` → show "may be empty"). Re-send this request after the trigger or any earlier step changes.
- **Errors:** `404` → go to Flows list. `422` bad `for_step` → send a valid position number.

#### Request #43 — Validate flow
- **Purpose:** Check the saved flow for problems. Changes nothing.
- **Method + URL:** `POST {BASE_URL}/api/workflows/{workflow_id}/validate`
- **Headers:** Set C. **Body:** `{}`.
- **Success (200):** `{ "data": { "valid": false, "errors": [ { "location": "step:1", "code": "missing_required_field", "message": "..." } ] } }` — no `message` field. Normal.
- **Save these values:** `data.valid` gates the Activate button. Show errors per Screen 11 table.
- **Errors:** only `404` (flow gone).

#### Request #44 — Activate flow
- **Purpose:** Turn the flow live. Automatic runs start.
- **Method + URL:** `POST {BASE_URL}/api/workflows/{workflow_id}/activate`
- **Headers:** Set C. **Body:** `{}`.
- **Success (200):** `{ "message": "...", "data": { ...flow with "status": "active"... } }`
- **Save these values:** set badge to "Active".
- **Errors:** `409` with `error` code → the flow is invalid: send Request #43, show Screen 11. `409` already active → just set the badge to "Active".

#### Request #45 — Pause flow
- **Purpose:** Stop automatic runs.
- **Method + URL:** `POST {BASE_URL}/api/workflows/{workflow_id}/pause`
- **Headers:** Set C. **Body:** `{}`.
- **Success (200):** `{ "message": "...", "data": { ...flow with "status": "paused"... } }`
- **Errors:** `409` → reload Request #33 and show the real status.

#### Request #46 — Execute flow now (manual run)
- **Purpose:** Run the flow once, right now, with optional custom trigger data.
- **Method + URL:** `POST {BASE_URL}/api/workflows/{workflow_id}/execute`
- **Headers:** Set C.
- **Body:** `trigger_payload` (object, optional — data templates resolve against; send `{}` for a plain run). `idempotency_key` (text ≤191, optional — send a unique value like `"app-20261203-001"` if you must avoid double-runs; never start it with `schedule:`, `gmail:`, or `test:`).
- **Copy-paste body:** `{ "trigger_payload": {} }`
- **Success (201):** `{ "message": "...", "data": { ...execution object, see Request #50... } }`. Same `idempotency_key` sent again → `200` with the original execution. That is correct, not an error.
- **Save these values:** `data.id` → `{execution_id}`. Show result like Screen 14.
- **Errors:** `409` paused or already running → "This flow cannot run right now."

#### Request #47 — Test preview
- **Purpose:** See exactly what a test run would use, without running anything.
- **Method + URL:** `POST {BASE_URL}/api/workflows/{workflow_id}/test-run/preview`
- **Headers:** Set C.
- **Body:** `mode` (required): `"latest"`, `"sample"`, or `"custom"`. `payload` (object, only for `custom`, max 64 KB).
- **Copy-paste body:** `{ "mode": "sample" }`
- **Success (200):** `{ "message": "Test preview ready.", "data": { "mode": "sample", "payload": { ... }, "payload_source": "...", "steps": [ { "position": 1, "integration_key": "google.gmail", "action_key": "send_email", "resolved_config": { "to": "a@b.com" }, "warnings": [] } ], "warnings": [] } }`
- **Save these values:** show `data.payload` and each step's `resolved_config`. Show warnings per Screen 12.
- **Errors:** see Screen 12 error table.

#### Request #48 — Test run
- **Purpose:** Really run the flow once with test data. Emails really send. Polling is not affected.
- **Method + URL:** `POST {BASE_URL}/api/workflows/{workflow_id}/test-run`
- **Headers:** Set C. **Body:** same as Request #47.
- **Success (201):** `{ "message": "...", "data": { "execution": { ...execution object... }, "test": { ...preview object... } } }`
- **Save these values:** `data.execution.id` → `{execution_id}`. Show `data.execution` like Screen 14.
- **Errors:** see Screen 12 error table. `409` = a run is already in progress.

#### Request #49 — Executions list (history)
- **Purpose:** List runs of one flow.
- **Method + URL:** `GET {BASE_URL}/api/workflows/{workflow_id}/executions?limit=50` — `limit` optional, 1–50.
- **Headers:** Set B. **Body:** none.
- **Success (200):** `{ "message": "...", "data": [ { ...execution objects... } ] }` — newest first. Field meanings: Screen 13.
- **Save these values:** each `id` → `{execution_id}` on tap.
- **Errors:** `404` → go to Flows list. `422` bad limit → send `limit=50`.

#### Request #50 — Execution detail
- **Purpose:** Full result of one run: trigger data + every step's input/output.
- **Method + URL:** `GET {BASE_URL}/api/executions/{execution_id}` — id from Request #49 or a run response.
- **Headers:** Set B. **Body:** none.
- **Success (200):** see Screen 14 example.
- **Save these values:** render per Screen 14. If `data.status` is `running`/`pending`, repeat this request every 3 seconds, max 20 times.
- **Errors:** `404` → "Run not found." Go back to History.


---

### Appendix to Section 4 — Direct Google endpoints (only if a screen needs them)

These requests do one Google job immediately. They do not create flows.
Most screens do NOT need them. Build them only if a screen in your design calls Google directly.

Shared rules for every request in this appendix:
- Headers: Set B for GET/DELETE, Set C for POST/PUT.
- Optional `connection_id`: which Google account to use. GET/DELETE → add `?connection_id=7` to the URL. POST/PUT → add `"connection_id": 7` to the body. Omit it and the server picks a suitable account.
- `404` "Connection not found" → show "Connect your Google account first." Then run recipe 5.1.
- `422` → show field errors (Rule 10). `500` → "Something went wrong on the server. Please try again."
- Success bodies are raw Google results (no `{message, data}` wrapper, unless the card says so). Show the fields that come back. If a field name surprises you, ask the backend team. Do not rename fields.

**Warning — Docs, Calendar, Analytics:** these direct requests exist, but today's connections may not hold the Google permissions they need. They can fail at Google until the backend adds those capabilities. Ask the backend team before building screens on Requests #61–#79.

### Gmail direct

#### Request #51 — Send one email now
- **Purpose:** Send a single email immediately (not through a flow).
- **Method + URL:** `POST {BASE_URL}/api/email/send`
- **Body:** `to` (email, required), `subject` (text ≤255, required), `body` (text, required), `cc` (optional, comma-separated emails), `bcc` (optional), `is_html` (optional true/false, default true), `connection_id` (optional).
- **Copy-paste body:** `{ "to": "a@b.com", "subject": "Hello", "body": "Hi there", "is_html": false }`
- **Success (200):** `{ "message": "Email sent successfully!" }` → show "Email sent."
- **Errors:** `500` "Email send failed" → "Email could not be sent. Try again." Send-only: there is no inbox/labels request.

### Sheets direct

#### Request #52 — List spreadsheets
- **Purpose:** List spreadsheets this app can access (app-created or user-picked only — not every sheet in Drive).
- **Method + URL:** `GET {BASE_URL}/api/google-sheets`
- **Success (200):** `{ "spreadsheets": [ ... ], "count": 3 }`. Save each spreadsheet `id` → `{spreadsheet_id}`.

#### Request #53 — Get spreadsheet info
- **Purpose:** Read one spreadsheet's structure (tabs, title).
- **Method + URL:** `GET {BASE_URL}/api/google-sheets/{spreadsheet_id}` — id from Request #52 or Picker.
- **Success (200):** raw spreadsheet metadata object. **Errors:** `404` → "Spreadsheet not found."

#### Request #54 — Add a tab to a spreadsheet
- **Purpose:** Create a new sheet/tab inside a spreadsheet.
- **Method + URL:** `POST {BASE_URL}/api/google-sheets/{spreadsheet_id}`
- **Body:** `title` (text ≤100, required — the new tab name).
- **Copy-paste body:** `{ "title": "December" }`
- **Success (200):** raw result object.

#### Request #55 — Delete a tab
- **Purpose:** Remove one tab from a spreadsheet.
- **Method + URL:** `DELETE {BASE_URL}/api/google-sheets/{spreadsheet_id}`
- **Body:** `sheet_id` (number, required — the tab's numeric id from Request #53). Send as JSON body.
- **Copy-paste body:** `{ "sheet_id": 123456 }`
- **Success (200):** raw result object. Confirm with the user before sending.

#### Request #56 — Read cells
- **Purpose:** Read values from a cell range.
- **Method + URL:** `GET {BASE_URL}/api/google-sheets/{spreadsheet_id}/data?range=Sheet1!A1:D10` — `range` query value is required. Format: `TabName!A1:D10`.
- **Success (200):** payload with the cell values (exact shape: verify against staging; show the returned rows).

#### Request #57 — Write cells (overwrite)
- **Purpose:** Replace values in a range.
- **Method + URL:** `PUT {BASE_URL}/api/google-sheets/{spreadsheet_id}/data`
- **Body:** `range` (required, e.g. `"Sheet1!A1"`), `values` (required, 2D array: rows of cells).
- **Copy-paste body:** `{ "range": "Sheet1!A1", "values": [["Email", "Name"], ["a@b.com", "Amr"]] }`
- **Success (200):** raw result object.

#### Request #58 — Append rows
- **Purpose:** Add new rows after the existing data.
- **Method + URL:** `POST {BASE_URL}/api/google-sheets/{spreadsheet_id}/data`
- **Body:** same as Request #57.
- **Copy-paste body:** `{ "range": "Sheet1!A1", "values": [["a@b.com", "Amr"]] }`
- **Success (200):** raw result object.

#### Request #59 — Clear cells
- **Purpose:** Empty a range (values only).
- **Method + URL:** `DELETE {BASE_URL}/api/google-sheets/{spreadsheet_id}/data`
- **Body:** `range` (required). **Copy-paste body:** `{ "range": "Sheet1!A2:D10" }`
- **Success (200):** raw result object. Confirm with the user before sending.

#### Request #60 — Append a row by header names
- **Purpose:** Add one row by matching column header names. Safer than counting columns.
- **Method + URL:** `POST {BASE_URL}/api/google-sheets/{spreadsheet_id}/append-under-header`
- **Body:** `sheet_name` (required, tab name), `data` (required object: header name → value; values may be `null`).
- **Copy-paste body:** `{ "sheet_name": "Sheet1", "data": { "Email": "a@b.com", "Name": "Amr" } }`
- **Success (200):** raw result object.

### Docs direct

#### Request #61 — List documents
- **Purpose:** List Google Docs the app can access.
- **Method + URL:** `GET {BASE_URL}/api/google/docs`
- **Success (200):** payload with a documents list (verify shape against staging). Save each document id → `{documentId}`.

#### Request #62 — Create document
- **Purpose:** Create a new Google Doc.
- **Method + URL:** `POST {BASE_URL}/api/google/docs`
- **Body:** `title` (text ≤255, optional).
- **Copy-paste body:** `{ "title": "Meeting notes" }`
- **Success (200):** raw document object. Save its id → `{documentId}`.

#### Request #63 — Get document
- **Purpose:** Read one document's content.
- **Method + URL:** `GET {BASE_URL}/api/google/docs/{documentId}`
- **Success (200):** raw document object. Show its text content.

#### Request #64 — Append text to document
- **Purpose:** Add text at the end of a document.
- **Method + URL:** `POST {BASE_URL}/api/google/docs/{documentId}`
- **Body:** `text` (required).
- **Copy-paste body:** `{ "text": "New paragraph." }`
- **Success (200):** raw result object.

#### Request #65 — Replace document content
- **Purpose:** Replace the document's whole content.
- **Method + URL:** `PUT {BASE_URL}/api/google/docs/{documentId}`
- **Body:** `content` (required).
- **Copy-paste body:** `{ "content": "Full new text." }`
- **Success (200):** message-style payload. Confirm with the user before sending (it overwrites).

#### Request #66 — Delete document
- **Purpose:** Delete a document.
- **Method + URL:** `DELETE {BASE_URL}/api/google/docs/{documentId}`
- **Success (200):** message-style payload. Confirm with the user before sending.

#### Request #67 — Download document as PDF
- **Purpose:** Get the document as a PDF file.
- **Method + URL:** `GET {BASE_URL}/api/google/docs/{documentId}/pdf`
- **Headers:** `Authorization: Bearer {token}` only. This response is a binary PDF, not JSON. Save the bytes as a file named `document.pdf`, then open/share it.

#### Request #68 — Generate document from template (legacy)
- **Purpose:** Generate a document from a server template.
- **Method + URL:** `POST {BASE_URL}/api/google/docs/generate`
- **Body:** `name`, `service`, `sign` (all required text), `title` (optional).
- **Copy-paste body:** `{ "name": "Amr", "service": "Consulting", "sign": "A. Sallam" }`
- **Success (200):** raw document object. Legacy flow — ask the backend team before building UI on it.

#### Request #69 — Generate document and email it (legacy)
- **Purpose:** Generate a document and email it to people.
- **Method + URL:** `POST {BASE_URL}/api/google/docs/generate-and-email`
- **Body:** `to` (required, array of emails), `subject` (required), `data` (required object), `body` (optional), `filename` (optional ≤255).
- **Copy-paste body:** `{ "to": ["a@b.com"], "subject": "Your document", "data": { "name": "Amr" } }`
- **Success (200):** raw result object. Legacy flow — ask the backend team first.

### Calendar direct

Date format for all Calendar requests: `YYYY-MM-DD HH:MM:SS`, example `"2026-12-05 10:00:00"`. `end` must be after `start`.

#### Request #70 — Create calendar event
- **Purpose:** Add an event to the user's Google Calendar.
- **Method + URL:** `POST {BASE_URL}/api/calendar/events`
- **Body:** `title` (≤255, required), `start` (required), `end` (required), `description` (optional), `attendees` (optional array of emails), `email_notification` (optional object `{send, subject, body}`).
- **Copy-paste body:** `{ "title": "Team meeting", "start": "2026-12-05 10:00:00", "end": "2026-12-05 11:00:00" }`
- **Success (201):** message + data payload with the created event. Save its id → `{eventId}`.

#### Request #71 — List calendar events
- **Purpose:** List events.
- **Method + URL:** `GET {BASE_URL}/api/calendar/events`
- **Success (200):** message + data payload with events. Save each `id` → `{eventId}`.

#### Request #72 — Get one event
- **Purpose:** Read one event.
- **Method + URL:** `GET {BASE_URL}/api/calendar/events/{eventId}`
- **Success (200):** event payload. **Errors:** `404` → "Event not found."

#### Request #73 — Update event
- **Purpose:** Change an event. Send the full event again.
- **Method + URL:** `PUT {BASE_URL}/api/calendar/events/{eventId}`
- **Body:** same as Request #70 (title/start/end required).
- **Success (200):** event payload. **Errors:** `404` → "Event not found."

#### Request #74 — Delete event
- **Purpose:** Remove an event.
- **Method + URL:** `DELETE {BASE_URL}/api/calendar/events/{eventId}`
- **Success (200):** message payload. Confirm with the user before sending.

### Analytics direct (GA4)

#### Request #75 — List Analytics properties
- **Purpose:** List GA4 properties the account can see.
- **Method + URL:** `GET {BASE_URL}/api/google/analytics/properties`
- **Success (200):** message + data payload. Save each property id → `{propertyId}`.

#### Request #76 — Analytics report
- **Purpose:** Get a report (sessions, users, etc.) for one property.
- **Method + URL:** `POST {BASE_URL}/api/google/analytics/properties/{propertyId}`
- **Body (all optional):** `startDate`, `endDate` (dates; defaults `30daysAgo` / `today`), `dimensions` (comma list, default `date,country,deviceCategory`), `metrics` (comma list, default `sessions,totalUsers,activeUsers,bounceRate`).
- **Copy-paste body:** `{}` — defaults are fine for a first version.
- **Success (200):** `{ "message": "Report retrieved successfully.", "data": { ... } }`. Show the rows in `data`.
- **Errors:** `422` bad dates → "Check the dates."

#### Request #77 — Realtime overview
- **Purpose:** Who is on the site right now.
- **Method + URL:** `GET {BASE_URL}/api/google/analytics/properties/{propertyId}/realtime`
- **Success (200):** message + data payload.

#### Request #78 — Home-screen metrics
- **Purpose:** Summary numbers for a property home screen.
- **Method + URL:** `POST {BASE_URL}/api/google/analytics/home-metrics/{propertyId}`
- **Body:** `startDate`, `endDate` (both optional). Copy-paste body: `{}`.
- **Success (200):** message + data payload.

#### Request #79 — Top pages by views
- **Purpose:** Most-viewed pages of a property.
- **Method + URL:** `GET {BASE_URL}/api/google/analytics/viewsbypage/{propertyId}`
- **Success (200):** message + data payload.

### Not for mobile — never call these

#### Request #80 — Scheduler tick (server only)
- `POST {BASE_URL}/api/internal/scheduler/tick` — internal server heartbeat with its own secret token. The app never calls it. Automatic flow runs happen because the server calls this itself.

#### Request #81 — Facebook webhook verify (Meta only)
- `GET {BASE_URL}/api/webhooks/facebook-leads` — Meta's verification call. Not for the app.

#### Request #82 — Facebook webhook receive (Meta only)
- `POST {BASE_URL}/api/webhooks/facebook-leads` — Meta sends leads here. Not for the app.

Old commented-out routes (for example `POST /test/login`) do not exist. If you find a URL not in this file, do not use it. Ask the backend team.

---

## 5. Special flows — follow these recipes exactly

### 5.1 Connect Google (per capability)

Do this recipe when the user taps "Gmail" or "Google Drive" in the Connect sheet.
Register this deeplink in the app first: `brooklynai://connections/google`

**Part A — Connect a capability (first time, or adding a new one):**

1. The user taps the Gmail row. (For Drive, the user taps the Google Drive row.)
2. Send this request. For Gmail, `capability` is `"gmail"`. For Drive, `capability` is `"drive"`.

```http
POST {BASE_URL}/api/connections/google/start
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
X-Client-Platform: mobile
```

```json
{ "capability": "gmail" }
```

3. The response is `{ "redirect_url": "https://accounts.google.com/..." }`.
4. Open `redirect_url` in the system browser or a Custom Tab / SFSafariViewController. Do not open it in a plain WebView without cookies; Google may block sign-in there.
5. The user signs in to Google and approves.
6. Google sends the user to the server. The server sends the user back to your app with this deeplink:
   - Success: `brooklynai://connections/google?status=success`
   - Failure: `brooklynai://connections/google?status=failed&error=<code>`
7. If `status` is `success`: send Request #17 (connections list). Find the connection. Read its `capabilities` array. Update the screen: show the account email and capability chips. Show message: "Google account connected."
8. If `status` is `failed`: show message by `error` value:
   - Any error code → "Connecting failed. Please try again."
   - `server_misconfigured` → "Server setup problem. Please tell the backend team."
9. If the user closes the browser without finishing: nothing happens. The screen stays as it was. No error message.

**Facts you must respect:**

- Connecting Gmail does NOT grant Drive. The consent screen asks only for email sending.
- Connecting Drive grants three capabilities at once: `drive`, `sheets`, `forms`. They share one Google permission (`drive.file`). You cannot connect Sheets without Drive.
- Adding a capability later = run this same recipe again with the new `capability` value. The same connection row grows. The connection `id` stays the same. Old flows keep working.
- Always send `capability`. If you omit it, the connection authorises nothing.
- Always send the `X-Client-Platform: mobile` header. Without it, step 6 never reaches your app.

**Part B — Reconnect (when `needs_reauth` is `true`):**

1. The user taps "Reconnect" on the account row.
2. Send this request. `{connection_id}` = that row's `id` from Request #17.

```http
POST {BASE_URL}/api/connections/{connection_id}/reconnect
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
X-Client-Platform: mobile
```

Body: send `{}` (empty object). The server works out the capability by itself.

3. The response is `{ "connection_id": 7, "redirect_url": "...", "capability": "drive" }`.
4. Open `redirect_url` in the browser. Same as Part A steps 5–8.
5. After success, send Request #17 again. The `needs_reauth` flag should now be `false`.
6. If the reconnect request returns `422` with `no_reconnectable_capability`: show "This account cannot be reconnected. Connect it again." Then run Part A.

### 5.2 Picker — let the user choose a file, form, sheet, or folder

Do this recipe when the user taps "Select" on a Picker field.
Register this deeplink in the app first: `brooklynai://picker/result`

Before you start, you need three values:
- `{workflow_id}` — the flow being edited.
- Node type: `"trigger"` if the field is on the Trigger screen. `"action"` if the field is on a Step screen.
- Node id: for a trigger, `data.trigger.id` from Request #33. For a step, the step `position` (1, 2, 3...).

**Steps:**

1. Send this request. `resource_type` comes from the catalog field's `picker.resource_type`. Values: `drive_file`, `spreadsheet`, `form`, `folder`.

```http
POST {BASE_URL}/api/picker/start
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
X-Client-Platform: mobile
```

```json
{ "resource_type": "form" }
```

2. If the response is `409` with `drive_connection_required`: the user has no Drive connection yet. Show: "Connect your Google Drive first." Run recipe 5.1 with capability `drive`. Then start this recipe again from step 1.
3. On success, the response is `{ "picker_url": "...", "resource_type": "form", "expires_at": "..." }`. The session lives 300 seconds (5 minutes). Move fast.
4. Open `picker_url` in the system browser or Custom Tab. This is Google's page. The user picks a file there.
5. Google sends the user to the server. The server sends the user back to your app:
   - Success: `brooklynai://picker/result?status=success&ticket=<ticket>`
   - Failure: `brooklynai://picker/result?status=failed&error=<code>`
6. If `status` is `failed`, show the message for the `error` code and stop:
   - `picker_cancelled` → "Selection cancelled."
   - `file_not_accessible` → "That file cannot be accessed. Pick another file."
   - `wrong_resource_type` → "That is the wrong kind of file for this field."
   - `oauth_exchange_failed` → "Google sign-in failed. Please try again."
   - `internal_error` → "Something went wrong. Please try again."
7. If `status` is `success`, read `ticket` from the deeplink. Send this request within 300 seconds:

```http
POST {BASE_URL}/api/picker/attach
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

```json
{ "ticket": "<ticket from deeplink>", "workflow_id": 12, "node_type": "trigger", "node_id": 5 }
```

8. On success, the response contains `resource.id` and `resource.name` and `config_key`.
   - Show `resource.name` as the field's text.
   - The server already saved `resource.id` into the node's config. You do not send it again.
   - Still tap Save on the config screen afterwards, to save the other fields.
9. To change the file later: run this whole recipe again for the same node. The new file replaces the old one.
10. To clear a file: save the node config without that field key (Request #35 or #38). There is no "detach" request.

**Attach errors — what to show:**

| Status / code | Show this |
|---|---|
| `410` `picker_ticket_expired` or `picker_ticket_consumed` | "The selection expired. Please pick the file again." Start the recipe again. |
| `404` `picker_ticket_not_found` | "The selection was lost. Please pick the file again." |
| `422` `file_not_accessible` | "That file cannot be accessed. Pick another file." |
| `422` `wrong_resource_type` | "That is the wrong kind of file for this field." |
| `403` `workflow_not_owned` | "This flow is not available." Go to Flows list. |
| `429` | "Too many attempts. Please wait and try again." |

Good news: a failed attach does not destroy the ticket (except expiry). If attach fails with `422`, the user can pick again; run the recipe from step 1 to get a fresh ticket anyway. Simpler and safe.

Never call Request #28 (redeem) in this flow. It destroys the ticket. Attach needs the ticket alive.

### 5.3 Test a flow

1. The user taps "Test" in the Editor.
2. Open Screen 12. Default choice: "Sample data".
3. The user taps "Preview". Send Request #47.
4. Show the preview. Read every warning. Fix problems before running.
5. The user taps "Run test".
   - If the mode is Latest: show the warning dialog first (Screen 12). Latest uses the newest real event. Running it really sends the email and writes the file again. That duplicates real work.
   - Sample mode is always safe. It uses made-up data.
6. Send Request #48.
7. Show the result like Screen 14.
8. Test runs never disturb automatic polling. Draft and paused flows can be tested.

### 5.4 Token expired / account needs reconnect

**Token expired (any request returns `401`):**
1. Delete the saved token.
2. Go to the Login screen.
3. Show: "Your session expired. Please log in again."
There is no refresh-token request for the app login. The user logs in again.

**Google account needs reconnect:**
- When a connection has `needs_reauth: true`, show a red "Reconnect" button on its row.
- Do not let the user save a trigger or step using that connection. Show: "Reconnect this account first."
- Reconnect with recipe 5.1 Part B.
- Note: an expired Google access token is normal. The server refreshes it alone. Only `needs_reauth: true` means action is needed.

### 5.5 Run a flow manually (without test data)

Use this when the user taps a "Run now" action outside the Test screen.
1. Send Request #46 with body `{}`.
2. The run happens immediately. The response is the finished execution.
3. Show it like Screen 14.
4. If the response is `409`: the flow is paused, or another run is in progress. Show: "This flow cannot run right now."
5. Draft flows CAN run. Paused flows CANNOT. Test runs (5.3) work for both.

---

## 6. Things that will break if you do them wrong

1. **Forgetting `X-Client-Platform: mobile`** on connect, reconnect, or picker start. Result: Google redirects to a web page. The user never returns to the app. Check this header first when "connect does nothing".
2. **Running a Latest test.** It re-sends a real email to a real person and writes a duplicate row and file. Latest is for Preview. Run Sample instead.
3. **Letting the user pick Docs, Calendar, or Analytics actions.** They have no backend handlers. Hide every catalog node where `executable` is `false`. Analytics must also be hidden today (its flag is wrong; the backend team will fix it).
4. **Trusting HTTP 200 from Picker.** Always read the body `status` and the deeplink `status`. `200` + `"failed"` means failed.
5. **Inserting `{{ trigger }}` alone.** It is invalid. Only insert full paths from the variables list, like `{{ trigger.output.email }}`. Always insert via the "Pick a value" button. Never let the user type `{{ }}` by hand if you can avoid it.
6. **Putting object/array variables inside text.** Example: `{{ trigger.answers }}` inside an email body. It saves fine, then fails during the run. Grey those rows out in the picker.
7. **Assuming an optional variable always has a value.** `trigger.output.email` can be empty. If a Gmail `to` field is only that variable, the send fails. Show the "may be empty" warning.
8. **Promising Gmail inbox features.** The backend scope is send-only. No reading email. No labels. Fix any app text that says "receive" or "manage" emails.
9. **Offering "Manual" as a trigger.** No such trigger exists. "Manual" in History comes from `trigger_source`. The trigger list comes only from the catalog.
10. **Hardcoding apps, triggers, actions, or fields.** Everything renders from Request #16 (catalog). If the backend adds an app, your app must show it with no app update.
11. **Renumbering steps after delete.** The backend leaves gaps on purpose. Show steps in `position` order. Gaps are fine.
12. **Sending `[]` for an empty config.** Send `{}`. `[]` fails validation.
13. **Calling Picker redeem before attach.** Redeem destroys the ticket. Attach then fails. In workflow flows, attach only.
14. **Expecting instant automatic runs.** Poll triggers check about every 5 minutes. A new form response can wait up to ~5 minutes before the flow runs. Show "Waiting for the next check" states honestly. Do not show a spinner forever; refresh History on pull-down.
15. **Showing raw error codes to the user.** Codes like `oauth_exchange_failed` are for you. The user sees the plain messages in this file.
16. **Building a global History screen.** There is no "all executions" endpoint. History is always inside one flow.
17. **Adding a "Delete forever" button.** Deleted flows can only be restored. No permanent delete exists.
18. **Adding social login buttons.** Google login returns to a web page, not the app. Facebook link returns JSON, not a deeplink. Email + password only, until the backend team ships mobile returns.
19. **Treating a `404` as a crash.** Another user's item and a deleted item both return `404` on purpose. Show "Not found" and reload the list.
20. **Ignoring `Retry-After` on `429`.** Wait the full seconds. Hammering the login endpoint locks the user out longer.


---

## 7. Your current screens are missing these — build them

The screenshots were built against an older API version.
Tick each item as you build it.

- [ ] **Validate button + error list** in the Editor. Uses Request #43. Show errors like Screen 11. Disable Activate until valid.
- [ ] **Activate / Pause buttons** in the Editor. Use Requests #44 / #45. Badge follows `status`.
- [ ] **Test preview screen** with mode picker (Latest / Sample / Custom) + warnings + Run button. Uses Requests #47 / #48. Latest shows the duplicate warning dialog.
- [ ] **"Pick a value" button** on every text/email field in Step config. Uses Request #42. Inserts `{{ path }}`. Optional rows say "may be empty". Object/array rows are greyed out.
- [ ] **Picker "Select" buttons** on resource fields (form, spreadsheet, folder, file). Use recipe 5.2. Register deeplink `brooklynai://picker/result`.
- [ ] **Connection deeplink handling**: register `brooklynai://connections/google`. On return, reload Request #17.
- [ ] **Capability chips** on account rows (Gmail / Drive / Sheets / Forms from `capabilities`).
- [ ] **Reconnect button + red warning** when `needs_reauth` is `true`. Uses Request #21.
- [ ] **Hide Docs, Calendar, Analytics** programs and actions (catalog `executable: false`; Analytics hidden until backend confirms). On `409 not_implemented`, reload catalog and hide the item.
- [ ] **Gmail step fields**: add CC, BCC, and an HTML switch. Uses Request #38 `config` keys `cc`, `bcc`, `is_html`.
- [ ] **Trigger interval picker**: 5 min / 10 min / 1 hour / 1 day → `interval_minutes` 5 / 10 / 60 / 1440 (Request #35).
- [ ] **Execution step cards**: expandable Input / Output / Error per step (Request #50 `steps[]`). Gmail output shows `sent` and `message_id`.
- [ ] **Deleted screen wiring**: list with `?trashed=true`, Restore button (Request #41). No "delete forever".
- [ ] **Fix Gmail row copy**: change "Send, receive, and manage emails" to "Send emails through Google Gmail."
- [ ] **History labels from `trigger_source`**: Manual / Test / Automatic / Scheduled. Never offer "Manual" as a trigger.
- [ ] **Remove any test-login shortcut** and handle login `429` with a countdown (Rule 9).
- [ ] **Connection dropdowns filtered by capability**: a Gmail step only lists connections whose `capabilities` contains `gmail`, and so on.
- [ ] **Empty-Picker-field guard**: a required Picker field left empty must block Save with "Please select a file first." (Validate also catches it, but block early.)
- [ ] **Profile screen**: name/email (Request #3), Log out (Request #4), Deactivate (Request #5) with confirm dialog.

---

## 8. Before you say done — final checklist

Go screen by screen. Every box must be ticked.

**Login / Register / Password**
- [ ] Login sends Request #2 and saves `data.token`.
- [ ] Wrong password shows "Wrong email or password."
- [ ] `429` disables the button for `Retry-After` seconds.
- [ ] Register sends Request #1, then Request #2 automatically.
- [ ] Forgot sends Request #6; Reset sends Request #7; success goes to Login.
- [ ] No Google/Facebook login buttons anywhere.

**Flows list**
- [ ] Screen load sends Requests #31, #16, #17.
- [ ] Total = item count. Active badge = count of `status == "active"`.
- [ ] Create button opens Screen 7. Create sends Request #32 and opens the Editor.
- [ ] Trash asks for confirm, sends Request #40, reloads the list.
- [ ] Play icon opens Editor + Test flow. It does not run anything directly.
- [ ] Deleted pill opens Screen 6 (`?trashed=true`). Restore sends Request #41.
- [ ] Globe icon sends nothing.

**Connect Google**
- [ ] Gmail row sends Request #19 with `capability: "gmail"` AND `X-Client-Platform: mobile`.
- [ ] Drive row sends Request #19 with `capability: "drive"` AND the mobile header.
- [ ] `redirect_url` opens in browser/Custom Tab.
- [ ] Deeplink `brooklynai://connections/google?status=success` reloads Request #17.
- [ ] Account rows show email + capability chips.
- [ ] `needs_reauth: true` shows Reconnect → Request #21 with mobile header.
- [ ] Docs/Calendar/Analytics are hidden or "Coming soon".
- [ ] Gmail row text says send-only.

**Editor**
- [ ] Screen load sends Requests #33 and #27.
- [ ] Trigger card opens Screen 9. Save sends Request #35.
- [ ] Picker fields use recipe 5.2 (Requests #23 → deeplink → #26). File name shows after attach.
- [ ] Add action sends Request #37, then opens Step config.
- [ ] Step Save sends Request #38 with ALL fields.
- [ ] "Pick a value" sends Request #42 and inserts `{{ path }}`.
- [ ] Optional variables show "may be empty". Object/array rows are disabled.
- [ ] Validate sends Request #43 and shows Screen 11.
- [ ] Activate sends Request #44 only when valid. Pause sends Request #45.
- [ ] Delete step sends Request #39. Position gaps are shown as-is.

**Test**
- [ ] Test opens Screen 12. Preview sends Request #47 before any run.
- [ ] Warnings are shown. `resolved_config: null` disables Run.
- [ ] Latest mode shows the duplicate warning dialog before Request #48.
- [ ] Run result shows like Screen 14.

**History / Execution**
- [ ] History sends Request #49. Titles come from `trigger_source`. Badges come from `status`.
- [ ] Duration is computed on device. No duration field is read from the API.
- [ ] Detail sends Request #50. Trigger card shows payload or "No data".
- [ ] Step cards expand: Input, Output, Error.
- [ ] Running executions re-poll every 3 seconds, max 20 times.

**Errors everywhere**
- [ ] Any `401` → delete token → Login → "Your session expired. Please log in again."
- [ ] Any `429` → wait `Retry-After` seconds → "Too many attempts. Please wait and try again."
- [ ] Any `422` → field messages under fields.
- [ ] Any `409 not_implemented` → "This feature is not available yet." + reload catalog.
- [ ] No internet → "No connection. Check your internet and tap Retry." + Retry button.
- [ ] No raw error codes are ever shown to the user.

**Final checks**
- [ ] No hardcoded app/trigger/action/field lists. Everything renders from Request #16.
- [ ] No ID is typed by hand anywhere. Every ID comes from a response.
- [ ] `X-Client-Platform: mobile` is present on Requests #19, #21, #23.
- [ ] Empty configs send `{}`, never `[]`.
- [ ] Requests #80, #81, #82 are never called.

When every box is ticked, the app matches this guide.
