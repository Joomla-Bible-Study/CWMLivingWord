#!/usr/bin/env php
<?php

/**
 * Writes the stock reading plans' days into the install SQL.
 *
 * Each plan is an ordered list of passages, split into days so that each day
 * holds about the same number of verses. Chapter lengths come from
 * verse-counts.json, the KJV's verses per chapter by book number. Days split
 * only between chapters, never inside one.
 *
 * Usage: php build/stock-plans/generate.php
 *
 * It replaces everything from the first plan-details INSERT up to the sample
 * links in admin/sql/install.mysql.utf8.sql, and exits non-zero when a plan
 * misses or repeats a chapter it should cover once.
 *
 * @package    Cwmreadingplans.Build
 * @copyright  (C) 2026 CWM Team All rights reserved
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 * @since      __DEPLOY_VERSION__
 */

namespace CWM\Component\Cwmreadingplans\Build\StockPlans;

/**
 * The 66 books in canon order, as readings name them.
 *
 * @var    list<string>
 * @since  __DEPLOY_VERSION__
 */
const BOOKS = [
    'Genesis', 'Exodus', 'Leviticus', 'Numbers', 'Deuteronomy', 'Joshua', 'Judges', 'Ruth', '1 Samuel', '2 Samuel',
    '1 Kings', '2 Kings', '1 Chronicles', '2 Chronicles', 'Ezra', 'Nehemiah', 'Esther', 'Job', 'Psalm', 'Proverbs',
    'Ecclesiastes', 'Song of Solomon', 'Isaiah', 'Jeremiah', 'Lamentations', 'Ezekiel', 'Daniel', 'Hosea', 'Joel',
    'Amos', 'Obadiah', 'Jonah', 'Micah', 'Nahum', 'Habakkuk', 'Zephaniah', 'Haggai', 'Zechariah', 'Malachi',
    'Matthew', 'Mark', 'Luke', 'John', 'Acts', 'Romans', '1 Corinthians', '2 Corinthians', 'Galatians', 'Ephesians',
    'Philippians', 'Colossians', '1 Thessalonians', '2 Thessalonians', '1 Timothy', '2 Timothy', 'Titus', 'Philemon',
    'Hebrews', 'James', '1 Peter', '2 Peter', '1 John', '2 John', '3 John', 'Jude', 'Revelation',
];

/**
 * Expand passage specs into chapters.
 *
 * A spec is "Book", "Book N" or "Book N-M"; a book alone means all of it.
 *
 * @param   list<string>             $specs   The passages, in reading order
 * @param   array<int, list<int>>    $verses  Verses per chapter by book number
 *
 * @return  list<array{0: int, 1: int}>  [book number, chapter] pairs
 *
 * @since   __DEPLOY_VERSION__
 */
function chapters(array $specs, array $verses): array
{
    $out = [];

    foreach ($specs as $spec) {
        if (!preg_match('/^(.+?)(?: (\d+)(?:-(\d+))?)?$/', $spec, $m)) {
            throw new \InvalidArgumentException("Bad passage: $spec");
        }

        $book = array_search($m[1], BOOKS, true);

        if ($book === false) {
            throw new \InvalidArgumentException("Unknown book: $spec");
        }

        $book++;
        $last  = \count($verses[$book]);
        $from  = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 1;
        $to    = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : (isset($m[2]) && $m[2] !== '' ? $from : $last);

        if ($from < 1 || $to > $last || $from > $to) {
            throw new \InvalidArgumentException("Chapters out of range: $spec");
        }

        for ($c = $from; $c <= $to; $c++) {
            $out[] = [$book, $c];
        }
    }

    return $out;
}

/**
 * Split chapters into a number of days of about equal verses.
 *
 * Every day gets at least one chapter, so there can't be more days than
 * chapters.
 *
 * @param   list<array{0: int, 1: int}>  $chapters  The chapters, in order
 * @param   int                          $days      How many days
 * @param   array<int, list<int>>        $verses    Verses per chapter by book number
 *
 * @return  list<list<array{0: int, 1: int}>>  The chapters of each day
 *
 * @since   __DEPLOY_VERSION__
 */
