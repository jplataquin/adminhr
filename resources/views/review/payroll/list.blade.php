<x-app-layout>
    <div id="pageDoc" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <h3 class="h5 mb-0">Review Payroll Records</h3>
            <a href="/review" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Review Dashboard
            </a>
        </div>

        <div class="card-body p-4">
            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <input type="text" id="search" class="form-control" placeholder="Search by payroll ID, pay type, rate type, employment status, or submitted by...">
                </div>
                <div class="col-md-4">
                    <select id="status_filter" class="form-select">
                        <option value="Pending" selected>Pending Review (Pending)</option>
                        <option value="Approved">Approved (Approved)</option>
                        <option value="Rejected">Rejected (Rejected)</option>
                        <option value="">All Statuses</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap" id="review-payrolls-table" style="width: max-content; min-width: 100%;">
                    <thead class="table-dark text-nowrap">
                        <tr>
                            <th>ID</th>
                            <th>Pay Type</th>
                            <th>Rate Type</th>
                            <th>Period</th>
                            <th>Employment Status</th>
                            <th class="text-center">Entries</th>
                            <th class="text-end">Total Gross</th>
                            <th class="text-end">Total Deductions</th>
                            <th class="text-end">Total Net Pay</th>
                            <th>Status</th>
                            <th>Submitted By</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="list">
                        <tr>
                            <td colspan="12" class="text-center text-muted py-4">Loading...</td>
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
            listEl.innerHTML = '<tr><td colspan="12" class="text-center text-muted py-4">Loading...</td></tr>';

            const params = new URLSearchParams({
                page: currentPage,
                limit: limit,
                query: searchInput.value.trim(),
                status: statusFilter.value,
            });

            $_GET('/api/review/payrolls?' + params.toString()).then(reply => {
                if (reply.status <= 0) {
                    listEl.innerHTML = '<tr><td colspan="12" class="text-center text-danger py-4">Failed to load data.</td></tr>';
                    return;
                }

                const rows = reply.data.rows || [];
                totalCount = reply.data.total_count || 0;

                if (rows.length === 0) {
                    listEl.innerHTML = '<tr><td colspan="12" class="text-center text-muted py-4">No payroll records matching criteria.</td></tr>';
                } else {
                    listEl.innerHTML = '';
                    rows.forEach(item => {
                        const tr = document.createElement('tr');
                        tr.className = 'cursor-pointer text-nowrap';
                        tr.onclick = (e) => {
                            const url = '/review/payroll/' + item.id;
                            if (e.ctrlKey || e.metaKey) {
                                window.open(url, '_blank');
                            } else {
                                $url(url);
                            }
                        };

                        const statusBadge = item.status === 'Approved'
                            ? '<span class="badge bg-success">Approved</span>'
                            : (item.status === 'Rejected'
                                ? '<span class="badge bg-danger">Rejected</span>'
                                : (item.status === 'DRAFT'
                                    ? '<span class="badge bg-secondary">Draft</span>'
                                    : '<span class="badge bg-warning text-dark">Pending</span>'));

                        tr.innerHTML = `
                            <td><strong>#${item.id}</strong></td>
                            <td><span class="badge bg-primary-subtle text-primary border border-primary">${item.pay_type}</span></td>
                            <td>${item.rate_type}</td>
                            <td class="small">${item.period}</td>
                            <td><span class="badge bg-secondary">${item.employment_status}</span></td>
                            <td class="text-center"><span class="badge bg-info text-dark">${item.entries_count}</span></td>
                            <td class="text-end font-mono text-muted small">${item.total_gross_fmt}</td>
                            <td class="text-end font-mono text-deduction small">${item.total_deductions_fmt}</td>
                            <td class="text-end font-mono fw-bold text-success">${item.total_net_fmt}</td>
                            <td>${statusBadge}</td>
                            <td class="small text-muted">${item.created_by_name}</td>
                            <td class="text-center" onclick="event.stopPropagation();">
                                <a href="/review/payroll/${item.id}" class="btn btn-sm btn-outline-primary py-1 px-3">
                                    <i class="bi bi-shield-check me-1"></i> Review
                                </a>
                            </td>
                        `;
                        listEl.appendChild(tr);
                    });
                }

                updatePagination();
            }).catch(err => {
                listEl.innerHTML = '<tr><td colspan="12" class="text-center text-danger py-4">An error occurred while loading payroll records.</td></tr>';
            });
        }

        function updatePagination() {
            const totalPages = Math.ceil(totalCount / limit) || 1;
            const start = totalCount === 0 ? 0 : (currentPage - 1) * limit + 1;
            const end = Math.min(currentPage * limit, totalCount);

            paginationInfo.textContent = `Showing ${start} to ${end} of ${totalCount} entries`;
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

        let searchTimeout;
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
