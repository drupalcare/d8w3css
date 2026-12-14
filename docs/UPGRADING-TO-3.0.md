<!-- cspell:ignore grey -->
# Upgrading the W3CSS Theme from 2.x to 3.0

Every command in this guide, in the order you run it, is also listed on one page: `docs/COMMANDS.md`.

This guide covers every change between W3CSS Theme 2.0.18 (the last 2.x release) and 3.0, and every step a site owner or sub-theme author has to take. It is long on purpose: read the sections that apply to your site and skip the rest. A shorter page for site builders is on the documentation site: https://docs.flashwebcenter.com/w3css-theme/upgrading-from-w3css-theme-2. The documentation for the whole theme is at https://docs.flashwebcenter.com/w3css-theme, and the sub-themes are listed at https://docs.flashwebcenter.com/w3css-theme/sub-themes.

Sub-themes of the W3CSS Theme have their own guides: Amun, Amunet and Anhur each ship a `docs/UPGRADING-TO-3.0.md` that covers only what is specific to them and sends you back here for everything that comes from the parent.

## Who should read this

- You run a site on W3CSS Theme 2.x (machine name `drupal8_w3css_theme`, project `d8w3css`) and want to move to 3.0: read the whole guide once, then follow "Update steps" and "Steps you must do by hand".
- You maintain your own sub-theme of the W3CSS Theme: the sections on templates, the W3CSS library changes, JavaScript behaviors and the class migration script apply to you.
- You use Amun, Amunet or Anhur: update the parent theme with this guide, then read the guide of your sub-theme.
- You install 3.0 on a new site: nothing here applies. A fresh install starts on the 3.0 names.

<!-- Sources: d8w3css/docs/UPGRADE-2.0.18-TO-3.0.0.md section 1 -->

## Before you start

1. **Back up the database and the files folder.** The update rewrites stored theme settings, and the optional class migration can rewrite block, Views and text format configuration and some content. A backup is the way back.
2. **Check your core version.** 3.0 requires Drupal 11.3 or later (the info file of each theme in this family states `core_version_requirement: ^11.3 || ^12`). Update core first if you run an older release. The starter sub-theme has the same requirement.
3. **Update the sub-themes too.** Amun, Amunet and Anhur 3.0 require `drupal/d8w3css ^3.0` in their `composer.json`. The W3CSS Theme also refuses to install next to a 2.x sub-theme: its `composer.json` has a conflict rule against `drupal/amun-amun`, `drupal/amunet-amunet` and `drupal/anhur-anhur` below 3.0. A 2.x sub-theme on a 3.0 parent is not a supported combination: its settings and class names are the 2.x ones.
4. **Commit or copy your custom sub-theme.** The class migration script rewrites files in place when you run it with `--apply`.
5. **Try the update on a copy of the site first** if you have one.

<!-- Sources: d8w3css/drupal8_w3css_theme.info.yml core_version_requirement; amun/composer.json, amunet/composer.json, anhur/composer.json line 20; d8w3css/docs/CLASS-MIGRATION.md "Before you start" -->

## Update steps

1. Update the code with Composer: `composer require "drupal/d8w3css:^3.0"`. If you use a sub-theme from this family, require its 3.0 release in the same command. On drupal.org the sub-themes are published under these package names: `drupal/amun-amun`, `drupal/amunet-amunet` and `drupal/anhur-anhur`. For example, with Amun: `composer require "drupal/d8w3css:^3.0" "drupal/amun-amun:^3.0"`.
   - **If the site also uses W3CSS Paragraphs, update both in one command.** W3CSS Theme 3.0 does not install next to W3CSS Paragraphs below 2.0, and W3CSS Paragraphs 2.0 does not install next to W3CSS Theme below 3.0 (each package lists the other in its `conflict` section). Updating one at a time makes Composer refuse. Run: `composer require "drupal/d8w3css:^3.0" "drupal/w3css_paragraphs:^2.0"`. Add your sub-theme to the same command.
2. Run the database updates: `drush updb`. Do this before anything else, so the theme settings are in their new places.
3. Clear the caches: `drush cr`.
4. Read the message that `drush updb` prints for the W3CSS Theme. It is the report described below.
5. Continue with the sections for your site: Font Awesome, templates, the class migration and the manual steps.

### What runs automatically

Four post-update functions ship in `drupal8_w3css_theme.post_update.php`. Drupal runs them in name order when you run `drush updb`. They apply to this theme and to every installed sub-theme of it.

If the site also has Solo installed, the same `drush updb` runs Solo's own updates, including the installation of Solo Utilities and the move of the Solo settings. Read the Solo guide as well: https://docs.flashwebcenter.com/solo/upgrading-from-solo-1.

Drupal runs the four in this order: `rename_settings`, `rename_typography_font_values`, `set_font_awesome_v4_shims`, `switch_font_awesome_7`.

1. **Rename the theme settings** (`rename_settings`). Moves each old setting to its new nested key, theme by theme (the table in "Settings renamed" lists all 57). A theme that fails is left untouched and the others finish; the update then reports the failed theme by name, Drupal keeps the update pending, and a second run changes only what still holds old keys. When it ends, the update prints a report of what it could not do for you: keys left under their old name because the value did not fit, overrides in `settings.php` or a module that still use old names and no longer apply, sub-themes whose own schema still defines old keys, and code that may use old key names. Those items are yours to fix by hand. The update only reports them; it never rewrites code or `settings.php`.
2. **Rename the stored font choices** (`rename_typography_font_values`). A stored font choice that starts with `d8w3css-` changes to the `w3css-font-` prefix. This covers the site font, the heading font and the special font. A value that already has the new prefix is not touched, so a second run changes nothing.
3. **Turn on Font Awesome 4 compatibility** (`set_font_awesome_v4_shims`). For each theme whose Font Awesome choice is 1 (local) or 2 (CDN), it turns on the setting "Keep Font Awesome 4 icon names working", so the old icon classes keep showing. It changes a theme only when that setting has never been saved, so your own choice is never overwritten and a second run changes nothing. It runs before the next function on purpose, so it still sees choices 1 and 2 as they were in 2.0.18. The update prints which themes it changed.
4. **Move removed Font Awesome choices** (`switch_font_awesome_7`). The stored Font Awesome choices 3 and 4 (the removed 5.x and 6.x CDN options) change to choice 2, Font Awesome 7 from the CDN. Choices 0, 1 and 2 keep their number. Read the Font Awesome section below, because choices 1 and 2 now load Font Awesome 7.

What does not run automatically: the class migration for your own sub-theme, for block and Views class settings and for content. That is a script you run yourself, described in "The W3CSS library changes".

<!-- Sources: d8w3css/drupal8_w3css_theme.post_update.php lines 14-150 (four functions: rename_settings :17, set_font_awesome_v4_shims :89, switch_font_awesome_7 :113, rename_typography_font_values :135); d8w3css/composer.json lines 22-27; w3css_paragraphs/composer.json line 33 -->

## Font Awesome 4 to 7

W3CSS Theme 3.0 no longer includes Font Awesome 4.7. The six Font Awesome 4.7 font files (`FontAwesome.otf` and the five `fontawesome-webfont` files in eot, svg, ttf, woff and woff2 form) are removed from `fonts/fonts-files/fontawesome/`. In 2.0.18, the options "load locally" and "load from the CDN" loaded Font Awesome 4.7. In 3.0 the same two options load Font Awesome 7. The option numbers did not change: 0 is none, 1 is local, 2 is CDN.

What that means for your site:

- Icons in content, menus and blocks that use Font Awesome 4 class names (for example `fa fa-twitter`) can stop showing. Font Awesome 7 uses its own class names.
- **Nothing is required from you here.** The update already turned on the setting "Keep Font Awesome 4 icon names working" for every theme that used choice 1 or 2, and it loads the version 4 compatibility file from Font Awesome (the local copy for choice 1, the CDN copy for choice 2), so classes such as `fa fa-twitter` keep showing. A few icons look slightly different in Font Awesome 7; that is Font Awesome's own mapping. Changing the icon classes is optional and can wait. When you have time, change the icon classes in your content, menus and blocks to Font Awesome 7 names, then turn the setting off in the theme settings, in the Font Awesome section next to the library choice. The setting is shown only when the choice is 1 or 2. A fresh 3.0 install starts with it off.
- If you used the removed 5.x or 6.x CDN choices, the update moved you to Font Awesome 7 from the CDN. Font Awesome 7 handles version 5 and 6 names, so those icons keep working without the compatibility setting.
- If your own CSS points at the removed font files, copy them into your sub-theme or switch the CSS to Font Awesome 7.
- The class migration script does not rewrite Font Awesome class names. Icon classes typed into body fields belong to the editors of the site, so the script leaves them alone.

See the icon library documentation: https://docs.flashwebcenter.com/w3css-theme/fonts-and-icon-libraries.

<!-- Sources: d8w3css/drupal8_w3css_theme.post_update.php:89-106; d8w3css/src/Settings/ExternalLibraries.php:54-84 (labels and the visible-for-choices-1-and-2 rule); d8w3css/config/install/drupal8_w3css_theme.settings.yml:41 (default false); d8w3css/drupal8_w3css_theme.libraries.yml:341-360 (shim libraries) -->

## Settings renamed

Theme settings moved from a flat list to nested groups. The update step moves every stored value for you, for this theme and for its installed sub-themes. The table lists all 57 renames. "Type" is the type of the new key: a value moves only if it fits that type. An old `current_theme` value of `0` or empty becomes `none`.

| Old key | New key | Type |
|---|---|---|
| `current_theme` | `color_scheme.predefined` | string |
| `website_width` | `layout.width` | string |
| `equal_width` | `layout.equal_columns` | boolean |
| `layout_user_login_custom` | `layout.centered_login_pages` | boolean |
| `full_opacity_onscroll` | `effects.reveal_on_scroll` | boolean |
| `breadcrumb_page_title` | `breadcrumb.hide_page_title` | boolean |
| `border_animation` | `effects.animated_borders` | boolean |
| `sitename_animation` | `effects.site_name_animation` | string |
| `pagetitle_animation` | `effects.page_title_animation` | string |
| `d8w3css_font_awesome` | `libraries.font_awesome` | integer |
| `d8w3css_google_font_local` | `typography.load_fonts_locally` | boolean |
| `d8w3css_site_gf` | `typography.site_font` | string |
| `d8w3css_site_gfh` | `typography.heading_font` | string |
| `d8w3css_site_gfs` | `typography.special_font` | string |
| `top_region` | `region_groups.top.marker_class` | boolean |
| `main_region` | `region_groups.main.marker_class` | boolean |
| `bottom_region` | `region_groups.bottom.marker_class` | boolean |
| `footer_region` | `region_groups.footer.marker_class` | boolean |
| `show_social_icon` | `social_icons.enabled` | boolean |
| `social_media_size` | `social_icons.size` | integer |
| `facebook_url` | `social_icons.links.facebook` | string |
| `twitter_url` | `social_icons.links.twitter` | string |
| `pinterest_url` | `social_icons.links.pinterest` | string |
| `linkedin_url` | `social_icons.links.linkedin` | string |
| `instagram_url` | `social_icons.links.instagram` | string |
| `youtube_url` | `social_icons.links.youtube` | string |
| `drupal_url` | `social_icons.links.drupal` | string |
| `rss_url` | `social_icons.links.rss` | string |
| `mastodon_url` | `social_icons.links.mastodon` | string |
| `copyright_text` | `footer.copyright_text` | string |
| `show_credit_link` | `footer.show_credit_link` | boolean |
| `color_page_wrapper` | `region_colors.page_wrapper` | string |
| `color_header` | `region_colors.header` | string |
| `color_primary_menu` | `region_colors.primary_menu` | string |
| `color_welcome_text` | `region_colors.welcome_text` | string |
| `color_highlighted` | `region_colors.highlighted` | string |
| `color_top_container` | `region_colors.top_container` | string |
| `color_top_first` | `region_colors.top_first` | string |
| `color_top_second` | `region_colors.top_second` | string |
| `color_top_third` | `region_colors.top_third` | string |
| `color_page_title` | `region_colors.page_title` | string |
| `color_main` | `region_colors.main` | string |
| `color_breadcrumb` | `region_colors.breadcrumb` | string |
| `color_sidebar_first` | `region_colors.sidebar_first` | string |
| `color_content` | `region_colors.content` | string |
| `color_sidebar_second` | `region_colors.sidebar_second` | string |
| `color_bottom_container` | `region_colors.bottom_container` | string |
| `color_bottom_first` | `region_colors.bottom_first` | string |
| `color_bottom_second` | `region_colors.bottom_second` | string |
| `color_bottom_third` | `region_colors.bottom_third` | string |
| `color_bottom_forth` | `region_colors.bottom_fourth` | string |
| `color_footer_container` | `region_colors.footer_container` | string |
| `color_footer_first` | `region_colors.footer_first` | string |
| `color_footer_second` | `region_colors.footer_second` | string |
| `color_footer_third` | `region_colors.footer_third` | string |
| `color_footer_menu` | `region_colors.footer_menu` | string |
| `color_copyright` | `region_colors.copyright` | string |

The keys `_core`, `features`, `logo` and `favicon` keep their place.

Related changes in the same files:

- Several defaults changed from `1` to `true` (the four region marker settings, `border_animation`, `full_opacity_onscroll`, `show_credit_link`, `show_social_icon`). The stored value is moved as a boolean.
- The `rss_url` default is now `/rss.xml` (was `rss.xml`).
- The theme name in the info file changed from "W3CSS Theme V2" to "W3CSS Theme", and the starter sub-theme from "Drupal8 W3CSS Sub-theme" to "W3CSS Sub-theme". The obsolete `core` key was removed from the sub-theme info file. The starter sub-theme now lists the library `drupal8_w3css_subtheme/subtheme-global` (was `d8w3css-subtheme-global`).
- The editor stylesheets in the theme info file moved: `css/theme/w3-ckeditor5.css` is now `css/admin/w3css-ckeditor5.css`, and `css/theme/w3-ckeditor-iframe.css` is now `css/admin/w3css-ckeditor-iframe.css`.
- If `settings.php` or a module overrides a setting under its old name, the override no longer applies. The update report names those keys. Change them to the new names by hand.

