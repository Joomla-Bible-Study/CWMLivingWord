<?php

/**
 * Based on LivingWord by Mike Leeper (MLWebTechnologies), Copyright (C) 2008-2014.
 *
 * @package    Livingword.Admin
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 3 or later; see LICENSE.txt
 * @link       https://www.christianwebministries.org
 */

namespace CWM\Component\Livingword\Administrator\Import;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Turns a LivingWord 3.x reading into the passage text plans use today.
 *
 * 3.x stored a reading as a language key for the book plus the chapters, such
 * as `LWBIBLEBOOK73 19-22`, several to a day separated by semicolons. Its book
 * numbers follow the 73-book Catholic canon. The stock plans were converted
 * with these names when they were seeded, so an imported plan's readings read
 * the same way as theirs.
 *
 * @since  __DEPLOY_VERSION__
 */
final class LegacyReadingConverter
{
    /**
     * The English book name for each 3.x book number.
     *
     * @var    array<int, string>
     * @since  __DEPLOY_VERSION__
     */
    public const array BOOKS = [
        1  => 'Genesis',
        2  => 'Exodus',
        3  => 'Leviticus',
        4  => 'Numbers',
        5  => 'Deuteronomy',
        6  => 'Joshua',
        7  => 'Judges',
        8  => 'Ruth',
        9  => '1 Samuel',
        10 => '2 Samuel',
        11 => '1 Kings',
        12 => '2 Kings',
        13 => '1 Chronicles',
        14 => '2 Chronicles',
        15 => 'Ezra',
        16 => 'Nehemiah',
        17 => 'Tobit',
        18 => 'Judith',
        19 => 'Esther',
        20 => '1 Maccabees',
        21 => '2 Maccabees',
        22 => 'Job',
        23 => 'Psalm',
        24 => 'Proverbs',
        25 => 'Ecclesiastes',
        26 => 'Song of Solomon',
        27 => 'Wisdom',
        28 => 'Sirach',
        29 => 'Isaiah',
        30 => 'Jeremiah',
        31 => 'Lamentations',
        32 => 'Baruch',
        33 => 'Ezekiel',
        34 => 'Daniel',
        35 => 'Hosea',
        36 => 'Joel',
        37 => 'Amos',
        38 => 'Obadiah',
        39 => 'Jonah',
        40 => 'Micah',
        41 => 'Nahum',
        42 => 'Habakkuk',
        43 => 'Zephaniah',
        44 => 'Haggai',
        45 => 'Zechariah',
        46 => 'Malachi',
        47 => 'Matthew',
        48 => 'Mark',
        49 => 'Luke',
        50 => 'John',
        51 => 'Acts',
        52 => 'Romans',
        53 => '1 Corinthians',
        54 => '2 Corinthians',
        55 => 'Galatians',
        56 => 'Ephesians',
        57 => 'Philippians',
        58 => 'Colossians',
        59 => '1 Thessalonians',
        60 => '2 Thessalonians',
        61 => '1 Timothy',
        62 => '2 Timothy',
        63 => 'Titus',
        64 => 'Philemon',
        65 => 'Hebrews',
        66 => 'James',
        67 => '1 Peter',
        68 => '2 Peter',
        69 => '1 John',
        70 => '2 John',
        71 => '3 John',
        72 => 'Jude',
        73 => 'Revelation',
    ];

    /**
     * Convert one 3.x reading.
     *
     * A part that isn't in the 3.x form is kept as written, and so is one with
     * a book number 3.x never had; that number is reported.
     *
     * @param   string  $reading  The 3.x reading, such as `LWBIBLEBOOK25 1-3;LWBIBLEBOOK50 12`
     *
     * @return  array{reading: string, unknownBooks: list<int>}  The passage text, such as
     *                                                           `Ecclesiastes 1-3; John 12`,
     *                                                           and the book numbers it couldn't name
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function convert(string $reading): array
    {
        $parts   = [];
        $unknown = [];

        foreach (explode(';', $reading) as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            if (preg_match('/^LWBIBLEBOOK(\d+)\s+(.+)$/', $part, $match) && isset(self::BOOKS[(int) $match[1]])) {
                $parts[] = self::BOOKS[(int) $match[1]] . ' ' . trim($match[2]);

                continue;
            }

            if (preg_match('/^LWBIBLEBOOK(\d+)/', $part, $match)) {
                $unknown[] = (int) $match[1];
            }

            $parts[] = $part;
        }

        return ['reading' => implode('; ', $parts), 'unknownBooks' => $unknown];
    }
}
