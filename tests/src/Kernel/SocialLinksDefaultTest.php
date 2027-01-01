<?php

declare(strict_types=1);

namespace Drupal\Tests\drupal8_w3css_theme\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * A new site does not link to anybody's social accounts.
 *
 * WHY THIS EXISTS. page.html.twig prints the social links in the footer of
 * every page, so whatever the install config holds is published by every new
 * site. Amun, Amunet and Anhur already ship the links off and empty.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group d8w3css
 */
#[Group('d8w3css')]
#[RunTestsInSeparateProcesses]
class SocialLinksDefaultTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system'];

  /**
   * The social links are off, and every address but the site's feed is empty.
   */
  public function testSocialLinksAreOffAndEmpty(): void {
    $this->installConfig(['system']);
    $this->container->get('theme_installer')->install(['drupal8_w3css_theme']);
    $social = $this->config('drupal8_w3css_theme.settings')->get('social_icons');

    // Controls: the config installed, with all nine platforms, and the feed
    // address points at the site itself.
    $this->assertIsArray($social);
    $this->assertCount(9, $social['links']);
    $this->assertSame('/rss.xml', $social['links']['rss']);

    unset($social['links']['rss']);
    $this->assertSame(
      ['enabled' => FALSE, 'filled' => []],
      ['enabled' => $social['enabled'], 'filled' => array_filter($social['links'])],
      'A new install publishes no social account.',
    );
  }

}
