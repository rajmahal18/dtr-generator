# Government DTR Generator (Civil Service Form No. 48)

Generates a **Form No. 48 Daily Time Record** PDF (two copies on one page) from simple inputs.

## 1) Install
```bash
cd dtr_generator
composer install
```

## 2) Run (local)
Use PHP built-in server:
```bash
php -S localhost:8000 -t public
```
Open: http://localhost:8000

## 3) Input options
- Choose month/year
- Enter employee name + verifier name/title
- Set official schedule for Regular Days and Saturdays
- Provide Holidays and Work Suspensions (comma-separated day numbers)
- Paste/Upload logs (CSV style)

### Logs format (CSV)
One row per day:
```
day,am_in,am_out,pm_in,pm_out,remark
3,08:00,12:00,12:55,17:04,
17,,,,,HOLIDAY
18,08:00,12:00,,,WORK SUSPENSION
```

You can leave cells blank. Use remark values:
- `HOLIDAY`
- `WORK SUSPENSION`
- any other text you want printed in the row (e.g., `MONDAY`, etc.)

## 4) Output
Click **Generate PDF** → downloads `DTR_<YYYY-MM>.pdf`.

## Notes
- Undertimes are computed as minutes late/early vs your official schedule (per segment).
- Weekends auto-label as SATURDAY/SUNDAY unless overridden by HOLIDAY / WORK SUSPENSION.
