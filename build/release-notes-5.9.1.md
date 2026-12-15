5.9.1 repairs the scripture library on sites where an earlier LivingWord removal took part of it.

## Fixes

- **Installing or updating LivingWord restores a scripture library that is only partly there.** Removing LivingWord 5.7.0 or earlier also removed the scripture library and two of its plugins, which Proclaim and ScriptureLinks use too, but left the scripture package recorded as installed. Later LivingWord installs saw that record and skipped the library, so scripture stayed broken. LivingWord now checks the library and its plugins are installed, and puts back any that are missing. If the site has a newer scripture package than the one LivingWord carries, LivingWord leaves it alone and names what is missing, so that version can be reinstalled.

## PHP

PHP 8.3 is supported until CWM Proclaim 11 is released. From then on, LivingWord and the other CWM extensions require PHP 8.4 or later.
