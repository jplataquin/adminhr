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
                <div class="col-md-12">
                    <input type="text" id="search" class="form-control" placeholder="Search by employee name...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="review-deductions-table">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Employee Name</th>
                            <th>Position</th>
                            <th>Department / Division</th>
                            <th class="text-center">Pending Deductions</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="list">
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Loading...</td>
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
        const prevBtn = document.getElementById('prev-page');
        const nextBtn = document.getElementById('next-page');
        const paginationInfo = document.getElementById('pagination-info');

        function loadData() {
            listEl.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Loading...</td></tr>';

            const params = new URLSearchParams({
                page: currentPage,
                limit: limit,
                query: searchInput.value.trim(),
            });

            $_GET('/api/review/employee-deductions?' + params.toString()).then(reply => {
                if (reply.status <= 0) {
                    listEl.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Failed to load data.</td></tr>';
                    return;
                }

                const rows = reply.data.rows || [];
                totalCount = reply.data.total_count || 0;

                if (rows.length === 0) {
                    listEl.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No employees with pending deductions.</td></tr>';
                } else {
                    listEl.innerHTML = '';
                    rows.forEach((emp, index) => {
                        const tr = document.createElement('tr');
                        tr.className = 'cursor-pointer';
                        tr.onclick = (e) => {
                            const url = '/review/employee-deduction/' + emp.id;
                            if (e.ctrlKey || e.metaKey) {
                                window.open(url, '_blank');
                            } else {
                                $url(url);
                            }
                        };

                        const empName = (emp.firstname + ' ' + (emp.lastname || '')).trim();
                        const position = emp.position ? emp.position.name : '-';
                        const dept = emp.department ? emp.department.name : '-';
                        const division = (emp.department && emp.department.division) ? ' (' + emp.department.division.name + ')' : '';
                        const pendingCount = emp.pending_count || 0;

                        tr.innerHTML = `
                            <td>${emp.id}</td>
                            <td class="fw-semibold">${empName}</td>
                            <td>${position}</td>
                            <td>${dept}${division}</td>
                            <td class="text-center">
                                <span class="badge bg-warning text-dark fs-6">${pendingCount} Pending</span>
                            </td>
                            <td class="text-center">
                                <a href="/review/employee-deduction/${emp.id}" class="btn btn-outline-primary btn-sm py-1 px-3">
                                    <i class="bi bi-shield-check me-1"></i> Review
                                </a>
                            </td>
                        `;
                        listEl.appendChild(tr);
                    });
                }

                updatePagination();
            }).catch(err => {
                listEl.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">An error occurred while loading employees.</td></tr>';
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

        loadData();
    </script>
</x-app-layout>
