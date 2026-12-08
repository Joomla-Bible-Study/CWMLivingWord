<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Tests
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace CWM\Component\Livingword\Tests;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Every file credits the original LivingWord and gives the license it is under.
 *
 * CWM LivingWord is derived from LivingWord for Joomla by Mike Leeper, whose
 * files are licensed under the GPL version 3 or later. JED's rules for forked
 * extensions ask for the original copyright holder in the code files and for a
 * comment naming the original extension in each installer manifest. No tool
 * adds the credit to a new file, so these tests catch a file without it.
 *
 * @since  __DEPLOY_VERSION__
 */
class OriginalCreditTest extends TestCase
{
    /**
     * The repository root.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const ROOT = __DIR__ . '/../..';

    /**
     * The credit line every header and manifest carries.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const CREDIT = 'Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.';

    /**
     * The license every header and manifest gives.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const LICENSE = 'GNU General Public License version 3 or later';

    /**
     * The folders the package ships PHP from.
     *
     * @var    string[]
     * @since  __DEPLOY_VERSION__
     */
    private const SHIPPED_FOLDERS = ['admin', 'site', 'api', 'mod_livingword', 'plg_task_livingword', 'plg_webservices_livingword'];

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
        'livingword.xml',
        'mod_livingword/mod_livingword.xml',
        'plg_task_livingword/livingword.xml',
        'plg_webservices_livingword/livingword.xml',
        'build/pkg_livingword.xml',
    ];

    /**
     * Folders of third-party, generated or editor files, relative to the root.
     *
     * @var    string[]
     * @since  __DEPLOY_VERSION__
     */
    private const SKIPPED = ['.git', '.idea', '.vscode', 'node_modules', 'libraries', 'media', 'build/dist', 'build/vendor'];

    /**
     * Every PHP file the package ships has a header that credits the original.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('every shipped PHP file credits the original and gives the GPL version 3')]
    public function testEveryShippedPhpFileCreditsTheOriginal(): void
    {
        $files = self::SHIPPED_SCRIPTS;

        foreach (self::SHIPPED_FOLDERS as $folder) {
            $files = array_merge($files, self::files($folder, ['php']));
        }

        $this->assertContains('admin/services/provider.php', $files, 'The walk finds the shipped files.');

        $this->assertSame(
            [],
            array_values(array_filter($files, static fn (string $file): bool => !self::creditsTheOriginal($file))),
            'These shipped files lack the credit line or the GPL version 3 license in their header.'
        );
    }

    /**
     * Every other file with a license header credits the original too.
     *
     * Tests, the JavaScript sources and the language files that have a header
     * carry the same one.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('every license header credits the original and gives the GPL version 3')]
    public function testEveryLicenseHeaderCreditsTheOriginal(): void
    {
        $files = array_values(array_filter(
            self::files('', ['php', 'js', 'mjs', 'ini', 'css', 'scss']),
            static fn (string $file): bool => str_contains(self::head($file), '@license')
        ));

        $this->assertContains('tests/unit/bootstrap.php', $files, 'The walk finds the test files.');
        $this->assertContains('build/media_source/js/livingword-notes.es6.js', $files, 'The walk finds the JavaScript sources.');

        $this->assertSame(
            [],
            array_values(array_filter($files, static fn (string $file): bool => !self::creditsTheOriginal($file))),
            'These files have a license header without the credit line or the GPL version 3.'
        );
    }

    /**
     * Every installer manifest names the original in a comment and gives the GPL version 3.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('every manifest names the original and gives the GPL version 3')]
    public function testEveryManifestNamesTheOriginal(): void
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

            $this->assertStringContainsString('<!-- ' . self::CREDIT, $xml, "$manifest names the original in a comment.");
            $this->assertStringContainsString('<license>' . self::LICENSE, $xml, "$manifest gives the GPL version 3.");
        }
    }

    /**
     * Whether a file's header credits the original and gives the GPL version 3.
     *
     * @param   string  $file  The path, relative to the root
     *
     * @return  boolean  True when the header has both
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function creditsTheOriginal(string $file): bool
    {
        $head = self::head($file);

        return str_contains($head, self::CREDIT)
            && preg_match('/@license\s+' . preg_quote(self::LICENSE, '/') . '/', $head) === 1;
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
