---
title: The first two years of a package
sidebar_position: 6
sidebar_badge: snapshot
---

**The question:** when does a PHP package stop being a repository and start being used? Is there a moment when adoption takes off,
and does it come at a different time for packages that succeed?

<Alert status="info">
Snapshot of the SIG report <a href="https://github.com/ThePHPF/SIG-ambassadors/blob/main/subgroup-research/reports/package-first-two-years.md">The first two years of a PHP package</a>,
collected on 2026-10-20 from Ecosyste.ms (cohort) and Packagist (weekly downloads). 7,259 packages are followed for 104 complete weeks
from their first release on Packagist. The study is not refreshed by this project's query runner.
</Alert>

```sql overview
select
  (select sum(packages) from php.package_grades) as packages,
  (select max(week) from php.package_trajectory_levels) as weeks
```

```sql grades
select
  grade,
  packages,
  median_downloads_weeks_1_4,
  median_downloads_weeks_101_104,
  median_week_of_peak,
  median_weeks_at_zero
from php.package_grades
order by case grade when 'A, adopted' then 1 when 'B, partly adopted' then 2 else 3 end
```

```sql early_downloads
select
  group_name,
  packages,
  p25_week1_4_downloads,
  median_week1_4_downloads,
  p75_week1_4_downloads
from php.package_early_downloads
order by case group_name when 'A on dependents only' then 1 when 'B, partly adopted' then 2 else 3 end
```

```sql trajectory_shape
select week, 'A, adopted' as grade, a_adopted_pct as share_pct, 1 as ord
from php.package_trajectory_shape
union all
select week, 'B, partly adopted', b_partly_adopted_pct, 2
from php.package_trajectory_shape
order by ord, week
```

```sql trajectory_levels_long
select week, 'A, adopted' as grade, a_adopted_downloads as downloads, 1 as ord
from php.package_trajectory_levels
union all
select week, 'B, partly adopted', b_partly_adopted_downloads, 2
from php.package_trajectory_levels
order by ord, week
```

```sql trajectory_ratio
select week, ratio, a_adopted_downloads, b_partly_adopted_downloads
from php.package_trajectory_levels
order by week
```

```sql reversals
select movement, packages, share_pct
from php.package_reversals
order by packages desc
```

```sql jump_weeks
select
  weeks,
  risers,
  share_pct,
  case weeks when '1 to 13' then 1 when '14 to 26' then 2 when '27 to 52' then 3 when '53 to 78' then 4 else 5 end as ord
from php.package_jump_weeks
order by ord
```

```sql largest_risers
select package, url, downloads_weeks_1_4, downloads_weeks_101_104, jump_week
from php.package_largest_risers
order by downloads_weeks_101_104 desc
```

```sql vendor_groups
select
  group_name,
  packages,
  p25_week1_downloads,
  median_week1_downloads,
  p75_week1_downloads,
  single_package_vendor_pct
from php.package_vendor_groups
order by case group_name when 'A on dependents only' then 1 when 'B, partly adopted' then 2 else 3 end
```

```sql vendor_size
select
  vendor_package_band,
  packages,
  week_one_downloads,
  pct_graded_a,
  case vendor_package_band when '1' then 1 when '2 to 5' then 2 when '6 to 20' then 3 when '21 to 100' then 4 else 5 end as ord
from php.package_vendor_size
order by ord
```

## The cohort and the three grades

<BigValue data={overview} value=packages title="Packages followed" fmt=num0 />
<BigValue data={overview} value=weeks title="Weeks of downloads per package" fmt=num0 />

Packages are graded by how much they ended up being used: **A** has 25 or more direct dependents or 100,000 downloads a month;
**B** has 3 to 24 dependents or 1,000 to 99,999 downloads a month; **C** has no dependents, fewer than 100 downloads a month and at
least 10 releases. Weeks 101–104 are the last four weeks of the two-year window. The grades are not a random sample of Packagist:
A and B are drawn from sorted lists and C from random pages, so the relative sizes of the three groups mean nothing. Grade C is also
not a group of failures: these packages were never installed by anyone. The live comparison is A against B.

<DataTable data={grades}>
  <Column id=grade title="Grade" />
  <Column id=packages title="Packages" fmt=num0 />
  <Column id=median_downloads_weeks_1_4 title="Downloads, weeks 1–4" fmt=num0 />
  <Column id=median_downloads_weeks_101_104 title="Downloads, weeks 101–104" fmt=num0 />
  <Column id=median_week_of_peak title="Week of peak" fmt=num0 />
  <Column id=median_weeks_at_zero title="Weeks at zero" fmt=num0 />
</DataTable>

All figures in the table are medians. A starts higher and ends higher, but the report's question is whether week one already tells
the groups apart.

## A tendency in week one, not a separation

The first month leans the odds, but the distributions overlap heavily. The report's non-circular check is **A on dependents only**:
those 1,857 packages were graded A on dependents alone, with a download rate below the threshold, so their label never looked at the
download series. They still open higher than B and C.

<DataTable data={early_downloads}>
  <Column id=group_name title="Group" />
  <Column id=packages title="Packages" fmt=num0 />
  <Column id=p25_week1_4_downloads title="p25" fmt=num0 />
  <Column id=median_week1_4_downloads title="Median" fmt=num0 />
  <Column id=p75_week1_4_downloads title="p75" fmt=num0 />
</DataTable>

