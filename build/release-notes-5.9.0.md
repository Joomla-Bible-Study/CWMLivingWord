5.9.0 imports plans, links and subscribers from CWM Reading Plans 3.x for Joomla 3, and fixes CWM Reading Plans pages that failed on Japanese, Russian and Czech sites.

## New features

- **Import from CWM Reading Plans 3.x.** On a database that ran 3.x, the installer now gives the SQL that renames 3.x's tables out of the way, instead of asking for them to be dropped. Once CWM Reading Plans is installed, Utilities imports from the renamed tables: plans with their readings, links in categories named as their 3.x categories, and subscribers with their plan, Bible and audio versions, email setting, plan view and start date. 3.x's stock plans are CWM Reading Plans's own, day for day, so they keep their readings. Running it again adds only what is still missing, and the 3.x tables are never changed. The README's "Coming from CWM Reading Plans 3.x for Joomla 3" section walks through it.

## Fixes

- **CWM Reading Plans pages no longer fail in Japanese, Russian and Czech.** Some translations had broken placeholders, which PHP refuses. In Japanese the calendar, the group page and every page showing the CWM Reading Plans module failed; in Russian the preferences page and the home page's onboarding panel; in Czech the preferences page.
- **Other broken translations are repaired:** Chinese strings show the number or passage they had dropped, the Japanese invitation result shows the real counts, the Chinese invitation subject names the group, and the Dutch invitation email no longer turns bold after the group's name.
- **The group invitation page, preference messages, the "Uncategorized" label and the web services plugin's settings are translated** into all 13 other languages. They showed in English.

## PHP

PHP 8.3 is supported until CWM Proclaim 11 is released. From then on, CWM Reading Plans and the other CWM extensions require PHP 8.4 or later.