function split(array $chapters, int $days, array $verses): array
{
    $total = 0;

    foreach ($chapters as [$b, $c]) {
        $total += $verses[$b][$c - 1];
    }

    $n = \count($chapters);

    if ($days > $n) {
        throw new \InvalidArgumentException("$days days for $n chapters");
    }

    // Verses before each chapter.
    $before = [0];

    foreach ($chapters as $i => [$b, $c]) {
        $before[$i + 1] = $before[$i] + $verses[$b][$c - 1];
    }

    // Each day ends at the chapter boundary nearest its share of the verses,
    // leaving at least one chapter for every later day.
    $ends = [];
    $prev = 0;

    for ($d = 1; $d < $days; $d++) {
        $goal = $total * $d / $days;
        $best = $prev + 1;

        for ($i = $prev + 1; $i <= $n - ($days - $d); $i++) {
            if (abs($before[$i] - $goal) <= abs($before[$best] - $goal)) {
                $best = $i;
            }

            if ($before[$i] > $goal) {
                break;
            }
        }

        $ends[] = $prev = $best;
    }

    $ends[] = $n;
    $out    = [];
    $start  = 0;

    foreach ($ends as $end) {
        $out[]  = \array_slice($chapters, $start, $end - $start);
        $start  = $end;
    }

    return $out;
}

/**
 * Split chapters into days of about a target number of verses.
 *
 * @param   list<array{0: int, 1: int}>  $chapters  The chapters, in order
 * @param   int                          $target    Verses a day should hold
 * @param   array<int, list<int>>        $verses    Verses per chapter by book number
 *
 * @return  list<list<array{0: int, 1: int}>>  The chapters of each day
 *
 * @since   __DEPLOY_VERSION__
 */
function splitBy(array $chapters, int $target, array $verses): array
{
    $total = 0;

    foreach ($chapters as [$b, $c]) {
        $total += $verses[$b][$c - 1];
    }

    return split($chapters, max(1, min(\count($chapters), (int) round($total / $target))), $verses);
}

/**
 * Write a day's chapters as a reading, such as "Genesis 1-3; Matthew 1".
 *
 * @param   list<array{0: int, 1: int}>  $chapters  The day's chapters, in order
 *
 * @return  string  The reading
 *
 * @since   __DEPLOY_VERSION__
 */
function reading(array $chapters): string
{
    $parts = [];
    $book  = null;
    $runs  = [];

    $flush = static function () use (&$parts, &$book, &$runs): void {
        if ($book === null) {
            return;
        }

        $text = [];

        foreach ($runs as [$a, $z]) {
            $text[] = $a === $z ? (string) $a : "$a-$z";
        }

        $parts[] = BOOKS[$book - 1] . ' ' . implode(',', $text);
        $runs    = [];
    };

    foreach ($chapters as [$b, $c]) {
        if ($b !== $book) {
            $flush();
            $book = $b;
        }

        $n = \count($runs);

        if ($n > 0 && $runs[$n - 1][1] === $c - 1) {
            $runs[$n - 1][1] = $c;
        } else {
            $runs[] = [$c, $c];
        }
    }

    $flush();

    return implode('; ', $parts);
}

/**
 * Join tracks day by day, such as an Old Testament and a New Testament track.
 *
 * @param   list<list<list<array{0: int, 1: int}>>>  $tracks  Each track's days, all the same length
 *
 * @return  list<string>  Each day's reading
 *
 * @since   __DEPLOY_VERSION__
 */
function together(array $tracks): array
{
    $out = [];

    foreach (array_keys($tracks[0]) as $day) {
        $parts = [];

        foreach ($tracks as $track) {
            if ($track[$day] !== []) {
                $parts[] = reading($track[$day]);
            }
        }

        if ($parts === []) {
            throw new \RuntimeException('A day with no reading at ' . ($day + 1));
        }

        $out[] = implode('; ', $parts);
    }

    return $out;
}

/**
 * Check that the chapters cover the books given, each chapter once.
 *
 * @param   string                       $plan      The plan's alias, for the message
 * @param   list<array{0: int, 1: int}>  $chapters  The plan's chapters
 * @param   list<int>                    $books     The book numbers it must cover
 * @param   array<int, list<int>>        $verses    Verses per chapter by book number
 *
 * @return  void
 *
 * @since   __DEPLOY_VERSION__
 */
function covers(string $plan, array $chapters, array $books, array $verses): void
{
    $seen = [];

    foreach ($chapters as [$b, $c]) {
        $key = "$b:$c";

        if (isset($seen[$key])) {
            throw new \RuntimeException("$plan repeats " . BOOKS[$b - 1] . " $c");
        }

        $seen[$key] = true;
    }

    foreach ($books as $b) {
        foreach (array_keys($verses[$b]) as $i) {
            if (!isset($seen[$b . ':' . ($i + 1)])) {
                throw new \RuntimeException("$plan misses " . BOOKS[$b - 1] . ' ' . ($i + 1));
            }
        }
    }

    if (\count($seen) !== \count($chapters) || \count($chapters) !== array_sum(array_map(static fn (int $b): int => \count($verses[$b]), $books))) {
        throw new \RuntimeException("$plan covers chapters outside its books");
    }
}

$verses = [];

