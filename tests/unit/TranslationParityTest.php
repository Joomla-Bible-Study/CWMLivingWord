<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * A translated string keeps the printf placeholders and HTML tags of its
 * en-GB original, and declares no key en-GB has dropped.
 *
 * `Text::sprintf()` hands a translation straight to PHP's sprintf(). A `%`
 * that no longer forms a placeholder, such as `%д` or `%2日` left by machine
 * translation, makes it throw, and the page fails. A placeholder that went
 * missing drops the number it carried. Both pass every other check: the file
 * parses and the key exists.
 *
 * A key a translation lacks is not checked. Joomla loads en-GB before the
 * site's language unless language debug is on, so the string shows in
 * English until the next translation sync.
 *
 * Ported from Proclaim's PlaceholderParityTest.
 *
 * @since  __DEPLOY_VERSION__
 */
class TranslationParityTest extends TestCase
{
    /**
     * A printf conversion, a literal `%%`, or a `%` that is neither.
     *
     * The flags leave out the space flag, so prose such as "30% smaller" is a
     * lone `%`, not a `% s` conversion.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const PERCENT = '/%%|%(?:\d+\$)?[-+0#]*[\d.]*[bcdeEfFgGosuxX]|%/';

    /**
     * An opening or closing HTML tag, capturing its name, digits included.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const HTML_TAG = '/<\/?([a-z][a-z0-9]*)[^>]*>/i';

    /**
     * Trees that hold no shipped translations.
     *
     * @var    list<string>
     * @since  __DEPLOY_VERSION__
     */
    private const SKIP = ['/libraries/', '/vendor/', '/node_modules/', '/build/', '/tests/'];

    /**
     * Every shipped translation paired with the en-GB file it translates.
     *
     * The en-GB file is found as Joomla finds it: `<extension>.ini` first,
     * then `en-GB.<extension>.ini`.
     *
     * @return  array<string, array{0: string, 1: string}>  Keyed by the translation's path from the repository root:
     *                                                      its absolute path, then its original's
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function translations(): array
    {
        $base  = \dirname(__DIR__, 2);
        $pairs = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = str_replace('\\', '/', $file->getPathname());

            if (!str_ends_with($path, '.ini') || !str_contains($path, '/language/')) {
                continue;
            }

            foreach (self::SKIP as $skip) {
                if (str_contains(substr($path, \strlen($base)), $skip)) {
                    continue 2;
                }
            }

            $dir = \dirname($path);
            $tag = basename($dir);

            if ($tag === 'en-GB' || !preg_match('/^[a-z]{2}-[A-Z]{2}$/', $tag)) {
                continue;
            }

            $stem  = preg_replace('/^' . preg_quote($tag, '/') . '\./', '', basename($path));
            $enDir = \dirname($dir) . '/en-GB';
            $en    = is_file($enDir . '/' . $stem) ? $enDir . '/' . $stem : $enDir . '/en-GB.' . $stem;

            if (is_file($en)) {
                $pairs[substr($path, \strlen($base) + 1)] = [$path, $en];
            }
        }

        ksort($pairs);

        return $pairs;
    }

    /**
     * Discovery finds the translations, so the checks below can't pass by
     * having nothing to compare.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('Discovery finds the shipped translations')]
    public function testDiscoveryFindsTheTranslations(): void
    {
        $pairs = self::translations();

        $this->assertGreaterThan(100, \count($pairs), 'Discovery collapsed, so every check below would pass with nothing compared.');
        $this->assertArrayHasKey('admin/language/de-DE/com_livingword.ini', $pairs);
        $this->assertArrayHasKey('site/language/ja-JP/com_livingword.ini', $pairs);
        $this->assertArrayHasKey('plg_webservices_livingword/language/de-DE/plg_webservices_livingword.ini', $pairs);
    }

    /**
     * The tokens are read as sprintf() reads them.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('A % that forms no placeholder is told apart from %%, %d and %1$s')]
    public function testTokensAreReadAsSprintfReadsThem(): void
    {
        $this->assertSame(['%', '%%', '%1$d', '%d'], self::tokens('%d%% of %1$d, then 30% more'));
        $this->assertSame(['%', '%'], self::tokens('%2日中%1日目'));
        $this->assertSame(['%'], self::tokens('из %д'));
    }

    /**
     * A translation keeps en-GB's placeholders, and a string that sprintf()
     * formats has no `%` outside one.
     *
     * @param   string  $path  The translation
     * @param   string  $en    Its en-GB original
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('translations')]
    #[TestDox('Translated values keep the placeholders en-GB declares')]
    public function testPlaceholdersMatchEnGb(string $path, string $en): void
    {
        $original = self::strings($en);
        $problems = [];

        foreach (self::strings($path) as $key => $value) {
            if (!isset($original[$key])) {
                continue;
            }

            $expected = self::tokens($original[$key]);
            $actual   = self::tokens($value);

            // A lone % only matters in a string sprintf() formats, which one
            // with placeholders is; elsewhere "50%" is just text.
            if (array_diff($expected, ['%']) === []) {
                $expected = array_values(array_diff($expected, ['%']));
                $actual   = array_values(array_diff($actual, ['%']));
            }

            if ($expected !== $actual) {
                $problems[] = $key . ': en-GB has ' . (implode(' ', $expected) ?: 'none') . ', the translation has ' . (implode(' ', $actual) ?: 'none');
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }

    /**
     * A translation keeps en-GB's HTML tags.
     *
     * @param   string  $path  The translation
     * @param   string  $en    Its en-GB original
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('translations')]
    #[TestDox('Translated values keep the HTML tags en-GB declares')]
    public function testHtmlTagsMatchEnGb(string $path, string $en): void
    {
        $original = self::strings($en);
        $problems = [];

        foreach (self::strings($path) as $key => $value) {
            if (isset($original[$key]) && self::tags($original[$key]) !== self::tags($value)) {
                $problems[] = $key . ': en-GB has [' . implode(' ', self::tags($original[$key])) . '], the translation has [' . implode(' ', self::tags($value)) . ']';
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }

    /**
     * A translation declares no key en-GB has dropped, which nothing reads and
     * no sync removes.
     *
     * @param   string  $path  The translation
     * @param   string  $en    Its en-GB original
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('translations')]
    #[TestDox('Translations declare no key en-GB has dropped')]
    public function testNoOrphanKeys(string $path, string $en): void
    {
        $this->assertSame([], array_values(array_diff(array_keys(self::strings($path)), array_keys(self::strings($en)))));
    }

    /**
     * A language file's strings, read as Joomla reads them.
     *
     * @param   string  $path  The file
     *
     * @return  array<string, string>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function strings(string $path): array
    {
        $strings = parse_ini_file($path, false, \INI_SCANNER_RAW);

        self::assertIsArray($strings, $path . ' does not parse');

        return array_map('strval', $strings);
    }

    /**
     * The `%` tokens of a value, sorted; a `%` that forms no placeholder is
     * a token of its own.
     *
     * @param   string  $value  The value
     *
     * @return  list<string>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function tokens(string $value): array
    {
        preg_match_all(self::PERCENT, $value, $matches);
        $tokens = $matches[0];
        sort($tokens);

        return $tokens;
    }

    /**
     * The HTML tag names in a value, lowercase and sorted.
     *
     * @param   string  $value  The value
     *
     * @return  list<string>
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function tags(string $value): array
    {
        preg_match_all(self::HTML_TAG, $value, $matches);
        $tags = array_map('strtolower', $matches[1]);
        sort($tags);

        return $tags;
    }
}
