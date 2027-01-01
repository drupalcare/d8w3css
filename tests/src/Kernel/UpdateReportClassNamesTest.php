<?php

declare(strict_types=1);

namespace Drupal\Tests\drupal8_w3css_theme\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\drupal8_w3css_theme\Upgrade\W3cssClassMap;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The 3.0 update report names sub-themes whose CSS holds old class names.
 *
 * WHY THIS EXISTS. 3.0 no longer prints the 2.x class names, so a sub-theme's
 * CSS for them stops matching. The update is the moment a site owner reads a
 * report, so the report has to say which sub-theme is affected and which tool
 * fixes it. It must not name a sub-theme that is already clean.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group d8w3css
 */
#[Group('d8w3css')]
#[RunTestsInSeparateProcesses]
class UpdateReportClassNamesTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system'];

  /**
   * A sub-theme whose stylesheet uses .bottom-box.
   */
  private const OLD = 'w3css_old_names_test';

  /**
   * A sub-theme whose stylesheet uses only 3.0 names.
   */
  private const CLEAN = 'w3css_clean_names_test';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system']);
    $this->container->get('theme_installer')->install([
      'drupal8_w3css_theme',
      self::OLD,
      self::CLEAN,
    ]);
    require_once dirname(__DIR__, 3) . '/drupal8_w3css_theme.post_update.php';
  }

  /**
   * Runs the settings update to its last pass and returns its report.
   */
  private function report(): string {
    $sandbox = [];
    $passes = 0;
    do {
      $message = drupal8_w3css_theme_post_update_rename_settings($sandbox);
      $passes++;
    } while ($sandbox['#finished'] < 1 && $passes < 20);
    $this->assertSame(1, $sandbox['#finished'], 'Control: the update finished.');
    return $message;
  }

  /**
   * The report names the sub-theme with old class names, not the clean one.
   */
  public function testReportNamesOnlyTheSubThemeWithOldClassNames(): void {
    // Controls: the migration engine sees the old name in one fixture and
    // nothing to change in the other.
    $css = dirname(__DIR__, 2) . '/themes/%s/css/style.css';
    $migrator = W3cssClassMap::migrator();
    $old = $migrator->migrate((string) file_get_contents(sprintf($css, self::OLD)), 'style.css');
    $clean = $migrator->migrate((string) file_get_contents(sprintf($css, self::CLEAN)), 'style.css');
    $this->assertNotSame([], $old['changes'], 'Control: the old-name fixture holds an old class name.');
    $this->assertSame([], $clean['changes'], 'Control: the clean fixture holds none.');

    $report = $this->report();

    // The first sentence lists every theme whose settings were handled, so it
    // names both fixtures whatever their CSS holds. Only the rest counts.
    $this->assertStringStartsWith('Settings renamed in: ', $report);
    [$handled, $rest] = array_pad(explode('.', $report, 2), 2, '');
    $this->assertStringContainsString(self::OLD, $handled, 'Control: the update handled the old-name sub-theme.');
    $this->assertStringContainsString(self::CLEAN, $handled, 'Control: the update handled the clean sub-theme.');

    $this->assertStringNotContainsString(self::CLEAN, $rest, 'A clean sub-theme is not reported.');
    $this->assertStringContainsString(self::OLD, $rest, 'The report names the sub-theme whose CSS holds an old class name.');
    $this->assertStringContainsString('migrate-classes', $rest, 'The report names the tool that renames them.');
  }

}