foreach (json_decode((string) file_get_contents(__DIR__ . '/verse-counts.json'), true, 4, JSON_THROW_ON_ERROR) as $book => $counts) {
    $verses[(int) $book] = $counts;
}

$ot    = range(1, 39);
$nt    = range(40, 66);
$specs = static fn (array $books): array => array_map(static fn (int $b): string => BOOKS[$b - 1], $books);
$ch    = static fn (array $list): array => chapters($list, $verses);

// The Old Testament in this order puts the books beside the history they belong to.
$chron = [
    'Genesis 1-11', 'Job', 'Genesis 12-50', 'Exodus', 'Leviticus', 'Numbers', 'Deuteronomy', 'Psalm 90',
    'Joshua', 'Judges', 'Ruth', '1 Samuel', '2 Samuel', 'Psalm 1-41', '1 Chronicles', 'Psalm 42-72',
    '1 Kings 1-11', '2 Chronicles 1-9', 'Proverbs', 'Song of Solomon', 'Ecclesiastes', 'Psalm 73-89',
    '1 Kings 12-22', '2 Chronicles 10-20', 'Obadiah', 'Joel', '2 Kings 1-14', '2 Chronicles 21-25',
    'Jonah', 'Amos', 'Hosea', '2 Kings 15-17', '2 Chronicles 26-28', 'Isaiah 1-39', 'Micah',
    '2 Kings 18-20', '2 Chronicles 29-32', 'Isaiah 40-66', '2 Kings 21-23', '2 Chronicles 33-35',
    'Nahum', 'Zephaniah', 'Habakkuk', 'Jeremiah', '2 Kings 24-25', '2 Chronicles 36', 'Lamentations',
    'Ezekiel', 'Daniel', 'Psalm 91-150', 'Ezra 1-6', 'Haggai', 'Zechariah', 'Esther', 'Ezra 7-10',
    'Nehemiah', 'Malachi',
    'Luke 1-2', 'Matthew 1-2', 'Mark', 'Matthew 3-28', 'Luke 3-24', 'John', 'Acts 1-14', 'James',
    'Acts 15-16', 'Galatians', 'Acts 17-18', '1 Thessalonians', '2 Thessalonians', 'Acts 19',
    '1 Corinthians', '2 Corinthians', 'Romans', 'Acts 20-28', 'Ephesians', 'Colossians', 'Philemon',
    'Philippians', '1 Timothy', 'Titus', '1 Peter', 'Hebrews', '2 Timothy', '2 Peter', 'Jude',
    '1 John', '2 John', '3 John', 'Revelation',
];

// People whose lives the Bible follows, each with the chapters that tell it.
$bio = [
    ['Genesis 1-3'], ['Genesis 6-9'], ['Genesis 12-24'], ['Genesis 25-35'], ['Genesis 37-50'],
    ['Exodus 1-20', 'Exodus 32-34', 'Numbers 13-14', 'Numbers 20', 'Deuteronomy 31-34'],
    ['Joshua 1-11', 'Joshua 23-24'], ['Judges 4-5'], ['Judges 6-8'], ['Judges 13-16'], ['Ruth'],
    ['1 Samuel 1-12'], ['1 Samuel 13-15', '1 Samuel 28', '1 Samuel 31'],
    ['1 Samuel 16-27', '1 Samuel 29-30', '2 Samuel', 'Psalm 23', 'Psalm 51'], ['1 Kings 1-11'],
    ['1 Kings 17-19', '1 Kings 21', '2 Kings 1'], ['2 Kings 2-9', '2 Kings 13'], ['Jonah'],
    ['2 Kings 18-20'], ['2 Kings 22-23'], ['Jeremiah 1', 'Jeremiah 36-38'], ['Daniel 1-6'], ['Esther'],
    ['Nehemiah 1-8'], ['Luke 1', 'Matthew 3', 'Matthew 14'], ['Luke 2', 'John 2', 'John 19'], ['Mark'],
    ['Matthew 16', 'John 21', 'Acts 1-5', 'Acts 10-12'], ['Acts 6-7'], ['Acts 9', 'Acts 13-28'],
];

