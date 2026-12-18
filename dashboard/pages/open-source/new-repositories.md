---
title: New repositories by year
sidebar_position: 5
sidebar_badge: snapshot
---

**The question:** how many public repositories are created on GitHub each year, how does PHP compare with nine other languages,
and what became of those repositories?

<Alert status="info">
Snapshot of the SIG report <a href="https://github.com/ThePHPF/SIG-ambassadors/blob/main/subgroup-research/reports/repositories-by-year-languages.md">New repositories on GitHub, PHP and other languages</a>,
collected from the GitHub REST API on 2026-12-16 and 17. 2026 is a partial year, counted to 15 December. The PHP figures match the PHP-only
<a href="https://github.com/ThePHPF/SIG-ambassadors/blob/main/subgroup-research/reports/php-repositories-by-year.md">New PHP repositories on GitHub, year by year</a> report.
Not refreshed by this project's query runner.
</Alert>

```sql languages_year
select
  year,
  language,
  new_repositories,
  partial_year
from php.github_repositories_by_year_languages
where population = 'all'
order by year, language
```

```sql php_year
select
  year,
  new_repositories,
  active_share_pct,
  archived_share_pct,
  quiet_12m_share_pct,
  partial_year
from php.github_repositories_by_year_languages
where population = 'all' and language = 'PHP'
order by year
```

```sql php_share
select
  year,
  sum(case when language = 'PHP' then new_repositories else 0 end) as php_repositories,
  sum(new_repositories) as ten_language_repositories,
  round(100.0 * sum(case when language = 'PHP' then new_repositories else 0 end) / sum(new_repositories), 2) as share_pct,
  max(partial_year) as partial_year
from ${languages_year}
group by year
order by year
```

```sql php_share_peak
select year as peak_year, share_pct as peak_share_pct
from ${php_share}
order by share_pct desc
limit 1
```

```sql php_share_latest
select year, share_pct
from ${php_share}
where year = (select max(year) from ${php_share})
```

```sql php_growth
select
  max(case when year = 2025 then new_repositories end) as new_2025,
  max(case when year = 2026 then new_repositories end) as new_2026,
  round(100.0 * (
    max(case when year = 2026 then new_repositories end) * 1.0
    / max(case when year = 2025 then new_repositories end) - 1
  ), 1) as growth_2026_pct
from ${php_year}
```

```sql outcomes_all
with t as (
  select
    language,
    sum(new_repositories) as new_repositories,
    sum(archived) as archived,
    sum(quiet_12m) as quiet_12m,
    sum(active) as active,
    sum(stopped_by_following_year) as stopped
  from php.github_repositories_by_year_languages
  where population = 'all' and year between 2008 and 2024
  group by language
)
select
  row_number() over (order by 100.0 * active / new_repositories desc) as lang_rank,
  language,
  new_repositories,
  archived,
  round(100.0 * archived / new_repositories, 2) as archived_pct,
  quiet_12m,
  round(100.0 * quiet_12m / new_repositories, 2) as quiet_pct,
  active,
  round(100.0 * active / new_repositories, 2) as active_pct,
  stopped,
  round(100.0 * stopped / new_repositories, 2) as stopped_pct
from t
order by lang_rank
```

```sql outcomes_all_long
select language, lang_rank, 'Active' as state, 1 as state_order, active_pct as pct from ${outcomes_all}
union all select language, lang_rank, 'Quiet for 12 months', 2, quiet_pct from ${outcomes_all}
union all select language, lang_rank, 'Archived', 3, archived_pct from ${outcomes_all}
order by lang_rank, state_order
```

```sql outcomes_stars10
with t as (
  select
    language,
    sum(new_repositories) as new_repositories,
    sum(archived) as archived,
    sum(quiet_12m) as quiet_12m,
    sum(active) as active,
    sum(stopped_by_following_year) as stopped
  from php.github_repositories_by_year_languages
  where population = 'stars10' and year between 2008 and 2024
  group by language
)
select
  row_number() over (order by 100.0 * active / new_repositories desc) as lang_rank,
  language,
  new_repositories,
  archived,
  round(100.0 * archived / new_repositories, 2) as archived_pct,
  quiet_12m,
  round(100.0 * quiet_12m / new_repositories, 2) as quiet_pct,
  active,
  round(100.0 * active / new_repositories, 2) as active_pct,
  stopped,
  round(100.0 * stopped / new_repositories, 2) as stopped_pct
from t
order by lang_rank
```

