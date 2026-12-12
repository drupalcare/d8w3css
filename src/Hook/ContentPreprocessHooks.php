<?php

declare(strict_types=1);

namespace Drupal\drupal8_w3css_theme\Hook;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Render\Element;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\drupal8_w3css_theme\Settings\SettingsReader;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Preprocess hooks for blocks, nodes, comments, breadcrumbs and search results.
 */
final class ContentPreprocessHooks {
  use StringTranslationTrait;

  /**
   * Reads the settings by their new names; a plain class, not a service.
   */
  private readonly SettingsReader $settings;

  public function __construct(
    ThemeSettingsProvider $themeSettings,
    private readonly RouteMatchInterface $routeMatch,
    private readonly PathMatcherInterface $pathMatcher,
    private readonly RequestStack $requestStack,
    private readonly TitleResolverInterface $titleResolver,
    private readonly DateFormatterInterface $dateFormatter,
    private readonly ThemeExtensionList $themeList,
  ) {
    $this->settings = new SettingsReader($themeSettings);
  }

  /**
   * Implements hook_preprocess_HOOK() for block templates.
   *
   * @param array<string, mixed> $variables
   *   The template variables.
   */
  #[Hook('preprocess_block')]
  public function preprocessBlock(array &$variables): void {
    // The branding template prints the site name as h1 on the front page only.
    // Core gives is_front to the page template, not to blocks.
    if (($variables['plugin_id'] ?? '') === 'system_branding_block') {
      $variables['is_front'] = $this->pathMatcher->isFrontPage();
      $variables['#cache']['contexts'][] = 'url.path.is_front';
      // The logo file's real size, so the <img> reserves its space. The URL
      // comes from the theme settings, which core's branding block already
      // carries as cache dependencies.
      $size = is_string($variables['site_logo'] ?? NULL) ? $this->logoSize($variables['site_logo']) : NULL;
      $variables['logo_width'] = $size['width'] ?? NULL;
      $variables['logo_height'] = $size['height'] ?? NULL;
    }
  }