// Chapters that carry the Bible's story and teaching, a sample of each part.
$survey = [
    'Genesis 1-3', 'Genesis 12', 'Genesis 15', 'Genesis 22', 'Exodus 3', 'Exodus 12', 'Exodus 14', 'Exodus 20',
    'Leviticus 16', 'Numbers 14', 'Deuteronomy 6', 'Joshua 1', 'Joshua 24', 'Judges 2', 'Ruth 1',
    '1 Samuel 16-17', '2 Samuel 7', '1 Kings 8', '1 Kings 18', '2 Kings 17', '2 Kings 25', 'Ezra 1',
    'Nehemiah 8', 'Esther 4', 'Job 38', 'Psalm 1', 'Psalm 23', 'Psalm 51', 'Psalm 103', 'Psalm 139',
    'Proverbs 3', 'Ecclesiastes 12', 'Isaiah 6', 'Isaiah 40', 'Isaiah 53', 'Jeremiah 31', 'Ezekiel 37',
    'Daniel 2', 'Hosea 11', 'Joel 2', 'Amos 5', 'Jonah 3-4', 'Micah 6', 'Habakkuk 3', 'Malachi 3',
    'Matthew 5-7', 'Mark 1', 'Luke 15', 'John 1', 'John 3', 'John 14-17', 'Matthew 26-28', 'Acts 2',
    'Acts 9', 'Romans 3', 'Romans 8', '1 Corinthians 13', '1 Corinthians 15', 'Galatians 5',
    'Ephesians 2', 'Philippians 2', 'Colossians 1', '1 Thessalonians 4', 'Hebrews 11', 'James 1',
    '1 Peter 1', '1 John 4', 'Revelation 21-22',
];

$plans = [];

// 1 bio: one person at a time, about 80 verses a day.
$plans[1] = [];

foreach ($bio as $person) {
    foreach (splitBy($ch($person), 80, $verses) as $day) {
        $plans[1][] = reading($day);
    }
}

// 2 chron: the whole Bible in the order its events happened, in a year.
$plans[2] = array_map('CWM\Component\Cwmreadingplans\Build\StockPlans\reading', split($ch($chron), 365, $verses));
covers('chron', $ch($chron), range(1, 66), $verses);

// 3 comp: an Old Testament reading and a New Testament or Psalm reading each day, in a year.
$compOt   = $ch(array_values(array_filter($specs($ot), static fn (string $b): bool => $b !== 'Psalm')));
$compNt   = $ch([...$specs($nt), 'Psalm']);
$plans[3] = together([split($compOt, 365, $verses), split($compNt, 365, $verses)]);
covers('comp', [...$compOt, ...$compNt], range(1, 66), $verses);

// 4 newtest: the New Testament, a chapter a day.
$plans[4] = array_map(static fn (array $c): string => reading([$c]), $ch($specs($nt)));

// 5 oldtest: the Old Testament in a year.
$plans[5] = array_map('CWM\Component\Cwmreadingplans\Build\StockPlans\reading', split($ch($specs($ot)), 365, $verses));

// 6 ontp: a New Testament chapter a day, with the Psalms alongside.
$ontpNt = $ch($specs($nt));
$psalms = array_fill(0, \count($ontpNt), []);

// Fewer psalms than days, so they spread evenly and some days have none.
foreach ($ch(['Psalm']) as $k => $psalm) {
    $psalms[intdiv($k * \count($ontpNt), 150)][] = $psalm;
}

$plans[6] = together([array_map(static fn (array $c): array => [$c], $ontpNt), $psalms]);

// 7 surv: a sample of the whole Bible, about 60 verses a day.
$plans[7] = array_map('CWM\Component\Cwmreadingplans\Build\StockPlans\reading', splitBy($ch($survey), 60, $verses));

// 8 ttb: Genesis to Revelation in a year.
$plans[8] = array_map('CWM\Component\Cwmreadingplans\Build\StockPlans\reading', split($ch($specs(range(1, 66))), 365, $verses));

foreach ($plans as $id => $days) {
    foreach ($days as $i => $text) {
        if ($text === '') {
            throw new \RuntimeException("Plan $id has an empty day " . ($i + 1));
        }
    }
}

$sql = '';

foreach ($plans as $id => $days) {
    foreach (array_chunk($days, 100, true) as $chunk) {
        $rows = [];

        foreach ($chunk as $i => $text) {
            $rows[] = \sprintf("(%d, %d, '%s', '')", $id, $i + 1, str_replace("'", "''", $text));
        }

        $sql .= "INSERT INTO `#__cwmreadingplans_plans_details` (`plan_id`, `ordering`, `reading`, `audio`) VALUES\n"
            . implode(",\n", $rows) . ";\n\n";
    }
}

$file    = \dirname(__DIR__, 2) . '/admin/sql/install.mysql.utf8.sql';
$install = (string) file_get_contents($file);
$start   = strpos($install, 'INSERT INTO `#__cwmreadingplans_plans_details`');
$end     = strpos($install, '-- Sample links');

if ($start === false || $end === false || $end < $start) {
    fwrite(STDERR, "Could not find the plan details in the install SQL.\n");
    exit(1);
}

file_put_contents($file, substr($install, 0, $start) . $sql . substr($install, $end));

foreach ($plans as $id => $days) {
    echo "plan $id: " . \count($days) . " days\n";
}
