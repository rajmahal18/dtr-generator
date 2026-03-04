<?php
declare(strict_types=1);

require_once __DIR__ . "/helpers.php";

use FPDF;

final class DTRPdf extends FPDF
{
  public function header(): void {}
  public function footer(): void {}

  public function renderSingle(array $ctx): void
  {
    $this->AddPage('P', 'A4');
    $this->SetAutoPageBreak(false);

    // Optional: lock margins so Ln() / SetX() behavior is predictable
    $this->SetMargins(12, 12, 12);

    $this->renderCopy(12, 12, 186, $ctx); // full width
  }

  public function renderTwoCopies(array $ctx): void
  {
    $this->AddPage('P', 'A4');
    $this->SetAutoPageBreak(false);

    // keep consistent margins
    $this->SetMargins(12, 12, 12);

    $leftX = 12;
    $topY  = 12;
    $gap   = 8;

    // A4 width = 210mm. With left+right margins = 24mm => usable 186mm
    // Two copies with gap: copyW = (186 - gap) / 2
    $copyW = (186 - $gap) / 2; // 89mm

    $rightX = $leftX + $copyW + $gap;

    $this->renderCopy($leftX,  $topY, $copyW, $ctx, true);  // LEFT = with CSC header + footer
    $this->renderCopy($rightX, $topY, $copyW, $ctx, false); // RIGHT = no CSC header/footer
  }

  /**
   * Draw a single header cell with two lines (top/bottom) without MultiCell shifting X/Y.
   * IMPORTANT: Does NOT change Y, only advances X by $w.
   */
  private function twoLineHeaderCell(float $w, float $h, string $top, string $bottom): void
  {
    $x = $this->GetX();
    $y = $this->GetY();

    // border
    $this->Rect($x, $y, $w, $h);

    // center text manually (Text uses baseline; adjust with fractions)
    $this->SetFont('Times', 'B', 7.5);

    $tw = $this->GetStringWidth($top);
    $this->Text($x + ($w - $tw) / 2, $y + ($h * 0.42), $top);

    $bw = $this->GetStringWidth($bottom);
    $this->Text($x + ($w - $bw) / 2, $y + ($h * 0.88), $bottom);

    // move cursor right (same row)
    $this->SetXY($x + $w, $y);
  }

  private function renderCopy(float $x, float $y, float $w, array $ctx, bool $isLeft): void
  {
    $this->SetXY($x, $y);
    $this->SetFont('Times', '', 9);

    // Title lines
    if ($isLeft) {
    $this->Cell($w, 4, 'Civil Service Form No. 48', 0, 1, 'L');
  } else {
    $this->Ln(4); // keep spacing consistent kahit walang header text
  }
    $this->Ln(1);
    $this->SetFont('Times', 'B', 10);
    $this->Cell($w, 4, 'DAILY TIME RECORD', 0, 1, 'C');
    $this->SetFont('Times', '', 9);
    $this->Cell($w, 4, '-----o0o-----', 0, 1, 'C');
    $this->Ln(2);

    // Name block
    $this->SetFont('Times', 'B', 10);
    $this->Cell($w, 5, strtoupper((string)$ctx['employee_name']), 0, 1, 'C');
    $lineY = $this->GetY() - 1.2;
    $this->Line($x + 6, $lineY, $x + $w - 6, $lineY);
    $this->SetFont('Times', '', 8);
    $this->Cell($w, 4, '(Name)', 0, 1, 'C');
    $this->Ln(1);

    // Month line (italic label + bold-italic month)
    $this->SetFont('Times', 'I', 8);
    $this->Cell($w * 0.36, 4, 'For the month of', 0, 0, 'L');

    $this->SetFont('Times', 'BI', 8);
    $monthText = strtoupper((string)($ctx['month_name'] . ' ' . $ctx['year']));
    $this->Cell($w * 0.64, 4, $monthText, 0, 1, 'L');

    // underline the month text area
    $uy = $this->GetY() - 0.8;
    $this->Line($x + ($w * 0.36), $uy, $x + $w, $uy);

    $this->Ln(1);

    // Official hours labels (italic)
    $this->SetFont('Times', 'I', 7.5);
    $this->Cell($w * 0.55, 3.5, 'Official hours for arrival', 0, 0, 'L');
    $this->Cell($w * 0.45, 3.5, 'Regular days', 0, 1, 'R');

    $this->Cell($w * 0.55, 3.5, 'and departure', 0, 0, 'L');
    $this->Cell($w * 0.45, 3.5, 'Saturdays', 0, 1, 'R');

    // underline blanks on the right side
    $uy2 = $this->GetY() - 6.7;
    $this->Line($x + $w - 32, $uy2, $x + $w - 6, $uy2);
    $this->Line($x + $w - 32, $uy2 + 3.5, $x + $w - 6, $uy2 + 3.5);

    $this->Ln(2);

    // Table
    $this->drawTable($x, $this->GetY(), $w, $ctx);

    if ($isLeft) {

    // Certification
    $this->Ln(2);
    $this->SetFont('Times', '', 6.5);
    $cert = 'I certify on my honor that the above is a true and correct report of the ' .
      'hours of work performed, record of which was made daily at the time of ' .
      'arrival and departure from office.';
    $this->MultiCell($w, 3, $cert, 0, 'L');
    $this->Ln(2);

    $this->SetFont('Times', 'B', 9);
    $this->Cell($w, 4, strtoupper((string)$ctx['employee_name']), 0, 1, 'C');
    $this->Ln(2);

    $this->SetFont('Times', '', 7.5);
    $this->Cell($w, 4, 'VERIFIED as to the prescribed office hours:', 0, 1, 'L');
    $this->Ln(4);

    $this->SetFont('Times', 'B', 9);
    $this->Cell($w, 4, strtoupper((string)$ctx['verifier_name']), 0, 1, 'C');
    $this->SetFont('Times', '', 8);
    $this->Cell($w, 4, (string)$ctx['verifier_title'], 0, 1, 'C');

    $this->Ln(2);
    $this->SetFont('Times', '', 6.5);
    $cert = 'I certify on my honor ...';
    $this->MultiCell($w, 3, $cert, 0, 'L');
    $this->Ln(2);

    $this->SetFont('Times', 'B', 9);
    $this->Cell($w, 4, strtoupper((string)$ctx['employee_name']), 0, 1, 'C');
    $this->Ln(2);

    $this->SetFont('Times', '', 7.5);
    $this->Cell($w, 4, 'VERIFIED as to the prescribed office hours:', 0, 1, 'L');
    $this->Ln(4);

    $this->SetFont('Times', 'B', 9);
    $this->Cell($w, 4, strtoupper((string)$ctx['verifier_name']), 0, 1, 'C');
    $this->SetFont('Times', '', 8);
    $this->Cell($w, 4, (string)$ctx['verifier_title'], 0, 1, 'C');
    }

    // ✅ Removed the bottom "Civil Service Form No. 48" label
    // (This was what looked like “excess” when you had 2 columns before.)
  }

