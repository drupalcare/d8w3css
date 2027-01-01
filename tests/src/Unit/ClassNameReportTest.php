<?php

declare(strict_types=1);

namespace Drupal\Tests\drupal8_w3css_theme\Unit;

use Drupal\drupal8_w3css_theme\Upgrade\ClassNameReport;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The class name scan of the settings update reads, reports and never throws.
 *
 * UpdateReportClassNamesTest checks the same lines in a real update.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group d8w3css
 */
#[Group('d8w3css')]
class ClassNameReportTest extends TestCase {

  /**
   * Returns the lines for themes in the fixture folder.
   *
   * @param array<string, string> $themes
   *   The fixture folder of each theme, by the name to report it under.
   *
   * @return list<string>
   *   The lines.
   */
  private function lines(array $themes): array {
    return ClassNameReport::lines($themes, 'base/scripts/migrate-classes.php', dirname(__DIR__, 2) . '/themes');
  }

  /**
   * One line for the theme with old names, with the count and the command.
   */
  public function testOldNamesGetOneLine(): void {
    $lines = $this->lines([
      'mytheme' => 'w3css_old_names_test',
      'clean' => 'w3css_clean_names_test',
    ]);
    $this->assertCount(1, $lines);
    $this->assertStringStartsWith('Old class names in mytheme: 1 file. ', $lines[0]);
    $this->assertStringEndsWith(': drush php:script base/scripts/migrate-classes.php -- mytheme', $lines[0]);
  }

  /**
   * Amun, Amunet and Anhur are not the site owner's to migrate.
   */
  public function testReleasedSubThemesAreLeftOut(): void {
    $this->assertSame([], $this->lines(array_fill_keys(['amun', 'amunet', 'anhur'], 'w3css_old_names_test')));
  }

  /**
   * A theme that cannot be read is named, and the next one is still checked.
   */
  public function testUnreadableThemeDoesNotStopTheReport(): void {
    $lines = $this->lines([
      'gone' => 'no_such_folder',
      'mytheme' => 'w3css_old_names_test',
    ]);
    $this->assertCount(2, $lines);
    $this->assertStringStartsWith('Old class names in gone: not checked', $lines[0]);
    $this->assertStringStartsWith('Old class names in mytheme: 1 file. ', $lines[1]);
  }

  /**
   * A hard-linked file is counted: some servers deploy releases that way.
   */
  public function testHardLinkedFilesAreCounted(): void {
    $root = sys_get_temp_dir() . '/w3css-hardlink-' . bin2hex(random_bytes(6));
    mkdir($root . '/mytheme', 0700, TRUE);
    try {
      copy(dirname(__DIR__, 2) . '/themes/w3css_old_names_test/css/style.css', $root . '/release-1.css');
      $this->assertTrue(link($root . '/release-1.css', $root . '/mytheme/style.css'));
      $lines = ClassNameReport::lines(['mytheme' => 'mytheme'], 'base/scripts/migrate-classes.php', $root);
      $this->assertCount(1, $lines);
      $this->assertStringStartsWith('Old class names in mytheme: 1 file. ', $lines[0]);
    }
    finally {
      array_map('unlink', array_filter([$root . '/mytheme/style.css', $root . '/release-1.css'], 'is_file'));
      rmdir($root . '/mytheme');
      rmdir($root);
    }
  }

}
