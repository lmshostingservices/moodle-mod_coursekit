<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Starter templates installed with the plugin.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\local;

/**
 * Starter template content. Editable after install from the template library.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class starter_templates {
    /**
     * Starter HTML keyed by category.
     *
     * @return string[]
     */
    public static function get(): array {
        return [
            'outline' => <<<'HTML'
<div class="ck-hero"><p class="ck-eyebrow">Course outline</p><h3>{coursefullname}</h3>
<p>{courseshortname} · {coursecategory} · {startdate} to {enddate}</p></div>
<div class="ck-stats">
<div class="ck-stat"><span class="ck-stat__value">[12]</span><span class="ck-stat__label">weeks</span></div>
<div class="ck-stat"><span class="ck-stat__value">[4]</span><span class="ck-stat__label">assessments</span></div>
<div class="ck-stat"><span class="ck-stat__value">[6 h]</span><span class="ck-stat__label">per week</span></div>
</div>
<div class="ck-outcomes ck-outcomes--auto"><p class="ck-outcomes__title">What you will learn</p>
<ul>
<li>[Learning outcome 1]</li>
<li>[Learning outcome 2]</li>
<li>[Learning outcome 3]</li>
</ul></div>
<h4>How the course is organised</h4>
<table class="ck-table">
<thead><tr><th scope="col">Week</th><th scope="col">Topic</th><th scope="col">Key tasks</th></tr></thead>
<tbody>
<tr><td>1</td><td>[Topic]</td><td>[Reading, activity or quiz]</td></tr>
<tr><td>2</td><td>[Topic]</td><td>[Reading, activity or quiz]</td></tr>
<tr><td>3</td><td>[Topic]</td><td>[Reading, activity or quiz]</td></tr>
</tbody>
</table>
<h4>Assessment summary</h4>
<table class="ck-table">
<thead><tr><th scope="col">Assessment</th><th scope="col">Type</th><th scope="col">Due</th></tr></thead>
<tbody>
<tr><td>[Assessment 1]</td><td>[Type]</td><td>[Date]</td></tr>
<tr><td>[Assessment 2]</td><td>[Type]</td><td>[Date]</td></tr>
</tbody>
</table>
<div class="ck-contact"><p class="ck-contact__name">{teachers}</p>
<p>Your teaching team. Message us any time through {sitename}.</p></div>
HTML
,
            'intro' => <<<'HTML'
<div class="ck-hero"><p class="ck-eyebrow">Welcome</p><h3>Welcome to {coursefullname}</h3>
<p>We are glad you are here. This course runs from <strong>{startdate}</strong> to <strong>{enddate}</strong>,
and your teaching team is {teachers}.</p></div>
<h4>What this course is about</h4>
<p>[Two or three sentences on what the course covers and why it matters for learners.]</p>
<div class="ck-cards">
<div class="ck-card"><h4>Learn</h4><p>Short weekly topics with practical examples.</p></div>
<div class="ck-card"><h4>Practise</h4><p>Activities that build real skills, with feedback.</p></div>
<div class="ck-card"><h4>Show</h4><p>Assessments that let you demonstrate what you can do.</p></div>
</div>
<div class="ck-callout ck-callout--tip"><p class="ck-callout__title">Getting help</p>
<p>Post a question in the course forum or message your teacher in {sitename}. We usually reply within [one business day].</p></div>
HTML
,
            'gettingstarted' => <<<'HTML'
<h3>Getting started</h3>
<p>Work through these steps in your first week of {courseshortname}.</p>
<ol class="ck-steps">
<li><strong>Update your profile</strong> and add a photo so your classmates know who you are.</li>
<li><strong>Read the course outline</strong> so you know what is coming and when assessments are due.</li>
<li><strong>Introduce yourself</strong> in the course forum.</li>
<li><strong>Check your notification settings</strong> so you do not miss announcements.</li>
<li><strong>Try the practice activity</strong> to see how submissions work.</li>
</ol>
<div class="ck-callout ck-callout--info"><p class="ck-callout__title">Need a hand?</p>
<p>Contact {teachers} through {sitename} messaging. For technical issues, contact [support contact].</p></div>
HTML
,
            'assessment' => <<<'HTML'
<h3>Assessment instructions</h3>
<p>This section explains how assessment works in {coursefullname}. Please read it before you start any assessment task.</p>
<div class="ck-callout ck-callout--warning"><p class="ck-callout__title">Before you start</p>
<p>Read each task and its marking guide in full, check the due date, and make sure the work you submit is your own.</p></div>
<h4>Submitting your work</h4>
<ol class="ck-steps">
<li><strong>Open the assessment</strong> on the course page.</li>
<li><strong>Upload your files</strong> or type your answer, then select Submit.</li>
<li><strong>Check the status</strong> shows Submitted for grading.</li>
</ol>
<h4>Common questions</h4>
<details class="ck-accordion"><summary>When will I get my results?</summary>
<p>You will receive a result and written feedback within [number] business days.</p></details>
<details class="ck-accordion"><summary>What if my work is not yet satisfactory?</summary>
<p>You will be offered [number] resubmission opportunities with feedback on what to improve.</p></details>
<details class="ck-accordion"><summary>Can I get an extension or reasonable adjustment?</summary>
<p>Yes. Contact {teachers} before the due date to discuss your situation.</p></details>
<details class="ck-accordion"><summary>How do I appeal a result?</summary>
<p>You can request a review within [number] days under the [appeals policy name].</p></details>
<details class="ck-accordion"><summary>Can I use AI tools?</summary>
<p>[State whether AI tools may be used for this course and how learners must acknowledge any use.]</p></details>
HTML
,
            'weekly' => <<<'HTML'
<h3>This week: [topic]</h3>
<blockquote class="ck-keypoint"><p>By the end of this week you will be able to [skill or outcome].</p></blockquote>
<table class="ck-table">
<thead><tr><th scope="col">Task</th><th scope="col">Time</th><th scope="col">Status</th></tr></thead>
<tbody>
<tr><td>Read [reading]</td><td>30 min</td><td><span class="ck-pill">Required</span></td></tr>
<tr><td>Watch [video]</td><td>15 min</td><td><span class="ck-pill">Required</span></td></tr>
<tr><td>Complete [activity]</td><td>45 min</td><td><span class="ck-pill">Required</span></td></tr>
<tr><td>Join the discussion</td><td>20 min</td><td><span class="ck-pill">Optional</span></td></tr>
</tbody>
</table>
<div class="ck-callout ck-callout--tip"><p class="ck-callout__title">Coming up</p>
<p>[What is next, and any due dates in the next fortnight.]</p></div>
HTML
,
        ];
    }
}