  /**
   * Reads the intrinsic size of a local logo file from its URL.
   *
   * A raster file is read with getimagesize(); an SVG from the width/height
   * or viewBox of its root element (regex only, no XML parser). Only a file
   * inside the Drupal root is read.
   *
   * @param string $url
   *   A root-relative URL such as `/sites/default/files/logo.png`.
   *
   * @return array{width: int, height: int}|null
   *   The size in pixels, or NULL when it cannot be read (the markup then
   *   carries no size attributes, as before).
   */
  private function logoSize(string $url): ?array {
    if (!defined('DRUPAL_ROOT') || parse_url($url, PHP_URL_HOST) !== NULL) {
      return NULL;
    }
    $path = parse_url($url, PHP_URL_PATH);
    $root = realpath(DRUPAL_ROOT);
    if (!is_string($path) || !str_starts_with($path, '/') || $root === FALSE) {
      return NULL;
    }
    $file = realpath($root . rawurldecode($path));
    if ($file === FALSE || !str_starts_with($file, $root . '/') || !is_file($file)) {
      return NULL;
    }
    if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svg') {
      $head = (string) file_get_contents($file, FALSE, NULL, 0, 8192);
      if (!preg_match('/<svg\b[^>]*>/is', $head, $tag)) {
        return NULL;
      }
      $width = preg_match('/\swidth\s*=\s*["\']\s*([0-9.]+)(?:px)?\s*["\']/i', $tag[0], $w) ? (float) $w[1] : 0.0;
      $height = preg_match('/\sheight\s*=\s*["\']\s*([0-9.]+)(?:px)?\s*["\']/i', $tag[0], $h) ? (float) $h[1] : 0.0;
      if (($width <= 0 || $height <= 0) && preg_match('/\sviewBox\s*=\s*["\']\s*-?[0-9.]+[\s,]+-?[0-9.]+[\s,]+([0-9.]+)[\s,]+([0-9.]+)\s*["\']/i', $tag[0], $v)) {
        [$width, $height] = [(float) $v[1], (float) $v[2]];
      }
    }
    else {
      $info = @getimagesize($file);
      [$width, $height] = $info === FALSE ? [0.0, 0.0] : [(float) $info[0], (float) $info[1]];
    }
    $width = (int) round($width);
    $height = (int) round($height);
    return $width > 0 && $height > 0 ? ['width' => $width, 'height' => $height] : NULL;
  }

  /**
   * Implements hook_preprocess_HOOK() for node.html.twig.
   *
   * @param array<string, mixed> $variables
   *   The template variables.
   */
  #[Hook('preprocess_node')]
  public function preprocessNode(array &$variables): void {
    // Remove the "Add new comment" link on teasers or when the comment form is
    // displayed on the page.
    //
    // Drupal 12 NO LONGER SETS $variables['teaser']. Core's
    // template_preprocess_node() no longer exists; node preprocessing moved to
    // NodeThemeHooks::preprocessNode(), which documents view_mode and not
    // teaser. Reading the key raised "Undefined array key \"teaser\"" on every
    // node render -- measured live on 12.0.0-alpha1, 2026-09-08, the same
    // defect already fixed in the Solo theme.
    $is_teaser = ($variables['view_mode'] ?? '') === 'teaser';
    if ($is_teaser || !empty($variables['content']['comments']['comment_form'])) {
      unset($variables['content']['links']['comment']['#links']['comment-add']);
    }
  }

  /**
   * Implements hook_preprocess_breadcrumb().
   *
   * @param array<string, mixed> $variables
   *   The template variables.
   */
  #[Hook('preprocess_breadcrumb')]
  public function preprocessBreadcrumb(array &$variables): void {
    if ($variables['breadcrumb'] && !$this->settings->get('breadcrumb.hide_page_title')) {
      $page_title = $this->titleResolver->getTitle($this->requestStack->getCurrentRequest(), $this->routeMatch->getRouteObject());
      if (!empty($page_title)) {
        $variables['breadcrumb'][] = [
          'text' => $page_title,
        ];
        // Add cache context based on url.
        $variables['#cache']['contexts'][] = 'url';
      }
    }
  }

  /**
   * Implements hook_preprocess_HOOK().
   *
   * @param array<string, mixed> $variables
   *   The template variables.
   */
  #[Hook('preprocess_field__node__created')]
  public function preprocessFieldNodeCreated(array &$variables): void {
    foreach (Element::children($variables['items']) as $item) {
      unset($variables['items'][$item]['content']['#prefix']);
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for setting classes.
   *
   * @param array<string, mixed> $variables
   *   The template variables.
   */
  #[Hook('preprocess_filter_caption')]
  public function preprocessFilterCaption(array &$variables): void {
    $variables['classes'] = isset($variables['classes']) && !empty($variables['classes']) ? $variables['classes'] . ' caption' : 'caption';
  }

  /**
   * Implements hook_preprocess_HOOK() for comment templates.
   *
   * @param array<string, mixed> $variables
   *   The template variables.
   */
  #[Hook('preprocess_comment')]
  public function preprocessComment(array &$variables): void {
    // Getting the node creation time stamp from the comment object.
    $date = $variables['comment']->getCreatedTime();
    // Formatting "created" as "X days ago". The comment is render cached, so
    // the text carries the max-age after which it would change ("3 min" turns
    // into "4 min"); the renderer bubbles #cache set here to the comment.
    $diff = $this->dateFormatter->formatTimeDiffSince((int) $date, [
      'return_as_object' => TRUE,
    ]);
    $variables['created'] = $this->t('@time ago', [
      '@time' => $diff->getString(),
    ]);
    $variables['#cache']['max-age'] = Cache::mergeMaxAges(
      $variables['#cache']['max-age'] ?? Cache::PERMANENT,
      $diff->getCacheMaxAge(),
    );
  }

  /**
   * Implements hook_preprocess_HOOK() for search-result.html.twig.
   *
   * @param array<string, mixed> $variables
   *   The template variables.
   */
  #[Hook('preprocess_search_result')]
  public function preprocessSearchResult(array &$variables): void {
    // Removes the bullets from the results list where the library exists. It is
    // Claro's, and Drupal 12 core has no Claro: attaching it there only logs a
    // missing theme warning.
    if ($this->themeList->exists('claro')) {
      $variables['#attached']['library'][] = 'claro/classy.search-results';
    }
  }

}
