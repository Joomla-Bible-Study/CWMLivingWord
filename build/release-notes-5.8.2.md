5.8.2 puts two stock reading plans back in the right order, limits the Utilities screen to administrators who can configure CWM Reading Plans, and bundles CWM Scripture 1.2.29.

## Fixes

- **The Chronological and Biographical plans read in the right order.** When the stock plans were converted from CWM Reading Plans 3.x, 17 readings got the wrong day, so both plans started with readings from later on. Updating moves them back, and a reading you have edited or moved is left as it is. If you're partway through one of these plans, your days shift once, back to the right readings.
- **The Utilities screen needs CWM Reading Plans's Configure permission.** Optimize, Check, Repair, Backup and CSV import now need that permission and a form token. Backups no longer include subscribers' unsubscribe and email-action tokens; CWM Reading Plans makes new ones the next time it emails each subscriber.
- **Installing on a database that ran CWM Reading Plans 3.x stops, and says why,** instead of leaving 3.x's tables for the component to fail on. The README's "Coming from CWM Reading Plans 3.x" section says what to do.
- **Uninstalling removes readers' notes** along with CWM Reading Plans's other tables.
- **Norwegian sites see CWM Reading Plans in Norwegian.** The translation now ships as `nb-NO`, the tag Joomla's Norwegian pack uses.
- **Every translation keeps CWM Reading Plans's name,** and the module's German description closes its quote.

## Changes

- **Bundles CWM Scripture 1.2.29**, with library 1.1.33. Translation management no longer depends on the ScriptureLinks content plugin, so turning that plugin off to stop `{scripture}` tags in articles leaves it working.
- The license text now installs with the component.

## PHP

PHP 8.3 is supported until CWM Proclaim 11 is released. From then on, CWM Reading Plans and the other CWM extensions require PHP 8.4 or later.
