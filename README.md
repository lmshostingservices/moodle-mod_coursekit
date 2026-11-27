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
| AI | Optional AI drafting with human review, learner labels and a full activity log, on LMS Labs credits or your own AI key |

## Features

- **Template library** for managers, with type filters, preview, duplicate, hide and delete.
- **Content blocks** in courses, shown on the course page (like a label) or on their own page.
- **Linked or copied**: linked blocks always show the latest template; copies can be edited for one course and offer an update with a preview and a warning before local edits are replaced.
- **Placeholders**: `{coursefullname}`, `{courseshortname}`, `{coursecategory}`, `{startdate}`, `{enddate}`, `{teachers}`, `{sitename}`.
- **Design system studio**: brand colour (text shades are adjusted automatically to keep WCAG AA contrast), corner style and 18 content components: hero, learning outcomes, callout, cards, numbered steps, timeline, checklist, accordion, key terms, stats row, table, key point, quote, contact card, resource list, button link, image with caption and pill. A site administrator approves it, and the approval is invalidated if anything changes.
- **Learning outcomes**: when Moodle's outcomes are switched on and the course has outcomes, the Learning outcomes block lists them (with a link to Moodle 5.3's learning outcomes page that shows the linked activities). Otherwise the list the author wrote is shown.
- **AI drafting (optional, off by default)** through LMS Labs credits or Bring your own AI (your Moodle AI providers, or your own Anthropic, OpenAI or Google Gemini key).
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

## Pricing

| | LMS Labs credits | Bring your own AI |
|---|---|---|
| Course Kit | One-off purchase | Yearly subscription: **US$500 per year plus GST** for Course Kit alone, no tiers |
| AI drafting | Charged to your LMS Labs credits | Your own provider bills you directly; no LMS Labs credits used |
| Where AI calls run | LMS Labs server | Your Moodle site, straight to your provider |

The template library, design system, linked blocks and everything else that is not AI drafting work the same on both. LMS Labs credits stay available on every site as the no-key option.

## Bring your own AI key (optional)

With a yearly LMS Labs Bring your own AI subscription, Course Kit drafts with your own AI instead of LMS Labs credits:

- **Moodle AI**: any provider set up under Site administration > General > AI that can generate text (Moodle 4.5: OpenAI, Azure OpenAI; 5.2: also Gemini, AWS Bedrock, Ollama, DeepSeek; 5.3: also Anthropic).
- **Your own key**: Anthropic, OpenAI or Google Gemini, entered once for every LMS Labs plugin.

Keys and the licence live in **AI Grader Central Config** (`local_aiconfig`) 1.2.0 or later, at Site administration > Plugins > Local plugins > Bring your own AI. Course Kit never stores provider keys. To set it up:

1. Install AI Grader Central Config 1.2.0 or later.
2. In Course Kit's admin centre, open AI and compliance, choose **Bring your own AI** and select **Subscribe yearly**. This opens the Course Kit plan (US$500 per year plus GST) on the Bring your own AI page; Stripe Checkout takes payment and the licence key installs itself when you return.
3. On the Bring your own AI page, set **Text** to Moodle AI or your own key.

Course Kit only uses the Text service. Calls go from your Moodle site straight to your provider; LMS Labs only sees the daily licence check. Drafts get exactly the same instructions as LMS Labs credits drafts, and the design system check, human review, learner label and AI log work the same way. "Manage Bring your own AI" opens the licence page, where "Manage billing" opens Stripe's billing portal.

If the subscription lapses, AI drafting keeps working for a 14-day grace period with a notice in the admin centre, then stops until you renew or choose LMS Labs credits. Published content and learners are never affected.

**Upgrading from 1.2:** Moodle AI is now part of Bring your own AI. Sites that were drafting with Moodle AI keep using it for 30 days after the upgrade, with a notice showing the date, then need a subscription or LMS Labs credits.

## Outside service: LMS Labs credits (optional)

AI drafting can use the LMS Labs AI service, with no subscription. This is a paid service from LMS Hosting Services. To use it, get an API key for your site from your LMS Labs account, then choose "LMS Labs credits" in the admin centre (AI and compliance) and enter it. The API URL can stay empty for the LMS Labs service (https://lms-labs.com); a custom URL must use https.

When it is used, the teacher's brief and basic course details (course name, short name, category, dates and learning outcome names) are sent to LMS Labs with the site address and API key, which LMS Labs uses to bill credits. No learner data and no user identity is sent. Without a key, Course Kit works fully and AI drafting can use Bring your own AI or stay off.

API used by the client in `classes/local/lmslabs_client.php`:

It uses the same contract as every LMS Labs Moodle plugin (`siteUrl` and `apiKey` in the JSON body, or the query string for GET, over https):

- `POST {apiurl}/api/moodle/coursekit/generate` with `{siteUrl, apiKey, prompt, format, pluginComponent, pluginVersion, moodleVersion}`. Reply: `{success, content, creditsUsed, creditsRemaining, isUnlimited, model}`. Out of credits is HTTP 200 with `{success: false, error: "INSUFFICIENT_CREDITS", purchaseUrl}`; HTTP 401 means the key was not issued for this site.
- `GET {apiurl}/api/moodle/credits?siteUrl=&apiKey=` returns `{success, credits, isUnlimited}`.

## Requirements

Moodle 4.5 to 5.3 and PHP 8.1 or later (Moodle 5.x needs PHP 8.2 or later). Bring your own AI also needs AI Grader Central Config (`local_aiconfig`) 1.2.0 or later and the PHP sodium extension. Works with PostgreSQL and MySQL/MariaDB. Learning outcome links to activities need Moodle 5.3.

## Installation

1. Unzip into `mod/coursekit` (on Moodle 5.1 and later, `public/mod/coursekit`), or upload the ZIP at Site administration > Plugins > Install plugins.
2. Visit Site administration > Notifications.
3. Open Site administration > Plugins > Activity modules > Course Kit to review the starter templates and approve the design system.
4. Optional: switch on AI drafting in the admin centre's AI and compliance tab, with LMS Labs credits or Bring your own AI (needs AI Grader Central Config 1.2.0 or later).

## Support

- Issue tracker: https://github.com/lmshostingservices/moodle-mod_coursekit/issues
- Documentation: https://lmslabs.com.au/docs/course-kit

## Licence

GNU GPL v3 or later. Copyright 2026 LMS Hosting Services (LMS Labs). Moodle™ is a registered trademark of Moodle Pty Ltd.
