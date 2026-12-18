<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$report = $root . '/data/reports/github_repositories_by_year_languages.csv';
$languages = ['PHP', 'Python', 'JavaScript', 'TypeScript', 'Ruby', 'Java', 'C#', 'Go', 'Rust', 'Kotlin'];
$populations = ['all', 'stars10'];
$years = range(2008, 2026);

$handle = fopen($report, 'rb');
if ($handle === false) {
    fwrite(STDERR, "Cannot open language report: {$report}\n");
    exit(1);
}

$header = fgetcsv($handle, null, ',', '"', '');
$expectedHeader = [
    'language', 'population', 'year', 'partial_year', 'new_repositories', 'archived',
    'archived_share_pct', 'quiet_12m', 'quiet_12m_share_pct', 'active', 'active_share_pct',
    'stopped_by_following_year', 'stopped_share_pct',
];
if ($header !== $expectedHeader) {
    fwrite(STDERR, "Unexpected language report columns.\n");
    exit(1);
}

$expected = [];
foreach ($languages as $language) {
    foreach ($populations as $population) {
        foreach ($years as $year) {
            $expected["{$language}|{$population}|{$year}"] = true;
        }
    }
}

$seen = [];
$duplicates = [];
while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
    if (count($row) !== count($header)) {
        $duplicates[] = 'row with incorrect column count';
        continue;
    }

    [$language, $population, $year] = [$row[0], $row[1], (int) $row[2]];
    $key = "{$language}|{$population}|{$year}";
    if (!isset($expected[$key])) {
        $duplicates[] = "unexpected cell {$key}";
    } elseif (isset($seen[$key])) {
        $duplicates[] = "duplicate cell {$key}";
    } else {
        $seen[$key] = true;
    }
}
fclose($handle);

$missing = array_diff_key($expected, $seen);
if ($duplicates !== [] || $missing !== []) {
    fwrite(STDERR, sprintf(
        "Language report coverage failed: %d missing cells; %d invalid or duplicate rows.\n",
        count($missing),
        count($duplicates),
    ));
    foreach (array_slice(array_keys($missing), 0, 10) as $key) {
        fwrite(STDERR, "  missing {$key}\n");
    }
    foreach (array_slice($duplicates, 0, 10) as $issue) {
        fwrite(STDERR, "  {$issue}\n");
    }
    exit(1);
}

printf("Language report coverage passed: %d cells across %d languages.\n", count($seen), count($languages));
