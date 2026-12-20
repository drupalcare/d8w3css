<?php

declare(strict_types=1);

namespace Drupal\Tests\drupal8_w3css_theme\Unit;

use Drupal\Component\Serialization\Yaml;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The sticky main menu sticks below a top admin bar, not under it.
 *
 * WHY THIS EXISTS. Core Toolbar, core Navigation's top bar and Gin's versions
 * of them are fixed at the top of the window for logged-in users. The menu
 * used to stick at top: 0, under them, with a threshold read once before the
 * toolbar padded the page. w3css-admin-offset.js now writes the bar's height
 * as --w3css-offset-top; the CSS and custom.js must read only that value
 * (Gin's --drupal-displace-offset-top is a fixed 54px). Same fix as Solo
 * #3648184; spec in the lane's planning/sticky-admin-offset.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group d8w3css
 */
#[Group('d8w3css')]
class StickyMenuAdminBarTest extends TestCase {

  /**
   * Reads a theme file.
   */
  private function read(string $path): string {
    $contents = file_get_contents(dirname(__DIR__, 3) . '/' . $path);
    $this->assertIsString($contents, $path . ' exists.');
    return $contents;
  }

  /**
   * The sticky class sticks at the measured offset, never at a bare 0.
   */
  public function testStickyClassUsesTheMeasuredOffset(): void {
    $css = $this->read('css/utilities/w3css-extended-classes.css');
    $this->assertMatchesRegularExpression('/\.w3-sticky \{[^}]*top: var\(--w3css-offset-top, 0\);/', $css);
    $this->assertStringNotContainsString('--drupal-displace-offset-top', $css);
  }

  /**
   * The script stops without a bar and never trusts core's displace value.
   */
  public function testOffsetScriptContract(): void {
    $js = $this->read('js/utilities/w3css-admin-offset.js');
    $this->assertStringContainsString('if (!document.querySelector(BAR_SELECTOR)) {', $js);
    $this->assertStringContainsString("const PROPERTY = '--w3css-offset-top';", $js);
    $this->assertStringContainsString("'w3css:offset-top'", $js);
    $this->assertStringContainsString("window.jQuery(document).on('drupalViewportOffsetChange', schedule);", $js);
    $this->assertStringNotContainsString("getPropertyValue('--drupal-displace-offset-top')", $js);
  }

  /**
   * The menu sticks when its top reaches the bar and is measured again.
   */
  public function testMenuThresholdSubtractsTheOffset(): void {
    $js = $this->read('js/custom.js');
    $this->assertStringContainsString('window.scrollY > origOffsetY - adminOffset', $js);
    $this->assertStringContainsString("document.addEventListener('w3css:offset-top', scheduleRemeasure);", $js);
    $this->assertStringContainsString("getPropertyValue('--w3css-offset-top')", $js);
    $this->assertStringContainsString('box.top <= adminOffset + 1', $js);
  }

  /**
   * The library is declared with the script and no jQuery dependency.
   */
  public function testLibraryIsDeclared(): void {
    $libraries = Yaml::decode($this->read('drupal8_w3css_theme.libraries.yml'));
    $library = $libraries['utility-admin-offset'] ?? NULL;
    $this->assertIsArray($library);
    $this->assertArrayHasKey('js/utilities/w3css-admin-offset.js', $library['js']);
    $this->assertNotContains('core/jquery', $library['dependencies']);
  }

}