<!-- Sources: d8w3css/src/Upgrade/SettingsMap.php MAP; docs/UPGRADE-2.0.18-TO-3.0.0.md section 1; post_update.php:53-83 -->

## Templates changed

This section matters only if your sub-theme or site has its own copy of a W3CSS Theme template. If it does not, skip it.

51 templates changed and 11 were added. If your sub-theme has its own copy of any template in the first list, compare it with the new version in the W3CSS Theme and copy your changes over. Then run the class migration on your sub-theme folder (see the next section): the script rewrites classes in `.twig` files.

Changed templates:

- `drupal8_w3css_subtheme/templates/README.txt`
- `templates/admin/node-edit-form.html.twig`
- `templates/admin/status-report-counter.html.twig`
- `templates/admin/status-report-general-info.html.twig`
- `templates/admin/status-report-grouped.html.twig`
- `templates/block/admin-block-content.html.twig`
- `templates/block/block--local-actions-block.html.twig`
- `templates/block/block--local-tasks-block.html.twig`
- `templates/block/block--system-branding-block.html.twig`
- `templates/content-edit/file-upload-help.html.twig`
- `templates/content-edit/filter-guidelines.html.twig`
- `templates/content-edit/text-format-wrapper.html.twig`
- `templates/content/comment.html.twig`
- `templates/content/links--node.html.twig`
- `templates/content/mark.html.twig`
- `templates/content/node.html.twig`
- `templates/content/page-title.html.twig`
- `templates/content/search-result.html.twig`
- `templates/content/taxonomy-term.html.twig`
- `templates/dataset/item-list.html.twig`
- `templates/dataset/table.html.twig`
- `templates/field/field--comment.html.twig`
- `templates/field/field--image.html.twig`
- `templates/field/field.html.twig`
- `templates/form/checkboxes.html.twig`
- `templates/form/container.html.twig`
- `templates/form/datetime-wrapper.html.twig`
- `templates/form/details.html.twig`
- `templates/form/field-multiple-value-form.html.twig`
- `templates/form/fieldset.html.twig`
- `templates/form/form--search-block-form.html.twig`
- `templates/form/form-element-label.html.twig`
- `templates/form/form-element.html.twig`
- `templates/form/radios.html.twig`
- `templates/form/select.html.twig`
- `templates/layout/maintenance-page.html.twig`
- `templates/layout/page.html.twig`
- `templates/misc/help-section.html.twig`
- `templates/misc/progress-bar.html.twig`
- `templates/misc/status-messages.html.twig`
- `templates/navigation/book-all-books-block.html.twig`
- `templates/navigation/book-navigation.html.twig`
- `templates/navigation/breadcrumb.html.twig`
- `templates/navigation/menu--responsive-h.html.twig`
- `templates/navigation/menu--responsive-v.html.twig`
- `templates/navigation/menu-local-tasks.html.twig`
- `templates/navigation/menu.html.twig`
- `templates/navigation/pager.html.twig`
- `templates/views/views-mini-pager.html.twig`
- `templates/views/views-ui-views-listing-table.html.twig`
- `templates/views/views-view.html.twig`

New templates (nothing to do unless you want to override them):

- `templates/block/block--system-menu-block.html.twig`
- `templates/navigation/links--contextual.html.twig`
- `templates/partials/svg/_svg-drupal.html.twig`
- `templates/partials/svg/_svg-facebook.html.twig`
- `templates/partials/svg/_svg-instagram.html.twig`
- `templates/partials/svg/_svg-linkedin.html.twig`
- `templates/partials/svg/_svg-mastodon.html.twig`
- `templates/partials/svg/_svg-pinterest.html.twig`
- `templates/partials/svg/_svg-rss.html.twig`
- `templates/partials/svg/_svg-twitter.html.twig`
- `templates/partials/svg/_svg-youtube.html.twig`

The starter sub-theme file `drupal8_w3css_subtheme/templates/README.txt` also changed. It is help text only.

<!-- Sources: docs/UPGRADE-2.0.18-TO-3.0.0.md section 4 -->

## The W3CSS library changes

This is the largest change in 3.0. The theme's own CSS classes, ids, CSS variables, JavaScript names, library ids and files now carry the `w3css-` prefix. The W3.CSS library names themselves (`w3-*` and `--w3-*`) do not change. The CSS was also reorganized: 2.0.18 had 1196 class names in its stylesheets and 3.0 has 1641, the single `w3-css` and `d8w3css-global-styling` libraries are split into one library per CSS file, and the tables below list 305 CSS file paths with their new names.

If your sub-theme, your custom module or your site configuration uses an old name, it stops matching until you migrate it. The theme ships a script that does the renaming for you. The full generated list is `docs/CLASS-MIGRATION.md` in the theme (a browsable copy is `docs/class-migration.html`).

### What the old names do after the update

- Old library ids keep working as deprecated aliases for one major version. The alias `d8w3css-global-styling` is kept.
- Old JavaScript behavior names released in 2.0.18 keep working as deprecated aliases (see the behaviors table).
- Old class names do not keep working. A stylesheet or template of yours that still selects `.bottom-box` no longer matches anything in 3.0 markup.

### Running the class migration, step by step

The script is `scripts/migrate-classes.php` in the theme. You run it yourself. It does a dry run by default and writes nothing until you add `--apply`. Run the commands from your project folder, the one with `composer.json`. The path below assumes a Composer project whose web root is `web`, with the theme in `web/themes/contrib`; change it if yours differs.

1. Run `drush updb` first, so the theme settings are in their new places.
2. Save a copy of your theme, or commit it to Git. For `--stored` and `--content`, take a database backup too.
3. Dry run. The report is written outside the web root:

```
drush php:script web/themes/contrib/d8w3css/scripts/migrate-classes.php -- mytheme --stored --content --report=w3css-report.md
```

   Nothing is written. The target is a theme machine name or a folder inside the Drupal root (`web/themes/custom/mytheme`, `web/modules/custom/my_module`). Drupal core, the W3CSS Theme itself and the public files folder are refused, and symbolic links are never followed.

   The target must be a real folder inside the web root. If it is a symbolic link to a place outside the Drupal root, the script stops and changes nothing. It prints: "Refused: mytheme is a symbolic link to /path/to/theme, which is outside the Drupal root (/path/to/site). Run the command on a copy of the theme inside the Drupal root." This happens when you copy a theme that is a Composer-installed link with `cp -R`, because the copy is a link too. Copy it with `cp -RL`, so the files are copied as real files, and run the script on that copy.
4. Read the report. Configuration and content come first, then each file with its changed lines, then the items to check by hand.
5. Apply:

```
drush php:script web/themes/contrib/d8w3css/scripts/migrate-classes.php -- mytheme --apply
```

   Add `--stored` to save the configuration changes, `--content` to save id changes in content, and `--yml` to rewrite library ids in `*.info.yml` and `*.libraries.yml`.
6. Clear the caches with `drush cr`, then check your pages.

What the script does with each file type:

- `.css .scss .sass .less .twig .js` files are rewritten when you apply. `--ext=css,js` narrows the file types.
- `.theme .php .module .inc` files are only reported. Change the PHP by hand.
- `*.min.*` files, `node_modules`, `vendor`, `dist` and `.git` are never read.
- `.yml` files are read for library ids and moved file paths and are reported. Library ids in `*.info.yml` and `*.libraries.yml` are rewritten only with `--apply --yml`. The old library ids keep working as deprecated aliases, so a site that does not migrate them still loads.
- A name that is one plain word, or is both a class and an id, is renamed only where the line plainly sets classes (or ids). State classes and generic words such as `show` are renamed only when chained to a `w3css-` selector in a stylesheet; elsewhere they are reported. A once id is rewritten in `once()` calls and `data-once` selectors only. A data attribute read through `dataset` is reported, because its spelling differs.

What `--stored` covers: the region color class settings of this theme and its sub-themes, Block Class classes, Views CSS, row and field classes, and text format allowed tags with the matching CKEditor 5 settings.

What `--content` covers: ids only, in formatted text fields and menu link attributes. Classes typed into body fields are not renamed, because they belong to the editors. How it saves: a node, term, reusable block or menu link becomes a new revision, so the old text stays in its history. A paragraph, or a Layout Builder inline block, is saved in place on the revision its page already points at, because the page stores that revision number; the report marks those rows "(in place, no new revision)". The old and new values in the report are your record of what changed, so take a database backup before `--apply`. Only a link to the same page (`href="#header"`) is renamed. A link that names another page or site before the `#` is never changed; the report lists it as `other-page-link`, to check by hand.

The report file is a new file (mode 0600) and is never written inside the web root. There is no web interface for this script on purpose.

### Classes

| 2.x | 3.x |
|---|---|
| `admin-context` | `w3css-page--admin` |
| `animate-border` | `w3css-animate-border` |
| `bottom-box` | `w3css-page__bottom` |
| `bottom-container-inner` | `w3css-bottom-region__inner` |
| `breadcrumb-found` | `w3css-page__main--breadcrumb-found` |
| `close-nav` | `w3css-main-nav__close` |
| `clickable-dropdown-menu-fa-down` | `w3css-menu__arrow-toggle` |
| `clickable-dropdown-menu-fa-down-h` | `w3css-menu__arrow-toggle` |
| `clickable-dropdown-menu-fa-down-v` | `w3css-menu__arrow-toggle` |
| `clickable-dropdown-menu-fa-right` | `w3css-menu__arrow` |
| `clickable-dropdown-menu-fa-right-h` | `w3css-menu__arrow` |
| `clickable-dropdown-menu-link` | `w3css-menu__link--enabled` |
| `clickable-dropdown-menu-link-h` | `w3css-menu__link--enabled` |
| `clickable-dropdown-menu-link-v` | `w3css-menu__link--enabled` |
| `comment__permalink` | `w3css-comment__permalink` |
| `copyright-inner` | `w3css-copyright__inner` |
| `d8-fade` | `w3css-fade` |
| `d8-has-image` | `w3css-image__link` |
| `des-spacer` | `w3css-file-upload-help__spacer` |
| `dropdown-arrow` | `w3css-menu__arrow` |
| `element-container-wrapper` | `w3css-container__wrapper` |
| `first-bottom` | `w3css-page__bottom-first` |
| `first-footer` | `w3css-page__footer-first` |
| `first-sidebar` | `w3css-page__sidebar-first` |
| `first-top` | `w3css-page__top-first` |
| `footer-box` | `w3css-page__footer` |
| `footer-container-inner` | `w3css-footer-region__inner` |
| `footer-menu-inner` | `w3css-footer-menu__inner` |
| `forth-bottom` | `w3css-page__bottom-fourth` |
| `header-inner` | `w3css-header__inner` |
| `highlighted-inner` | `w3css-highlighted__inner` |
| `layout-region-node-footer__content` | `w3css-node-edit-form__footer-content` |
| `li-expanded` | `w3css-menu__item--expanded` |
| `li-item` | `w3css-menu__item` |
| `li-item-{menu}` | `w3css-menu__item--menu-{menu}` |
| `li-link` | `w3css-menu__link` |
| `li-link-{menu}` | `w3css-menu__link--menu-{menu}` |
| `li-parent` | `w3css-menu__item--parent` |
| `li-{n}` | `w3css-menu__item--depth-{n}` |
| `link-disabled` | `w3css-menu__link--disabled` |
| `link-enabled` | `w3css-menu__link--enabled` |
| `main-box` | `w3css-page__main` |
| `main-container-inner` | `w3css-main-region__inner` |
| `main-navigation-inner-h` | `w3css-main-nav__inner--horizontal` |
| `main-navigation-inner-v` | `w3css-main-nav__inner--vertical` |
| `main-navigation-wrapper` | `w3css-main-nav` |
| `mobile-nav` | `w3css-mobile-nav__toggle` |
| `mobile-nav-responsive` | `w3css-menu__responsive-toggle` |
| `node__author-info` | `w3css-node__author-info` |
| `page-title-inner` | `w3css-page-title__inner` |
| `page-wrapper` | `w3css-page-wrapper` |
| `right-arrow` | `w3css-menu__arrow` |
| `search-button-block` | `w3css-search-block-form__button` |
| `second-bottom` | `w3css-page__bottom-second` |
| `second-footer` | `w3css-page__footer-second` |
| `second-sidebar` | `w3css-page__sidebar-second` |
| `second-top` | `w3css-page__top-second` |
| `site-name-link` | `w3css-site-name__link` |
| `site-name-slogan` | `w3css-site-name-slogan` |
| `social-media` | `w3css-social-media` |
| `tMenu` | `w3css-menu__link-toggle` |
| `tMenu-v` | `w3css-menu__link-toggle--vertical` |
| `third-bottom` | `w3css-page__bottom-third` |
| `third-footer` | `w3css-page__footer-third` |
| `third-top` | `w3css-page__top-third` |
| `toggle-child` | `w3css-menu__toggle-child` |
| `toggle-parent` | `w3css-menu__toggle-parent` |
| `top-box` | `w3css-page__top` |
| `top-container-inner` | `w3css-top-region__inner` |
| `ul-child` | `w3css-menu__submenu` |
| `ul-child-{menu}` | `w3css-menu__submenu--menu-{menu}` |
| `ul-parent` | `w3css-menu__list` |
| `ul-parent-{menu}` | `w3css-menu__list--menu-{menu}` |
| `ul-responsive-h` | `w3css-menu--responsive-h` |
| `ul-responsive-v` | `w3css-menu--responsive-v` |
| `ul-{n}` | `w3css-list-depth-{n}` |
| `open-nav-inner` | `w3css-main-nav__open` |
| `w3css-content` | `w3css-page__content` |
| `welcome-text-inner` | `w3css-welcome-text__inner` |

Context-dependent: `breadcrumb`: w3css-breadcrumb on the nav, w3css-breadcrumb__list on the ul or ol (2.x printed breadcrumb on both).

State class set by the theme JavaScript: `{size}-screen` is now `w3css-is-{size}-screen`. Generic word: `show` is now `w3css-is-open`, renamed only when chained to a theme selector.

Not renamed in 3.x, so leave these as they are:

