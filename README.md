# Course Kit (mod_coursekit)

Reusable course outlines, introductions, getting-started guides, assessment instructions and weekly overviews that any teacher can add to any Moodle™ course in two clicks. Built by LMS Labs (LMS Hosting Services).

## What it does

| | Course Kit |
|---|---|
| Create a content type | Edit a template in the normal Moodle editor, with one-click design blocks and a live preview |
| Starter content | Five ready-made templates built on the design system |
| Course details | Placeholders such as `{coursefullname}` and `{teachers}` fill in automatically |
| Learning outcomes | The Learning outcomes block shows the course's own Moodle learning outcomes when it has them |
| Reuse across courses | Linked blocks follow the library; copies show "update available" with a preview |
| Versioning | Every template change bumps its version, and linked blocks follow it |
| Look and feel | Admin-approved design system with 18 components, live preview, light and dark mode, automatic text contrast |
| AI | Optional AI drafting with human review, learner labels and a full activity log |

## Features

- **Template library** for managers, with type filters, preview, duplicate, hide and delete.
- **Content blocks** in courses, shown on the course page (like a label) or on their own page.
- **Linked or copied**: linked blocks always show the latest template; copies can be edited for one course and offer an update with a preview and a warning before local edits are replaced.
- **Placeholders**: `{coursefullname}`, `{courseshortname}`, `{coursecategory}`, `{startdate}`, `{enddate}`, `{teachers}`, `{sitename}`.
- **Design system studio**: brand colour (text shades are adjusted automatically to keep WCAG AA contrast), corner style and 18 content components: hero, learning outcomes, callout, cards, numbered steps, timeline, checklist, accordion, key terms, stats row, table, key point, quote, contact card, resource list, button link, image with caption and pill. A site administrator approves it, and the approval is invalidated if anything changes.
- **Learning outcomes**: when Moodle's outcomes are switched on and the course has outcomes, the Learning outcomes block lists them (with a link to Moodle 5.3's learning outcomes page that shows the linked activities). Otherwise the list the author wrote is shown.
- **AI drafting (optional, off by default)** through either the Moodle AI subsystem or LMS Labs credits.
- **Visual admin centre** at Site administration > Plugins > Activity modules > Course Kit.
- Backup and restore, Privacy API, events, completion on view, scheduled log clean-up.

## Responsible AI (EU AI Act)

Course Kit's AI drafting writes course information for teachers to review. It does not assess learners, so it is not a high-risk use under Annex III. The controls below support the transparency and AI literacy duties and follow good practice for human oversight and record keeping. See `docs/eu-ai-act.md` for the full analysis. This is not legal advice.

- Off by default, capability based (`mod/coursekit:useai`), with a daily request limit per person.
- AI output must use the approved design system; anything else is removed automatically before review.
- Nothing is published automatically. The reviewer edits the draft and must confirm editorial responsibility.
- Learners see an "AI-assisted, reviewed by a person" label with the reviewer and date, and the HTML is marked `data-ai-generated="true"`.
- Users read and accept the AI policy before their first request and see what is sent. You can link your own AI guidance or training (Art. 4).
- Every request is logged with prompt, AI output, published content, whether the reviewer changed it, the model, credits and review decision. The admin centre shows how often reviewers edit drafts, and the log can be filtered and downloaded as CSV. Retention is at least six months.
- Only course-level details are sent, never learner data. The Privacy API covers every record.

## Outside service: LMS Labs credits (optional)

AI drafting can use the LMS Labs AI service instead of the Moodle AI subsystem. This is a paid service from LMS Hosting Services. To use it, get an API URL and key from your LMS Labs account, then choose "LMS Labs credits" in the admin centre (AI and compliance) and enter them. The URL must use https.

When it is used, the teacher's brief and basic course details (course name, short name, category, dates and learning outcome names) are sent to LMS Labs with an anonymous site identifier for billing. No learner data and no user identity is sent. Without a key, Course Kit works fully and AI drafting can use the Moodle AI subsystem or stay off.

API used by the client in `classes/local/lmslabs_client.php`:

- `POST {apiurl}/v1/coursekit/generate` with `{prompt, format, plugin, pluginversion}`, Bearer API key and an anonymous `X-LMSLabs-Site` header. Expected reply: `{success, content, credits_used, credits_remaining, model}`. HTTP 402 means not enough credits.
- `GET {apiurl}/v1/credits` returns `{success, credits_remaining}`.

## Requirements

Moodle 4.5 to 5.3 and PHP 8.1 or later (Moodle 5.x needs PHP 8.2 or later). Works with PostgreSQL and MySQL/MariaDB. Learning outcome links to activities need Moodle 5.3.

## Installation

1. Unzip into `mod/coursekit` (on Moodle 5.1 and later, `public/mod/coursekit`), or upload the ZIP at Site administration > Plugins > Install plugins.
2. Visit Site administration > Notifications.
3. Open Site administration > Plugins > Activity modules > Course Kit to review the starter templates and approve the design system.
4. Optional: switch on AI drafting in the admin centre's AI and compliance tab.

## Support

- Issue tracker: https://github.com/lmshostingservices/moodle-mod_coursekit/issues
- Documentation: https://lmslabs.com.au/docs/course-kit

## Licence

GNU GPL v3 or later. Copyright 2026 LMS Hosting Services (LMS Labs). Moodle™ is a registered trademark of Moodle Pty Ltd.
