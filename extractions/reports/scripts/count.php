<?php
// Vendored verbatim from ThePHPF/SIG-ambassadors, PR #40 (commit 028950b8a7735e69ae964efbcf3c99de727585b4).
// Source: subgroup-research/raw-data/extractions/github-php-new-repositories.md, code block #0.
// What it is: PHP, GitHub API: counts PHP repositories created each year by current state.
// Written by the study's author (credit: GianfriAur). Not modified or run by this project's pipeline; see extractions/reports/README.md.
declare(strict_types=1);

/**
 * Counts the PHP repositories created on GitHub in each year, by their state today.
 *
 * Only total_count is read, so the 1,000 result cap on a search does not apply.
 * The four counts of a year are separate queries on purpose: archived, quiet and
 * active have to add up to created, and the script reports by how much they miss.
 *
 * stopped is a fifth count that overlaps the others: last push in the year of
 * creation, so the twelve months without a push run out in the following year.
 */

const FIRST_YEAR  = 2008;
const LAST_YEAR   = 2026;
const LAST_DAY    = '2026-12-15';   // the last full day before the collection
const CUTOFF      = '2025-12-15';   // twelve months before the collection
const POPULATIONS = ['all' => '', 'stars10' => ' stars:>=10'];
const OUTPUT      = 'php_by_year.json';
const THROTTLE    = 7;              // anonymous callers get 10 search requests a minute
const MAX_RETRIES = 8;

function countMatches(string $query): int
{
    $url = 'https://api.github.com/search/repositories?'
         . http_build_query(['q' => $query, 'per_page' => 1]);
    $context = stream_context_create(['http' => [
        'header'        => "Accept: application/vnd.github+json\r\n"
                         . "User-Agent: php-research\r\n",
        'timeout'       => 60,
        'ignore_errors' => true,
    ]]);

    for ($attempt = 1; $attempt <= MAX_RETRIES; $attempt++) {
        sleep(THROTTLE);
        $body   = @file_get_contents($url, false, $context);
        $result = $body === false ? null : json_decode($body, true);

        // A search that times out answers with a partial count and says so.
        if (isset($result['total_count']) && $result['incomplete_results'] === false) {
            return $result['total_count'];
        }
        fwrite(STDERR, sprintf("  attempt %d: %s\n", $attempt,
            $result['message'] ?? 'incomplete or failed'));
        sleep(20);
    }

    fwrite(STDERR, "gave up on {$query}\n");
    exit(1);
}

// Finished rows are kept, so an interrupted run resumes where it stopped.
$rows = is_readable(OUTPUT) ? json_decode(file_get_contents(OUTPUT), true) : [];

foreach (POPULATIONS as $population => $filter) {
    for ($year = FIRST_YEAR; $year <= LAST_YEAR; $year++) {
        if (isset($rows[$population][$year])) {
            continue;
        }
        $base = "language:PHP created:{$year}-01-01.." . min("{$year}-12-31", LAST_DAY) . $filter;
        $row  = [
            'created'  => countMatches($base),
            'archived' => countMatches("{$base} archived:true"),
            'quiet'    => countMatches("{$base} archived:false pushed:<" . CUTOFF),
            'active'   => countMatches("{$base} archived:false pushed:>=" . CUTOFF),
        ];
        if ($year < LAST_YEAR) {
            // The last push has to be twelve months old, also for the latest year.
            $before = min(($year + 1) . '-01-01', CUTOFF);
            $row['stopped'] = countMatches("{$base} pushed:<{$before}");
        }
        $row['gap'] = $row['created'] - $row['archived'] - $row['quiet'] - $row['active'];

        $rows[$population][$year] = $row;
        file_put_contents(OUTPUT, json_encode($rows, JSON_PRETTY_PRINT));
        fwrite(STDERR, "{$population} {$year} " . json_encode($row) . "\n");
    }
}
