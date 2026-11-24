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
/**
 * Template and content tests.
 *
 * @package    mod_coursekit
 * @category   test
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_coursekit\local\content
 * @covers     \mod_coursekit\local\template_manager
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

        // Deleting the template turns linked blocks into copies that keep their snapshot.
        template_manager::delete($templateid);
        $linkedrecord = $DB->get_record('coursekit', ['id' => $linked->id]);
        $this->assertEquals(content::MODE_COPY, $linkedrecord->mode);
        $this->assertStringContainsString('v1', content::render($linkedrecord, $linkedctx, $course));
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
