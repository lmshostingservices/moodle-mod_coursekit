# Course Kit (mod_coursekit)

Reusable course outlines, introductions, getting-started guides, assessment instructions and weekly overviews that any teacher can add to any Moodle course in two clicks. Built by LMS Labs as a modern, no-code alternative to Catalyst IT's custom content types plugin (mod_cms).

## Why Course Kit

| | Catalyst mod_cms | Course Kit |
|---|---|---|
| Create a content type | Admin writes a Mustache template | Edit a template in the normal Moodle editor |
| Starter content | None | Five ready-made templates built on the design system |
| Course details | Data sources and template variables | Placeholders such as `{coursefullname}` and `{teachers}` fill in automatically |
| Reuse across courses | One type, separate instances | Linked blocks follow the library, copies show "update available" |
| Versioning | No | Every template change bumps its version |
| Look and feel | Whatever the template author writes | Admin-approved design system with live preview, light and dark mode |
| AI | No | Optional AI drafting with EU AI Act safeguards |

## Features

- **Template library** for managers, with type filters, preview, duplicate, hide and delete.
- **Content blocks** in courses, shown on the course page (like a label) or on their own page.
- **Linked or copied**: linked blocks always show the latest template; copies can be edited for one course and offer a one-click update.
- **Placeholders**: `{coursefullname}`, `{courseshortname}`, `{coursecategory}`, `{startdate}`, `{enddate}`, `{teachers}`, `{sitename}`.
- **Design system studio**: brand colour, corner style and ten content components (hero, callout, cards, steps, checklist, accordion, stats, table, key point, pill) with a live preview. A site administrator approves it, and the approval is invalidated if anything changes.
- **AI drafting (optional, off by default)** through either the Moodle AI subsystem or LMS Labs credits.
- **Visual admin centre** at Site administration > Plugins > Activity modules > Course Kit.
- Backup and restore, Privacy API, events, completion on view, scheduled log clean-up.

## EU AI Act safeguards

- Off by default, capability based (`mod/coursekit:useai`).
- AI output must use the approved design system; anything else is removed automatically before review.
- Nothing is published automatically. The reviewer edits the draft and must confirm editorial responsibility.
- Learners see an "AI-assisted, reviewed by a person" label with the reviewer and date, and the HTML is marked `data-ai-generated="true"` (Art. 50 transparency).
- Users see a notice about what is sent and the limits of AI, and accept the AI policy before their first request (Art. 4 AI literacy).
- Every request is logged with prompt, response, provider, credits and review decision, with configurable retention.
- Only course-level details are sent, never learner data. The Privacy API covers every record.

These controls support compliance but are not legal advice.

## LMS Labs credits

Choose "LMS Labs credits" as the provider in the admin centre and enter the API URL and key. The client lives in `classes/local/lmslabs_client.php`:

- `POST {apiurl}/v1/coursekit/generate` with `{prompt, format, plugin, pluginversion}`, Bearer API key and an anonymous `X-LMSLabs-Site` header. Expected reply: `{success, content, credits_used, credits_remaining}`. HTTP 402 means not enough credits.
- `GET {apiurl}/v1/credits` returns `{success, credits_remaining}`.

## Requirements

Moodle 4.5 to 5.3, PHP 8.1 or later. Tested on Moodle 4.5, 5.0, 5.2 and 5.3 with PostgreSQL 16 and 17.

## Installation

Unzip into `mod/coursekit` and visit Site administration > Notifications.

## Licence

GNU GPL v3 or later. Copyright 2026 LMS Hosting Services (LMS Labs).
