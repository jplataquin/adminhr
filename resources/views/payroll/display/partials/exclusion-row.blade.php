@php
    $empConflicts = ($conflictingEmployees ?? [])[$exclusion->employee_id] ?? [];
@endphp
<tr id="exclusion-row-{{ $exclusion->employee_id }}">
    <td class="ps-3 text-muted">{{ $index + 1 }}</td>
    <td class="text-nowrap">
        <span class="fw-semibold">{{ $exclusion->employee?->full_name ?? 'Employee #' . $exclusion->employee_id }}</span>
        @if(!empty($empConflicts))
            @foreach($empConflicts as $conflict)
                <div class="mt-1">
                    <span class="badge bg-warning text-dark border border-warning-subtle text-wrap" style="font-size: 0.72rem;">
                        <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>Overlap: Payroll #{{ $conflict['payroll_record_id'] }} ({{ $conflict['date_from'] }} - {{ $conflict['date_to'] }})
                    </span>
                </div>
            @endforeach
        @endif
    </td>
    <td class="text-nowrap">{{ $exclusion->employee?->position?->name ?? '-' }}</td>
    <td class="text-nowrap">
        <span class="small">{{ $exclusion->excludedBy?->name ?? 'System' }}</span>
    </td>
    <td class="text-nowrap">
        <span class="small text-muted">{{ $exclusion->created_at?->format('M d, Y h:i A') ?? '-' }}</span>
    </td>
    @if(!$hasEntries)
        <td class="text-center pe-3">
            <button type="button" 
                    class="btn btn-outline-success btn-sm py-0 px-2" 
                    title="Restore employee to payroll filter" 
                    onclick="includeEmployee({{ $record->id }}, {{ $exclusion->employee_id }}, '{{ addslashes($exclusion->employee?->full_name ?? 'Employee') }}')">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Restore
            </button>
        </td>
    @endif
</tr>
