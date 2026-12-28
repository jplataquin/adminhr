<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>Employee Masterlist - {{ $now->format('Y-m-d') }}</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <style>
            *, *::before, *::after {
                box-sizing: border-box;
            }

            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                font-size: 11px;
                line-height: 1.4;
                color: #212529;
                background-color: #f4f6f9;
                margin: 0;
                padding: 20px;
            }

            .no-print {
                margin-bottom: 20px;
            }

            .toolbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 12px;
                max-width: 1200px;
                margin: 0 auto 16px auto;
                padding: 12px 18px;
                background-color: #ffffff;
                border: 1px solid #dee2e6;
                border-radius: 6px;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            }

            .name-format-group {
                display: inline-flex;
                align-items: center;
                gap: 14px;
                font-size: 12px;
            }

            .name-format-title {
                font-weight: 600;
                color: #495057;
            }

            .radio-label {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                cursor: pointer;
                font-size: 12px;
                color: #212529;
                user-select: none;
            }

            .radio-label input[type="radio"] {
                cursor: pointer;
                margin: 0;
            }

            .toolbar-actions {
                display: flex;
                gap: 8px;
            }

            .btn {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 6px 14px;
                font-size: 13px;
                font-weight: 500;
                border-radius: 4px;
                border: 1px solid transparent;
                cursor: pointer;
                text-decoration: none;
                transition: background-color 0.15s ease-in-out;
            }

            .btn-primary {
                background-color: #0d6efd;
                color: #ffffff;
                border-color: #0d6efd;
            }

            .btn-primary:hover {
                background-color: #0b5ed7;
            }

            .btn-secondary {
                background-color: #6c757d;
                color: #ffffff;
                border-color: #6c757d;
            }

            .btn-secondary:hover {
                background-color: #5c636a;
            }

            .print-container {
                max-width: 1200px;
                margin: 0 auto;
                background-color: #ffffff;
                padding: 30px;
                border: 1px solid #dee2e6;
                border-radius: 6px;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            }

            .report-header {
                border-bottom: 2px solid #212529;
                padding-bottom: 14px;
                margin-bottom: 24px;
            }

            .report-title-row {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 10px;
            }

            .report-title {
                font-size: 22px;
                font-weight: 700;
                margin: 0;
                color: #1a1e21;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .report-meta {
                text-align: right;
                font-size: 11px;
                color: #555555;
            }

            .filters-section {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
                font-size: 11px;
                margin-top: 8px;
                padding: 8px 12px;
                background-color: #f8f9fa;
                border: 1px solid #e9ecef;
                border-radius: 4px;
            }

            .filter-label {
                font-weight: 600;
                color: #495057;
                margin-right: 4px;
            }

            .filter-chip {
                display: inline-block;
                padding: 2px 8px;
                background-color: #e7f1ff;
                color: #0d6efd;
                border: 1px solid #b6d4fe;
                border-radius: 3px;
                font-size: 11px;
            }

            .division-group {
                margin-bottom: 28px;
                page-break-inside: auto;
            }

            .division-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 8px 12px;
                background-color: #e9ecef;
                border-left: 4px solid #0d6efd;
                margin-bottom: 14px;
            }

            .division-title {
                font-size: 15px;
                font-weight: 700;
                margin: 0;
                color: #212529;
            }

            .division-count {
                font-size: 11px;
                font-weight: 600;
                color: #495057;
            }

            .department-group {
                margin-bottom: 18px;
                padding-left: 8px;
                page-break-inside: avoid;
            }

            .department-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 4px 8px;
                background-color: #f1f3f5;
                border-left: 3px solid #6c757d;
                margin-bottom: 8px;
            }

            .department-title {
                font-size: 13px;
                font-weight: 600;
                margin: 0;
                color: #343a40;
            }

            .department-count {
                font-size: 11px;
                color: #6c757d;
            }

            .table-wrapper {
                width: 100%;
                overflow-x: auto;
                margin-bottom: 8px;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                font-size: 10.5px;
            }

            table, th, td {
                border: 1px solid #ced4da;
            }

            th {
                background-color: #f8f9fa;
                font-weight: 600;
                text-align: left;
                padding: 6px 8px;
                color: #212529;
            }

            td {
                padding: 5px 8px;
                vertical-align: middle;
            }

            tr:nth-child(even) td {
                background-color: #fafbfc;
            }

            .text-center {
                text-align: center;
            }

            .text-right {
                text-align: right;
            }

            .font-mono {
                font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            }

            .font-bold {
                font-weight: 600;
            }

            .badge {
                display: inline-block;
                padding: 2px 6px;
                font-size: 10px;
                font-weight: 600;
                border-radius: 3px;
                text-align: center;
            }

            .badge-status {
                background-color: #e9ecef;
                color: #495057;
            }

            .empty-state {
                text-align: center;
                padding: 40px 20px;
                color: #6c757d;
                font-size: 14px;
                background-color: #f8f9fa;
                border: 1px dashed #dee2e6;
                border-radius: 4px;
            }

            .report-footer {
                margin-top: 24px;
                padding-top: 10px;
                border-top: 1px solid #dee2e6;
                display: flex;
                justify-content: space-between;
                font-size: 10px;
                color: #6c757d;
            }

            @media print {
                @page {
                    size: landscape;
                    margin: 0.35in;
                }

                body {
                    background: none !important;
                    padding: 0 !important;
                    margin: 0 !important;
                    font-size: 9.5pt;
                    color: #000000;
                }

                .no-print {
                    display: none !important;
                }

                .print-container {
                    max-width: 100% !important;
                    border: none !important;
                    box-shadow: none !important;
                    padding: 0 !important;
                    border-radius: 0 !important;
                }

                .division-group {
                    page-break-inside: auto;
                    margin-bottom: 20px;
                }

                .department-group {
                    page-break-inside: avoid;
                    margin-bottom: 14px;
                    padding-left: 0;
                }

                table {
                    width: 100%;
                    page-break-inside: auto;
                    border-collapse: collapse;
                }

                table, th, td {
                    border: 1px solid #000000 !important;
                }

                th {
                    background-color: #e9ecef !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                tr:nth-child(even) td {
                    background-color: #f9f9f9 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                tr {
                    page-break-inside: avoid;
                    page-break-after: auto;
                }

                thead {
                    display: table-header-group;
                }

                .division-header {
                    background-color: #e9ecef !important;
                    border-left: 4px solid #000000 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                .department-header {
                    background-color: #f8f9fa !important;
                    border-left: 3px solid #666666 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
            }
        </style>
    </head>
    <body>
        <div class="no-print">
            <div class="toolbar">
                <div>
                    <strong>Print Preview</strong> &mdash; {{ $totalCount }} {{ Str::plural('employee', $totalCount) }}
                </div>
                <div class="name-format-group">
                    <span class="name-format-title">Name Format:</span>
                    <label class="radio-label">
                        <input type="radio" name="name_format" value="lname_first" id="nameFormatLname" {{ ($name_format ?? 'fname_first') === 'lname_first' ? 'checked' : '' }}>
                        Lname, Fname Mname
                    </label>
                    <label class="radio-label">
                        <input type="radio" name="name_format" value="fname_first" id="nameFormatFname" {{ ($name_format ?? 'fname_first') !== 'lname_first' ? 'checked' : '' }}>
                        Fname Mname Lname
                    </label>
                </div>
                <div class="toolbar-actions">
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="bi bi-printer"></i> Print
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="window.close()">
                        Close
                    </button>
                </div>
            </div>
        </div>

        <div class="print-container">
            <div class="report-header">
                <div class="report-title-row">
                    <div>
                        <h1 class="report-title">Employee Masterlist</h1>
                    </div>
                    <div class="report-meta">
                        <div><strong>Date:</strong> {{ $now->format('F d, Y h:i A') }}</div>
                        <div><strong>Total Records:</strong> {{ number_format($totalCount) }}</div>
                    </div>
                </div>

                <div class="filters-section">
                    <span class="filter-label">Applied Filters:</span>
                    @if(!empty($appliedFilters))
                        @foreach($appliedFilters as $filterKey => $filterVal)
                            <span class="filter-chip"><strong>{{ $filterKey }}:</strong> {{ $filterVal }}</span>
                        @endforeach
                    @else
                        <span>All Employees (No filters applied)</span>
                    @endif
                </div>
            </div>

            @if(empty($divisions))
                <div class="empty-state">
                    <p>No employees found matching the current applied filters.</p>
                </div>
            @else
                <div class="report-body">
                    @foreach($divisions as $divisionName => $departments)
                        @php
                            $divTotal = 0;
                            foreach($departments as $deptEmps) {
                                $divTotal += count($deptEmps);
                            }
                        @endphp
                        <div class="division-group">
                            <div class="division-header">
                                <h2 class="division-title">Division: {{ $divisionName }}</h2>
                                <span class="division-count">{{ $divTotal }} {{ Str::plural('employee', $divTotal) }}</span>
                            </div>

                            <div class="division-departments">
                                @foreach($departments as $departmentName => $deptEmployees)
                                    <div class="department-group">
                                        <div class="department-header">
                                            <h3 class="department-title">Department: {{ $departmentName }}</h3>
                                            <span class="department-count">{{ count($deptEmployees) }} {{ Str::plural('employee', count($deptEmployees)) }}</span>
                                        </div>

                                        <div class="table-wrapper">
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th class="text-center" style="width: 40px;">#</th>
                                                        <th class="text-center" style="width: 75px;">ID</th>
                                                        <th>Name</th>
                                                        <th>Position</th>
                                                        <th class="text-center" style="width: 100px;">Leave Credits</th>
                                                        <th class="text-center" style="width: 125px;">Employment Status</th>
                                                        <th class="text-center" style="width: 100px;">Duty Status</th>
                                                        <th class="text-center" style="width: 95px;">Start Date</th>
                                                        <th class="text-center" style="width: 95px;">End Date</th>
                                                        <th class="text-center" style="width: 130px;">Tenure</th>
                                                        <th style="width: 120px;">Contact No.</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($deptEmployees as $idx => $emp)
                                                        @php
                                                            $tenure = $emp->getTenureFormatted($now);
                                                            $displayName = (($name_format ?? 'fname_first') === 'lname_first')
                                                                ? $emp->formatNameLnameFirst()
                                                                : $emp->formatNameFnameFirst();
                                                        @endphp
                                                        <tr data-emp-id="{{ $emp->id }}"
                                                            data-prefix="{{ $emp->prefix }}"
                                                            data-firstname="{{ $emp->firstname }}"
                                                            data-middlename="{{ $emp->middlename }}"
                                                            data-lastname="{{ $emp->lastname }}"
                                                            data-suffix="{{ $emp->suffix }}">
                                                            <td class="text-center row-idx">{{ $idx + 1 }}</td>
                                                            <td class="text-center font-mono">{{ str_pad($emp->id, 6, '0', STR_PAD_LEFT) }}</td>
                                                            <td class="font-bold emp-name-cell">{{ $displayName }}</td>
                                                            <td>{{ $emp->position?->name ?? '-' }}</td>
                                                            <td class="text-center">{{ $emp->yearly_leave_credits !== null ? (float) $emp->yearly_leave_credits : '-' }}</td>
                                                            <td class="text-center">
                                                                <span class="badge badge-status">
                                                                    {{ $employment_status_options[$emp->employment_status] ?? $emp->employment_status }}
                                                                </span>
                                                            </td>
                                                            <td class="text-center">
                                                                {{ $duty_status_options[$emp->duty_status] ?? $emp->duty_status }}
                                                            </td>
                                                            <td class="text-center">{{ $emp->employment_start_date ?? '-' }}</td>
                                                            <td class="text-center">{{ $emp->employment_end_date ?? '-' }}</td>
                                                            <td class="text-center">
                                                                {{ $tenure ?? '-' }}
                                                            </td>
                                                            <td>{{ $emp->mobile_no ?: ($emp->emergency_contact_no ?: '-') }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="report-footer">
                <div>AdminHR Employee Management System</div>
                <div>Page generated on {{ $now->format('F d, Y h:i A') }}</div>
            </div>
        </div>

        <script>
            (function() {
                const radioLname = document.getElementById('nameFormatLname');
                const radioFname = document.getElementById('nameFormatFname');

                function formatLnameFirst(prefix, firstname, middlename, lastname, suffix) {
                    prefix = (prefix || '').trim();
                    lastname = (lastname || '').trim();
                    firstname = (firstname || '').trim();
                    middlename = (middlename || '').trim();
                    suffix = (suffix || '').trim();

                    if (lastname) {
                        const lastPart = [prefix, lastname].filter(Boolean).join(' ').trim();
                        const firstPart = [firstname, middlename, suffix].filter(Boolean).join(' ').trim();
                        if (firstPart) {
                            return `${lastPart}, ${firstPart}`;
                        }
                        return lastPart;
                    }
                    return [prefix, firstname, middlename, suffix].filter(Boolean).join(' ').trim();
                }

                function formatFnameFirst(prefix, firstname, middlename, lastname, suffix) {
                    prefix = (prefix || '').trim();
                    firstname = (firstname || '').trim();
                    middlename = (middlename || '').trim();
                    lastname = (lastname || '').trim();
                    suffix = (suffix || '').trim();

                    return [prefix, firstname, middlename, lastname, suffix].filter(Boolean).join(' ').trim();
                }

                function updateNameFormat(format) {
                    const isLname = (format === 'lname_first');

                    const tables = document.querySelectorAll('.table-wrapper table');
                    tables.forEach(table => {
                        const tbody = table.querySelector('tbody');
                        if (!tbody) return;

                        const rows = Array.from(tbody.querySelectorAll('tr[data-emp-id]'));
                        if (rows.length === 0) return;

                        rows.forEach(row => {
                            const prefix = row.getAttribute('data-prefix') || '';
                            const firstname = row.getAttribute('data-firstname') || '';
                            const middlename = row.getAttribute('data-middlename') || '';
                            const lastname = row.getAttribute('data-lastname') || '';
                            const suffix = row.getAttribute('data-suffix') || '';

                            const formattedName = isLname
                                ? formatLnameFirst(prefix, firstname, middlename, lastname, suffix)
                                : formatFnameFirst(prefix, firstname, middlename, lastname, suffix);

                            const nameCell = row.querySelector('.emp-name-cell');
                            if (nameCell) {
                                nameCell.textContent = formattedName;
                            }
                        });

                        rows.sort((a, b) => {
                            const aFirst = (a.getAttribute('data-firstname') || '').trim();
                            const bFirst = (b.getAttribute('data-firstname') || '').trim();
                            const aMid = (a.getAttribute('data-middlename') || '').trim();
                            const bMid = (b.getAttribute('data-middlename') || '').trim();
                            const aLast = (a.getAttribute('data-lastname') || '').trim();
                            const bLast = (b.getAttribute('data-lastname') || '').trim();

                            if (isLname) {
                                // Ignore prefix and suffix in ordering
                                let cmp = aLast.localeCompare(bLast, undefined, { sensitivity: 'base' });
                                if (cmp !== 0) return cmp;
                                cmp = aFirst.localeCompare(bFirst, undefined, { sensitivity: 'base' });
                                if (cmp !== 0) return cmp;
                                cmp = aMid.localeCompare(bMid, undefined, { sensitivity: 'base' });
                                if (cmp !== 0) return cmp;
                            } else {
                                // Ignore prefix and suffix in ordering
                                let cmp = aFirst.localeCompare(bFirst, undefined, { sensitivity: 'base' });
                                if (cmp !== 0) return cmp;
                                cmp = aMid.localeCompare(bMid, undefined, { sensitivity: 'base' });
                                if (cmp !== 0) return cmp;
                                cmp = aLast.localeCompare(bLast, undefined, { sensitivity: 'base' });
                                if (cmp !== 0) return cmp;
                            }

                            // Tie-breakers
                            const aSuffix = (a.getAttribute('data-suffix') || '').trim();
                            const bSuffix = (b.getAttribute('data-suffix') || '').trim();
                            let cmp = aSuffix.localeCompare(bSuffix, undefined, { sensitivity: 'base' });
                            if (cmp !== 0) return cmp;

                            const aPrefix = (a.getAttribute('data-prefix') || '').trim();
                            const bPrefix = (b.getAttribute('data-prefix') || '').trim();
                            cmp = aPrefix.localeCompare(bPrefix, undefined, { sensitivity: 'base' });
                            if (cmp !== 0) return cmp;

                            const aId = parseInt(a.getAttribute('data-emp-id') || '0', 10);
                            const bId = parseInt(b.getAttribute('data-emp-id') || '0', 10);
                            return aId - bId;
                        });

                        rows.forEach((row, idx) => {
                            const idxCell = row.querySelector('.row-idx');
                            if (idxCell) {
                                idxCell.textContent = (idx + 1).toString();
                            }
                            tbody.appendChild(row);
                        });
                    });

                    try {
                        const url = new URL(window.location.href);
                        url.searchParams.set('name_format', format);
                        window.history.replaceState({}, '', url.toString());
                    } catch (e) {
                        // Safe fallback
                    }
                }

                if (radioLname && radioFname) {
                    radioLname.addEventListener('change', function() {
                        if (this.checked) {
                            updateNameFormat('lname_first');
                        }
                    });
                    radioFname.addEventListener('change', function() {
                        if (this.checked) {
                            updateNameFormat('fname_first');
                        }
                    });
                }
            })();
        </script>
    </body>
</html>
