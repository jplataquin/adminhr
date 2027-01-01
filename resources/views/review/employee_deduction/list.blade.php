<x-app-layout>
    <div id="pageDoc" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <h3 class="h5 mb-0">Review Employee Deductions</h3>
            <a href="/review" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Review Dashboard
            </a>
        </div>

        <div class="card-body p-4">
            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <input type="text" id="search" class="form-control" placeholder="Search by employee name, deduction type, description...">
                </div>
                <div class="col-md-4">
                    <select id="status_filter" class="form-select">
                        <option value="Pending" selected>Pending Review (Pending)</option>
                        <option value="Active">Active (Active)</option>
                        <option value="Rejected">Rejected (Rejected)</option>
                        <option value="Inactive">Inactive (Inactive)</option>
                        <option value="">All Statuses</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="review-deductions-table">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Employee</th>
                            <th>Deduction Type</th>
                            <th class="text-end">EE Share</th>
                            <th class="text-end">ER Share</th>
                            <th class="text-end">Total Amount</th>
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

            $_GET('/api/review/employee-deductions?' + params.toString()).then(reply => {
                if (reply.status <= 0) {
                    listEl.innerHTML = '<tr><td colspan="10" class="text-center text-danger py-4">Failed to load data.</td></tr>';
                    return;
                }

                const rows = reply.data.rows || [];
                totalCount = reply.data.total_count || 0;

                if (rows.length === 0) {
                    listEl.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4">No deductions pending review.</td></tr>';
                } else {
                    listEl.innerHTML = '';
                    rows.forEach(item => {
                        const tr = document.createElement('tr');
                        tr.className = 'cursor-pointer';
                        tr.onclick = (e) => {
                            const url = '/review/employee-deduction/' + item.id;
                            if (e.ctrlKey || e.metaKey) {
                                window.open(url, '_blank');
                            } else {
                                $url(url);
                            }
                        };

                        const statusBadge = item.status === 'Active'
                            ? '<span class="badge bg-success">Active</span>'
                            : (item.status === 'Pending'
                                ? '<span class="badge bg-warning text-dark">Pending</span>'
                                : (item.status === 'Rejected'
                                    ? '<span class="badge bg-danger">Rejected</span>'
                                    : '<span class="badge bg-secondary">' + item.status + '</span>'));

                        const empName = item.employee
                            ? (item.employee.firstname + ' ' + (item.employee.lastname || '')).trim()
                            : 'Employee #' + item.employee_id;

                        const eeShare = parseFloat(item.amount_employee || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        const erShare = parseFloat(item.amount_employer || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        const totalAmount = (parseFloat(item.amount_employee || 0) + parseFloat(item.amount_employer || 0)).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                        const eeBadge = item.auto_calculate_employee_share ? ' <span class="badge bg-secondary ms-1 small">Auto</span>' : '';
                        const erBadge = item.auto_calculate_employer_share ? ' <span class="badge bg-secondary ms-1 small">Auto</span>' : '';

                        const submittedBy = item.creator ? item.creator.name : '-';
                        const dateStr = item.created_at ? new Date(item.created_at).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }) : '-';

                        tr.innerHTML = `
                            <td>${item.id}</td>
                            <td class="fw-semibold">${empName}</td>
                            <td><span class="badge bg-info text-dark">${item.type}</span></td>
                            <td class="text-end font-mono text-danger">₱ ${eeShare}${eeBadge}</td>
                            <td class="text-end font-mono text-primary">₱ ${erShare}${erBadge}</td>
                            <td class="text-end font-mono fw-bold">₱ ${totalAmount}</td>
                            <td>${statusBadge}</td>
                            <td>${submittedBy}</td>
                            <td class="text-muted small">${dateStr}</td>
                            <td class="text-center">
                                <a href="/review/employee-deduction/${item.id}" class="btn btn-outline-primary btn-sm py-0 px-2">Review</a>
                            </td>
                        `;
                        listEl.appendChild(tr);
                    });
                }

                updatePagination();
            }).catch(err => {
                listEl.innerHTML = '<tr><td colspan="10" class="text-center text-danger py-4">An error occurred while loading deductions.</td></tr>';
            });
        }

        function updatePagination() {
            const totalPages = Math.ceil(totalCount / limit);
            if (totalCount === 0) {
                paginationInfo.textContent = 'Showing 0 of 0 entries';
                prevBtn.disabled = true;
                nextBtn.disabled = true;
                return;
            }

            const from = (currentPage - 1) * limit + 1;
            const to = Math.min(currentPage * limit, totalCount);
            paginationInfo.textContent = `Showing ${from} to ${to} of ${totalCount} entries`;

            prevBtn.disabled = currentPage <= 1;
            nextBtn.disabled = currentPage >= totalPages;
        }

        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                loadData();
            }
        });

        nextBtn.addEventListener('click', () => {
            currentPage++;
            loadData();
        });

        let searchTimeout = null;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentPage = 1;
                loadData();
            }, 300);
        });

        statusFilter.addEventListener('change', () => {
            currentPage = 1;
            loadData();
        });

        loadData();
    </script>
</x-app-layout>
