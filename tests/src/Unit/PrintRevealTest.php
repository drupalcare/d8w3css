<?php

declare(strict_types=1);

namespace Drupal\Tests\drupal8_w3css_theme\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Sections waiting to be revealed on scroll are visible on paper.
 *
 * WHY THIS EXISTS. w3css-fade.js writes an inline opacity: 0 on every
 * .w3css-fade box below the first screen. Printing does not scroll, so without
 * a print rule those sections come out blank. Only !important beats an inline
 * style.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group d8w3css
 */
#[Group('d8w3css')]
class PrintRevealTest extends TestCase {

  /**
   * A print rule that shows .w3css-fade whatever its inline style says.
   */
  private const RULE = '/@media\s+print\s*\{(?:[^{}]*\{[^{}]*\})*?[^{}]*\.w3css-fade\b[^{}]*\{[^{}]*opacity:\s*1\s*!important/';

  /**
   * A stylesheet loaded with the script shows the hidden boxes when printing.
   */
  public function testPrintRuleShowsHiddenSections(): void {
    $root = dirname(__DIR__, 3);
    $this->assertStringContainsString('element.style.opacity = 0;', (string) file_get_contents($root . '/js/utilities/w3css-fade.js'), 'Control: the script hides boxes with an inline style.');
    $this->assertMatchesRegularExpression(self::RULE, '@media print { .a { color: red; } .w3css-fade { opacity: 1 !important; } }', 'Control: the pattern sees such a rule.');

    $read = 0;
    $found = [];
    foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/css', \FilesystemIterator::SKIP_DOTS)) as $file) {
      if ($file->getExtension() === 'css') {
        $read++;
        if (preg_match(self::RULE, (string) file_get_contents($file->getPathname())) === 1) {
          $found[] = substr($file->getPathname(), strlen($root) + 1);
        }
      }
    }
    $this->assertGreaterThan(50, $read, 'Control: the stylesheets were read.');
    $this->assertNotSame([], $found, 'A print rule shows .w3css-fade boxes the script has hidden.');

    // The rule helps only on pages that load it: the library with the script.
    $library = Yaml::parseFile($root . '/drupal8_w3css_theme.libraries.yml')['utility-fade'];
    $this->assertArrayHasKey('js/utilities/w3css-fade.js', $library['js'], 'Control: this library loads the script.');
    $loaded = array_merge(...array_map('array_keys', array_values($library['css'] ?? [])));
    $this->assertNotSame([], array_intersect($found, $loaded), 'The library that hides the boxes loads the print rule.');
  }

}