| 2.x | Why |
|---|---|
| `visually_hidden` | Core label_display setting value compared in Twig, not a class; rewriting it would break the comparison. |
| `#open-search` | The Amun, Amunet and Anhur search bar prints it in 2.x and 3.0, so a sub-theme site keeps it. The W3CSS Theme itself does not print it. |
| `search-slide-inner` | The Amun, Amunet and Anhur search bar prints it in 2.x and 3.0, so a sub-theme site keeps it. The W3CSS Theme itself does not print it. |
| `search-slide-wrapper` | The Amun, Amunet and Anhur search bar prints it in 2.x and 3.0, so a sub-theme site keeps it. The W3CSS Theme itself does not print it. |

### Ids

| 2.x | 3.x |
|---|---|
| `bottom-container` | `w3css-bottom-region` |
| `bottom-container-inner` | `w3css-bottom-region-inner` |
| `close-nav` | `w3css-main-nav-close` |
| `copyright` | `w3css-copyright` |
| `copyright-inner` | `w3css-copyright-inner` |
| `footer-container` | `w3css-footer-region` |
| `footer-container-inner` | `w3css-footer-region-inner` |
| `footer-menu` | `w3css-footer-menu` |
| `footer-menu-inner` | `w3css-footer-menu-inner` |
| `header` | `w3css-header` |
| `header-inner` | `w3css-header-inner` |
| `highlighted` | `w3css-highlighted` |
| `highlighted-inner` | `w3css-highlighted-inner` |
| `main-container` | `w3css-main-region` |
| `main-container-inner` | `w3css-main-region-inner` |
| `main-navigation-h` | `w3css-main-nav-horizontal` |
| `main-navigation-inner-h` | `w3css-main-nav-inner-horizontal` |
| `main-navigation-inner-v` | `w3css-main-nav-inner-vertical` |
| `main-navigation-v` | `w3css-main-nav-vertical` |
| `open-nav-inner` | `w3css-main-nav-open` |
| `page-title` | `w3css-page-title` |
| `page-title-inner` | `w3css-page-title-inner` |
| `top-container` | `w3css-top-region` |
| `top-container-inner` | `w3css-top-region-inner` |
| `welcome-text` | `w3css-welcome-text` |
| `welcome-text-inner` | `w3css-welcome-text-inner` |

The core names that stay printed beside the theme's own name keep working, so selectors that use them are unchanged. The full list is "Core names kept" in `docs/CLASS-MIGRATION.md`. Font and animation value classes are public names and keep their spelling.

### Data attributes and once ids

| Old | New |
|---|---|
| `data-w3css-section` | `data-w3css-settings-section` |
| `data-w3css-icon` | `data-w3css-settings-icon` |

Once ids sit in the `data-once` attribute of elements. A sub-theme that runs `once()` with one of these ids would collide, so keep your own ids distinct.

| Old | New |
|---|---|
| `d8w3css-settings-search` | `w3css-settings-search` |
| `w3css-arrow-toggle` | `w3css-menu-arrow-toggle` |
| `w3css-footer-form` | `w3css-search-footer-form` |
| `w3css-link-toggle` | `w3css-menu-link-toggle` |
| `w3css-link-toggle-vertical` | `w3css-menu-link-toggle-vertical` |
| `w3css-main-box` | `w3css-page-main` |
| `w3css-main-nav-close` | `w3css-page-nav-close` |
| `w3css-main-nav-open` | `w3css-page-nav-open` |
| `w3css-mobile-nav-toggle` | `w3css-page-nav-toggle` |
| `w3css-responsive-nav-toggle` | `w3css-menu-responsive-toggle` |
| `w3css-tabledrag-toggle` | `w3css-table-tabledrag-toggle` |
| `w3css-toolbar-search` | `w3css-search-toolbar` |
| `w3css-window-listeners` | `w3css-page-window-listeners` |

### CSS variables

The theme's custom properties were renamed. The table lists the renames. One variable, `--w-main-b`, is not renamed by the script: it is reported for you to handle by hand, because the custom color scheme files of 2.x set it.

| Old | New |
|---|---|
| --w3css-custom-* (122 names, set by the 31 custom schemes) | --r-<role> for the 15 region roles + --w3css-scheme-<part> for the rest |
| --w3css-theme-* (38 names, set by the 22 W3 schemes) | --w3css-scheme-* (shade ladder: l5..d5, light, dark, base, accent, hover; each -text / -background) |
| --d8s-* (15 names, settings form) | --w3css-settings-* |
| --w3css-submenu-max, --w3css-submenu-shift, --w3css-arrow-open | --w3css-menu-submenu-max, --w3css-menu-submenu-shift, --w3css-menu-arrow-open |
| `--w-main-inner` | `--w3css-scheme-main-text` |
| `--w-main-main-b` | `--w3css-scheme-main-background` |
| `--w-l5` | `--w3css-scheme-l5-text` |
| `--w-l4` | `--w3css-scheme-l4-text` |
| `--w-l3` | `--w3css-scheme-l3-text` |
| `--w-l2` | `--w3css-scheme-l2-text` |
| `--w-l1` | `--w3css-scheme-l1-text` |
| `--w-d1` | `--w3css-scheme-d1-text` |
| `--w-d2` | `--w3css-scheme-d2-text` |
| `--w-d3` | `--w3css-scheme-d3-text` |
| `--w-d4` | `--w3css-scheme-d4-text` |
| `--w-d5` | `--w3css-scheme-d5-text` |
| `--w-l5-b` | `--w3css-scheme-l5-background` |
| `--w-l4-b` | `--w3css-scheme-l4-background` |
| `--w-l3-b` | `--w3css-scheme-l3-background` |
| `--w-l2-b` | `--w3css-scheme-l2-background` |
| `--w-l1-b` | `--w3css-scheme-l1-background` |
| `--w-d1-b` | `--w3css-scheme-d1-background` |
| `--w-d2-b` | `--w3css-scheme-d2-background` |
| `--w-d3-b` | `--w3css-scheme-d3-background` |
| `--w-d4-b` | `--w3css-scheme-d4-background` |
| `--w-d5-b` | `--w3css-scheme-d5-background` |
| `--w-light-b` | `--w3css-scheme-light-background` |
| `--w-dark-b` | `--w3css-scheme-dark-background` |
| `--w-theme` | `--w3css-scheme-base-text` |
| `--w-theme-b` | `--w3css-scheme-base-background` |
| `--w-text-theme` | `--w3css-scheme-accent-text` |
| `--w-border-the-r` | `--w3css-scheme-border` |
| `--w-hover-them` | `--w3css-scheme-hover-text` |
| `--w-hover-them-b` | `--w3css-scheme-hover-background` |
| `--w-kbtn` | `--w3css-scheme-keyframe-button` |
| `--w-kbd` | `--w3css-scheme-keyframe-border` |

### CSS files

This matters if you use `libraries-override` or `libraries-extend` on a theme CSS file, or link to a theme CSS file by path. The script reports these; change them by hand. The table shows each old path and its new path or paths.

