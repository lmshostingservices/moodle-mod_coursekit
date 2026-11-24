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
 * Tests for templates and content blocks.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_coursekit\local\content::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_coursekit\local\template_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_coursekit\task\refresh_linked_blocks::class)]
/**
 * Template and content tests.
 *
 * @package    mod_coursekit
 * @category   test
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_coursekit\local\content
 * @covers     \mod_coursekit\local\template_manager
 * @covers     \mod_coursekit\task\refresh_linked_blocks
 */
final class content_test extends \advanced_testcase {
    /**
     * Starter templates are installed.
     */
    public function test_starters_installed(): void {
        $this->resetAfterTest();
        $this->assertCount(5, template_manager::get_all());
    }

    /**
     * Placeholders fill in from the course.
     */
    public function test_placeholders(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Barista & Co', 'shortname' => 'BB1']);
        $out = content::apply_placeholders(
            '{coursefullname} ({courseshortname}) {unknown}',
            content::placeholder_values($course)
        );
        $this->assertSame('Barista &amp; Co (BB1) {unknown}', $out);
    }

    /**
     * Linked blocks follow the template, copies flag updates.
     */
    public function test_linked_and_copy_modes(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $templateid = template_manager::create((object) ['name' => 'T', 'category' => 'intro', 'content' => '<p>v1</p>']);
        $linked = $this->getDataGenerator()->create_module('coursekit', ['course' => $course->id,
            'templateid' => $templateid, 'mode' => content::MODE_LINKED]);
        $copy = $this->getDataGenerator()->create_module('coursekit', ['course' => $course->id,
            'templateid' => $templateid, 'mode' => content::MODE_COPY]);
        template_manager::update((object) ['id' => $templateid, 'content' => '<p>v2</p>']);

        global $DB;
        $linkedrecord = $DB->get_record('coursekit', ['id' => $linked->id]);
        $copyrecord = $DB->get_record('coursekit', ['id' => $copy->id]);
        $linkedctx = \context_module::instance($linked->cmid);
        $copyctx = \context_module::instance($copy->cmid);

        $this->assertStringContainsString('v2', content::render($linkedrecord, $linkedctx, $course));
        $this->assertStringContainsString('v1', content::render($copyrecord, $copyctx, $course));
        $this->assertNotNull(content::update_available($copyrecord));
        $this->assertNull(content::update_available($linkedrecord));

        content::copy_from_template($copyrecord, template_manager::get($templateid), $copyctx);
        $this->assertNull(content::update_available($copyrecord));

        // The template change queued a refresh of linked snapshots.
        $this->runAdhocTasks(\mod_coursekit\task\refresh_linked_blocks::class);
        $linkedrecord = $DB->get_record('coursekit', ['id' => $linked->id]);
        $this->assertStringContainsString('v2', $linkedrecord->content);

        // Deleting the template turns linked blocks into copies that keep their (latest) snapshot.
        template_manager::delete($templateid);
        $linkedrecord = $DB->get_record('coursekit', ['id' => $linked->id]);
        $this->assertEquals(content::MODE_COPY, $linkedrecord->mode);
        $this->assertStringContainsString('v2', content::render($linkedrecord, $linkedctx, $course));
    }

    /**
     * Accordions survive Moodle's HTML cleaner on every supported version.
     */
    public function test_accordion_survives_cleaning(): void {
        $this->resetAfterTest();
        $html = '<details class="ck-accordion" open><summary>Question?</summary><p>Answer.</p></details>'
            . '<details><summary onclick="x()">Plain</summary><p>Body</p></details>';
        $out = content::format($html, FORMAT_HTML, \context_system::instance());
        $this->assertStringContainsString('<details class="ck-accordion" open', $out);
        $this->assertStringContainsString('<summary>Question?</summary>', $out);
        $this->assertStringContainsString('<summary>Plain</summary>', $out);
        $this->assertStringNotContainsString('onclick', $out);
        $this->assertStringNotContainsString('ck-x-', $out);
        $this->assertStringContainsString('<summary>', content::clean('<details><summary>S</summary></details>'));
    }

    /**
     * Live learning outcome blocks show the course's Moodle outcomes and fall back to the written list.
     */
    public function test_learning_outcomes_component(): void {
        global $CFG;
        require_once($CFG->libdir . '/grade/grade_outcome.php');
        require_once($CFG->libdir . '/grade/grade_scale.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $html = '<div class="ck-outcomes ck-outcomes--auto"><p class="ck-outcomes__title">You will</p>'
            . '<ul><li>Written outcome</li></ul></div>';

        // Outcomes switched off: the written list stays.
        $CFG->enableoutcomes = 0;
        $this->assertStringContainsString('Written outcome', content::apply_outcomes($html, $course));

        // Switched on with a course outcome: Moodle's outcomes replace the list.
        $CFG->enableoutcomes = 1;
        $scale = $this->getDataGenerator()->create_scale(['scale' => 'No,Yes']);
        $this->getDataGenerator()->create_grade_outcome([
            'courseid' => $course->id,
            'shortname' => 'LO1',
            'fullname' => 'Prepare food & drinks safely',
            'scaleid' => $scale->id,
            'description' => '<p>Follow the food safety plan.</p>',
        ]);
        $out = content::apply_outcomes($html, $course);
        $this->assertStringNotContainsString('Written outcome', $out);
        $this->assertStringContainsString('Prepare food &amp; drinks safely', $out);
        $this->assertStringContainsString('Follow the food safety plan.', $out);
        $this->assertStringContainsString('You will', $out);

        // The AI prompt for this course lists the real outcomes.
        $this->assertStringContainsString('- Prepare food & drinks safely', ai::build_prompt('Brief', 'outline', $course));
    }

    /**
     * Deleting an activity keeps its AI record for the retention period.
     */
    public function test_delete_instance_keeps_ai_log(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/coursekit/lib.php');
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $block = $this->getDataGenerator()->create_module('coursekit', ['course' => $course->id]);
        $logid = $DB->insert_record('coursekit_ailog', ['userid' => 2, 'contextid' => \context_module::instance($block->cmid)->id,
            'target' => 'instance', 'targetid' => $block->id, 'provider' => 'core', 'status' => 'approved',
            'timecreated' => time()]);
        coursekit_delete_instance($block->id);
        $this->assertEquals(\context_system::instance()->id, $DB->get_field('coursekit_ailog', 'contextid', ['id' => $logid]));
    }

    /**
     * AI-assisted content always carries the learner label.
     */
    public function test_ai_label(): void {
        $this->resetAfterTest();
        $html = content::wrap('<p>x</p>', (object) ['aiassisted' => true, 'aiapprovedby' => 0, 'aiapprovedat' => 0]);
        $this->assertStringContainsString('data-ai-generated="true"', $html);
        $this->assertStringContainsString(get_string('ai_label', 'mod_coursekit'), $html);
        $plain = content::wrap('<p>x</p>', (object) ['aiassisted' => false, 'aiapprovedby' => 0, 'aiapprovedat' => 0]);
        $this->assertStringNotContainsString('data-ai-generated', $plain);
    }
}
