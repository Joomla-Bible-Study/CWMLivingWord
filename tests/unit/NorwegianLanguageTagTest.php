<?php

/**
 * @package    Cwmreadingplans.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CWM\Component\Cwmreadingplans\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Norwegian ships under nb-NO, and an update removes what no-NO left behind.
 *
 * Joomla's Norwegian (Bokmål) pack uses nb-NO and loads an extension's language
 * file only from the folder named for the active tag, so files shipped under
 * no-NO were never read. Releases before 5.8.2 placed those files on sites:
 * the component in Joomla's own language folders, the module and the task
 * plugin in their copied language folders.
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
     * The installer script class, loaded on first use.
     *
     * @return  string  The class name
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function scriptClass(): string
    {
        require_once self::ROOT . '/script.php';

        return \Com_cwmreadingplansInstallerScript::class;
    }

    /**
     * A private constant of the installer script.
     *
     * @param   string  $name  The constant's name
     *
     * @return  string[]  Its value
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function scriptConstant(string $name): array
    {
        return (new \ReflectionClassConstant(self::scriptClass(), $name))->getValue();
    }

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
     * The cleanup's lists name every place an earlier release put a no-NO copy.
     *
     * Read from the manifests: each nb-NO entry in the component's language
     * lists was once a no-NO file in Joomla's own language folder, and each
     * extension that copies a language folder holding nb-NO once copied no-NO,
     * apart from those first translated after the move.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testTheCleanupCoversEveryOldLocation(): void
    {
        $files     = [];
        $component = simplexml_load_file(self::ROOT . '/cwmreadingplans.xml');

        foreach ($component->xpath('/extension/languages | /extension/administration/languages') ?: [] as $languages) {
            $base = str_starts_with((string) $languages['folder'], 'admin') ? 'administrator/language' : 'language';

            foreach ($languages->language as $language) {
                if ((string) $language['tag'] === 'nb-NO') {
                    $files[] = $base . '/no-NO/' . basename((string) $language);
                }
            }
        }

        $folders = [];

        foreach (self::extensionManifests() as $manifest) {
            $xml = simplexml_load_file($manifest);

            if ($xml === false || $xml->getName() !== 'extension' || !$xml->xpath('/extension/files/folder[.="language"]')) {
                continue;
            }

            if (!is_dir(\dirname($manifest) . '/language/nb-NO')) {
                continue;
            }

            if ((string) $xml['type'] === 'module') {
                $folders[] = 'modules/' . basename($manifest, '.xml') . '/language/no-NO';
            } elseif ((string) $xml['type'] === 'plugin') {
                $element   = (string) ($xml->xpath('/extension/files/*[@plugin]')[0]['plugin'] ?? '');
                $folders[] = 'plugins/' . $xml['group'] . '/' . $element . '/language/no-NO';
            }
        }

        $folders = array_values(array_diff($folders, self::NEVER_NO_NO));

        sort($files);
        sort($folders);

        $this->assertNotSame([], $files, 'The component manifest lists no nb-NO files.');
        $this->assertSame($files, self::sorted(self::scriptConstant('OBSOLETE_NORWEGIAN_FILES')));
        $this->assertSame($folders, self::sorted(self::scriptConstant('OBSOLETE_NORWEGIAN_FOLDERS')));
    }

    /**
     * An update removes CWM Reading Plans's no-NO copies and nothing else.
     *
     * Another extension's file in Joomla's no-NO folder stays, and so does the
     * folder; the nb-NO files stay. A second run finds nothing left to remove.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     * @throws  \ReflectionException
     */
    public function testTheUpdateRemovesOnlyTheOldNorwegianCopies(): void
    {
        $root = sys_get_temp_dir() . '/cwmreadingplans-nbno-' . bin2hex(random_bytes(4));

        $gone = [
            'administrator/language/no-NO/com_cwmreadingplans.ini',
            'administrator/language/no-NO/com_cwmreadingplans.sys.ini',
            'language/no-NO/com_cwmreadingplans.ini',
            'modules/mod_cwmreadingplans/language/no-NO/mod_cwmreadingplans.ini',
            'modules/mod_cwmreadingplans/language/no-NO/mod_cwmreadingplans.sys.ini',
            'plugins/task/cwmreadingplans/language/no-NO/plg_task_cwmreadingplans.ini',
        ];
        $kept = [
            'administrator/language/no-NO/no-NO.com_proclaim.ini',
            'administrator/language/nb-NO/com_cwmreadingplans.ini',
            'language/nb-NO/com_cwmreadingplans.ini',
            'modules/mod_cwmreadingplans/language/nb-NO/mod_cwmreadingplans.ini',
            'plugins/task/cwmreadingplans/language/nb-NO/plg_task_cwmreadingplans.ini',
        ];

        foreach (array_merge($gone, $kept) as $file) {
            @mkdir(\dirname($root . '/' . $file), 0777, true);
            file_put_contents($root . '/' . $file, 'KEY="value"' . "\n");
        }

        $remove = new \ReflectionMethod(self::scriptClass(), 'removeObsoleteNorwegianFiles');

        try {
            $this->assertSame(5, $remove->invoke(null, $root), 'Three files and two folders.');

            foreach ($gone as $file) {
                $this->assertFileDoesNotExist($root . '/' . $file);
            }

            foreach ($kept as $file) {
                $this->assertFileExists($root . '/' . $file);
            }

            $this->assertDirectoryDoesNotExist($root . '/modules/mod_cwmreadingplans/language/no-NO');
            $this->assertDirectoryDoesNotExist($root . '/plugins/task/cwmreadingplans/language/no-NO');
            $this->assertDirectoryExists($root . '/administrator/language/no-NO');
            $this->assertSame(0, $remove->invoke(null, $root), 'A second run removes nothing.');
        } finally {
            self::removeTree($root);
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

    /**
     * A list, sorted.
     *
     * @param   string[]  $list  The list
     *
     * @return  string[]  The same entries in order
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function sorted(array $list): array
    {
        sort($list);

        return $list;
    }

    /**
     * Delete a temporary tree.
     *
     * @param   string  $path  The folder to delete
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function removeTree(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($path);
    }
}