| Old | New |
|---|---|
| `css/base/base.css` | `css/base/w3css-base.css` |
| `css/components/breadcrumb.css` | `css/components/w3css-breadcrumb.css` |
| `css/components/ckeditor.css` | `css/components/w3css-ckeditor.css` |
| `css/components/comments.css` | `css/components/w3css-comment.css` |
| `css/components/contact-form.css` | `css/components/w3css-contact-form.css` |
| `css/components/default-node.css` | `css/components/w3css-node.css` |
| `css/components/default-views.css` | `css/components/w3css-views-view.css` |
| `css/components/embedded-media.css` | `css/components/w3css-media.css` |
| `css/components/footer-menu.css` | `css/components/w3css-footer-menu.css` |
| `css/components/forms.css` | `css/components/w3css-form-element.css` |
| `css/components/global-menu.css` | `css/components/w3css-menu.css` |
| `css/components/layout-builder.css` | `css/components/w3css-layout-builder.css` |
| `css/components/maintenance-page.css` | `css/components/w3css-maintenance-page.css` |
| `css/components/node-form.css` | `css/layout/w3css-node-edit-form.css` |
| `css/components/page-title.css` | `css/components/w3css-page-title.css` |
| `css/components/pager.css` | `css/components/w3css-pager.css` |
| `css/components/search-block.css` | `css/components/w3css-search-block-form.css` |
| `css/components/search-page.css` | `css/components/w3css-search-result.css` |
| `css/components/site-branding.css` | `css/components/w3css-site-branding.css` |
| `css/components/sitemap.css` | `css/components/w3css-menu-sitemap.css` |
| `css/components/system-admin.css` | `css/components/w3css-system-admin.css` |
| `css/components/system-messages.css` | `css/components/w3css-status-messages.css` |
| `css/components/system-tabs.css` | `css/components/w3css-local-tasks.css` |
| `css/components/teaser-mode.css` | `css/components/w3css-node.css` |
| `css/components/user-login.css` | `css/layout/w3css-user-login.css` |
| `css/components/user-menu.css` | `css/components/w3css-menu.css` |
| `css/components/v-menu.css` | `css/components/w3css-menu-responsive-v.css` |
| `css/components/w3css-tables.css` | `css/components/w3css-table.css` |
| `css/components/webform.css` | `css/components/w3css-webform.css` |
| `css/layout/layout-node-edit.css` | `css/layout/w3css-node-edit-form.css` |
| `css/layout/layout-regions.css` | `css/layout/w3css-page.css` |
| `css/layout/layout-user-login.css` | `css/layout/w3css-user-login.css` |
| `css/layout/layout-width.css` | `css/layout/w3css-page-width.css` |
| `css/theme/a-image.css` | `css/components/w3css-image.css` |
| `css/theme/border-animation.css` | `css/utilities/w3css-animate-border.css` |
| `css/theme/d8w3css-settings-form.css` | `css/admin/w3css-settings-form.css` |
| `css/theme/d8w3css-settings-schemes.css` | `css/admin/w3css-settings-schemes.css` |
| `css/theme/d8w3css-settings-search.css` | `css/admin/w3css-settings-search.css` |
| `css/theme/d8w3css-settings-swatches.css` | `css/admin/w3css-settings-swatches.css` |
| `css/theme/default-color-theme.css` | `css/predefined/w3css-pure-monochrome.css` |
| `css/theme/max-min-width-992-601.css` | (split into component files) |
| `css/theme/max-width-600.css` | (split into component files) |
| `css/theme/max-width-767.css` | (split into component files) |
| `css/theme/max-width-992.css` | (split into component files) |
| `css/theme/min-width-993.css` | (split into component files) |
| `css/theme/sitename-animation.css` | `css/components/w3css-site-branding-animation.css` |
| `css/theme/social-media-icon-size-l.css` | `css/components/w3css-social-media-size-l.css` |
| `css/theme/social-media-icon-size-m.css` | `css/components/w3css-social-media-size-m.css` |
| `css/theme/w3-ckeditor-iframe.css` | `css/admin/w3css-ckeditor-iframe.css` |
| `css/theme/w3-ckeditor5.css` | `css/admin/w3css-ckeditor5.css` |
| `css/theme/w3-css-theme-shared-custom-b.css` | `css/predefined/w3css-scheme-custom.css` |
| `css/theme/w3-css-theme-shared-custom-paint.css` | `css/predefined/w3css-scheme-custom-paint.css` |
| `css/theme/w3-css-theme-shared-custom.css` | `css/predefined/w3css-scheme-custom.css` |
| `css/theme/w3-css-theme-shared-keyframes.css` | `css/predefined/w3css-scheme-keyframes.css` |
| `css/theme/w3-css-theme-shared-palette.css` | `css/predefined/w3css-scheme-palette.css` |
| `css/w3-css/w3css-color-libraries-camouflage.css` | `css/utilities/w3css-color-camouflage.css` |
| `css/w3-css/w3css-color-libraries-european-signal.css` | `css/utilities/w3css-color-european-signal.css` |
| `css/w3-css/w3css-color-libraries-fashion.css` | `css/utilities/w3css-color-fashion.css` |
| `css/w3-css/w3css-color-libraries-flat-ui.css` | `css/utilities/w3css-color-flat-ui.css` |
| `css/w3-css/w3css-color-libraries-food.css` | `css/utilities/w3css-color-food.css` |
| `css/w3-css/w3css-color-libraries-ios.css` | `css/utilities/w3css-color-ios.css` |
| `css/w3-css/w3css-color-libraries-metro-ui.css` | `css/utilities/w3css-color-metro-ui.css` |
| `css/w3-css/w3css-color-libraries-us-highway.css` | `css/utilities/w3css-color-us-highway.css` |
| `css/w3-css/w3css-color-libraries-us-safety.css` | `css/utilities/w3css-color-us-safety.css` |
| `css/w3-css/w3css-color-libraries-vivid.css` | `css/utilities/w3css-color-vivid.css` |
| `css/w3-css/w3css-color-libraries-win8.css` | `css/utilities/w3css-color-win8.css` |
| `css/w3-css/w3css-drupal.css` | `css/base/w3css-drupal.css` |
| `css/w3-css/w3css-extended-classes.css` | `css/utilities/w3css-extended-classes.css` |
| `css/w3-css/w3css-layers.css` | `css/base/w3css-layers.css` |
| `fonts/font-awesome-7.0.1.css` | `fonts/w3css-font-awesome-7.css` |
| `fonts/google-font-<font>.css` | `fonts/w3css-font-<font>-local.css` |
| `fonts/css/d8w3css-<font>.css` | `fonts/w3css-font-<font>-google.css` |
| `fonts/css/special/d8w3css-<font>.css` | `fonts/w3css-font-<font>-google.css` |
| `drupal8_w3css_subtheme/css/d8w3css-subtheme-style.css` | `drupal8_w3css_subtheme/css/w3css-subtheme-style.css` |
| `fonts/font-awesome.4.7.0.css` | `fonts/w3css-font-awesome-7.css` |
| `fonts/css/d8w3css-alegreya-sans.css` | `fonts/w3css-font-alegreya-sans-google.css` |
| `fonts/google-font-alegreya-sans.css` | `fonts/w3css-font-alegreya-sans-local.css` |
| `fonts/css/d8w3css-alegreya-sans-sc.css` | `fonts/w3css-font-alegreya-sans-sc-google.css` |
| `fonts/google-font-alegreya-sans-sc.css` | `fonts/w3css-font-alegreya-sans-sc-local.css` |
| `fonts/css/d8w3css-lato.css` | `fonts/w3css-font-lato-google.css` |
| `fonts/google-font-lato.css` | `fonts/w3css-font-lato-local.css` |
| `fonts/css/d8w3css-montserrat.css` | `fonts/w3css-font-montserrat-google.css` |
| `fonts/google-font-montserrat.css` | `fonts/w3css-font-montserrat-local.css` |
| `fonts/css/d8w3css-nunito.css` | `fonts/w3css-font-nunito-google.css` |
| `fonts/google-font-nunito.css` | `fonts/w3css-font-nunito-local.css` |
| `fonts/css/d8w3css-kavivanar.css` | `fonts/w3css-font-kavivanar-google.css` |
| `fonts/google-font-kavivanar.css` | `fonts/w3css-font-kavivanar-local.css` |
| `fonts/css/d8w3css-open-sans.css` | `fonts/w3css-font-open-sans-google.css` |
| `fonts/google-font-open-sans.css` | `fonts/w3css-font-open-sans-local.css` |
| `fonts/css/d8w3css-oswald.css` | `fonts/w3css-font-oswald-google.css` |
| `fonts/google-font-oswald.css` | `fonts/w3css-font-oswald-local.css` |
| `fonts/css/d8w3css-playfair-display.css` | `fonts/w3css-font-playfair-display-google.css` |
| `fonts/google-font-playfair-display.css` | `fonts/w3css-font-playfair-display-local.css` |
| `fonts/css/d8w3css-roboto.css` | `fonts/w3css-font-roboto-google.css` |
| `fonts/google-font-roboto.css` | `fonts/w3css-font-roboto-local.css` |
| `fonts/css/d8w3css-roboto-condensed.css` | `fonts/w3css-font-roboto-condensed-google.css` |
| `fonts/google-font-roboto-condensed.css` | `fonts/w3css-font-roboto-condensed-local.css` |
| `fonts/css/d8w3css-roboto-mono.css` | `fonts/w3css-font-roboto-mono-google.css` |
| `fonts/google-font-roboto-mono.css` | `fonts/w3css-font-roboto-mono-local.css` |
| `fonts/css/d8w3css-source-sans-3.css` | `fonts/w3css-font-source-sans-3-google.css` |
| `fonts/google-font-source-sans-3.css` | `fonts/w3css-font-source-sans-3-local.css` |
| `fonts/css/d8w3css-domine.css` | `fonts/w3css-font-domine-google.css` |
| `fonts/google-font-domine.css` | `fonts/w3css-font-domine-local.css` |
| `fonts/css/d8w3css-glegoo.css` | `fonts/w3css-font-glegoo-google.css` |
| `fonts/google-font-glegoo.css` | `fonts/w3css-font-glegoo-local.css` |
| `fonts/css/d8w3css-amita.css` | `fonts/w3css-font-amita-google.css` |
| `fonts/google-font-amita.css` | `fonts/w3css-font-amita-local.css` |
| `fonts/css/d8w3css-oranienbaum.css` | `fonts/w3css-font-oranienbaum-google.css` |
| `fonts/google-font-oranienbaum.css` | `fonts/w3css-font-oranienbaum-local.css` |
| `fonts/css/d8w3css-abel.css` | `fonts/w3css-font-abel-google.css` |
| `fonts/google-font-abel.css` | `fonts/w3css-font-abel-local.css` |
| `fonts/css/d8w3css-archivo-narrow.css` | `fonts/w3css-font-archivo-narrow-google.css` |
| `fonts/google-font-archivo-narrow.css` | `fonts/w3css-font-archivo-narrow-local.css` |
| `fonts/css/d8w3css-arimo.css` | `fonts/w3css-font-arimo-google.css` |
| `fonts/google-font-arimo.css` | `fonts/w3css-font-arimo-local.css` |
| `fonts/css/d8w3css-arvo.css` | `fonts/w3css-font-arvo-google.css` |
| `fonts/google-font-arvo.css` | `fonts/w3css-font-arvo-local.css` |
| `fonts/css/d8w3css-barlow.css` | `fonts/w3css-font-barlow-google.css` |
| `fonts/google-font-barlow.css` | `fonts/w3css-font-barlow-local.css` |
| `fonts/css/d8w3css-barlow-semi-condensed.css` | `fonts/w3css-font-barlow-semi-condensed-google.css` |
| `fonts/google-font-barlow-semi-condensed.css` | `fonts/w3css-font-barlow-semi-condensed-local.css` |
| `fonts/css/d8w3css-bitter.css` | `fonts/w3css-font-bitter-google.css` |
| `fonts/google-font-bitter.css` | `fonts/w3css-font-bitter-local.css` |
| `fonts/css/d8w3css-cairo.css` | `fonts/w3css-font-cairo-google.css` |
| `fonts/google-font-cairo.css` | `fonts/w3css-font-cairo-local.css` |
| `fonts/css/d8w3css-comfortaa.css` | `fonts/w3css-font-comfortaa-google.css` |
| `fonts/google-font-comfortaa.css` | `fonts/w3css-font-comfortaa-local.css` |
| `fonts/css/d8w3css-courgette.css` | `fonts/w3css-font-courgette-google.css` |
| `fonts/google-font-courgette.css` | `fonts/w3css-font-courgette-local.css` |
| `fonts/css/d8w3css-dosis.css` | `fonts/w3css-font-dosis-google.css` |
| `fonts/google-font-dosis.css` | `fonts/w3css-font-dosis-local.css` |
| `fonts/css/d8w3css-exo-2.css` | `fonts/w3css-font-exo-2-google.css` |
| `fonts/google-font-exo-2.css` | `fonts/w3css-font-exo-2-local.css` |
| `fonts/css/d8w3css-fira-sans.css` | `fonts/w3css-font-fira-sans-google.css` |
| `fonts/google-font-fira-sans.css` | `fonts/w3css-font-fira-sans-local.css` |
| `fonts/css/d8w3css-hind-siliguri.css` | `fonts/w3css-font-hind-siliguri-google.css` |
| `fonts/google-font-hind-siliguri.css` | `fonts/w3css-font-hind-siliguri-local.css` |
| `fonts/css/d8w3css-ibm-plex-sans.css` | `fonts/w3css-font-ibm-plex-sans-google.css` |
| `fonts/google-font-ibm-plex-sans.css` | `fonts/w3css-font-ibm-plex-sans-local.css` |
| `fonts/css/d8w3css-inconsolata.css` | `fonts/w3css-font-inconsolata-google.css` |
| `fonts/google-font-inconsolata.css` | `fonts/w3css-font-inconsolata-local.css` |
| `fonts/css/d8w3css-josefin-sans.css` | `fonts/w3css-font-josefin-sans-google.css` |
| `fonts/google-font-josefin-sans.css` | `fonts/w3css-font-josefin-sans-local.css` |
| `fonts/css/d8w3css-kanit.css` | `fonts/w3css-font-kanit-google.css` |
| `fonts/google-font-kanit.css` | `fonts/w3css-font-kanit-local.css` |
| `fonts/css/d8w3css-libre-baskerville.css` | `fonts/w3css-font-libre-baskerville-google.css` |
| `fonts/google-font-libre-baskerville.css` | `fonts/w3css-font-libre-baskerville-local.css` |
| `fonts/css/d8w3css-lora.css` | `fonts/w3css-font-lora-google.css` |
| `fonts/google-font-lora.css` | `fonts/w3css-font-lora-local.css` |
| `fonts/css/d8w3css-merienda.css` | `fonts/w3css-font-merienda-google.css` |
| `fonts/google-font-merienda.css` | `fonts/w3css-font-merienda-local.css` |
| `fonts/css/d8w3css-merriweather.css` | `fonts/w3css-font-merriweather-google.css` |
| `fonts/google-font-merriweather.css` | `fonts/w3css-font-merriweather-local.css` |
| `fonts/css/d8w3css-mukta.css` | `fonts/w3css-font-mukta-google.css` |
| `fonts/google-font-mukta.css` | `fonts/w3css-font-mukta-local.css` |
| `fonts/css/d8w3css-oxygen.css` | `fonts/w3css-font-oxygen-google.css` |
| `fonts/google-font-oxygen.css` | `fonts/w3css-font-oxygen-local.css` |
| `fonts/css/d8w3css-poppins.css` | `fonts/w3css-font-poppins-google.css` |
| `fonts/google-font-poppins.css` | `fonts/w3css-font-poppins-local.css` |
| `fonts/css/d8w3css-prompt.css` | `fonts/w3css-font-prompt-google.css` |
| `fonts/google-font-prompt.css` | `fonts/w3css-font-prompt-local.css` |
| `fonts/css/d8w3css-pt-serif.css` | `fonts/w3css-font-pt-serif-google.css` |
| `fonts/google-font-pt-serif.css` | `fonts/w3css-font-pt-serif-local.css` |
| `fonts/css/d8w3css-quicksand.css` | `fonts/w3css-font-quicksand-google.css` |
| `fonts/google-font-quicksand.css` | `fonts/w3css-font-quicksand-local.css` |
| `fonts/css/d8w3css-raleway.css` | `fonts/w3css-font-raleway-google.css` |
| `fonts/google-font-raleway.css` | `fonts/w3css-font-raleway-local.css` |
| `fonts/css/d8w3css-spline-sans.css` | `fonts/w3css-font-spline-sans-google.css` |
| `fonts/google-font-spline-sans.css` | `fonts/w3css-font-spline-sans-local.css` |
| `fonts/css/d8w3css-titillium-web.css` | `fonts/w3css-font-titillium-web-google.css` |
| `fonts/google-font-titillium-web.css` | `fonts/w3css-font-titillium-web-local.css` |
| `fonts/css/d8w3css-ubuntu.css` | `fonts/w3css-font-ubuntu-google.css` |
| `fonts/google-font-ubuntu.css` | `fonts/w3css-font-ubuntu-local.css` |
| `fonts/css/d8w3css-work-sans.css` | `fonts/w3css-font-work-sans-google.css` |
| `fonts/google-font-work-sans.css` | `fonts/w3css-font-work-sans-local.css` |
| `fonts/css/d8w3css-abril-fatface.css` | `fonts/w3css-font-abril-fatface-google.css` |
| `fonts/google-font-abril-fatface.css` | `fonts/w3css-font-abril-fatface-local.css` |
| `fonts/css/d8w3css-aladin.css` | `fonts/w3css-font-aladin-google.css` |
| `fonts/google-font-aladin.css` | `fonts/w3css-font-aladin-local.css` |
| `fonts/css/d8w3css-anton.css` | `fonts/w3css-font-anton-google.css` |
| `fonts/google-font-anton.css` | `fonts/w3css-font-anton-local.css` |
| `fonts/css/d8w3css-archivo-black.css` | `fonts/w3css-font-archivo-black-google.css` |
| `fonts/google-font-archivo-black.css` | `fonts/w3css-font-archivo-black-local.css` |
| `fonts/css/d8w3css-bebas-neue.css` | `fonts/w3css-font-bebas-neue-google.css` |
| `fonts/google-font-bebas-neue.css` | `fonts/w3css-font-bebas-neue-local.css` |
| `fonts/css/d8w3css-big-shoulders-stencil-display.css` | `fonts/w3css-font-big-shoulders-stencil-display-google.css` |
| `fonts/google-font-big-shoulders-stencil-display.css` | `fonts/w3css-font-big-shoulders-stencil-display-local.css` |
| `fonts/css/d8w3css-big-shoulders-stencil-text.css` | `fonts/w3css-font-big-shoulders-stencil-text-google.css` |
| `fonts/google-font-big-shoulders-stencil-text.css` | `fonts/w3css-font-big-shoulders-stencil-text-local.css` |
| `fonts/css/d8w3css-black-ops-one.css` | `fonts/w3css-font-black-ops-one-google.css` |
| `fonts/google-font-black-ops-one.css` | `fonts/w3css-font-black-ops-one-local.css` |
| `fonts/css/d8w3css-bree-serif.css` | `fonts/w3css-font-bree-serif-google.css` |
| `fonts/google-font-bree-serif.css` | `fonts/w3css-font-bree-serif-local.css` |
| `fonts/css/d8w3css-cinzel.css` | `fonts/w3css-font-cinzel-google.css` |
| `fonts/google-font-cinzel.css` | `fonts/w3css-font-cinzel-local.css` |
| `fonts/css/d8w3css-dancing-script.css` | `fonts/w3css-font-dancing-script-google.css` |
| `fonts/google-font-dancing-script.css` | `fonts/w3css-font-dancing-script-local.css` |
| `fonts/css/d8w3css-dm-serif-display.css` | `fonts/w3css-font-dm-serif-display-google.css` |
| `fonts/google-font-dm-serif-display.css` | `fonts/w3css-font-dm-serif-display-local.css` |
| `fonts/css/d8w3css-doppio-one.css` | `fonts/w3css-font-doppio-one-google.css` |
| `fonts/google-font-doppio-one.css` | `fonts/w3css-font-doppio-one-local.css` |
| `fonts/css/d8w3css-fjalla-one.css` | `fonts/w3css-font-fjalla-one-google.css` |
| `fonts/google-font-fjalla-one.css` | `fonts/w3css-font-fjalla-one-local.css` |
| `fonts/css/d8w3css-francois-one.css` | `fonts/w3css-font-francois-one-google.css` |
| `fonts/google-font-francois-one.css` | `fonts/w3css-font-francois-one-local.css` |
| `fonts/css/d8w3css-fredericka-the-great.css` | `fonts/w3css-font-fredericka-the-great-google.css` |
| `fonts/google-font-fredericka-the-great.css` | `fonts/w3css-font-fredericka-the-great-local.css` |
| `fonts/css/d8w3css-fredoka.css` | `fonts/w3css-font-fredoka-google.css` |
| `fonts/google-font-fredoka.css` | `fonts/w3css-font-fredoka-local.css` |
| `fonts/css/d8w3css-hammersmith-one.css` | `fonts/w3css-font-hammersmith-one-google.css` |
| `fonts/google-font-hammersmith-one.css` | `fonts/w3css-font-hammersmith-one-local.css` |
| `fonts/css/d8w3css-indie-flower.css` | `fonts/w3css-font-indie-flower-google.css` |
| `fonts/google-font-indie-flower.css` | `fonts/w3css-font-indie-flower-local.css` |
| `fonts/css/d8w3css-kalam.css` | `fonts/w3css-font-kalam-google.css` |
| `fonts/google-font-kalam.css` | `fonts/w3css-font-kalam-local.css` |
| `fonts/css/d8w3css-lobster-two.css` | `fonts/w3css-font-lobster-two-google.css` |
| `fonts/google-font-lobster-two.css` | `fonts/w3css-font-lobster-two-local.css` |
| `fonts/css/d8w3css-patrick-hand.css` | `fonts/w3css-font-patrick-hand-google.css` |
| `fonts/google-font-patrick-hand.css` | `fonts/w3css-font-patrick-hand-local.css` |
| `fonts/css/d8w3css-prosto-one.css` | `fonts/w3css-font-prosto-one-google.css` |
| `fonts/google-font-prosto-one.css` | `fonts/w3css-font-prosto-one-local.css` |
| `fonts/css/d8w3css-righteous.css` | `fonts/w3css-font-righteous-google.css` |
| `fonts/google-font-righteous.css` | `fonts/w3css-font-righteous-local.css` |
| `fonts/css/d8w3css-staatliches.css` | `fonts/w3css-font-staatliches-google.css` |
| `fonts/google-font-staatliches.css` | `fonts/w3css-font-staatliches-local.css` |
| `fonts/css/d8w3css-yanone-kaffeesatz.css` | `fonts/w3css-font-yanone-kaffeesatz-google.css` |
| `fonts/google-font-yanone-kaffeesatz.css` | `fonts/w3css-font-yanone-kaffeesatz-local.css` |
| `fonts/css/special/d8w3css-metal-mania.css` | `fonts/w3css-font-metal-mania-google.css` |
| `fonts/css/special/d8w3css-train-one.css` | `fonts/w3css-font-train-one-google.css` |
| `fonts/css/special/d8w3css-barriecito.css` | `fonts/w3css-font-barriecito-google.css` |
| `fonts/css/special/d8w3css-sancreek.css` | `fonts/w3css-font-sancreek-google.css` |
| `fonts/css/special/d8w3css-new-rocker.css` | `fonts/w3css-font-new-rocker-google.css` |
| `fonts/css/special/d8w3css-nosifer.css` | `fonts/w3css-font-nosifer-google.css` |
| `fonts/css/special/d8w3css-kumar-one.css` | `fonts/w3css-font-kumar-one-google.css` |
| `fonts/css/special/d8w3css-londrina-outline.css` | `fonts/w3css-font-londrina-outline-google.css` |
| `fonts/css/special/d8w3css-trade-winds.css` | `fonts/w3css-font-trade-winds-google.css` |
| `fonts/css/special/d8w3css-slackey.css` | `fonts/w3css-font-slackey-google.css` |
| `fonts/css/special/d8w3css-frijole.css` | `fonts/w3css-font-frijole-google.css` |
| `fonts/css/special/d8w3css-ruslan-display.css` | `fonts/w3css-font-ruslan-display-google.css` |
| `fonts/css/special/d8w3css-faster-one.css` | `fonts/w3css-font-faster-one-google.css` |
| `fonts/css/special/d8w3css-akronim.css` | `fonts/w3css-font-akronim-google.css` |
| `fonts/css/special/d8w3css-finger-paint.css` | `fonts/w3css-font-finger-paint-google.css` |
| `fonts/css/special/d8w3css-ceviche-one.css` | `fonts/w3css-font-ceviche-one-google.css` |
| `fonts/css/special/d8w3css-unifrakturmaguntia.css` | `fonts/w3css-font-unifrakturmaguntia-google.css` |
| `fonts/css/special/d8w3css-megrim.css` | `fonts/w3css-font-megrim-google.css` |
| `fonts/css/special/d8w3css-bungee-shade.css` | `fonts/w3css-font-bungee-shade-google.css` |
| `fonts/css/special/d8w3css-irish-grover.css` | `fonts/w3css-font-irish-grover-google.css` |
| `fonts/css/special/d8w3css-pirata-one.css` | `fonts/w3css-font-pirata-one-google.css` |
| `fonts/css/special/d8w3css-rye.css` | `fonts/w3css-font-rye-google.css` |
| `fonts/css/special/d8w3css-creepster.css` | `fonts/w3css-font-creepster-google.css` |
| `fonts/css/special/d8w3css-moo-lah-lah.css` | `fonts/w3css-font-moo-lah-lah-google.css` |
| `fonts/css/special/d8w3css-monoton.css` | `fonts/w3css-font-monoton-google.css` |
| `css/w3-css-theme/w3-theme-amber.css` | `css/predefined/w3css-golden-amber.css` |
| `css/w3-css-theme/w3-theme-blue.css` | `css/predefined/w3css-royal-blue.css` |
| `css/w3-css-theme/w3-theme-blue-grey.css` | `css/predefined/w3css-misty-blue-gray.css` |
| `css/w3-css-theme/w3-theme-brown.css` | `css/predefined/w3css-walnut-brown.css` |
| `css/w3-css-theme/w3-theme-cyan.css` | `css/predefined/w3css-bright-cyan.css` |
| `css/w3-css-theme/w3-theme-deep-orange.css` | `css/predefined/w3css-burnt-orange.css` |
| `css/w3-css-theme/w3-theme-deep-purple.css` | `css/predefined/w3css-plum-purple.css` |
| `css/w3-css-theme/w3-theme-green.css` | `css/predefined/w3css-meadow-green.css` |
| `css/w3-css-theme/w3-theme-indigo.css` | `css/predefined/w3css-ink-indigo.css` |
| `css/w3-css-theme/w3-theme-khaki.css` | `css/predefined/w3css-desert-khaki.css` |
| `css/w3-css-theme/w3-theme-light-blue.css` | `css/predefined/w3css-sky-blue.css` |
| `css/w3-css-theme/w3-theme-light-green.css` | `css/predefined/w3css-spring-green.css` |
| `css/w3-css-theme/w3-theme-lime.css` | `css/predefined/w3css-fresh-lime.css` |
| `css/w3-css-theme/w3-theme-orange.css` | `css/predefined/w3css-tangerine-orange.css` |
| `css/w3-css-theme/w3-theme-pink.css` | `css/predefined/w3css-rose-pink.css` |
| `css/w3-css-theme/w3-theme-purple.css` | `css/predefined/w3css-grape-purple.css` |
| `css/w3-css-theme/w3-theme-red.css` | `css/predefined/w3css-cherry-red.css` |
| `css/w3-css-theme/w3-theme-teal.css` | `css/predefined/w3css-lagoon-teal.css` |
| `css/w3-css-theme/w3-theme-yellow.css` | `css/predefined/w3css-sun-yellow.css` |
| `css/w3-css-theme/w3-theme-black.css` | `css/predefined/w3css-jet-black.css` |
| `css/w3-css-theme/w3-theme-dark-grey.css` | `css/predefined/w3css-charcoal-gray.css` |
| `css/w3-css-theme/w3-theme-grey.css` | `css/predefined/w3css-silver-gray.css` |
| `css/w3-css-theme-custom/w3-theme-custom.css` | `css/predefined/w3css-custom.css` |
| `css/w3-css-theme-custom/w3-theme-00000.css` | `css/predefined/w3css-quiet-slate.css` |
| `css/w3-css-theme-custom/w3-theme-00001.css` | `css/predefined/w3css-harbor-steel.css` |
| `css/w3-css-theme-custom/w3-theme-00002.css` | `css/predefined/w3css-ocean-blue.css` |
| `css/w3-css-theme-custom/w3-theme-00003.css` | `css/predefined/w3css-forest-green.css` |
| `css/w3-css-theme-custom/w3-theme-00004.css` | `css/predefined/w3css-orchid-purple.css` |
| `css/w3-css-theme-custom/w3-theme-00005.css` | `css/predefined/w3css-copper-brown.css` |
| `css/w3-css-theme-custom/w3-theme-00006.css` | `css/predefined/w3css-crimson-red.css` |
| `css/w3-css-theme-custom/w3-theme-00007.css` | `css/predefined/w3css-indigo-ink.css` |
| `css/w3-css-theme-custom/w3-theme-00008.css` | `css/predefined/w3css-indigo-lagoon.css` |
| `css/w3-css-theme-custom/w3-theme-00009.css` | `css/predefined/w3css-deep-cyan.css` |
| `css/w3-css-theme-custom/w3-theme-00010.css` | `css/predefined/w3css-lime-grass.css` |
| `css/w3-css-theme-custom/w3-theme-00011.css` | `css/predefined/w3css-espresso-brown.css` |
| `css/w3-css-theme-custom/w3-theme-00012.css` | `css/predefined/w3css-navy-ruby.css` |
| `css/w3-css-theme-custom/w3-theme-00013.css` | `css/predefined/w3css-cadet-blue.css` |
| `css/w3-css-theme-custom/w3-theme-00014.css` | `css/predefined/w3css-harbor-blue.css` |
| `css/w3-css-theme-custom/w3-theme-00015.css` | `css/predefined/w3css-cadet-steel.css` |
| `css/w3-css-theme-custom/w3-theme-00016.css` | `css/predefined/w3css-slate-amber.css` |
| `css/w3-css-theme-custom/w3-theme-00017.css` | `css/predefined/w3css-midnight-ember.css` |
| `css/w3-css-theme-custom/w3-theme-00018.css` | `css/predefined/w3css-dark-graphite.css` |
| `css/w3-css-theme-custom/w3-theme-00019.css` | `css/predefined/w3css-dark-moss.css` |
| `css/w3-css-theme-custom/w3-theme-00020.css` | `css/predefined/w3css-dark-ocean.css` |
| `css/w3-css-theme-custom/w3-theme-00021.css` | `css/predefined/w3css-dark-violet.css` |
| `css/w3-css-theme-custom/w3-theme-00022.css` | `css/predefined/w3css-dark-ruby.css` |
| `css/w3-css-theme-custom/w3-theme-00023.css` | `css/predefined/w3css-dark-rose.css` |
| `css/w3-css-theme-custom/w3-theme-00024.css` | `css/predefined/w3css-dark-emerald.css` |
| `css/w3-css-theme-custom/w3-theme-00025.css` | `css/predefined/w3css-dark-lavender.css` |
| `css/w3-css-theme-custom/w3-theme-00026.css` | `css/predefined/w3css-dark-gold.css` |
| `css/w3-css-theme-custom/w3-theme-00027.css` | `css/predefined/w3css-dark-sky.css` |
| `css/w3-css-theme-custom/w3-theme-00028.css` | `css/predefined/w3css-teal-coral.css` |
| `css/w3-css-theme-custom/w3-theme-00029.css` | `css/predefined/w3css-photo-backdrop.css` |

