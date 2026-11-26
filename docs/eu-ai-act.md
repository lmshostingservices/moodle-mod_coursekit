# Course Kit and the EU AI Act

Course Kit 1.3.0. Checked against the AI Act text and guidance available on 24 November 2026. This is the provider's technical analysis, not legal advice.

## 1. What the AI does

Course Kit can draft course information (outlines, introductions, instructions, weekly plans) from a teacher's brief. A person must review, edit and approve every draft before anything is published. The AI never sees learner data and never evaluates, grades, admits or monitors learners.

## 2. Classification

| Use | Classification | Reason |
|---|---|---|
| Drafting course information for a teacher to review | Not high-risk; transparency and AI literacy duties apply | Not an Annex III point 3 use: it does not decide access, evaluate learning outcomes, steer an individual's learning or monitor tests. |
| Learner-facing published content | Article 50 good practice | Art. 50(4) applies to text published to inform the public on matters of public interest, and has an exception for human-reviewed text under editorial responsibility. Course Kit labels anyway. |
| Machine-readable marking (Art. 50(2)) | Supported | Published AI-assisted content is wrapped in an element marked `data-ai-generated="true"`. |
| Prohibited practices (Art. 5) | None | No emotion recognition, profiling or manipulation. |

## 3. Key dates

| Duty | From |
|---|---|
| Prohibitions and AI literacy (Art. 4) | 2 February 2025 |
| General-purpose AI model duties (for model providers) | 2 August 2025 |
| Article 50 transparency | 2 August 2026 |
| Art. 50(2) marking for systems already on the market | 2 December 2026 |
| Annex III high-risk duties (not expected to apply to Course Kit) | 2 December 2027 |

## 4. Who does what

- **LMS Hosting Services (provider of Course Kit):** design the safeguards below, keep this document and the instructions current, mark AI output, pass on model information from the LMS Labs service, and fix reported problems.
- **The school, RTO or company running Moodle (deployer):** decide whether to switch AI on, give staff AI guidance or training (Art. 4), make sure reviewers really check drafts, and keep the log for its retention period.
- **The model supplier** (your Moodle AI provider, the vendor behind your own key with Bring your own AI, or the model behind LMS Labs): general-purpose AI model duties (Arts. 53 and 55).
- **Bring your own AI:** calls go from the deployer's Moodle site straight to the provider the deployer chose, under the deployer's own agreement with that provider. The safeguards below apply in the same way whichever provider writes the draft, and the log records the provider and model.

## 5. Safeguards and where they are

| Need | Article | Course Kit feature |
|---|---|---|
| Human oversight | Art. 14 (good practice) | Nothing is published until a named person edits and approves the draft and confirms responsibility. |
| Spotting rubber-stamping | Art. 14 (good practice) | The log records whether the reviewer changed the draft; the admin centre shows the share of drafts edited and warns when it is near zero. |
| Record keeping | Art. 12 (good practice) | Every request: who, prompt, AI output, published content, model or request id, credits, design changes, reviewer and time. Kept 6 months to 5 years; filter and CSV download. Kept when an activity is deleted. |
| Transparency to learners | Art. 50 | "AI-assisted, reviewed by a person" label with reviewer and date, plus `data-ai-generated="true"`. |
| AI literacy | Art. 4 | Notice before each use, AI policy shown and accepted before the first request, optional link to the organisation's AI guidance. |
| Control of use | Arts. 4 and 26 (good practice) | Off by default, capability based, daily request limit per person, site-wide switch. |
| Output control | Art. 15 (good practice) | Output is limited to the approved design system; scripts, styles, unknown classes and media are removed. |
| Data protection | GDPR | Only course details and the brief are sent, never learner data. With Bring your own AI they go only to the site's chosen provider; API keys are held by AI Grader Central Config and never logged. Privacy API covers all records. |

## 6. Instructions for use (summary)

- Intended purpose: drafting course information for review by teaching staff.
- Not intended for: grading, feedback on learner work, decisions about learners, or content published without review.
- Known limits: drafts can contain wrong, outdated or biased statements and may read less naturally in languages other than English. Square-bracket gaps such as [add due date] must be filled in by a person.
- To pause AI: switch off "Enable AI drafting" in the admin centre. Everything else keeps working.

## 7. Still to do as provider

- Confirm the real LMS Labs API and add the model name it returns to the log.
- Check the final Commission guidance on Article 50 marking once a year and update this document.

## Sources

- Regulation (EU) 2024/1689 (AI Act), EUR-Lex.
- Commission Code of Practice on marking and labelling AI-generated content (June 2026).
- Commission guidelines on Article 50 transparency obligations (July 2026).
- Digital Omnibus on AI (adopted July 2026).
