<?php
declare(strict_types=1);

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$now = new DateTimeImmutable('now');
$defaultYear = (int)$now->format('Y');
$defaultMonth = (int)$now->format('n');

// Defaults based on common PH government schedule; you can change in UI.
$defaults = [
  'employee_name' => 'YOUR NAME',
  'verifier_name' => 'VERIFIER NAME',
  'verifier_title' => 'VERIFIER TITLE',
  'month' => $defaultMonth,
  'year' => $defaultYear,
  'reg_am_in' => '08:00',
  'reg_am_out' => '12:00',
  'reg_pm_in' => '13:00',
  'reg_pm_out' => '17:00',
  'sat_am_in' => '08:00',
  'sat_am_out' => '12:00',
  'sat_pm_in' => '',
  'sat_pm_out' => '',
  'holidays' => '',
  'suspensions' => '',
  'logs' => "day,am_in,am_out,pm_in,pm_out,remark\n3,08:00,12:00,12:55,17:04,\n17,,,,,HOLIDAY\n18,08:00,12:00,,,WORK SUSPENSION\n",
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>DTR Generator (CS Form 48)</title>
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif; margin:24px; max-width:980px;}
    .row{display:grid; grid-template-columns: 1fr 1fr; gap:14px;}
    label{font-size:12px; color:#333; display:block; margin-bottom:6px;}
    input, textarea{width:100%; padding:10px; border:1px solid #bbb; border-radius:10px; font-size:14px;}
    textarea{min-height:220px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;}
    .card{border:1px solid #ddd; border-radius:16px; padding:16px;}
    .hint{font-size:12px; color:#555; margin-top:8px; line-height:1.4;}
    .btn{background:#111; color:#fff; border:none; padding:12px 16px; border-radius:12px; font-weight:600; cursor:pointer;}
    .btn:active{transform:translateY(1px);}
    .sep{height:1px; background:#eee; margin:16px 0;}
  </style>
</head>
<body>
  <h1 style="margin:0 0 8px;">Government DTR Generator</h1>
  <div class="hint">Generates Civil Service Form No. 48 (two copies on one page). Paste your logs, set the schedule, click Generate.</div>

  <form class="card" method="post" action="generate.php">
    <div class="row">
      <div>
        <label>Employee name</label>
        <input name="employee_name" value="<?=h($defaults['employee_name'])?>" required>
      </div>
      <div>
        <label>Month / Year</label>
        <div class="row" style="grid-template-columns:1fr 1fr; gap:10px;">
          <input name="month" type="number" min="1" max="12" value="<?=h((string)$defaults['month'])?>" required>
          <input name="year" type="number" min="2000" max="2100" value="<?=h((string)$defaults['year'])?>" required>
        </div>
      </div>
      <div>
        <label>Verifier name</label>
        <input name="verifier_name" value="<?=h($defaults['verifier_name'])?>" required>
      </div>
      <div>
        <label>Verifier title</label>
        <input name="verifier_title" value="<?=h($defaults['verifier_title'])?>" required>
      </div>
    </div>

    <div class="sep"></div>

    <h3 style="margin:0 0 10px;">Official schedule</h3>
    <div class="row">
      <div class="card" style="padding:12px;">
        <strong>Regular days</strong>
        <div class="row" style="grid-template-columns:1fr 1fr; gap:10px; margin-top:10px;">
          <div><label>A.M. In</label><input name="reg_am_in" value="<?=h($defaults['reg_am_in'])?>"></div>
          <div><label>A.M. Out</label><input name="reg_am_out" value="<?=h($defaults['reg_am_out'])?>"></div>
          <div><label>P.M. In</label><input name="reg_pm_in" value="<?=h($defaults['reg_pm_in'])?>"></div>
          <div><label>P.M. Out</label><input name="reg_pm_out" value="<?=h($defaults['reg_pm_out'])?>"></div>
        </div>
      </div>

      <div class="card" style="padding:12px;">
        <strong>Saturdays</strong>
        <div class="row" style="grid-template-columns:1fr 1fr; gap:10px; margin-top:10px;">
          <div><label>A.M. In</label><input name="sat_am_in" value="<?=h($defaults['sat_am_in'])?>"></div>
          <div><label>A.M. Out</label><input name="sat_am_out" value="<?=h($defaults['sat_am_out'])?>"></div>
          <div><label>P.M. In (optional)</label><input name="sat_pm_in" value="<?=h($defaults['sat_pm_in'])?>"></div>
          <div><label>P.M. Out (optional)</label><input name="sat_pm_out" value="<?=h($defaults['sat_pm_out'])?>"></div>
        </div>
      </div>
    </div>

    <div class="sep"></div>

    <div class="row">
      <div>
        <label>Holidays (day numbers, comma-separated)</label>
        <input name="holidays" placeholder="e.g., 17, 25" value="<?=h($defaults['holidays'])?>">
        <div class="hint">These days will print <strong>HOLIDAY</strong> and undertime will be blank.</div>
      </div>
      <div>
        <label>Work suspensions (day numbers, comma-separated)</label>
        <input name="suspensions" placeholder="e.g., 18" value="<?=h($defaults['suspensions'])?>">
        <div class="hint">These days will print <strong>WORK SUSPENSION</strong> (you can still provide AM times if needed).</div>
      </div>
    </div>

    <div class="sep"></div>

    <label>Logs (CSV)</label>
    <textarea name="logs"><?=h($defaults['logs'])?></textarea>
    <div class="hint">
      Format: <code>day,am_in,am_out,pm_in,pm_out,remark</code><br/>
      You can leave cells blank. Remarks can be HOLIDAY / WORK SUSPENSION or any label.
    </div>

    <div style="margin-top:14px;">
      <button class="btn" type="submit">Generate PDF</button>
    </div>
  </form>
</body>
</html>
