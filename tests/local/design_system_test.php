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
 * Tests for the design system enforcer.
 *
 * @package    mod_coursekit
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_coursekit\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_coursekit\local\design_system::class)]
/**
 * Design system tests.
 *
 * @package    mod_coursekit
 * @category   test
 * @copyright  2026 LMS Hosting Services (LMS Labs)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_coursekit\local\design_system
 */
final class design_system_test extends \advanced_testcase {
    /**
     * Approved classes stay, everything else is removed.
     */
    public function test_enforce_strips_unapproved_markup(): void {
        $this->resetAfterTest();
        $html = '<div class="ck-callout ck-callout--tip rogue" style="color:red" onclick="x()">'
            . '<p class="ck-callout__title">Tip</p><p>Body</p></div>'
            . '<script>bad()</script><div class="wrapper"><p>Kept text</p></div><h1>Big</h1>'
            . '<a href="javascript:bad()">Link</a>';
        [$out, $changes] = design_system::enforce($html);
        $this->assertStringContainsString('class="ck-callout ck-callout--tip"', $out);
        $this->assertStringNotContainsString('rogue', $out);
        $this->assertStringNotContainsString('style=', $out);
        $this->assertStringNotContainsString('onclick', $out);
        $this->assertStringNotContainsString('script', $out);
        $this->assertStringNotContainsString('wrapper', $out);
        $this->assertStringContainsString('<p>Kept text</p>', $out);
        $this->assertStringContainsString('<h3>Big</h3>', $out);
        $this->assertStringNotContainsString('javascript:', $out);
        $this->assertGreaterThanOrEqual(6, $changes);
    }

    /**
     * Switched-off components lose their classes.
     */
    public function test_disabled_component_classes_removed(): void {
        $this->resetAfterTest();
        set_config('dscomponents', 'callout', 'mod_coursekit');
        [$out] = design_system::enforce('<ol class="ck-steps"><li>One</li></ol><div class="ck-callout"><p>Hi</p></div>');
        $this->assertStringNotContainsString('ck-steps', $out);
        $this->assertStringContainsString('ck-callout', $out);
    }

    /**
     * Approval is tied to the settings that were approved.
     */
    public function test_approval_invalidated_by_changes(): void {
        $this->resetAfterTest();
        $this->assertFalse(design_system::is_approved());
        design_system::approve(2);
        $this->assertTrue(design_system::is_approved());
        set_config('dsaccent', '#123456', 'mod_coursekit');
        $this->assertFalse(design_system::is_approved());
        $this->assertTrue(design_system::status()['changed']);
    }

    /**
     * The downloadable AI style prompt reflects the admin's approved settings.
     */
    public function test_ai_prompt_uses_site_style(): void {
        $this->resetAfterTest();
        set_config('dsaccent', '#0e7c6b', 'mod_coursekit');
        set_config('dscomponents', 'hero,steps', 'mod_coursekit');
        $prompt = design_system::ai_prompt();
        $this->assertStringContainsString('#0e7c6b', $prompt);
        $this->assertStringContainsString('ck-hero', $prompt);
        $this->assertStringContainsString('ck-steps', $prompt);
        $this->assertStringNotContainsString('ck-accordion', $prompt);
        $this->assertStringContainsString('{coursefullname}', $prompt);
    }

    /**
     * People keep their own images and media; AI drafts never contain them.
     */
    public function test_enforce_media_for_people_only(): void {
        $this->resetAfterTest();
        $html = '<p><img src="@@PLUGINFILE@@/photo.jpg" alt="Kitchen" onerror="x()"></p>'
            . '<video controls src="https://example.com/v.mp4"></video><iframe src="https://example.com"></iframe>'
            . '<img src="javascript:alert(1)" alt="bad">';
        [$ai] = design_system::enforce($html);
        $this->assertStringNotContainsString('<img', $ai);
        $this->assertStringNotContainsString('<video', $ai);
        [$person] = design_system::enforce($html, true);
        $this->assertStringContainsString('alt="Kitchen"', $person);
        $this->assertStringContainsString('<video', $person);
        $this->assertStringNotContainsString('onerror', $person);
        $this->assertStringNotContainsString('iframe', $person);
        $this->assertStringNotContainsString('javascript:', $person);
    }

    /**
     * Brand colours that are too light for text get a readable shade.
     */
    public function test_readable_shade(): void {
        $this->assertSame('#0f6cbf', design_system::readable_shade('#0f6cbf', '#ffffff'));
        $light = design_system::readable_shade('#ffd84d', '#ffffff');
        $this->assertNotSame('#ffd84d', $light);
        $this->assertGreaterThanOrEqual(4.5, design_system::contrast($light, '#ffffff'));
        $dark = design_system::readable_shade('#0f6cbf', '#1d2125');
        $this->assertGreaterThanOrEqual(4.5, design_system::contrast($dark, '#1d2125'));
        $this->resetAfterTest();
        set_config('dsaccent', '#ffd84d', 'mod_coursekit');
        $this->assertStringContainsString('--ck-accent-text:' . $light, design_system::style_tokens());
    }

    /**
     * New components are on for new sites, and image components are never offered to AI.
     */
    public function test_components_for_ai(): void {
        $this->resetAfterTest();
        $this->assertContains('outcomes', design_system::ai_components());
        $this->assertContains('figure', design_system::enabled_components());
        $this->assertNotContains('figure', design_system::ai_components());
        $this->assertStringNotContainsString('ck-figure', design_system::prompt_instructions());
        // A site that approved its components before 1.2 keeps exactly that list.
        set_config('dscomponents', 'hero,callout', 'mod_coursekit');
        $this->assertSame(['hero', 'callout'], design_system::enabled_components());
    }
}
