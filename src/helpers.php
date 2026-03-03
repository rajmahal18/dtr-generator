<?php
declare(strict_types=1);

function parse_day_list(string $s): array {
  $out = [];
  foreach (preg_split('/[,\s]+/', trim($s)) as $part) {
    if ($part === '') continue;
    $n = (int)$part;
    if ($n > 0 && $n <= 31) $out[$n] = true;
  }
  return $out;
}

function parse_time(?string $t): ?int {
  $t = trim((string)$t);
  if ($t === '' || $t === '------' || $t === '—' || $t === '-') return null;
  if (!preg_match('/^(\d{1,2}):(\d{2})$/', $t, $m)) return null;
  $h = (int)$m[1]; $min = (int)$m[2];
  if ($h < 0 || $h > 23 || $min < 0 || $min > 59) return null;
  return $h * 60 + $min;
}

function fmt_time(?int $mins): string {
  if ($mins === null) return '';
  $h = intdiv($mins, 60);
  $m = $mins % 60;
  return sprintf('%02d:%02d', $h, $m);
}

function minutes_to_hm(int $mins): array {
  $h = intdiv($mins, 60);
  $m = $mins % 60;
  return [$h, $m];
}

function weekday_label(int $year, int $month, int $day): string {
  $dt = DateTimeImmutable::createFromFormat('Y-n-j', $year.'-'.$month.'-'.$day);
  $dow = (int)$dt->format('N'); // 1=Mon ... 7=Sun
  return match($dow) {
    6 => 'SATURDAY',
    7 => 'SUNDAY',
    default => '',
  };
}

function parse_logs_csv(string $csv): array {
  $lines = preg_split("/\r\n|\n|\r/", trim($csv));
  if (!$lines || count($lines) === 0) return [];
  // allow header
  $start = 0;
  if (str_contains(strtolower($lines[0]), 'day')) $start = 1;

  $rows = [];
  for ($i = $start; $i < count($lines); $i++) {
    $line = trim($lines[$i]);
    if ($line === '') continue;
    $parts = str_getcsv($line);
    $parts = array_pad($parts, 6, '');
    $day = (int)trim((string)$parts[0]);
    if ($day <= 0 || $day > 31) continue;

    $rows[$day] = [
      'am_in' => trim((string)$parts[1]),
      'am_out' => trim((string)$parts[2]),
      'pm_in' => trim((string)$parts[3]),
      'pm_out' => trim((string)$parts[4]),
      'remark' => trim((string)$parts[5]),
    ];
  }
  return $rows;
}

function compute_undertime_minutes(array $sched, array $actual): ?int {
  // If schedule segment is blank, skip that segment.
  // If day is holiday, undertime is blank (caller should handle).
  $total = 0;
  $segments = [
    ['in' => 'am_in', 'out' => 'am_out'],
    ['in' => 'pm_in', 'out' => 'pm_out'],
  ];
  foreach ($segments as $seg) {
    $s_in = parse_time($sched[$seg['in']] ?? '');
    $s_out = parse_time($sched[$seg['out']] ?? '');
    if ($s_in === null || $s_out === null) continue;

    $a_in = parse_time($actual[$seg['in']] ?? '');
    $a_out = parse_time($actual[$seg['out']] ?? '');

    // If no actuals, don't compute undertime (treat as blank)
    if ($a_in === null && $a_out === null) return null;

    if ($a_in !== null && $a_in > $s_in) $total += ($a_in - $s_in);       // late
    if ($a_out !== null && $a_out < $s_out) $total += ($s_out - $a_out);   // early out
  }
  return $total;
}

function weekday_full_name(int $year, int $month, int $day): string {
  $dt = DateTimeImmutable::createFromFormat('Y-n-j', $year.'-'.$month.'-'.$day);
  $dow = (int)$dt->format('N'); // 1=Mon ... 7=Sun
  return match($dow) {
    1 => 'MONDAY',
    2 => 'TUESDAY',
    3 => 'WEDNESDAY',
    4 => 'THURSDAY',
    5 => 'FRIDAY',
    6 => 'SATURDAY',
    7 => 'SUNDAY',
  };
}

function is_blank_time_row(array $row): bool {
  $keys = ['am_in','am_out','pm_in','pm_out'];
  foreach ($keys as $k) {
    $v = trim((string)($row[$k] ?? ''));
    if ($v !== '') return false;
  }
  return true;
}

function display_time_cell(string $v, bool $useDashes = true): string {
  $v = trim($v);
  if ($v === '') return $useDashes ? '------' : '';
  return $v;
}