The report adds that 42.2% of the partly adopted group reaches the adopted median in weeks 1–4, against 3.3% of the never-installed
group. The opening gap is real, but weak.

## Do the trajectories have a different shape?

Normalising every package's curve by its own level in weeks 101–104 removes the difference in scale and leaves only the shape.
The two groups follow the same path.

<LineChart
  data={trajectory_shape}
  x=week
  xType=category
  sort=false
  y=share_pct
  series=grade
  yFmt=num1
  yAxisTitle="Median share of own weeks 101–104 level (%)"
  title="Median share of the final download level already reached by each week"
/>

The scale is what differs. On a logarithmic scale the gap between the two groups is roughly stable across the two years.

<LineChart
  data={trajectory_levels_long}
  x=week
  xType=category
  sort=false
  y=downloads
  series=grade
  yLog=true
  yLogBase=10
  yFmt=num0
  yAxisTitle="Median weekly downloads (log scale)"
  title="Median weekly downloads, weeks 1 to 104"
/>

<LineChart
  data={trajectory_ratio}
  x=week
  xType=category
  sort=false
  y=ratio
  yFmt=num1
  yAxisTitle="Adopted ÷ partly adopted"
  title="Ratio of adopted to partly adopted median weekly downloads"
/>

The ratio has a median of 3.5 across all 104 weeks, with a minimum of 1.6 and a maximum of 4.7. There is no leap: the gap is present
in week one and stays roughly the same.

## The exceptions, and why they are not encouraging

A few packages moved from B levels to A levels, and a similar number moved the other way. The report isolates both groups using thresholds
taken from the groups themselves.

<DataTable data={reversals}>
  <Column id=movement title="Movement" />
  <Column id=packages title="Packages" fmt=num0 />
  <Column id=share_pct title="Share of the cohort (%)" fmt=num1 />
</DataTable>

The symmetry — 426 risers against 443 fallers — is the report's reason to read these as noise and regression to the mean rather than a
mechanism that lifts good projects. Among the risers, jumps cluster early:

<BarChart
  data={jump_weeks}
  x=weeks
  xType=category
  sort=false
  y=risers
  yFmt=num0
  yAxisTitle="Risers"
  title="When the risers jumped, by weeks after first release"
/>

Two thirds of the jumps fall in the first six months, with a median at week 19. The largest risers are mostly small components,
interface packages or polyfills pulled in when a widely used parent added them to its own `require`.

<DataTable data={largest_risers} rows=15>
  <Column id=url contentType=link linkLabel=package openInNewTab=true title="Package" />
  <Column id=downloads_weeks_1_4 title="Downloads, weeks 1–4" fmt=num0 />
  <Column id=downloads_weeks_101_104 title="Downloads, weeks 101–104" fmt=num0 />
  <Column id=jump_week title="Jump week" fmt=num0 />
</DataTable>

The report also notes that the 426 risers come from 250 distinct vendors, but the ten most frequent account for 31% of them, led by
vendors that publish split monorepos.

## Does the author explain the head start?

If the outcome is already set at publication, one candidate is the audience the author brought with them. The report checks this using
the number of packages published by the same vendor, counted today.

<DataTable data={vendor_groups}>
  <Column id=group_name title="Group" />
  <Column id=packages title="Packages" fmt=num0 />
  <Column id=p25_week1_downloads title="p25" fmt=num0 />
  <Column id=median_week1_downloads title="Median" fmt=num0 />
  <Column id=p75_week1_downloads title="p75" fmt=num0 />
  <Column id=single_package_vendor_pct title="Vendors with one package (%)" fmt=num1 />
</DataTable>

<BarChart
  data={vendor_size}
  x=vendor_package_band
  xType=category
  sort=false
  y=pct_graded_a
  yFmt=num1
  yAxisTitle="% graded A"
  title="Share graded A, by number of packages the vendor has"
/>

<DataTable data={vendor_size}>
  <Column id=vendor_package_band title="Vendor's packages" />
  <Column id=packages title="Packages" fmt=num0 />
  <Column id=week_one_downloads title="Week-one downloads" fmt=num0 />
  <Column id=pct_graded_a title="Share graded A (%)" fmt=num1 />
</DataTable>

Across the whole range the correlation coefficient is **0.22**, accounting for under 5% of the variation. A handful of industrial vendors
start somewhere else entirely, but for everyone else being on a first package or a twentieth makes little measurable difference. The head
start remains unexplained by this data.

## Read with care

- **Not a random sample.** Grades A and B come from the registry sorted by dependents and downloads; C comes from random pages. Their
  relative sizes mean nothing, and how deep the sorted lists are read changes the size of the gaps.
- **Vendor counts are today's.** A vendor that grew because of the package being studied is credited retroactively. The report says the
  effect is softened by the signal sitting mostly among vendors with over 100 packages, but it is not removed.
- **Downloads are not people.** Continuous integration dominates Packagist installs, so absolute levels measure automation more than
  adoption. The shapes and ratios are what the report rests on.
- **The jump week is a crude rule.** It picks the week where a four-week average most exceeds the preceding four, requiring at least
  five downloads a week beforehand; a package with two separate rises gets credit only for the larger.
- **Two planned measurements are missing.** Commit history and star history were meant to be collected alongside downloads, but both
  need an authenticated GitHub token. The report can point at outcomes being set before publication, but these missing series would be
  needed to test it.
- **A snapshot from live APIs.** Population collected 2026-10-20; a rerun will move as registries and downloads change.