### Library ids

This matters if you attach a W3CSS Theme library from your own theme, module or Twig. Old ids keep working as deprecated aliases for one major version; migrate them when you can. `drupal8_w3css_theme/w3-css` is split into several libraries, and `drupal8_w3css_theme/d8w3css-global-styling` into one library per CSS file.

| Old | New |
|---|---|
| `drupal8_w3css_subtheme/d8w3css-subtheme-global` | `drupal8_w3css_subtheme/subtheme-global` |
| `drupal8_w3css_theme/w3-css` | base-w3css-drupal (+ base-w3css-layers, utilities-w3css-extended-classes, 11 utilities-w3css-color-<name>) |
| `drupal8_w3css_theme/d8w3css-global-styling` | one library per CSS file, see css_file rows (base-w3css-base, layout-w3css-page, component-menu, ...) and js: component-menu, base-page |
| `drupal8_w3css_theme/d8w3css-full-opacity` | `drupal8_w3css_theme/utility-fade` |
| `drupal8_w3css_theme/d8w3css-user-login-custom` | `drupal8_w3css_theme/layout-user-login` |
| `drupal8_w3css_theme/d8w3css-node-edit-form` | `drupal8_w3css_theme/layout-node-edit-form` |
| `drupal8_w3css_theme/social-media-icon-size-m` | `drupal8_w3css_theme/component-social-media-size-m` |
| `drupal8_w3css_theme/social-media-icon-size-l` | `drupal8_w3css_theme/component-social-media-size-l` |
| `drupal8_w3css_theme/font-awesome-7-in` | `drupal8_w3css_theme/font-awesome-7-local` |
| `drupal8_w3css_theme/font-awesome-7-ex` | `drupal8_w3css_theme/font-awesome-7-cdn` |
| `drupal8_w3css_theme/d8w3css-gfex-alegreya-sans` | `drupal8_w3css_theme/font-alegreya-sans-google` |
| `drupal8_w3css_theme/d8w3css-gfin-alegreya-sans` | `drupal8_w3css_theme/font-alegreya-sans-local` |
| `drupal8_w3css_theme/d8w3css-gfex-alegreya-sans-sc` | `drupal8_w3css_theme/font-alegreya-sans-sc-google` |
| `drupal8_w3css_theme/d8w3css-gfin-alegreya-sans-sc` | `drupal8_w3css_theme/font-alegreya-sans-sc-local` |
| `drupal8_w3css_theme/d8w3css-gfex-lato` | `drupal8_w3css_theme/font-lato-google` |
| `drupal8_w3css_theme/d8w3css-gfin-lato` | `drupal8_w3css_theme/font-lato-local` |
| `drupal8_w3css_theme/d8w3css-gfex-montserrat` | `drupal8_w3css_theme/font-montserrat-google` |
| `drupal8_w3css_theme/d8w3css-gfin-montserrat` | `drupal8_w3css_theme/font-montserrat-local` |
| `drupal8_w3css_theme/d8w3css-gfex-nunito` | `drupal8_w3css_theme/font-nunito-google` |
| `drupal8_w3css_theme/d8w3css-gfin-nunito` | `drupal8_w3css_theme/font-nunito-local` |
| `drupal8_w3css_theme/d8w3css-gfex-kavivanar` | `drupal8_w3css_theme/font-kavivanar-google` |
| `drupal8_w3css_theme/d8w3css-gfin-kavivanar` | `drupal8_w3css_theme/font-kavivanar-local` |
| `drupal8_w3css_theme/d8w3css-gfex-open-sans` | `drupal8_w3css_theme/font-open-sans-google` |
| `drupal8_w3css_theme/d8w3css-gfin-open-sans` | `drupal8_w3css_theme/font-open-sans-local` |
| `drupal8_w3css_theme/d8w3css-gfex-oswald` | `drupal8_w3css_theme/font-oswald-google` |
| `drupal8_w3css_theme/d8w3css-gfin-oswald` | `drupal8_w3css_theme/font-oswald-local` |
| `drupal8_w3css_theme/d8w3css-gfex-playfair-display` | `drupal8_w3css_theme/font-playfair-display-google` |
| `drupal8_w3css_theme/d8w3css-gfin-playfair-display` | `drupal8_w3css_theme/font-playfair-display-local` |
| `drupal8_w3css_theme/d8w3css-gfex-roboto` | `drupal8_w3css_theme/font-roboto-google` |
| `drupal8_w3css_theme/d8w3css-gfin-roboto` | `drupal8_w3css_theme/font-roboto-local` |
| `drupal8_w3css_theme/d8w3css-gfex-roboto-condensed` | `drupal8_w3css_theme/font-roboto-condensed-google` |
| `drupal8_w3css_theme/d8w3css-gfin-roboto-condensed` | `drupal8_w3css_theme/font-roboto-condensed-local` |
| `drupal8_w3css_theme/d8w3css-gfex-roboto-mono` | `drupal8_w3css_theme/font-roboto-mono-google` |
| `drupal8_w3css_theme/d8w3css-gfin-roboto-mono` | `drupal8_w3css_theme/font-roboto-mono-local` |
| `drupal8_w3css_theme/d8w3css-gfex-source-sans-3` | `drupal8_w3css_theme/font-source-sans-3-google` |
| `drupal8_w3css_theme/d8w3css-gfin-source-sans-3` | `drupal8_w3css_theme/font-source-sans-3-local` |
| `drupal8_w3css_theme/d8w3css-gfex-domine` | `drupal8_w3css_theme/font-domine-google` |
| `drupal8_w3css_theme/d8w3css-gfin-domine` | `drupal8_w3css_theme/font-domine-local` |
| `drupal8_w3css_theme/d8w3css-gfex-glegoo` | `drupal8_w3css_theme/font-glegoo-google` |
| `drupal8_w3css_theme/d8w3css-gfin-glegoo` | `drupal8_w3css_theme/font-glegoo-local` |
| `drupal8_w3css_theme/d8w3css-gfex-amita` | `drupal8_w3css_theme/font-amita-google` |
| `drupal8_w3css_theme/d8w3css-gfin-amita` | `drupal8_w3css_theme/font-amita-local` |
| `drupal8_w3css_theme/d8w3css-gfex-oranienbaum` | `drupal8_w3css_theme/font-oranienbaum-google` |
| `drupal8_w3css_theme/d8w3css-gfin-oranienbaum` | `drupal8_w3css_theme/font-oranienbaum-local` |
| `drupal8_w3css_theme/d8w3css-gfex-abel` | `drupal8_w3css_theme/font-abel-google` |
| `drupal8_w3css_theme/d8w3css-gfin-abel` | `drupal8_w3css_theme/font-abel-local` |
| `drupal8_w3css_theme/d8w3css-gfex-archivo-narrow` | `drupal8_w3css_theme/font-archivo-narrow-google` |
| `drupal8_w3css_theme/d8w3css-gfin-archivo-narrow` | `drupal8_w3css_theme/font-archivo-narrow-local` |
| `drupal8_w3css_theme/d8w3css-gfex-arimo` | `drupal8_w3css_theme/font-arimo-google` |
| `drupal8_w3css_theme/d8w3css-gfin-arimo` | `drupal8_w3css_theme/font-arimo-local` |
| `drupal8_w3css_theme/d8w3css-gfex-arvo` | `drupal8_w3css_theme/font-arvo-google` |
| `drupal8_w3css_theme/d8w3css-gfin-arvo` | `drupal8_w3css_theme/font-arvo-local` |
| `drupal8_w3css_theme/d8w3css-gfex-barlow` | `drupal8_w3css_theme/font-barlow-google` |
| `drupal8_w3css_theme/d8w3css-gfin-barlow` | `drupal8_w3css_theme/font-barlow-local` |
| `drupal8_w3css_theme/d8w3css-gfex-barlow-semi-condensed` | `drupal8_w3css_theme/font-barlow-semi-condensed-google` |
| `drupal8_w3css_theme/d8w3css-gfin-barlow-semi-condensed` | `drupal8_w3css_theme/font-barlow-semi-condensed-local` |
| `drupal8_w3css_theme/d8w3css-gfex-bitter` | `drupal8_w3css_theme/font-bitter-google` |
| `drupal8_w3css_theme/d8w3css-gfin-bitter` | `drupal8_w3css_theme/font-bitter-local` |
| `drupal8_w3css_theme/d8w3css-gfex-cairo` | `drupal8_w3css_theme/font-cairo-google` |
| `drupal8_w3css_theme/d8w3css-gfin-cairo` | `drupal8_w3css_theme/font-cairo-local` |
| `drupal8_w3css_theme/d8w3css-gfex-comfortaa` | `drupal8_w3css_theme/font-comfortaa-google` |
| `drupal8_w3css_theme/d8w3css-gfin-comfortaa` | `drupal8_w3css_theme/font-comfortaa-local` |
| `drupal8_w3css_theme/d8w3css-gfex-courgette` | `drupal8_w3css_theme/font-courgette-google` |
| `drupal8_w3css_theme/d8w3css-gfin-courgette` | `drupal8_w3css_theme/font-courgette-local` |
| `drupal8_w3css_theme/d8w3css-gfex-dosis` | `drupal8_w3css_theme/font-dosis-google` |
| `drupal8_w3css_theme/d8w3css-gfin-dosis` | `drupal8_w3css_theme/font-dosis-local` |
| `drupal8_w3css_theme/d8w3css-gfex-exo-2` | `drupal8_w3css_theme/font-exo-2-google` |
| `drupal8_w3css_theme/d8w3css-gfin-exo-2` | `drupal8_w3css_theme/font-exo-2-local` |
| `drupal8_w3css_theme/d8w3css-gfex-fira-sans` | `drupal8_w3css_theme/font-fira-sans-google` |
| `drupal8_w3css_theme/d8w3css-gfin-fira-sans` | `drupal8_w3css_theme/font-fira-sans-local` |
| `drupal8_w3css_theme/d8w3css-gfex-hind-siliguri` | `drupal8_w3css_theme/font-hind-siliguri-google` |
| `drupal8_w3css_theme/d8w3css-gfin-hind-siliguri` | `drupal8_w3css_theme/font-hind-siliguri-local` |
| `drupal8_w3css_theme/d8w3css-gfex-ibm-plex-sans` | `drupal8_w3css_theme/font-ibm-plex-sans-google` |
| `drupal8_w3css_theme/d8w3css-gfin-ibm-plex-sans` | `drupal8_w3css_theme/font-ibm-plex-sans-local` |
| `drupal8_w3css_theme/d8w3css-gfex-inconsolata` | `drupal8_w3css_theme/font-inconsolata-google` |
| `drupal8_w3css_theme/d8w3css-gfin-inconsolata` | `drupal8_w3css_theme/font-inconsolata-local` |
| `drupal8_w3css_theme/d8w3css-gfex-josefin-sans` | `drupal8_w3css_theme/font-josefin-sans-google` |
| `drupal8_w3css_theme/d8w3css-gfin-josefin-sans` | `drupal8_w3css_theme/font-josefin-sans-local` |
| `drupal8_w3css_theme/d8w3css-gfex-kanit` | `drupal8_w3css_theme/font-kanit-google` |
| `drupal8_w3css_theme/d8w3css-gfin-kanit` | `drupal8_w3css_theme/font-kanit-local` |
| `drupal8_w3css_theme/d8w3css-gfex-libre-baskerville` | `drupal8_w3css_theme/font-libre-baskerville-google` |
| `drupal8_w3css_theme/d8w3css-gfin-libre-baskerville` | `drupal8_w3css_theme/font-libre-baskerville-local` |
| `drupal8_w3css_theme/d8w3css-gfex-lora` | `drupal8_w3css_theme/font-lora-google` |
| `drupal8_w3css_theme/d8w3css-gfin-lora` | `drupal8_w3css_theme/font-lora-local` |
| `drupal8_w3css_theme/d8w3css-gfex-merienda` | `drupal8_w3css_theme/font-merienda-google` |
| `drupal8_w3css_theme/d8w3css-gfin-merienda` | `drupal8_w3css_theme/font-merienda-local` |
| `drupal8_w3css_theme/d8w3css-gfex-merriweather` | `drupal8_w3css_theme/font-merriweather-google` |
| `drupal8_w3css_theme/d8w3css-gfin-merriweather` | `drupal8_w3css_theme/font-merriweather-local` |
| `drupal8_w3css_theme/d8w3css-gfex-mukta` | `drupal8_w3css_theme/font-mukta-google` |
| `drupal8_w3css_theme/d8w3css-gfin-mukta` | `drupal8_w3css_theme/font-mukta-local` |
| `drupal8_w3css_theme/d8w3css-gfex-oxygen` | `drupal8_w3css_theme/font-oxygen-google` |
| `drupal8_w3css_theme/d8w3css-gfin-oxygen` | `drupal8_w3css_theme/font-oxygen-local` |
| `drupal8_w3css_theme/d8w3css-gfex-poppins` | `drupal8_w3css_theme/font-poppins-google` |
| `drupal8_w3css_theme/d8w3css-gfin-poppins` | `drupal8_w3css_theme/font-poppins-local` |
| `drupal8_w3css_theme/d8w3css-gfex-prompt` | `drupal8_w3css_theme/font-prompt-google` |
| `drupal8_w3css_theme/d8w3css-gfin-prompt` | `drupal8_w3css_theme/font-prompt-local` |
| `drupal8_w3css_theme/d8w3css-gfex-pt-serif` | `drupal8_w3css_theme/font-pt-serif-google` |
| `drupal8_w3css_theme/d8w3css-gfin-pt-serif` | `drupal8_w3css_theme/font-pt-serif-local` |
| `drupal8_w3css_theme/d8w3css-gfex-quicksand` | `drupal8_w3css_theme/font-quicksand-google` |
| `drupal8_w3css_theme/d8w3css-gfin-quicksand` | `drupal8_w3css_theme/font-quicksand-local` |
| `drupal8_w3css_theme/d8w3css-gfex-raleway` | `drupal8_w3css_theme/font-raleway-google` |
| `drupal8_w3css_theme/d8w3css-gfin-raleway` | `drupal8_w3css_theme/font-raleway-local` |
| `drupal8_w3css_theme/d8w3css-gfex-spline-sans` | `drupal8_w3css_theme/font-spline-sans-google` |
| `drupal8_w3css_theme/d8w3css-gfin-spline-sans` | `drupal8_w3css_theme/font-spline-sans-local` |
| `drupal8_w3css_theme/d8w3css-gfex-titillium-web` | `drupal8_w3css_theme/font-titillium-web-google` |
| `drupal8_w3css_theme/d8w3css-gfin-titillium-web` | `drupal8_w3css_theme/font-titillium-web-local` |
| `drupal8_w3css_theme/d8w3css-gfex-ubuntu` | `drupal8_w3css_theme/font-ubuntu-google` |
| `drupal8_w3css_theme/d8w3css-gfin-ubuntu` | `drupal8_w3css_theme/font-ubuntu-local` |
| `drupal8_w3css_theme/d8w3css-gfex-work-sans` | `drupal8_w3css_theme/font-work-sans-google` |
| `drupal8_w3css_theme/d8w3css-gfin-work-sans` | `drupal8_w3css_theme/font-work-sans-local` |
| `drupal8_w3css_theme/d8w3css-gfex-abril-fatface` | `drupal8_w3css_theme/font-abril-fatface-google` |
| `drupal8_w3css_theme/d8w3css-gfin-abril-fatface` | `drupal8_w3css_theme/font-abril-fatface-local` |
| `drupal8_w3css_theme/d8w3css-gfex-aladin` | `drupal8_w3css_theme/font-aladin-google` |
| `drupal8_w3css_theme/d8w3css-gfin-aladin` | `drupal8_w3css_theme/font-aladin-local` |
| `drupal8_w3css_theme/d8w3css-gfex-anton` | `drupal8_w3css_theme/font-anton-google` |
| `drupal8_w3css_theme/d8w3css-gfin-anton` | `drupal8_w3css_theme/font-anton-local` |
| `drupal8_w3css_theme/d8w3css-gfex-archivo-black` | `drupal8_w3css_theme/font-archivo-black-google` |
| `drupal8_w3css_theme/d8w3css-gfin-archivo-black` | `drupal8_w3css_theme/font-archivo-black-local` |
| `drupal8_w3css_theme/d8w3css-gfex-bebas-neue` | `drupal8_w3css_theme/font-bebas-neue-google` |
| `drupal8_w3css_theme/d8w3css-gfin-bebas-neue` | `drupal8_w3css_theme/font-bebas-neue-local` |
| `drupal8_w3css_theme/d8w3css-gfex-big-shoulders-stencil-display` | `drupal8_w3css_theme/font-big-shoulders-stencil-display-google` |
| `drupal8_w3css_theme/d8w3css-gfin-big-shoulders-stencil-display` | `drupal8_w3css_theme/font-big-shoulders-stencil-display-local` |
| `drupal8_w3css_theme/d8w3css-gfex-big-shoulders-stencil-text` | `drupal8_w3css_theme/font-big-shoulders-stencil-text-google` |
| `drupal8_w3css_theme/d8w3css-gfin-big-shoulders-stencil-text` | `drupal8_w3css_theme/font-big-shoulders-stencil-text-local` |
| `drupal8_w3css_theme/d8w3css-gfex-black-ops-one` | `drupal8_w3css_theme/font-black-ops-one-google` |
| `drupal8_w3css_theme/d8w3css-gfin-black-ops-one` | `drupal8_w3css_theme/font-black-ops-one-local` |
| `drupal8_w3css_theme/d8w3css-gfex-bree-serif` | `drupal8_w3css_theme/font-bree-serif-google` |
| `drupal8_w3css_theme/d8w3css-gfin-bree-serif` | `drupal8_w3css_theme/font-bree-serif-local` |
| `drupal8_w3css_theme/d8w3css-gfex-cinzel` | `drupal8_w3css_theme/font-cinzel-google` |
| `drupal8_w3css_theme/d8w3css-gfin-cinzel` | `drupal8_w3css_theme/font-cinzel-local` |
| `drupal8_w3css_theme/d8w3css-gfex-dancing-script` | `drupal8_w3css_theme/font-dancing-script-google` |
| `drupal8_w3css_theme/d8w3css-gfin-dancing-script` | `drupal8_w3css_theme/font-dancing-script-local` |
| `drupal8_w3css_theme/d8w3css-gfex-dm-serif-display` | `drupal8_w3css_theme/font-dm-serif-display-google` |
| `drupal8_w3css_theme/d8w3css-gfin-dm-serif-display` | `drupal8_w3css_theme/font-dm-serif-display-local` |
| `drupal8_w3css_theme/d8w3css-gfex-doppio-one` | `drupal8_w3css_theme/font-doppio-one-google` |
| `drupal8_w3css_theme/d8w3css-gfin-doppio-one` | `drupal8_w3css_theme/font-doppio-one-local` |
| `drupal8_w3css_theme/d8w3css-gfex-fjalla-one` | `drupal8_w3css_theme/font-fjalla-one-google` |
| `drupal8_w3css_theme/d8w3css-gfin-fjalla-one` | `drupal8_w3css_theme/font-fjalla-one-local` |
| `drupal8_w3css_theme/d8w3css-gfex-francois-one` | `drupal8_w3css_theme/font-francois-one-google` |
| `drupal8_w3css_theme/d8w3css-gfin-francois-one` | `drupal8_w3css_theme/font-francois-one-local` |
| `drupal8_w3css_theme/d8w3css-gfex-fredericka-the-great` | `drupal8_w3css_theme/font-fredericka-the-great-google` |
| `drupal8_w3css_theme/d8w3css-gfin-fredericka-the-great` | `drupal8_w3css_theme/font-fredericka-the-great-local` |
| `drupal8_w3css_theme/d8w3css-gfex-fredoka` | `drupal8_w3css_theme/font-fredoka-google` |
| `drupal8_w3css_theme/d8w3css-gfin-fredoka` | `drupal8_w3css_theme/font-fredoka-local` |
| `drupal8_w3css_theme/d8w3css-gfex-hammersmith-one` | `drupal8_w3css_theme/font-hammersmith-one-google` |
| `drupal8_w3css_theme/d8w3css-gfin-hammersmith-one` | `drupal8_w3css_theme/font-hammersmith-one-local` |
| `drupal8_w3css_theme/d8w3css-gfex-indie-flower` | `drupal8_w3css_theme/font-indie-flower-google` |
| `drupal8_w3css_theme/d8w3css-gfin-indie-flower` | `drupal8_w3css_theme/font-indie-flower-local` |
| `drupal8_w3css_theme/d8w3css-gfex-kalam` | `drupal8_w3css_theme/font-kalam-google` |
| `drupal8_w3css_theme/d8w3css-gfin-kalam` | `drupal8_w3css_theme/font-kalam-local` |
| `drupal8_w3css_theme/d8w3css-gfex-lobster-two` | `drupal8_w3css_theme/font-lobster-two-google` |
| `drupal8_w3css_theme/d8w3css-gfin-lobster-two` | `drupal8_w3css_theme/font-lobster-two-local` |
| `drupal8_w3css_theme/d8w3css-gfex-patrick-hand` | `drupal8_w3css_theme/font-patrick-hand-google` |
| `drupal8_w3css_theme/d8w3css-gfin-patrick-hand` | `drupal8_w3css_theme/font-patrick-hand-local` |
| `drupal8_w3css_theme/d8w3css-gfex-prosto-one` | `drupal8_w3css_theme/font-prosto-one-google` |
| `drupal8_w3css_theme/d8w3css-gfin-prosto-one` | `drupal8_w3css_theme/font-prosto-one-local` |
| `drupal8_w3css_theme/d8w3css-gfex-righteous` | `drupal8_w3css_theme/font-righteous-google` |
| `drupal8_w3css_theme/d8w3css-gfin-righteous` | `drupal8_w3css_theme/font-righteous-local` |
| `drupal8_w3css_theme/d8w3css-gfex-staatliches` | `drupal8_w3css_theme/font-staatliches-google` |
| `drupal8_w3css_theme/d8w3css-gfin-staatliches` | `drupal8_w3css_theme/font-staatliches-local` |
| `drupal8_w3css_theme/d8w3css-gfex-yanone-kaffeesatz` | `drupal8_w3css_theme/font-yanone-kaffeesatz-google` |
| `drupal8_w3css_theme/d8w3css-gfin-yanone-kaffeesatz` | `drupal8_w3css_theme/font-yanone-kaffeesatz-local` |
| `drupal8_w3css_theme/d8w3css-gfex-metal-mania` | `drupal8_w3css_theme/font-metal-mania-google` |
| `drupal8_w3css_theme/d8w3css-gfex-train-one` | `drupal8_w3css_theme/font-train-one-google` |
| `drupal8_w3css_theme/d8w3css-gfex-barriecito` | `drupal8_w3css_theme/font-barriecito-google` |
| `drupal8_w3css_theme/d8w3css-gfex-sancreek` | `drupal8_w3css_theme/font-sancreek-google` |
| `drupal8_w3css_theme/d8w3css-gfex-new-rocker` | `drupal8_w3css_theme/font-new-rocker-google` |
| `drupal8_w3css_theme/d8w3css-gfex-nosifer` | `drupal8_w3css_theme/font-nosifer-google` |
| `drupal8_w3css_theme/d8w3css-gfex-kumar-one` | `drupal8_w3css_theme/font-kumar-one-google` |
| `drupal8_w3css_theme/d8w3css-gfex-londrina-outline` | `drupal8_w3css_theme/font-londrina-outline-google` |
| `drupal8_w3css_theme/d8w3css-gfex-trade-winds` | `drupal8_w3css_theme/font-trade-winds-google` |
| `drupal8_w3css_theme/d8w3css-gfex-slackey` | `drupal8_w3css_theme/font-slackey-google` |
| `drupal8_w3css_theme/d8w3css-gfex-frijole` | `drupal8_w3css_theme/font-frijole-google` |
| `drupal8_w3css_theme/d8w3css-gfex-ruslan-display` | `drupal8_w3css_theme/font-ruslan-display-google` |
| `drupal8_w3css_theme/d8w3css-gfex-faster-one` | `drupal8_w3css_theme/font-faster-one-google` |
| `drupal8_w3css_theme/d8w3css-gfex-akronim` | `drupal8_w3css_theme/font-akronim-google` |
| `drupal8_w3css_theme/d8w3css-gfex-finger-paint` | `drupal8_w3css_theme/font-finger-paint-google` |
| `drupal8_w3css_theme/d8w3css-gfex-ceviche-one` | `drupal8_w3css_theme/font-ceviche-one-google` |
| `drupal8_w3css_theme/d8w3css-gfex-unifrakturmaguntia` | `drupal8_w3css_theme/font-unifrakturmaguntia-google` |
| `drupal8_w3css_theme/d8w3css-gfex-megrim` | `drupal8_w3css_theme/font-megrim-google` |
| `drupal8_w3css_theme/d8w3css-gfex-bungee-shade` | `drupal8_w3css_theme/font-bungee-shade-google` |
| `drupal8_w3css_theme/d8w3css-gfex-irish-grover` | `drupal8_w3css_theme/font-irish-grover-google` |
| `drupal8_w3css_theme/d8w3css-gfex-pirata-one` | `drupal8_w3css_theme/font-pirata-one-google` |
| `drupal8_w3css_theme/d8w3css-gfex-rye` | `drupal8_w3css_theme/font-rye-google` |
| `drupal8_w3css_theme/d8w3css-gfex-creepster` | `drupal8_w3css_theme/font-creepster-google` |
| `drupal8_w3css_theme/d8w3css-gfex-moo-lah-lah` | `drupal8_w3css_theme/font-moo-lah-lah-google` |
| `drupal8_w3css_theme/d8w3css-gfex-monoton` | `drupal8_w3css_theme/font-monoton-google` |
| `drupal8_w3css_theme/w3css-default-theme` | `drupal8_w3css_theme/scheme-pure-monochrome` |
| `drupal8_w3css_theme/w3-css-theme-amber` | `drupal8_w3css_theme/scheme-golden-amber` |
| `drupal8_w3css_theme/w3-css-theme-blue` | `drupal8_w3css_theme/scheme-royal-blue` |
| `drupal8_w3css_theme/w3-css-theme-blue-grey` | `drupal8_w3css_theme/scheme-misty-blue-gray` |
| `drupal8_w3css_theme/w3-css-theme-brown` | `drupal8_w3css_theme/scheme-walnut-brown` |
| `drupal8_w3css_theme/w3-css-theme-cyan` | `drupal8_w3css_theme/scheme-bright-cyan` |
| `drupal8_w3css_theme/w3-css-theme-deep-orange` | `drupal8_w3css_theme/scheme-burnt-orange` |
| `drupal8_w3css_theme/w3-css-theme-deep-purple` | `drupal8_w3css_theme/scheme-plum-purple` |
| `drupal8_w3css_theme/w3-css-theme-green` | `drupal8_w3css_theme/scheme-meadow-green` |
| `drupal8_w3css_theme/w3-css-theme-indigo` | `drupal8_w3css_theme/scheme-ink-indigo` |
| `drupal8_w3css_theme/w3-css-theme-khaki` | `drupal8_w3css_theme/scheme-desert-khaki` |
| `drupal8_w3css_theme/w3-css-theme-light-blue` | `drupal8_w3css_theme/scheme-sky-blue` |
| `drupal8_w3css_theme/w3-css-theme-light-green` | `drupal8_w3css_theme/scheme-spring-green` |
| `drupal8_w3css_theme/w3-css-theme-lime` | `drupal8_w3css_theme/scheme-fresh-lime` |
| `drupal8_w3css_theme/w3-css-theme-orange` | `drupal8_w3css_theme/scheme-tangerine-orange` |
| `drupal8_w3css_theme/w3-css-theme-pink` | `drupal8_w3css_theme/scheme-rose-pink` |
| `drupal8_w3css_theme/w3-css-theme-purple` | `drupal8_w3css_theme/scheme-grape-purple` |
| `drupal8_w3css_theme/w3-css-theme-red` | `drupal8_w3css_theme/scheme-cherry-red` |
| `drupal8_w3css_theme/w3-css-theme-teal` | `drupal8_w3css_theme/scheme-lagoon-teal` |
| `drupal8_w3css_theme/w3-css-theme-yellow` | `drupal8_w3css_theme/scheme-sun-yellow` |
| `drupal8_w3css_theme/w3-css-theme-black` | `drupal8_w3css_theme/scheme-jet-black` |
| `drupal8_w3css_theme/w3-css-theme-dark-grey` | `drupal8_w3css_theme/scheme-charcoal-gray` |
| `drupal8_w3css_theme/w3-css-theme-grey` | `drupal8_w3css_theme/scheme-silver-gray` |
| `drupal8_w3css_theme/w3-css-theme-custom` | `drupal8_w3css_theme/scheme-custom` |
| `drupal8_w3css_theme/w3-css-theme-00000` | `drupal8_w3css_theme/scheme-quiet-slate` |
| `drupal8_w3css_theme/w3-css-theme-00001` | `drupal8_w3css_theme/scheme-harbor-steel` |
| `drupal8_w3css_theme/w3-css-theme-00002` | `drupal8_w3css_theme/scheme-ocean-blue` |
| `drupal8_w3css_theme/w3-css-theme-00003` | `drupal8_w3css_theme/scheme-forest-green` |
| `drupal8_w3css_theme/w3-css-theme-00004` | `drupal8_w3css_theme/scheme-orchid-purple` |
| `drupal8_w3css_theme/w3-css-theme-00005` | `drupal8_w3css_theme/scheme-copper-brown` |
| `drupal8_w3css_theme/w3-css-theme-00006` | `drupal8_w3css_theme/scheme-crimson-red` |
| `drupal8_w3css_theme/w3-css-theme-00007` | `drupal8_w3css_theme/scheme-indigo-ink` |
| `drupal8_w3css_theme/w3-css-theme-00008` | `drupal8_w3css_theme/scheme-indigo-lagoon` |
| `drupal8_w3css_theme/w3-css-theme-00009` | `drupal8_w3css_theme/scheme-deep-cyan` |
| `drupal8_w3css_theme/w3-css-theme-00010` | `drupal8_w3css_theme/scheme-lime-grass` |
| `drupal8_w3css_theme/w3-css-theme-00011` | `drupal8_w3css_theme/scheme-espresso-brown` |
| `drupal8_w3css_theme/w3-css-theme-00012` | `drupal8_w3css_theme/scheme-navy-ruby` |
| `drupal8_w3css_theme/w3-css-theme-00013` | `drupal8_w3css_theme/scheme-cadet-blue` |
| `drupal8_w3css_theme/w3-css-theme-00014` | `drupal8_w3css_theme/scheme-harbor-blue` |
| `drupal8_w3css_theme/w3-css-theme-00015` | `drupal8_w3css_theme/scheme-cadet-steel` |
| `drupal8_w3css_theme/w3-css-theme-00016` | `drupal8_w3css_theme/scheme-slate-amber` |
| `drupal8_w3css_theme/w3-css-theme-00017` | `drupal8_w3css_theme/scheme-midnight-ember` |
| `drupal8_w3css_theme/w3-css-theme-00018` | `drupal8_w3css_theme/scheme-dark-graphite` |
| `drupal8_w3css_theme/w3-css-theme-00019` | `drupal8_w3css_theme/scheme-dark-moss` |
| `drupal8_w3css_theme/w3-css-theme-00020` | `drupal8_w3css_theme/scheme-dark-ocean` |
| `drupal8_w3css_theme/w3-css-theme-00021` | `drupal8_w3css_theme/scheme-dark-violet` |
| `drupal8_w3css_theme/w3-css-theme-00022` | `drupal8_w3css_theme/scheme-dark-ruby` |
| `drupal8_w3css_theme/w3-css-theme-00023` | `drupal8_w3css_theme/scheme-dark-rose` |
| `drupal8_w3css_theme/w3-css-theme-00024` | `drupal8_w3css_theme/scheme-dark-emerald` |
| `drupal8_w3css_theme/w3-css-theme-00025` | `drupal8_w3css_theme/scheme-dark-lavender` |
| `drupal8_w3css_theme/w3-css-theme-00026` | `drupal8_w3css_theme/scheme-dark-gold` |
| `drupal8_w3css_theme/w3-css-theme-00027` | `drupal8_w3css_theme/scheme-dark-sky` |
| `drupal8_w3css_theme/w3-css-theme-00028` | `drupal8_w3css_theme/scheme-teal-coral` |
| `drupal8_w3css_theme/w3-css-theme-00029` | `drupal8_w3css_theme/scheme-photo-backdrop` |
| `drupal8_w3css_theme/d8w3css-settings-form` | `drupal8_w3css_theme/admin-settings-form` |
| `drupal8_w3css_theme/w3-css-theme-shared-keyframes` | `drupal8_w3css_theme/scheme-keyframes` |
| `drupal8_w3css_theme/w3-css-theme-shared-palette` | `drupal8_w3css_theme/scheme-palette` |
| `drupal8_w3css_theme/w3-css-theme-shared-custom` | `drupal8_w3css_theme/scheme-custom` |
| `drupal8_w3css_theme/w3-css-theme-shared-custom-b` | `drupal8_w3css_theme/scheme-custom-b` |
| `drupal8_w3css_theme/w3-css-theme-shared-custom-paint` | `drupal8_w3css_theme/scheme-custom-paint` |
| `drupal8_w3css_theme/font-awesome-4-in` | `drupal8_w3css_theme/font-awesome-7-local` |
| `drupal8_w3css_theme/font-awesome-4-ex` | `drupal8_w3css_theme/font-awesome-7-cdn` |
| `drupal8_w3css_theme/font-awesome-5-ex` | `drupal8_w3css_theme/font-awesome-7-cdn` |
| `drupal8_w3css_theme/font-awesome-6-ex` | `drupal8_w3css_theme/font-awesome-7-cdn` |

