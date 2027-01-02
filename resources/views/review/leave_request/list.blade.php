<x-app-layout>
    <div id="pageDoc" class="card shadow-sm border-0 m-4">
        <div class="card-header bg-body py-3 d-flex align-items-center justify-content-between">
            <h3 class="h5 mb-0">Review Leave Applications</h3>
            <a href="/review" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Review Dashboard
            </a>
        </div>

        <div class="card-body p-4">
            <div class="row g-3 mb-4">
                <div class="col-md-7">
                    <input type="text" id="search" class="form-control" placeholder="Search by employee name, leave type, or reason...">
                </div>
                <div class="col-md-5">
                    <select id="status_filter" class="form-select">
                        <option value="PENDING_ADMIN" selected>Pending Admin Review</option>
                        <option value="ALL_PENDING">All Pending (Supervisor + Admin)</option>
                        <option value="PENDING_SUPERVISOR">Pending Supervisor (Can Override)</option>
                        <option value="APPROVED">Approved (Ready to Actualize)</option>
                        <option value="ACTUALIZED">Done (Actualized)</option>
                        <option value="REJECTED">Rejected</option>
                        <option value="">All Statuses</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="review-leaves-table">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>Date Range</th>
                            <th class="text-center">Days</th>
                            <th>Supervisor Review</th>
                            <th>Status</th>
                            <th>Submitted Date</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="list">
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Loading leave applications...</td>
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

        function getStatusBadge(status) {
            switch (status) {
                case 'PENDING_SUPERVISOR':
                    return '<span class="badge bg-warning text-dark border border-warning">Pending Supervisor</span>';
                case 'PENDING_ADMIN':
                    return '<span class="badge bg-info text-dark border border-info">Pending Admin</span>';
                case 'APPROVED':
                    return '<span class="badge bg-primary">Approved</span>';
                case 'ACTUALIZED':
                    return '<span class="badge bg-success">Done (Actualized)</span>';
                case 'REJECTED':
                    return '<span class="badge bg-danger">Rejected</span>';
                default:
                    return `<span class="badge bg-secondary">${status}</span>`;
            }
        }

        function loadRows(page = 1) {
            currentPage = page;
            const query = document.getElementById('search').value.trim();
            const status = document.getElementById('status_filter').value;

            const tbody = document.getElementById('list');
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Loading leave applications...</td></tr>';

            $_GET('/api/review/leave-requests', {
                page: currentPage,
                limit: limit,
                query: query,
                status: status
            }).then(reply => {
                if (reply.status <= 0) {
                    $ui.showError(reply);
                    return;
                }

                const rows = reply.data.rows || [];
                const total = reply.data.total_count || 0;

                if (rows.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No leave applications found.</td></tr>';
                    document.getElementById('pagination-info').innerText = 'Showing 0 of 0';
                    document.getElementById('prev-page').disabled = true;
                    document.getElementById('next-page').disabled = true;
                    return;
                }

                let html = '';
                rows.forEach(item => {
                    const empName = item.employee ? `${item.employee.firstname} ${item.employee.lastname}` : 'N/A';
                    const supervisorName = item.supervisor ? item.supervisor.firstname + ' ' + item.supervisor.lastname : '-';
                    const leaveTypeName = item.leave_type ? item.leave_type.name : 'Leave';
                    const submitted = item.created_at ? new Date(item.created_at).toLocaleDateString() : '-';
                    
                    const startDate = item.start_date ? new Date(item.start_date).toLocaleDateString() : '-';
                    const endDate = item.end_date ? new Date(item.end_date).toLocaleDateString() : '-';

                    html += `
                        <tr>
                            <td>#${item.id}</td>
                            <td>
                                <div class="fw-bold">${empName}</div>
                            </td>
                            <td>
                                <div>${leaveTypeName}</div>
                                <small class="text-secondary">${item.leave_type?.is_paid ? 'Paid' : 'Unpaid'}</small>
                            </td>
                            <td>${startDate} &mdash; ${endDate}</td>
                            <td class="text-center fw-bold">${parseFloat(item.days)}</td>
                            <td>
                                <small class="text-secondary">${supervisorName}</small>
                            </td>
                            <td>${getStatusBadge(item.status)}</td>
                            <td><small class="text-secondary">${submitted}</small></td>
                            <td class="text-center">
                                <a href="/review/leave-request/${item.id}" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye me-1"></i> Review
                                </a>
                            </td>
                        </tr>
                    `;
                });

                tbody.innerHTML = html;

                const startIdx = (currentPage - 1) * limit + 1;
                const endIdx = Math.min(currentPage * limit, total);
                document.getElementById('pagination-info').innerText = `Showing ${startIdx} to ${endIdx} of ${total} records`;

                document.getElementById('prev-page').disabled = (currentPage <= 1);
                document.getElementById('next-page').disabled = (endIdx >= total);
            }).catch(err => {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Failed to load leave applications.</td></tr>';
            });
        }

        document.getElementById('search').addEventListener('input', () => {
            loadRows(1);
        });

        document.getElementById('status_filter').addEventListener('change', () => {
            loadRows(1);
        });

        document.getElementById('prev-page').addEventListener('click', () => {
            if (currentPage > 1) {
                loadRows(currentPage - 1);
            }
        });

        document.getElementById('next-page').addEventListener('click', () => {
            loadRows(currentPage + 1);
        });

        loadRows(1);
    </script>
</x-app-layout>
