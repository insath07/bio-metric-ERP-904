@extends('layouts.app')
@section('title', 'Leave Requests')
@section('page_title', 'Leave Management')
@section('content')
<section class="panel-card">
    <div class="panel-header"><h2>Leave Requests</h2><a class="primary-link" href="{{ route('leaves.create') }}">+ Apply Leave</a></div>
    <form method="GET" class="filter-bar">
        <select name="status"><option value="">All Status</option>@foreach(['pending','approved','rejected'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
        <button class="secondary-btn">Filter</button>
    </form>
    <div class="table-wrap">
        <table><thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Reason</th><th>Status</th><th>Review</th></tr></thead><tbody>
            @forelse($leaves as $leave)
                <tr>
                    <td>{{ $leave->employee->name ?? '-' }}<small>{{ $leave->employee->employee_no ?? '' }}</small></td>
                    <td>{{ $leave->leave_type }}</td>
                    <td>{{ $leave->start_date->format('d M Y') }} - {{ $leave->end_date->format('d M Y') }}</td>
                    <td>{{ $leave->reason ?? '-' }}</td>
                    <td><span class="status {{ $leave->status }}">{{ ucfirst($leave->status) }}</span></td>
                    <td>
                        @if(in_array(auth()->user()->role, ['admin','hr'], true) && $leave->status === 'pending')
                            <form method="POST" action="{{ route('leaves.review', $leave) }}" class="inline-review">
                                @csrf
                                <input type="text" name="review_note" placeholder="Note">
                                <button name="status" value="approved" class="mini approve">Approve</button>
                                <button name="status" value="rejected" class="mini reject">Reject</button>
                            </form>
                        @else
                            {{ $leave->review_note ?? '—' }}
                        @endif
                    </td>
                </tr>
            @empty <tr><td colspan="6" class="empty">No leave requests found.</td></tr> @endforelse
        </tbody></table>
    </div>
    {{ $leaves->links() }}
</section>
@endsection
