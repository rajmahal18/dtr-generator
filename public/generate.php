<?php
declare(strict_types=1);

ob_clean();
ini_set('display_errors', '0');
error_reporting(0);

require_once __DIR__ . "/../vendor/autoload.php";
require_once __DIR__ . "/../src/helpers.php";
require_once __DIR__ . "/../src/DTRPdf.php";

function post(string $k, string $default=''): string {
  return isset($_POST[$k]) ? trim((string)$_POST[$k]) : $default;
}

$employeeName = post('employee_name', 'YOUR NAME');
$verifierName = post('verifier_name', 'VERIFIER NAME');
$verifierTitle = post('verifier_title', 'VERIFIER TITLE');

$month = (int)post('month', '1');
$year = (int)post('year', (string)date('Y'));
$month = max(1, min(12, $month));

$reg = [
  'am_in' => post('reg_am_in','08:00'),
  'am_out' => post('reg_am_out','12:00'),
  'pm_in' => post('reg_pm_in','13:00'),
  'pm_out' => post('reg_pm_out','17:00'),
];
$sat = [
  'am_in' => post('sat_am_in','08:00'),
  'am_out' => post('sat_am_out','12:00'),
  'pm_in' => post('sat_pm_in',''),
  'pm_out' => post('sat_pm_out',''),
];

$holidayDays = parse_day_list(post('holidays',''));
$suspDays = parse_day_list(post('suspensions',''));

$logs = post('logs','');
$rows = parse_logs_csv($logs);

// Month helpers
$dt = DateTimeImmutable::createFromFormat('Y-n-j', $year.'-'.$month.'-1');
$daysInMonth = (int)$dt->format('t');
$monthName = $dt->format('F');

// Build ctx for PDF
$ctx = [
  'employee_name' => $employeeName,
  'verifier_name' => $verifierName,
  'verifier_title' => $verifierTitle,
  'month' => $month,
  'year' => $year,
  'month_name' => $monthName,
  'days_in_month' => $daysInMonth,
  'rows' => $rows,
  'holiday_days' => $holidayDays,
  'suspension_days' => $suspDays,
  'schedule_reg' => [
    'am_in' => $reg['am_in'], 'am_out' => $reg['am_out'],
    'pm_in' => $reg['pm_in'], 'pm_out' => $reg['pm_out'],
  ],
  'schedule_sat' => [
    'am_in' => $sat['am_in'], 'am_out' => $sat['am_out'],
    'pm_in' => $sat['pm_in'], 'pm_out' => $sat['pm_out'],
  ],
];

$pdf = new DTRPdf('P','mm','A4');
$pdf->renderTwoCopies($ctx);

$fname = sprintf('DTR_%04d-%02d.pdf', $year, $month);
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$fname.'"');
$pdf->Output('I', $fname);
exit;
