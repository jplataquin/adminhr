# Philippine Statutory Deduction Formulas (ScriptLite)

This document contains the official production-ready **ScriptLite** formulas used in **AdminHR** for Philippine statutory deductions (**PhilHealth**, **Pag-IBIG / HDMF**, and **SSS Contribution**), aligned with the latest statutory schedules (including the 2025 SSS rate adjustments).

---

## Available ScriptLite Variables

When evaluating deduction formulas, the following variables are automatically injected into the ScriptLite evaluation context:

| Variable | Type | Description |
| :--- | :--- | :--- |
| `Basic` | `float` | Base rate / compensation basic from the employee's active compensation package. |
| `Allowance` | `float` | Fixed allowance amount from the active compensation package. |
| `RateType` | `string` | Compensation frequency/unit (`'Monthly'` or `'Daily'`). |
| `NetBasic` | `float` | Net basic pay for the payroll cutoff after attendance, absences, and unpaid leaves. |
| `NetAllowance` | `float` | Net allowance for the payroll cutoff. |
| `CalculationType` | `string` | Payroll calculation mode (`'Bimonthly'`, `'Monthly'`, or `'Pro Rata'`). |
| `TaxableIncome` | `float` | Computed taxable base (Gross Pay minus pre-tax statutory deductions). Evaluated automatically in processing order. |
| `DailyFactor` | `float` | Monthly multiplier factor for daily workers retrieved from the `DAILY_RATE_MONTH_FACTOR` System Registry setting (defaults to `26.0`). |

---

## 1. PhilHealth Contribution

* **Statutory Basis:** Republic Act No. 11223 (Universal Health Care Act).
* **Total Premium Rate:** 5.0% of Basic Monthly Salary.
* **Contribution Sharing:** 2.5% Employee (EE) Share / 2.5% Employer (ER) Share.
* **Monthly Floor:** ₱10,000.00 (Minimum contribution: ₱250.00 EE / ₱250.00 ER).
* **Monthly Ceiling:** ₱100,000.00 (Maximum contribution: ₱2,500.00 EE / ₱2,500.00 ER).

### Employee Formula (ScriptLite)

```javascript
// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)
let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;

// Bound salary to PhilHealth statutory floor (₱10,000) and ceiling (₱100,000)
let base = Math.min(100000, Math.max(10000, salary));

// Compute 2.5% employee monthly share
let eeMonthly = base * 0.025;

// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount
RateType === 'Daily' ? (eeMonthly / 4) : (CalculationType === 'Bimonthly' ? (eeMonthly / 2) : eeMonthly);
```

### Employer Formula (ScriptLite)

```javascript
// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)
let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;

// Bound salary to PhilHealth statutory floor (₱10,000) and ceiling (₱100,000)
let base = Math.min(100000, Math.max(10000, salary));

// Compute 2.5% employer counterpart monthly share
let erMonthly = base * 0.025;

// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount
RateType === 'Daily' ? (erMonthly / 4) : (CalculationType === 'Bimonthly' ? (erMonthly / 2) : erMonthly);
```

---

## 2. Pag-IBIG (HDMF) Contribution

* **Statutory Basis:** Republic Act No. 9679 & Pag-IBIG Fund Circular No. 460.
* **Maximum Fund Salary (CAMC):** ₱10,000.00.
* **Employee Share:** 1% if monthly compensation is ₱1,500 or below; 2% if above ₱1,500 (Maximum: ₱200.00 / month).
* **Employer Share:** Fixed 2% of fund salary (Maximum: ₱200.00 / month).

### Employee Formula (ScriptLite)

```javascript
// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)
let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;

// Cap salary basis to Pag-IBIG maximum compensation ceiling of ₱10,000
let base = Math.min(10000, salary);

// Employee rate: 1% if income <= ₱1,500, or 2% if income > ₱1,500 (max ₱200/mo)
let eeMonthly = base <= 1500 ? (base * 0.01) : (base * 0.02);

// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount
RateType === 'Daily' ? (eeMonthly / 4) : (CalculationType === 'Bimonthly' ? (eeMonthly / 2) : eeMonthly);
```

### Employer Formula (ScriptLite)

