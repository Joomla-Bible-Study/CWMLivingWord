<?php

/**
 * @package    Cwmreadingplans.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CWM\Component\Cwmreadingplans\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Norwegian ships under nb-NO.
 *
 * Joomla's Norwegian (Bokmål) pack uses nb-NO and loads an extension's language
 * file only from the folder named for the active tag, so a file shipped under
 * no-NO would never be read.
 *
 * @since  __DEPLOY_VERSION__
 */
class NorwegianLanguageTagTest extends TestCase
{
    /**
     * Repository root.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const string ROOT = __DIR__ . '/../..';

    /**
     * Trees that are dependencies, other repositories or build output.
     *
     * @var    string[]
     * @since  __DEPLOY_VERSION__
     */
    private const array SKIP = ['/.git/', '/vendor/', '/node_modules/', '/libraries/', '/build/dist/', '/tests/fixtures/'];

    /**
     * Old no-NO folders that never existed. These extensions were first
     * translated after the language moved to nb-NO, so no site has a no-NO
     * copy of theirs to remove.
     *
     * @var    string[]
     * @since  __DEPLOY_VERSION__
     */
    private const array NEVER_NO_NO = ['plugins/webservices/cwmreadingplans/language/no-NO'];

    /**
     * Every language folder this repository ships, as repository-relative paths.
     *
     * @return  string[]  Tag folders such as admin/language/nb-NO
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function tagFolders(): array
    {
        $root    = realpath(self::ROOT);
        $folders = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $entry) {
            $path = str_replace('\\', '/', $entry->getPathname());

            foreach (self::SKIP as $skip) {
                if (str_contains($path . '/', $skip)) {
                    continue 2;
                }
            }

            if ($entry->isDir() && basename(\dirname($path)) === 'language') {
                $folders[] = substr($path, \strlen($root) + 1);
            }
        }

        sort($folders);

        return $folders;
    }

    /**
     * No language folder is named for no-NO.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testNoLanguageFolderUsesNoNo(): void
    {
        $folders = self::tagFolders();

        $this->assertNotSame([], $folders, 'Discovery found no language folders.');
        $this->assertSame(
            [],
            array_values(array_filter($folders, static fn (string $folder): bool => basename($folder) === 'no-NO')),
            "No site ever loads no-NO: Joomla's Norwegian pack is nb-NO."
        );
    }

    /**
     * No manifest installs a file under no-NO.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testNoManifestNamesNoNo(): void
    {
        foreach (array_merge([self::ROOT . '/cwmreadingplans.xml'], self::extensionManifests()) as $manifest) {
            $this->assertStringNotContainsString('no-NO', (string) file_get_contents($manifest), $manifest . ' names no-NO.');
        }
    }

    /**
     * The module and plugin manifests.
     *
     * @return  string[]  Absolute paths
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function extensionManifests(): array
    {
        return array_merge(glob(self::ROOT . '/mod_*/*.xml') ?: [], glob(self::ROOT . '/plg_*/*.xml') ?: []);
    }

}
