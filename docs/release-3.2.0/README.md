# PublishRank 3.2.0: what changed, what was tested, what was not

## What changed

| Area | Change |
| --- | --- |
| Site Navigation | Fixed custom names being replaced by "Sample". Rebuilt: several groups, custom links, drag-and-drop, two levels, own name per page, duplicate and invalid address checks, follow a WordPress menu, live preview, optional use of the names in breadcrumbs. Old settings are read as one group; nothing is lost. |
| Article schema | Fixed "Sample" replacing a typed headline or name, in the preview and on the live page, in Simple and Advanced mode. |
| Schema Studio | Simple / Advanced modes. 75 templates in 19 categories. All 1,016 Schema.org types and 1,624 properties bundled, plus an on-request check for newer ones. Paste JSON-LD to make a template. Add any property. Preview uses a real matching page. |
| Smart Coach (new) | In the block editor (PublishRank sidebar, Insights tab) and the Classic Editor (own tab). Search intent with a checklist, headline check, next steps with why and how, topics, reader questions. Runs on the site; sends nothing out. Intent words and headline word balance are recognised for English; other languages get length, shape and structure advice. |
| Automatic year | `%%currentyear%%`, `[publishrank_year]`, `[publishrank_copyright from="2019"]`; copyright notices follow the current year. Publication years are untouched. Switch: "Keep copyright years up to date automatically". |
| Setup Wizard | 12 steps with real fields, validation, Back, Skip, Save & exit, revisit. Site-type defaults are applied only on request. Hiding the sign-in page is optional. |
| Access Shield | `//wp-login.php` and similar spellings no longer reach the sign-in form; no error page with classic themes. |
| How-to hints | One closable ? hint per screen, remembered per user. |
| Classic Editor | Clearer recommendation; nothing is installed or switched automatically. |
| Languages | Template regenerated (8,379 texts). Starter files for 14 locales. Right-to-left checked. |
| Responsive | Media Links toolbar and Site Navigation rows fixed for laptop widths. |

## Upgrade behaviour

Tested by installing 3.1.1, saving settings, a Site Navigation list and article overrides, then replacing the files with 3.2.0:
no option was removed or changed; titles, descriptions, canonicals, robots, Open Graph, robots.txt and sitemaps were identical.
One intended difference: with automatic year on (the default), a copyright notice such as "© 2019 Name" is printed with the current year. Switch it off under Setup Wizard, step 8.

## Tested (WordPress 7.2, PHP 8.3, SQLite, Chromium)

| Suite | Checks | Result |
| --- | --- | --- |
| Site Navigation (browser) | 12 | pass |
| Schema Studio (browser) | 10 | pass |
| Schema templates (all 75 built and validated) | 75 | 0 errors, 0 placeholders; 8 not printed where the page lacks required data |
| Setup Wizard (browser, incl. 390 px) | 29 | pass |
| Smart Coach (logic) | 21 | pass |
| Smart Coach (browser: Classic, block editor, 390 px) | 21 | pass |
| Automatic year | 22 | pass |
| Hidden sign-in address: 4 themes (Twenty Twenty-Five, Twenty Twenty-One, Astra, GeneratePress), pretty and plain permalinks, 404 and redirect modes | 197 | pass |
| Languages: Arabic, Urdu, German, Japanese; desktop and 390 px; schema names stay English | 65 | pass |
| Every PublishRank admin screen (45) at 390, 768, 1024, 1366 px | 180 page loads | no page scrolls sideways; 3 wide tables and one jump bar scroll inside their own box |
| Fresh install from the ZIP through Plugins → Upload | 1 | installs, activates, opens the wizard |
| PHP error log during all of the above | | 0 warnings, notices or fatals from PublishRank |

## Not verified

* PHP 7.4 and 8.0–8.2 (syntax and features were reviewed for 7.4, but only 8.3 was run).
* MySQL / MariaDB (the sandbox uses SQLite).
* Multisite, WooCommerce screens with WooCommerce active, page builders, caching and security plugins.
* Translations: only the menu, wizard step names, common buttons and Smart Coach headings (106 texts) are translated in the 13 new locales; Urdu is at about 28%. They were written without review by native speakers. JavaScript-rendered texts in the block editor sidebar and Schema Studio are not translated yet.
* The schema.org update check was run once and found nothing newer than the bundled vocabulary, so the path that adds new types was exercised only with test data.
* Google's Rich Results Test was not run against the output (no public URL in the sandbox); JSON-LD was checked with the plugin's own validator and by reading the output.
