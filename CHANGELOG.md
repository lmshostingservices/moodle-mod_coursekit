# Changelog

## 1.3.0 - 2026-11-27

Course Kit is now marked Stable: every go-live test on Moodle 4.5, 5.2 and 5.3 passed.

Added
- Bring your own AI key. With a yearly LMS Labs subscription for Course Kit (US$500 per year plus GST, one plan, no tiers), AI drafting runs on your Moodle AI providers or your own Anthropic, OpenAI or Google Gemini key, straight from your site to your provider. Keys and the licence are shared with every LMS Labs plugin through AI Grader Central Config 1.2.0 or later; Course Kit never stores provider keys.
- Licence panel in the admin centre (AI and compliance): plan, renewal date, the provider and model in use, a 14-day grace period notice, and links to subscribe or manage Bring your own AI.
- Separate AI policy for Bring your own AI, so users accept it again when the provider changes.
- PHPUnit tests for licence rules, routing, prompt parity with LMS Labs credits, logging, grace period and the upgrade transition. CI installs the shared engine on Moodle 4.5, 5.2 and 5.3.

Changed
- AI provider choices are now LMS Labs credits (one-off purchase) and Bring your own AI (yearly subscription). New sites start on LMS Labs credits.
- Moodle AI is part of Bring your own AI. Sites upgrading with Moodle AI drafting switched on keep using it for 30 days, with a notice showing the date.
- The AI log records "Bring your own AI" with the provider and model (never the key).
- LMS Labs credits use the live LMS Labs Moodle plugin API (`/api/moodle/coursekit/generate` and `/api/moodle/credits`) with the site address and API key, the same as other LMS Labs plugins. The API URL can stay empty for https://lms-labs.com. Sites with unlimited credits see "Unlimited credits", and running out of credits gets a clear message.

## 1.2.1 - 2026-11-26

Fixed
- The Course Kit activity list (mod/coursekit/index.php) crashed with a fatal error on every Moodle version.
- Blocks shown on the course page could be set to "must view" completion, which learners could never meet. The option is now switched off for those blocks and the form explains why.
- People who may only read the AI log (mod/coursekit:viewailog) can now reach it from site administration.

Changed
- Course pages with many Course Kit blocks need far fewer database queries: blocks and templates are read once per page.

Added
- Behat acceptance tests, and PHPUnit tests for backup and restore, default capabilities, the clean-up task and the activity list event.

## 1.2.0 - 2026-11-24

Fixed
- Accordions now work for learners on Moodle 4.5 to 5.2. Moodle's HTML cleaner only accepts them from 5.3, so all five starter templates lost their FAQ sections on older versions.
- The Library link in each activity's settings menu opened a missing page.
- Ticking "Includes AI-generated text" no longer deletes your own images, video and audio.
- Choosing "Start from a blank block" now shows the editor straight away.
- New templates start at version 1 (they started at 2).
- Duplicating a missing template shows an error instead of a fatal error.

Added
- Eight new components: learning outcomes, timeline, key terms, quote, contact card, resource list, button link and image with caption, plus an Important callout. Sites that already approved their design system keep their approved list; switch the new components on in the design studio.
- Learning outcomes block that shows the course's Moodle learning outcomes, with a link to Moodle 5.3's learning outcomes page. AI drafts for a course are told its real outcomes.
- Responsible AI (EU AI Act): the AI policy is shown before it is accepted, a daily AI request limit per person, an optional link to your AI guidance (Art. 4), the log keeps the published content, whether the reviewer changed the draft and the model used, an oversight figure in the admin centre, log filters and CSV download, and retention of at least six months. Unreviewed drafts are now logged as Expired.
- Search in the template picker.
- docs/eu-ai-act.md with the classification and the provider and deployer split.

Changed
- Updating a copied block to the latest template now shows the new version and warns that local edits will be replaced.
- Changing a template refreshes the saved snapshot of every linked block, so restores and template deletion keep the latest version. The template editor says how many blocks and courses a change affects.
- Deleting an activity keeps its AI log entries until the retention period ends.
- The reviewer's approved text goes through the design system check too (their own images are kept).
- Brand colours that are too light for text get a darker text shade automatically (WCAG AA), with a note in the design studio.
- Plugin buttons and links follow the theme's brand colour.
- Checklist items show a tick, not an empty box. Styled lists keep their list semantics for screen readers.
- The LMS Labs API URL must use https; the credit balance is cached and read with a 5 second timeout; the saved API key can be removed.
- Files of hidden, unused templates are only available to template managers.
- Privacy API describes the course details and site identifier sent to LMS Labs and the published content in the log. The AI policy preference is removed on uninstall.
- The Transparency safeguard is labelled as good practice, not a legal requirement.

## 1.1.0 - 2026-11-24

- Template studio: choose Blank, Copy a starter or Draft with AI, then build with one-click design blocks, course detail chips and a live preview.
- Visual template picker on the activity form, with cards grouped by type and a preview filled with the course's real details.
- "Keep in sync" and "Copy and edit" shown as cards.
- Downloadable and copyable AI style prompt built from the admin's approved design system, for use in any AI tool.
- "Includes AI-generated text" checkbox for templates and blocks, so AI text written outside Moodle still gets the learner label and design-system check.
- Moodle Design System styling across the activity form, including dropdowns, fields and buttons.
- Corner radius options now follow the MDS radius scale (4, 8, 12, 16).
- Tested on Moodle 4.5, 5.0, 5.2 and 5.3 (PostgreSQL 16 and 17).

## 1.0.0 - 2026-11-24

- First release: template library, linked and copied content blocks, placeholders, design system studio with approval, visual admin centre, AI drafting through Moodle AI or LMS Labs credits with EU AI Act safeguards, Privacy API, backup and restore.
