<?php

/**
 * @package    Cwmreadingplans.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CWM\Component\Cwmreadingplans\Tests;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Every file gives the license it is under. No tool adds the header to a new
 * file, so these tests catch a file without it.
 *
 * @since  __DEPLOY_VERSION__
 */
class LicenseHeaderTest extends TestCase
{
    /**
     * The repository root.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const ROOT = __DIR__ . '/../..';

    /**
     * The license every header and manifest gives.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const LICENSE = 'GNU General Public License version 2 or later';

    /**
     * The folders the package ships PHP from.
     *
     * @var    string[]
     * @since  __DEPLOY_VERSION__
     */
    private const SHIPPED_FOLDERS = ['admin', 'site', 'api', 'mod_cwmreadingplans', 'plg_task_cwmreadingplans', 'plg_webservices_cwmreadingplans'];

    /**
     * The installer scripts the package ships from outside those folders.
     *
     * @var    string[]
     * @since  __DEPLOY_VERSION__
     */
    private const SHIPPED_SCRIPTS = ['script.php', 'build/script.install.php'];

    /**
     * The installer manifests, relative to the root.
     *
     * @var    string[]
     * @since  __DEPLOY_VERSION__
     */
    private const MANIFESTS = [
        'cwmreadingplans.xml',
        'mod_cwmreadingplans/mod_cwmreadingplans.xml',
        'plg_task_cwmreadingplans/cwmreadingplans.xml',
        'plg_webservices_cwmreadingplans/cwmreadingplans.xml',
        'build/pkg_cwmreadingplans.xml',
    ];

    /**
     * Folders of third-party, generated or editor files, relative to the root.
     *
     * @var    string[]
     * @since  __DEPLOY_VERSION__
     */
    private const SKIPPED = ['.git', '.idea', '.vscode', 'node_modules', 'libraries', 'media', 'build/dist', 'build/vendor'];

    /**
     * Every PHP file the package ships has a license header.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('every shipped PHP file gives the GPL version 2 or later')]
    public function testEveryShippedPhpFileGivesTheLicense(): void
    {
        $files = self::SHIPPED_SCRIPTS;

        foreach (self::SHIPPED_FOLDERS as $folder) {
            $files = array_merge($files, self::files($folder, ['php']));
        }

        $this->assertContains('admin/services/provider.php', $files, 'The walk finds the shipped files.');

        $this->assertSame(
            [],
            array_values(array_filter($files, static fn (string $file): bool => !self::givesTheLicense($file))),
            'These shipped files lack the GPL version 2 or later license in their header.'
        );
    }

    /**
     * Every other file with a license header gives the same license.
     *
     * Tests, the JavaScript sources and the language files that have a header
     * carry the same one.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('every license header gives the GPL version 2 or later')]
    public function testEveryLicenseHeaderGivesTheLicense(): void
    {
        $files = array_values(array_filter(
            self::files('', ['php', 'js', 'mjs', 'ini', 'css', 'scss']),
            static fn (string $file): bool => str_contains(self::head($file), '@license')
        ));

        $this->assertContains('tests/unit/bootstrap.php', $files, 'The walk finds the test files.');
        $this->assertContains('build/media_source/js/cwmreadingplans-notes.es6.js', $files, 'The walk finds the JavaScript sources.');

        $this->assertSame(
            [],
            array_values(array_filter($files, static fn (string $file): bool => !self::givesTheLicense($file))),
            'These files have a license header without the GPL version 2 or later.'
        );
    }

    /**
     * Every installer manifest gives the GPL version 2 or later.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('every manifest gives the GPL version 2 or later')]
    public function testEveryManifestGivesTheLicense(): void
    {
        $manifests = array_values(array_filter(
            self::files('', ['xml']),
            static fn (string $file): bool => str_contains((string) file_get_contents(self::ROOT . '/' . $file), '<license>')
        ));

        foreach (self::MANIFESTS as $manifest) {
            $this->assertContains($manifest, $manifests, "The walk finds $manifest.");
        }

        foreach ($manifests as $manifest) {
            $xml = (string) file_get_contents(self::ROOT . '/' . $manifest);

            $this->assertStringContainsString('<license>' . self::LICENSE, $xml, "$manifest gives the GPL version 2 or later.");
        }
    }

    /**
     * Whether a file's header gives the GPL version 2 or later.
     *
     * @param   string  $file  The path, relative to the root
     *
     * @return  boolean  True when the header gives it
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function givesTheLicense(string $file): bool
    {
        $head = self::head($file);

        return preg_match('/@license\s+' . preg_quote(self::LICENSE, '/') . '/', $head) === 1;
    }

    /**
     * Read the start of a file, where its header is.
     *
     * @param   string  $file  The path, relative to the root
     *
     * @return  string  The first 2 KB
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function head(string $file): string
    {
        return (string) file_get_contents(self::ROOT . '/' . $file, false, null, 0, 2048);
    }

    /**
     * List the files under a folder with the given extensions.
     *
     * Third-party and generated folders are skipped, and so are symbolic links:
     * each one points at a file that is listed at its own path.
     *
     * @param   string    $folder      The folder, relative to the root; empty for the root
     * @param   string[]  $extensions  The extensions to list, lower case
     *
     * @return  string[]  The paths, relative to the root, sorted
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function files(string $folder, array $extensions): array
    {
        $root = (string) realpath(self::ROOT);
        $skip = array_map(static fn (string $path): string => $root . '/' . $path, self::SKIPPED);

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator($root . ($folder === '' ? '' : '/' . $folder), \FilesystemIterator::SKIP_DOTS),
                static fn (\SplFileInfo $file): bool => !$file->isLink()
                    && !($file->isDir() && \in_array($file->getPathname(), $skip, true))
            )
        );

        $files = [];

        foreach ($iterator as $file) {
            if (\in_array(strtolower($file->getExtension()), $extensions, true)) {
                $files[] = substr($file->getPathname(), \strlen($root) + 1);
            }
        }

        sort($files);

        return $files;
    }
}