### Stored values

- Font choices stored as `d8w3css-<font>` change to `w3css-font-<font>` (101 option values). `drush updb` saves these.
- Region color class settings, Block Class classes, Views CSS, field classes and CKEditor allowed tags are rewritten by the class migration with `--stored`. This is not automatic: run the dry run, read the report, then run it again with `--apply`.

<!-- Sources: d8w3css/docs/CLASS-MIGRATION.md (Before you start; Classes; Ids; State classes; Generic words; Context-dependent; Removed; CSS variables; Once ids; Data attributes; CSS files; Library ids; Stored values); scripts/migrate-classes.php header lines 1-24 -->

## JavaScript behaviors renamed

If your own code calls or extends one of these behaviors, change it to the new name. The names released in 2.0.18 keep working as deprecated aliases in 3.0 and are removed in the next major version.

| Old | New | Note |
|---|---|---|
| `Drupal.behaviors.d8w3cssSettingsSearch` | `Drupal.behaviors.w3cssSettingsSearch` | names follow w3css<Component> |
| `Drupal.behaviors.w3cssFullOpacity` | `Drupal.behaviors.w3cssFade` | names follow w3css<Component> |
| `Drupal.behaviors.w3cssMainNav` | `Drupal.behaviors.w3cssPageNav` | names follow w3css<Component> |
| `Drupal.behaviors.w3cssResponsiveMenu` | `Drupal.behaviors.w3cssMenuResponsive` | names follow w3css<Component> |
| `Drupal.behaviors.w3cssTheme` | `Drupal.behaviors.w3cssPage` | names follow w3css<Component>; the search code moved to Drupal.behaviors.w3cssSearch |
| `Drupal.behaviors.d8w3cssMenuDepth` | `Drupal.behaviors.w3cssMenuDepth` | released in 2.0.18; the old name stays a deprecated alias in 3.0 |
| `Drupal.behaviors.d8w3cssResponsiveMenu` | `Drupal.behaviors.w3cssMenuResponsive` | released in 2.0.18; the old name stays a deprecated alias in 3.0 |
| `Drupal.behaviors.d8w3cssMainNav` | `Drupal.behaviors.w3cssPageNav` | released in 2.0.18; the old name stays a deprecated alias in 3.0 |
| `Drupal.behaviors.d8w3cssTheme` | `Drupal.behaviors.w3cssPage` | released in 2.0.18; the old name stays a deprecated alias in 3.0; the search code moved to Drupal.behaviors.w3cssSearch |
| `Drupal.behaviors.d8w3cssFullOpacity` | `Drupal.behaviors.w3cssFade` | released in 2.0.18; the old name stays a deprecated alias in 3.0 |

