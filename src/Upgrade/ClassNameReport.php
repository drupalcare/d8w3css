<?php

declare(strict_types=1);

namespace Drupal\drupal8_w3css_theme\Upgrade;

/**
 * Says which sub-themes still use class names that 3.0 no longer prints.
 *
 * The settings update adds these lines to its report. This class runs the
 * migration engine as a dry run: it reads theme files and writes nothing. A
 * theme that cannot be read gets a line of its own and never stops the update.
 */
final class ClassNameReport {

  /**
   * Sub-themes that are updated with this theme, not by the site owner.
   *
   * @var list<string>
   */
  private const array RELEASED = ['amun', 'amunet', 'anhur'];

  /**
   * Returns one line for each theme that holds old class names.
   *
   * @param array<string, string> $paths
   *   The theme paths relative to the Drupal root, keyed by machine name.
   * @param string $script
   *   The path of migrate-classes.php relative to the Drupal root.
   * @param string $root
   *   The Drupal root.
   *
   * @return list<string>
   *   The lines. A theme with no old class name has none.
   */
  public static function lines(array $paths, string $script, string $root = DRUPAL_ROOT): array {
    $command = 'drush php:script ' . self::fromProject($script, $root) . ' -- ';
    $lines = [];
    foreach (array_diff_key($paths, array_flip(self::RELEASED)) as $theme => $path) {
      try {
        $count = self::countFiles($root . '/' . $path);
        if ($count > 0) {
          $lines[] = sprintf('Old class names in %s: %d %s. The theme no longer prints them, so CSS and scripts that use them stop working. To list them, run in the project folder: %s%s', $theme, $count, $count === 1 ? 'file' : 'files', $command, $theme);
        }
      }
      catch (\Throwable) {
        $lines[] = sprintf('Old class names in %s: not checked, its files could not be read. To check them, run in the project folder: %s%s', $theme, $command, $theme);
      }
    }
    return $lines;
  }

  /**
   * Counts the files under a directory that hold an old class name or id.
   *
   * Counted are the files the migration would change, and the PHP files it only
   * reports. Its other notes are names that may not be classes at all.
   *
   * @param string $directory
   *   The absolute path of the theme.
   *
   * @return int
   *   The number of files.
   *
   * @throws \RuntimeException
   *   If a file cannot be read.
   */
  private static function countFiles(string $directory): int {
    $migrator = W3cssClassMap::migrator();
    $count = 0;
    $scan = $migrator->scan($directory, ClassMigrator::EXTENSIONS);
    // The scan sets hard-linked files apart because rewriting one changes its
    // copies too. This only reads, and some servers deploy with hard links.
    foreach ([...$scan['files'], ...$scan['hardlinks']] as $file) {
      $contents = is_readable($file) ? file_get_contents($file) : FALSE;
      if ($contents === FALSE) {
        throw new \RuntimeException('A theme file could not be read.');
      }
      $result = $migrator->migrate($contents, $file);
      if ($result['changes'] || in_array('php-change', array_column($result['notes'], 'kind'), TRUE)) {
        $count++;
      }
    }
    return $count;
  }

  /**
   * Returns a path as typed from the Composer project folder.
   *
   * On a site without one, the Drupal root is the project folder.
   */
  private static function fromProject(string $path, string $root): string {
    return is_file(dirname($root) . '/composer.json') ? basename($root) . '/' . $path : $path;
  }

}