```javascript
// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)
let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;

// Cap salary basis to Pag-IBIG maximum compensation ceiling of ₱10,000
let base = Math.min(10000, salary);

// Employer counterpart rate is fixed at 2% of the salary basis (max ₱200/mo)
let erMonthly = base * 0.02;

// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount
RateType === 'Daily' ? (erMonthly / 4) : (CalculationType === 'Bimonthly' ? (erMonthly / 2) : erMonthly);
```

---

## 3. SSS Contribution (2025 Contribution Schedule)

* **Statutory Basis:** Republic Act No. 11199 (Social Security Act of 2018) & SSS Circular No. 2024-006 (effective January 2025).
* **Total Premium Rate:** 15.0% of the Monthly Salary Credit (MSC).
  * **Employee (EE) Share:** 5.0% (covers Regular SSS + WISP / MySSS Pension Booster).
  * **Employer (ER) Share:** 10.0% (covers Regular SSS + WISP / MySSS Pension Booster) + Employees' Compensation (EC).
* **Monthly Salary Credit (MSC) Range:**
  * **Minimum MSC:** ₱5,000.00 (applies to compensation below ₱5,250.00).
  * **Maximum MSC:** ₱35,000.00 (applies to compensation ₱34,750.00 and above).
  * **Bracket Step:** ₱500 increments, cleanly calculated via `Math.round(salary / 500) * 500`.
* **Employees' Compensation (EC) — 100% Employer Funded:**
  * ₱10.00 / month if MSC < ₱15,000.00.
  * ₱30.00 / month if MSC >= ₱15,000.00.

### Employee Formula (ScriptLite)

```javascript
// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)
let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;

// Map salary to 2025 MSC brackets (₱5,000 min, ₱35,000 max in ₱500 steps)
let msc = Math.min(35000, Math.max(5000, Math.round(salary / 500) * 500));

// Compute 5% employee monthly share (covers Regular SSS + WISP)
let eeMonthly = msc * 0.05;

// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount
RateType === 'Daily' ? (eeMonthly / 4) : (CalculationType === 'Bimonthly' ? (eeMonthly / 2) : eeMonthly);
```

### Employer Formula (ScriptLite)

```javascript
// Determine monthly salary (uses DailyFactor from System Registry if employee is daily-rated)
let salary = RateType === 'Daily' ? (Basic * DailyFactor) : Basic;

// Map salary to 2025 MSC brackets (₱5,000 min, ₱35,000 max in ₱500 steps)
let msc = Math.min(35000, Math.max(5000, Math.round(salary / 500) * 500));

// Determine EC (Employees' Compensation): ₱10 if MSC < ₱15,000; ₱30 if MSC >= ₱15,000
let ec = msc >= 15000 ? 30 : 10;

// Compute 10% employer share (covers Regular SSS + WISP) and add EC premium
let erMonthly = (msc * 0.10) + ec;

// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount
RateType === 'Daily' ? (erMonthly / 4) : (CalculationType === 'Bimonthly' ? (erMonthly / 2) : erMonthly);
```

---

## 4. BIR Withholding Tax (TRAIN Law)

* **Statutory Basis:** Republic Act No. 10963 (TRAIN Law), effective 2023 onwards.
* **Tax Base:** Based entirely on the `TaxableIncome` variable, which is automatically calculated by the system as `(Gross Pay - Total Statutory Employee Deductions)`.
* **Note:** For this calculation to be accurate, the **Withholding Tax** deduction type must have a lower priority (e.g., `Priority 4`) than SSS, PhilHealth, and Pag-IBIG.

### Employee Formula (ScriptLite)

