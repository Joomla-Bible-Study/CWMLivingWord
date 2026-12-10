5.8.2 puts two stock reading plans back in the right order, limits the Utilities screen to administrators who can configure LivingWord, and bundles CWM Scripture 1.2.29.

## Fixes

- **The Chronological and Biographical plans read in the right order.** When the stock plans were converted from LivingWord 3.x, 17 readings got the wrong day, so both plans started with readings from later on. Updating moves them back, and a reading you have edited or moved is left as it is. If you're partway through one of these plans, your days shift once, back to the right readings.
- **The Utilities screen needs LivingWord's Configure permission.** Optimize, Check, Repair, Backup and CSV import now need that permission and a form token. Backups no longer include subscribers' unsubscribe and email-action tokens; LivingWord makes new ones the next time it emails each subscriber.
- **Installing on a database that ran LivingWord 3.x stops, and says why,** instead of leaving 3.x's tables for the component to fail on. The README's "Coming from LivingWord 3.x" section says what to do.
- **Uninstalling removes readers' notes** along with LivingWord's other tables.
- **Norwegian sites see LivingWord in Norwegian.** The translation now ships as `nb-NO`, the tag Joomla's Norwegian pack uses.
- **Every translation keeps LivingWord's name,** and the module's German description closes its quote.

## Changes

- **Bundles CWM Scripture 1.2.29**, with library 1.1.33. Translation management no longer depends on the ScriptureLinks content plugin, so turning that plugin off to stop `{scripture}` tags in articles leaves it working.
- **LivingWord is licensed under the GNU GPL version 3 or later,** the license of the original LivingWord by Mike Leeper (MLWebTechnologies) that it is based on. The license text now installs with the component.

## PHP

PHP 8.3 is supported until CWM Proclaim 11 is released. From then on, LivingWord and the other CWM extensions require PHP 8.4 or later.