```sql outcomes_stars10_long
select language, lang_rank, 'Active' as state, 1 as state_order, active_pct as pct from ${outcomes_stars10}
union all select language, lang_rank, 'Quiet for 12 months', 2, quiet_pct from ${outcomes_stars10}
union all select language, lang_rank, 'Archived', 3, archived_pct from ${outcomes_stars10}
order by lang_rank, state_order
```

```sql active_by_year_stars10
select
  year,
  language,
  active_share_pct
from php.github_repositories_by_year_languages
where population = 'stars10' and year <= 2025
order by year, language
```

```sql php_stars10_year
select year, new_repositories, partial_year
from php.github_repositories_by_year_languages
where population = 'stars10' and language = 'PHP'
order by year
```

```sql stopped_by_year
select
  year,
  language,
  stopped_share_pct
from php.github_repositories_by_year_languages
where population = 'all' and year <= 2025 and stopped_share_pct is not null
order by year, language
```

```sql php_state_base
select year, archived_share_pct, quiet_12m_share_pct, active_share_pct
from php.github_repositories_by_year_languages
where population = 'all' and language = 'PHP' and year <= 2025
order by year
```

```sql php_states_long
select year, 'Active' as state, 1 as state_order, active_share_pct as pct from ${php_state_base}
union all select year, 'Quiet for 12 months', 2, quiet_12m_share_pct from ${php_state_base}
union all select year, 'Archived', 3, archived_share_pct from ${php_state_base}
order by year, state_order
```

## New repositories each year

<BigValue data={php_growth} value=new_2025 title="New PHP repositories in 2025" fmt=num0 />
<BigValue data={php_growth} value=new_2026 title="New PHP repositories in 2026 (to 15 Dec)" fmt=num0 />
<BigValue data={php_growth} value=growth_2026_pct title="PHP change on 2025 (%)" fmt=num1 />
<BigValue data={php_share_latest} value=share_pct title="PHP share of the ten languages, 2026 (%)" fmt=num2 />

The chart compares the number of new public repositories in ten languages. It uses a **logarithmic scale**, so equal vertical
distances mean a factor of ten, not the same number of repositories. Without it the million-repository languages at the top would
flatten the smaller ones.

<LineChart
  data={languages_year}
  x=year
  xType=category
  sort=false
  y=new_repositories
  series=language
  yLog=true
  yLogBase=10
  yFmt=num0
  yAxisTitle="New repositories (log scale)"
  title="New public repositories created each year, ten languages"
/>

## PHP in focus

PHP repositories grew from 781,957 in 2025 to 925,373 by 15 December 2026, an increase of 18.3% with two weeks of the year still
to run. Over the same years the other nine languages grew faster, so PHP's **share** of the ten fell.

<BarChart
  data={php_year}
  x=year
  xType=category
  sort=false
  y=new_repositories
  yFmt=num0
  yAxisTitle="New PHP repositories"
  title="New PHP repositories created each year"
/>

<LineChart
  data={php_share}
  x=year
  xType=category
  sort=false
  y=share_pct
  yFmt=num2
  yAxisTitle="% of the ten languages' new repositories"
  title="PHP's share of new repositories among the ten languages"
/>

PHP's share peaked at <Value data={php_share_peak} column=peak_share_pct />% in <Value data={php_share_peak} column=peak_year /> and is
<Value data={php_share_latest} column=share_pct />% in 2026. Its repository count still rose in the same period, so the falling share
is about the other languages growing faster, not about PHP shrinking.

## What became of those repositories?

For repositories created between 2008 and 2024, the report sorts each language by the share still **active** today. The three
groups on the chart add up to 100%: **archived** (marked read-only by the owner), **quiet for 12 months** (not archived, last push
before 15 December 2025), and **active** (not archived, pushed since). Newer cohorts are excluded because they have had less time
to go quiet.

<BarChart
  data={outcomes_all_long}
  x=language
  y=pct
  series=state
  type=stacked100
  sort=false
  yFmt=num1
  yAxisTitle="% of repositories created 2008–2024"
  title="What became of every repository created in 2008–2024"