  private function drawTable(float $x, float $y, float $w, array $ctx): void
  {
    $this->SetXY($x, $y);

    // Column widths (relative)
    $col = [
      'day' => 8,
      'am_in' => 13,
      'am_out' => 13,
      'pm_in' => 13,
      'pm_out' => 13,
      'ut_h' => 10,
      'ut_m' => 10,
    ];

    $sum = array_sum($col);
    $scale = $sum > 0 ? ($w / $sum) : 1.0;
    foreach ($col as $k => $v) {
      $col[$k] = $v * $scale;
    }

    $h1 = 5.0;
    $h2 = 5.0;
    $rh = 4.8;

    $this->SetFont('Times', 'B', 7.5);

    // Header row 1
    $this->Cell($col['day'], $h1 + $h2, 'Day', 1, 0, 'C');
    $this->Cell($col['am_in'] + $col['am_out'], $h1, 'A.M.', 1, 0, 'C');
    $this->Cell($col['pm_in'] + $col['pm_out'], $h1, 'P.M.', 1, 0, 'C');
    $this->Cell($col['ut_h'] + $col['ut_m'], $h1, 'Undertime', 1, 1, 'C');

    // Header row 2
    $this->SetX($x + $col['day']);
    $h = $h2;

    $this->Cell($col['am_in'], $h, 'Arrival', 1, 0, 'C');
    $this->twoLineHeaderCell($col['am_out'], $h, 'Depar-', 'ture');

    $this->Cell($col['pm_in'], $h, 'Arrival', 1, 0, 'C');
    $this->twoLineHeaderCell($col['pm_out'], $h, 'Depar-', 'ture');

    $this->Cell($col['ut_h'], $h, 'Hours', 1, 0, 'C');
    $this->twoLineHeaderCell($col['ut_m'], $h, 'Min-', 'utes');

    /**
     * ✅ THIS was the real misalignment bug:
     * Ln() resets X to the LEFT MARGIN (usually 10), not your $x (12).
     * So the body rows started 2mm left, making headers look “off”.
     */
    $this->SetXY($x, $this->GetY() + $h);

    // Body
    $this->SetFont('Times', '', 8);

    $daysInMonth = (int)($ctx['days_in_month'] ?? 0);
    for ($d = 1; $d <= $daysInMonth; $d++) {

      $row = $ctx['rows'][$d] ?? [
        'am_in' => '',
        'am_out' => '',
        'pm_in' => '',
        'pm_out' => '',
        'remark' => '',
      ];

      $remark = trim((string)($row['remark'] ?? ''));
      $remarkU = strtoupper($remark);

      $isHoliday = isset($ctx['holiday_days'][$d]) || $remarkU === 'HOLIDAY';
      $isSusp = isset($ctx['suspension_days'][$d]) || $remarkU === 'WORK SUSPENSION';

      // Raw values (for undertime math)
      $amInRaw = (string)($row['am_in'] ?? '');
      $amOutRaw = (string)($row['am_out'] ?? '');
      $pmInRaw = (string)($row['pm_in'] ?? '');
      $pmOutRaw = (string)($row['pm_out'] ?? '');

      // Display values (blank => ------)
      $amIn = display_time_cell($amInRaw);
      $amOut = display_time_cell($amOutRaw);
      $pmIn = display_time_cell($pmInRaw);
      $pmOut = display_time_cell($pmOutRaw);

      $allBlank = is_blank_time_row($row);

      // Label logic
      $labelRowText = '';
      if ($isHoliday) {
        $labelRowText = 'HOLIDAY';
      } elseif ($isSusp && $allBlank) {
        $labelRowText = 'WORK SUSPENSION';
      } elseif ($remark !== '' && !in_array($remarkU, ['HOLIDAY', 'WORK SUSPENSION'], true)) {
        $labelRowText = $remarkU;
      } elseif ($allBlank) {
        $labelRowText = weekday_full_name((int)$ctx['year'], (int)$ctx['month'], $d);
      }

      // Undertimes
      $sched = $this->scheduleForDay($ctx, $d);
      $utMin = null;
      if (!$isHoliday) {
        $utMin = compute_undertime_minutes($sched, [
          'am_in' => $amInRaw,
          'am_out' => $amOutRaw,
          'pm_in' => $pmInRaw,
          'pm_out' => $pmOutRaw,
        ]);
      }

      $utH = '';
      $utM = '';
      if ($utMin !== null && $utMin > 0) {
        [$hh, $mm] = minutes_to_hm($utMin);
        $utH = (string)$hh;
        $utM = (string)$mm;
      }

      // Render day number
      $this->Cell($col['day'], $rh, (string)$d, 1, 0, 'C');

      // Case 1: merged label row
      if ($labelRowText !== '') {
        $this->SetFont('Times', 'B', 8);
        $this->Cell(
          $col['am_in'] + $col['am_out'] + $col['pm_in'] + $col['pm_out'],
          $rh,
          $labelRowText,
          1,
          0,
          'C'
        );
        $this->SetFont('Times', '', 8);
        $this->Cell($col['ut_h'], $rh, '', 1, 0, 'C');
        $this->Cell($col['ut_m'], $rh, '', 1, 1, 'C');
        continue;
      }

      // Case 2: WORK SUSPENSION but AM has entries
      if ($isSusp && !$allBlank) {
        $this->Cell($col['am_in'], $rh, $amIn, 1, 0, 'C');
        $this->Cell($col['am_out'], $rh, $amOut, 1, 0, 'C');

        $this->SetFont('Times', 'B', 8);
        $this->Cell($col['pm_in'] + $col['pm_out'], $rh, 'WORK SUSPENSION', 1, 0, 'C');
        $this->SetFont('Times', '', 8);

        $this->Cell($col['ut_h'], $rh, '', 1, 0, 'C');
        $this->Cell($col['ut_m'], $rh, '', 1, 1, 'C');
        continue;
      }

      // Case 3: normal row with dashes for blanks
      $this->Cell($col['am_in'], $rh, $amIn, 1, 0, 'C');
      $this->Cell($col['am_out'], $rh, $amOut, 1, 0, 'C');
      $this->Cell($col['pm_in'], $rh, $pmIn, 1, 0, 'C');
      $this->Cell($col['pm_out'], $rh, $pmOut, 1, 0, 'C');
      $this->Cell($col['ut_h'], $rh, $utH, 1, 0, 'C');
      $this->Cell($col['ut_m'], $rh, $utM, 1, 1, 'C');
    }

    // Total row
    $this->SetFont('Times', 'B', 8);
    $this->Cell(
      $col['day'] + $col['am_in'] + $col['am_out'] + $col['pm_in'] + $col['pm_out'],
      $rh,
      'Total',
      1,
      0,
      'C'
    );
    $this->Cell($col['ut_h'], $rh, '', 1, 0, 'C');
    $this->Cell($col['ut_m'], $rh, '', 1, 1, 'C');
    $this->SetFont('Times', '', 8);
  }

  private function scheduleForDay(array $ctx, int $day): array
  {
    $dt = \DateTimeImmutable::createFromFormat('Y-n-j', (int)$ctx['year'] . '-' . (int)$ctx['month'] . '-' . $day);
    if (!$dt) return (array)($ctx['schedule_reg'] ?? []);

    $dow = (int)$dt->format('N'); // 1=Mon ... 7=Sun
    if ($dow === 6) return (array)($ctx['schedule_sat'] ?? []);
    return (array)($ctx['schedule_reg'] ?? []);
  }
}