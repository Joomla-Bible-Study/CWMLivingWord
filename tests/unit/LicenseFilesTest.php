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
 * The component installs its license, and every file its manifest lists exists.
 *
 * Joomla installs only what a component manifest lists, taking the
 * administrator part from the zip's admin/ folder. The license files at the
 * repository's root reach the zip but never a site, so the component installs
 * copies kept in admin/. A listed file missing from the zip stops the install,
 * so every listed entry must exist.
 *
 * @since  __DEPLOY_VERSION__
 */
class LicenseFilesTest extends TestCase
{
    /**
     * The repository root.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const ROOT = __DIR__ . '/../..';

    /**
     * The component manifest, relative to the root.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const MANIFEST = 'livingword.xml';

    /**
     * The license files the component installs.
     *
     * @return  array<string, array{0: string}>  The file name
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function licenseFileProvider(): array
    {
        return [
            'license'   => ['LICENSE.txt'],
            'copyright' => ['copyright.txt'],
        ];
    }

    /**
     * The administrator copy matches the one at the root.
     *
     * GitHub reads the license from the root and the component installs the
     * copy in admin/, so the two must not drift apart.
     *
     * @param   string  $file  The file name
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('licenseFileProvider')]
    #[TestDox('admin/$file matches the copy at the root')]
    public function testTheAdminCopyMatchesTheRoot(string $file): void
    {
        $this->assertFileExists(self::ROOT . '/admin/' . $file);
        $this->assertFileEquals(self::ROOT . '/' . $file, self::ROOT . '/admin/' . $file);
    }

    /**
     * The manifest installs both files with the administrator part.
     *
     * @param   string  $file  The file name
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('licenseFileProvider')]
    #[TestDox('the component manifest installs $file')]
    public function testTheManifestInstallsTheFile(string $file): void
    {
        $listed = array_map('strval', self::manifest()->xpath('/extension/administration/files/filename'));

        $this->assertContains($file, $listed);
    }

    /**
     * LICENSE.txt holds the GPL version 3, the license every file header names.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[TestDox('LICENSE.txt is the GPL version 3')]
    public function testTheLicenseIsGplVersion3(): void
    {
        $text = (string) file_get_contents(self::ROOT . '/LICENSE.txt');

        $this->assertStringContainsString('GNU GENERAL PUBLIC LICENSE', $text);
        $this->assertStringContainsString('Version 3, 29 June 2007', $text);
    }

    /**
     * The manifest's file sections.
     *
     * Media is left out: its css/ and js/ folders are built, not committed.
     *
     * @return  array<string, array{0: string}>  The section's XPath
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function fileSectionProvider(): array
    {
        return [
            'site'          => ['/extension/files'],
            'administrator' => ['/extension/administration/files'],
            'api'           => ['/extension/api/files'],
        ];
    }

    /**
     * Every file and folder a section lists exists in the folder it installs from.
     *
     * @param   string  $xpath  The section's XPath
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('fileSectionProvider')]
    #[TestDox('every entry in $xpath exists')]
    public function testEveryListedEntryExists(string $xpath): void
    {
        $sections = self::manifest()->xpath($xpath);

        $this->assertCount(1, $sections, "The manifest has one $xpath section.");

        $section = $sections[0];
        $folder  = self::ROOT . '/' . (string) $section['folder'];

        foreach ($section->filename as $name) {
            $this->assertFileExists($folder . '/' . $name);
        }

        foreach ($section->folder as $name) {
            $this->assertDirectoryExists($folder . '/' . $name);
        }
    }

    /**
     * Load the component manifest.
     *
     * @return  \SimpleXMLElement  The parsed manifest
     *
     * @since   __DEPLOY_VERSION__
     */
    private static function manifest(): \SimpleXMLElement
    {
        $xml = simplexml_load_file(self::ROOT . '/' . self::MANIFEST);

        self::assertInstanceOf(\SimpleXMLElement::class, $xml, 'The component manifest parses.');

        return $xml;
    }
}