JavaScript files:

| Old | New |
|---|---|
| `js/custom.js` | js/components/w3css-menu.js + js/base/w3css-page.js + js/components/w3css-search.js |
| `js/full.opacity.on.scroll.js` | `js/utilities/w3css-fade.js` |
| `js/d8w3css-settings-form.js` | `js/admin/w3css-settings-form.js` |
| `js/d8w3css-settings-schemes.js` | `js/admin/w3css-settings-schemes.js` |
| `js/d8w3css-settings-search.js` | `js/admin/w3css-settings-search.js` |
| `drupal8_w3css_subtheme/js/d8w3css-subtheme-script.js` | `drupal8_w3css_subtheme/js/w3css-subtheme-script.js` |

The script reports JavaScript file renames and leaves the change to you.

<!-- Sources: docs/CLASS-MIGRATION.md "JavaScript behaviors", "JavaScript files"; docs/UPGRADE-2.0.18-TO-3.0.0.md section 7 -->

## Breakpoints

The breakpoint ids are unchanged, so responsive image styles that store breakpoint ids keep working. The media queries now use rem instead of px.

| Breakpoint id | 2.0.18 | 3.0 |
|---|---|---|
| `drupal8_w3css_theme.screen-sm-min` | min-width: 414px | min-width: 25.875rem |
| `drupal8_w3css_theme.screen-md-min` | min-width: 601px | min-width: 37.5rem |
| `drupal8_w3css_theme.screen-lg-min` | min-width: 993px | min-width: 62rem |
| `drupal8_w3css_theme.screen-xlg-min` | min-width: 1281px | min-width: 80rem |
| `drupal8_w3css_theme.screen-xxlg-min` | min-width: 1440px | min-width: 90rem |

