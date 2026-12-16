<x-app-layout>
    <div id="pageDoc" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <h3 class="h5 mb-0">Review Employee Compensations</h3>
            <a href="/review" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Review Dashboard
            </a>
        </div>

        <div class="card-body p-4">
            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <input type="text" id="search" class="form-control" placeholder="Search by employee name, type, basic, notes...">
                </div>
                <div class="col-md-4">
                    <select id="status_filter" class="form-select">
                        <option value="PEND" selected>Pending Review (PEND)</option>
                        <option value="ACTV">Active (ACTV)</option>
                        <option value="REJC">Rejected (REJC)</option>
                        <option value="INAC">Inactive (INAC)</option>
                        <option value="">All Statuses</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="review-compensations-table">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Employee</th>
                            <th>Type</th>
                            <th class="text-end">Basic</th>
                            <th class="text-end">Allowance</th>
                            <th class="text-center">Benefits</th>
                            <th>Status</th>
                            <th>Submitted By</th>
                            <th>Date</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="list">
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted small" id="pagination-info"></div>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-secondary" id="prev-page" disabled>Previous</button>
                    <button class="btn btn-outline-secondary" id="next-page" disabled>Next</button>
                </div>
            </div>
        </div>
    </div>

    <script type="module">
        let currentPage = 1;
        const limit = 10;
        let totalCount = 0;

        const listEl = document.getElementById('list');
        const searchInput = document.getElementById('search');
        const statusFilter = document.getElementById('status_filter');
        const prevBtn = document.getElementById('prev-page');
        const nextBtn = document.getElementById('next-page');
        const paginationInfo = document.getElementById('pagination-info');

        function loadData() {
            listEl.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4">Loading...</td></tr>';

            const params = new URLSearchParams({
                page: currentPage,
                limit: limit,
                query: searchInput.value.trim(),
                status: statusFilter.value,
            });

            $_GET('/api/review/employee-compensations?' + params.toString()).then(reply => {
                if (reply.status <= 0) {
                    listEl.innerHTML = '<tr><td colspan="10" class="text-center text-danger py-4">Failed to load data.</td></tr>';
                    return;
                }

                const rows = reply.data.rows || [];
                totalCount = reply.data.total_count || 0;

                if (rows.length === 0) {
                    listEl.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4">No compensations pending review.</td></tr>';
                } else {
                    listEl.innerHTML = '';
                    rows.forEach(item => {
                        const tr = document.createElement('tr');
                        tr.className = 'cursor-pointer';
                        tr.onclick = (e) => {
                            const url = '/review/employee-compensation/' + item.id;
                            if (e.ctrlKey || e.metaKey) {
                                window.open(url, '_blank');
                            } else {
                                $url(url);
                            }
                        };

                        const statusBadge = item.status === 'ACTV'
                            ? '<span class="badge bg-success">ACTV</span>'
                            : (item.status === 'PEND'
                                ? '<span class="badge bg-warning text-dark">PEND</span>'
                                : (item.status === 'REJC'
                                    ? '<span class="badge bg-danger">REJC</span>'
                                    : '<span class="badge bg-secondary">' + item.status + '</span>'));

                        const empName = item.employee
                            ? (item.employee.firstname + ' ' + (item.employee.lastname || '')).trim()
                            : 'Employee #' + item.employee_id;

                        const benefits = [];
                        if (item.deduction_types && item.deduction_types.length > 0) {
                            item.deduction_types.forEach(dt => benefits.push(dt.name));
                        } else {
                            if (item.overtime) benefits.push('OT');
                            if (item.thirteenth_month) benefits.push('13th');
                            if (item.sss) benefits.push('SSS');
                            if (item.philhealth) benefits.push('PH');
                            if (item.pagibig) benefits.push('HDMF');
                        }

                        const basicFormatted = parseFloat(item.basic || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                        const allowanceFormatted = item.allowance !== null && item.allowance !== undefined
                            ? parseFloat(item.allowance).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})
                            : '-';

                        const submittedBy = item.creator ? item.creator.name : 'System';
                        const dateFormatted = item.created_at ? new Date(item.created_at).toLocaleDateString() : '-';

                        tr.innerHTML = `
                            <td>${item.id}</td>
                            <td class="fw-semibold">${empName}</td>
                            <td><span class="badge bg-info text-dark">${item.type}</span></td>
                            <td class="text-end fw-semibold text-primary">${basicFormatted}</td>
                            <td class="text-end">${allowanceFormatted}</td>
                            <td class="text-center"><span class="small text-muted">${benefits.join(', ') || 'None'}</span></td>
                            <td>${statusBadge}</td>
                            <td>${submittedBy}</td>
                            <td>${dateFormatted}</td>
                            <td class="text-center" onclick="event.stopPropagation();">
                                <a href="/review/employee-compensation/${item.id}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> Review
                                </a>
                            </td>
                        `;
                        listEl.appendChild(tr);
                    });
                }

                updatePagination();
            }).catch(err => {
                listEl.innerHTML = '<tr><td colspan="10" class="text-center text-danger py-4">Error loading data.</td></tr>';
            });
        }

        function updatePagination() {
            const start = totalCount === 0 ? 0 : (currentPage - 1) * limit + 1;
            const end = Math.min(currentPage * limit, totalCount);
            paginationInfo.textContent = `Showing ${start} to ${end} of ${totalCount} records`;

            prevBtn.disabled = currentPage <= 1;
            nextBtn.disabled = currentPage * limit >= totalCount;
        }

        prevBtn.onclick = () => {
            if (currentPage > 1) {
                currentPage--;
                loadData();
            }
        };

        nextBtn.onclick = () => {
            if (currentPage * limit < totalCount) {
                currentPage++;
                loadData();
            }
        };

        let searchTimeout;
        searchInput.oninput = () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentPage = 1;
                loadData();
            }, 300);
        };

        statusFilter.onchange = () => {
            currentPage = 1;
            loadData();
        };

        loadData();
    </script>
</x-app-layout>