/>

<BarChart
  data={outcomes_stars10_long}
  x=language
  y=pct
  series=state
  type=stacked100
  sort=false
  yFmt=num1
  yAxisTitle="% of repositories created 2008–2024"
  title="What became of repositories with at least 10 stars, created in 2008–2024"
/>

Popular repositories look much healthier: among those with at least 10 stars today, PHP has 22.92% still active against 2.91% of all
PHP repositories. PHP is fourth for active share among all repositories and fifth among those with at least 10 stars. Rust leads
the all repositories chart, while Rust and TypeScript lead the 10 star chart.

<DataTable data={outcomes_stars10} rows=10>
  <Column id=language title="Language" />
  <Column id=new_repositories title="New repositories" fmt=num0 />
  <Column id=archived_pct title="Archived (%)" fmt=num2 />
  <Column id=quiet_pct title="Quiet 12 months (%)" fmt=num2 />
  <Column id=active_pct title="Active (%)" fmt=num2 />
  <Column id=stopped_pct title="Stopped by next year (%)" fmt=num2 />
</DataTable>

## Does the picture change by age?

The totals above favour languages that grew recently, because a younger repository is more likely to still be active. Comparing
one creation year at a time removes that effect. This chart shows repositories with at least 10 stars, for creation years up to
2025 (2026 has not yet had a following year).

<LineChart
  data={active_by_year_stars10}
  x=year
  xType=category
  sort=false
  y=active_share_pct
  series=language
  yFmt=num1
  yAxisTitle="% still active"
  title="Share still active today, repositories with at least 10 stars, by creation year"
/>

The number of PHP repositories that reach 10 stars tells a different story. It peaked at 7,513 in 2017 and has fallen every year
since, to 2,268 in 2025 and 1,834 by 15 December 2026. Recent years have had less time to collect stars, but that is true for all
ten languages.

<BarChart
  data={php_stars10_year}
  x=year
  xType=category
  sort=false
  y=new_repositories
  yFmt=num0
  yAxisTitle="New PHP repositories with at least 10 stars today"
  title="New PHP repositories that have at least 10 stars today"
/>

## Stopped by the following year

**Stopped by the following year** means the last push was in the year the repository was created, so its twelve months without a
push ran out the next year. It overlaps the three groups above and should not be added to them. The low values for 2019 and 2020
are not specific to PHP: all ten languages drop in those cohorts.

<LineChart
  data={stopped_by_year}
  x=year
  xType=category
  sort=false
  y=stopped_share_pct
  series=language
  yFmt=num1
  yAxisTitle="% stopped by the following year"
  title="Share whose last push was in the year of creation, by creation year"
/>

## PHP in detail over time

This chart shows the same three states for PHP repositories in each creation year, every repository rather than only the 10-star
group. It stops at 2025 because 2026 repositories have not yet had twelve months to go quiet.

<BarChart
  data={php_states_long}
  x=year
  xType=category
  y=pct
  series=state
  type=stacked100
  sort=false
  yFmt=num1
  yAxisTitle="% of PHP repositories created that year"
  title="What became of PHP repositories created each year"
/>

## Read with care

- **Archived is a lower bound for abandoned.** Archiving is voluntary, and many quiet repositories are abandoned too. Nothing in
  this data separates them from finished projects that need no changes.
- **The years have different ages.** A repository from 2012 has had much longer to go quiet than one from 2025. The state and
  active-share charts stop at 2025 for that reason; 2026 is a partial year counted only to 15 December.
- **One language per repository, decided today.** A PHP project with a large JavaScript front end can be counted under JavaScript.
  Some TypeScript repositories created before TypeScript existed were converted later and are counted under what they are now.
- **This compares languages on GitHub, not back ends.** JavaScript and TypeScript include browser code, Python includes data
  analysis, and Java and C# include mobile apps and games. Node.js projects sit under JavaScript or TypeScript.
- **Only public repositories that still exist are visible.** Deleted and private repositories are missing, and older years have had
  longer to lose them.
- **A push is not a commit.** The date used is the last push to any branch, and a repository that went quiet and was later picked up
  again does not count as stopped.