At the default font size the widths move by at most 1px: 62rem is 992px (was 993), 37.5rem is 600px (was 601) and 80rem is 1280px (was 1281). The small and extra-extra-large values equal the old ones at a 16px root. If your custom code relies on the old widths, check it.

<!-- Sources: drupal8_w3css_theme.breakpoints.yml via docs/UPGRADE-2.0.18-TO-3.0.0.md section 1 -->

## Removed files and icons

Nothing to do for most sites. Check it if your own CSS or templates refer to these files.

- The six Font Awesome 4.7 font files named in the Font Awesome section.
- Eleven icon files in `images/icons/`: `drupal-circle.svg`, `facebook-circle.svg`, `google-plus-circle.svg`, `instagram-circle.svg`, `linkedin-circle.svg`, `mastodon-circle.svg`, `pinterest-circle.svg`, `rss.svg`, `twitter-circle-old.svg`, `twitter-circle.svg` and `youtube-circle.svg`. If your sub-theme CSS points at `images/icons/*.svg` inside the W3CSS Theme, copy the file into your sub-theme, or use the theme's social icons settings. New templates for the social icons were added under `templates/partials/svg/`.
- The CSS classes `.fa-ext` and `.node-from`. Both were used only in the theme's own 2.0.18 stylesheets; no template, script or PHP code emitted them.
- The once ids `body` and `ul`, which were internal markers of the theme's own script. Your own `once()` ids are not affected.
- The PHP class `Drupal\drupal8_w3css_theme\Hook\Drupal8W3cssThemeHooks`. Its hooks now live in separate classes under `src/Hook/` (Attachment, ContentPreprocess, Document, FormAlter, ThemeSettings and ThemeSuggestion). Amun, Amunet and Anhur do not use the removed class.

<!-- Sources: docs/UPGRADE-2.0.18-TO-3.0.0.md section 12 (library changes, JS, PHP) -->

## Steps you must do by hand

Every item below is something the update cannot do for you. Work through the ones that apply to your site.

1. **Update Drupal core to 11.3 or later** before you update the W3CSS Theme to 3.0.
2. **Read the update report** that `drush updb` printed for the settings rename. Fix by hand any override in `settings.php` or a module that still uses an old key, any sub-theme schema that still defines old keys, and any code that uses old key names. If that code saves settings under the old names, read "Custom code that saves old setting names" below.
3. **Font Awesome.** Nothing is required. The update turned on "Keep Font Awesome 4 icon names working" for you, so icons that use Font Awesome 4 class names (for example `fa fa-twitter`) keep showing. When you have time, change them to Font Awesome 7 names and then turn the setting off. If your own CSS points at the removed Font Awesome 4.7 font files, fix that CSS (see "Font Awesome 4 to 7"). Font Awesome 4.7 is no longer included, and the options "locally" and "CDN" now load Font Awesome 7.
4. **Templates.** If your sub-theme has its own copy of any template in the changed list, compare it with the new version in the W3CSS Theme and copy your changes over. Then run the class migration on your sub-theme folder: `drush php:script web/themes/contrib/d8w3css/scripts/migrate-classes.php -- <your sub-theme path>` (dry run), check the report, then add `--apply`.
5. **Stored classes.** Run `drush php:script web/themes/contrib/d8w3css/scripts/migrate-classes.php -- <your sub-theme path> --stored`, read the report, then run it again with `--apply`. This covers Block Class, Views CSS options, text formats and the theme's region color settings.
6. **Icon files.** If your sub-theme CSS points at `images/icons/*.svg` inside the W3CSS Theme, copy the file into your sub-theme, or use the theme's social icons settings.
7. **Calls to the removed hook class.** If your own sub-theme or module calls `Drupal8W3cssThemeHooks`, remove that call. The W3CSS Theme now runs its own preprocess hooks.
8. **PHP files.** The class migration only reports `.theme`, `.php`, `.module` and `.inc` files. Change old class names, behavior names and library ids in them by hand.
9. **Breakpoints.** Check custom code that relies on the old pixel widths.
10. **CSS and library overrides.** Check any `libraries-override` or `libraries-extend` that names a theme CSS file or a removed library id. The alias `d8w3css-global-styling` survives, but an override of one CSS file of a split library needs checking on your site.
11. **Classes in body fields.** Classes typed into formatted text are not renamed by any script. Search your content for old class names you used.

**Custom code that saves old setting names.** If your own module or theme writes theme settings under the old 2.x names (for example it saves `current_theme`), it will write them back after the update, on the next page view that runs that code. The theme settings page then shows the notice that the theme still stores settings under old names, and a setting such as the color scheme is held under both the old and the new key. Change that code to save the new names. The table in "Settings renamed" lists every old name and its new name.

<!-- Sources: post_update.php:53-83 -->

## What we found when we upgraded a real site

Before release we ran this guide, step by step, on a copy of a working site: Drupal 11.4, PHP 8.5, the W3CSS Theme 2.0.18 with Amun, Amunet and Anhur, W3CSS Paragraphs 1.0.20 with its sub-modules, and 181 published pages.

- `drush updb` took 99 seconds, ran 17 updates and finished without an error or warning. A second check reported nothing left to update.
- The settings of the W3CSS Theme and the three sub-themes moved to the new names. Seven stored font choices were renamed. W3CSS Paragraphs generated its CSS files for 729 items with no failures, and the Menu module was uninstalled as described in the W3CSS Paragraphs guide.
- We opened 184 addresses (the front page, all 181 published pages, the login page and one address that does not exist). Every real page answered normally, and only the address that does not exist answered "not found". The log showed no errors from the W3CSS code.
- In the browser we opened the front page, three content pages and the theme settings page. The console had no messages from the site.
- The class migration script ran as a dry run on a copy of Amun. It changed nothing and listed 35 items to check by hand.
- The Font Awesome step changed nothing on that site, because no theme on it used Font Awesome. So we ran it again on a fresh copy with the W3CSS Theme set to the old Font Awesome 4 choice and Amun set to an old CDN choice. The update took 46 seconds. It turned on Font Awesome 4 compatibility for the W3CSS Theme and moved Amun to Font Awesome 7 from the CDN, as described above. Old `fa fa-...` icons still showed, and the icon font files loaded with no missing files.
- The site had its own module that saves old setting names. The update report listed its lines, and after the first page view the old name came back and the settings page showed the old-names notice. See "Custom code that saves old setting names".
- The site also had Solo installed, so the same update ran Solo's own updates.


## Check your site after the update

1. Open the front page, a node page, a page with a menu on a narrow screen, and the search form. Compare them with the same pages before the update.
2. Open Appearance, W3CSS Theme settings, and confirm your colors, fonts, region settings, social links and footer text are still there.
3. Check that icons show in the header, menus, buttons and footer.
4. Resize the browser across the breakpoints and check the layout around 600, 992 and 1280 pixels.
5. Log in as an editor and check that the text editor shows your styles.
6. Open the browser console on a few pages and confirm it reports no JavaScript errors.
7. Run `drush updb` once more. It should report that there is nothing to update.
8. Read the Drupal status report (Reports, Status report) and the recent log messages for the W3CSS Theme.

## Getting help

- Upgrade page on the documentation site: https://docs.flashwebcenter.com/w3css-theme/upgrading-from-w3css-theme-2
- W3CSS Theme documentation: https://docs.flashwebcenter.com/w3css-theme
- Sub-themes: https://docs.flashwebcenter.com/w3css-theme/sub-themes
- Project page: https://www.drupal.org/project/d8w3css
- Issue queue: https://www.drupal.org/project/issues/d8w3css

When you report a problem, say which version you updated from, which version you updated to, and quote the message that `drush updb` printed.