```javascript
// Determine monthly taxable income (scale weekly [x4] or bimonthly [x2] cutoff to monthly equivalent)
let monthlyTaxable = RateType === 'Daily' ? (TaxableIncome * 4) : (CalculationType === 'Bimonthly' ? (TaxableIncome * 2) : TaxableIncome);

// Calculate monthly tax based on 2023+ BIR TRAIN Law graduated tax brackets
let tax = 0;
if (monthlyTaxable <= 20833.33) {
    tax = 0;
} else if (monthlyTaxable <= 33333.33) {
    tax = (monthlyTaxable - 20833.33) * 0.15;
} else if (monthlyTaxable <= 66666.67) {
    tax = 1875 + ((monthlyTaxable - 33333.33) * 0.20);
} else if (monthlyTaxable <= 166666.67) {
    tax = 8541.67 + ((monthlyTaxable - 66666.67) * 0.25);
} else if (monthlyTaxable <= 666666.67) {
    tax = 33541.67 + ((monthlyTaxable - 166666.67) * 0.30);
} else {
    tax = 183541.67 + ((monthlyTaxable - 666666.67) * 0.35);
}

// Split: / 4 for weekly daily rate, / 2 if bimonthly (semi-monthly), otherwise full monthly amount
RateType === 'Daily' ? (tax / 4) : (CalculationType === 'Bimonthly' ? (tax / 2) : tax);
```

---

## Sample Calculation Matrix (Monthly vs Bimonthly)

| Basic Salary | Statutory Agency | Monthly MSC / Base | EE Share (Monthly) | ER Share (Monthly) | EE Share (Bimonthly) | ER Share (Bimonthly) |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **₱4,000.00** | PhilHealth | ₱10,000.00 (floor) | ₱250.00 | ₱250.00 | ₱125.00 | ₱125.00 |
| | Pag-IBIG | ₱4,000.00 | ₱80.00 | ₱80.00 | ₱40.00 | ₱40.00 |
| | SSS | ₱5,000.00 (min MSC) | ₱250.00 | ₱510.00 (incl. ₱10 EC) | ₱125.00 | ₱255.00 |
| **₱15,000.00** | PhilHealth | ₱15,000.00 | ₱375.00 | ₱375.00 | ₱187.50 | ₱187.50 |
| | Pag-IBIG | ₱10,000.00 (cap) | ₱200.00 | ₱200.00 | ₱100.00 | ₱100.00 |
| | SSS | ₱15,000.00 | ₱750.00 | ₱1,530.00 (incl. ₱30 EC) | ₱375.00 | ₱765.00 |
| **₱25,000.00** | PhilHealth | ₱25,000.00 | ₱625.00 | ₱625.00 | ₱312.50 | ₱312.50 |
| | Pag-IBIG | ₱10,000.00 (cap) | ₱200.00 | ₱200.00 | ₱100.00 | ₱100.00 |
| | SSS | ₱25,000.00 | ₱1,250.00 | ₱2,530.00 (incl. ₱30 EC) | ₱625.00 | ₱1,265.00 |
| **₱35,000.00** | PhilHealth | ₱35,000.00 | ₱875.00 | ₱875.00 | ₱437.50 | ₱437.50 |
| | Pag-IBIG | ₱10,000.00 (cap) | ₱200.00 | ₱200.00 | ₱100.00 | ₱100.00 |
| | SSS | ₱35,000.00 (max MSC) | ₱1,750.00 | ₱3,530.00 (incl. ₱30 EC) | ₱875.00 | ₱1,765.00 |
| **₱60,000.00** | PhilHealth | ₱60,000.00 | ₱1,500.00 | ₱1,500.00 | ₱750.00 | ₱750.00 |
| | Pag-IBIG | ₱10,000.00 (cap) | ₱200.00 | ₱200.00 | ₱100.00 | ₱100.00 |
| | SSS | ₱35,000.00 (max MSC) | ₱1,750.00 | ₱3,530.00 (incl. ₱30 EC) | ₱875.00 | ₱1,765.00 |

---

## Configuration Tips

1. **Daily Rate Factor:** The formulas assume a standard 26-day working month factor (`Basic * 26`) for daily-paid workers. If your company operates on a 5-day work week (21.75 days) or 313 days factor (26.08 days), adjust `26` to your company's factor.
2. **Fixed Allowances:** If taxable/statutory cash allowances are included in the SSS or PhilHealth wage base per company policy, replace `Basic` with `(Basic + Allowance)`.
3. **Cutoff Exclusions:** If your company prefers to deduct statutory contributions entirely on one cutoff (e.g., end-of-month only) rather than splitting 50/50, you can exclude the deduction type from the 1st cutoff payroll run via **Payroll Record Exclusions**.
