# Commands for upgrading the W3CSS Theme from 2.x to 3.0

Every command used during the upgrade, in the order you run them. Run them from your project folder, the one with `composer.json`. The paths assume a Composer project with the web root in `web` and the theme in `web/themes/contrib/d8w3css`; change them if yours differs.

The full guide, with the reason for each step, is `docs/UPGRADING-TO-3.0.md`. The list of every renamed class, variable and id is `docs/CLASS-MIGRATION.md`.

The theme ships no Drush commands of its own. The upgrade uses Composer, Drupal core's Drush commands, and one script in the theme that you run with `drush php:script`.

## 1. Update the code

Update the theme, its sub-themes and W3CSS Paragraphs in one command. Composer refuses a partial update, because each package conflicts with the older major versions of the others.

| Your site uses | Command |
|---|---|
| The W3CSS Theme only | `composer require "drupal/d8w3css:^3.0" -W` |
| The theme and W3CSS Paragraphs | `composer require "drupal/d8w3css:^3.0" "drupal/w3css_paragraphs:^2.0" -W` |
| A sub-theme (Amun shown) | `composer require "drupal/d8w3css:^3.0" "drupal/amun-amun:^3.0" -W` |

The sub-theme packages are `drupal/amun-amun`, `drupal/amunet-amunet` and `drupal/anhur-anhur`. Add every package your site uses to the same command.

## 2. Run the database updates

| Command | What it does |
|---|---|
| `drush updatedb:status` | Optional. Lists the updates that are waiting, without running them. |
| `drush updb` | Runs the four post-update functions of the theme on the theme and every installed sub-theme: moves each stored setting to its new name, renames stored font choices, keeps Font Awesome 4 icon names working where the site used Font Awesome 4.7, and moves the removed Font Awesome 5 and 6 choices to Font Awesome 7. Read the report it prints. |
| `drush cr` | Rebuilds the caches. Needed: the theme's new hook classes are found only after a cache rebuild. |
| `drush cex` | Exports the configuration, so other environments get the new setting names. Commit the export. |

If you cannot use Drush, open `/update.php` in the browser instead of `drush updb`, then clear the caches at Configuration, Development, Performance.

## 3. Rename the old classes in your own code and stored configuration

This step is for sites with a custom sub-theme, custom CSS or templates, or classes typed into blocks, Views and text formats. The script does a dry run by default and writes nothing until you add `--apply`.

Dry run, with a report written outside the web root:

```
drush php:script web/themes/contrib/d8w3css/scripts/migrate-classes.php -- mytheme --stored --content --report=w3css-report.md
```

Read the report, then apply:

```
drush php:script web/themes/contrib/d8w3css/scripts/migrate-classes.php -- mytheme --apply --stored --content
```

`mytheme` is your theme's machine name or a folder inside the Drupal root, such as `web/themes/custom/mytheme` or `web/modules/custom/my_module`.

| Option | What it does |
|---|---|
| (none) | Dry run. Reads the target folder and reports what would change. |
| `--apply` | Writes the changes. |
| `--report=FILE` | Writes the report to a new file. The file must be outside the web root. |
| `--stored` | Also covers classes saved in configuration: Block Class, Views CSS options, text formats and the theme's region color settings. |
| `--content` | Also covers ids saved in content. |
| `--yml` | With `--apply`, also rewrites library ids in `*.info.yml` and `*.libraries.yml`. |
| `--ext=css,js` | Only these file types. |

Files ending in `.css`, `.scss`, `.sass`, `.less`, `.twig` and `.js` are rewritten. Files ending in `.theme`, `.php`, `.module` and `.inc` are only reported: change those by hand. Minified files and symbolic links are never read. Drupal core, the W3CSS Theme itself and the public files folder are refused as targets.

Before you apply, commit your theme to Git or save a copy, and take a database backup when you use `--stored` or `--content`.

After applying, run `drush cr` and check your pages.

## 4. Check the result

| Command | What you should see |
|---|---|
| `drush updb` | "No pending updates." |
| `drush cr` | Finishes without errors. |

When you report a problem, say which version you updated from and to, and quote the message `drush updb` printed.
