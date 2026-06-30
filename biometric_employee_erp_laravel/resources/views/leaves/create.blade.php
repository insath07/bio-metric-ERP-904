@extends('layouts.app')
@section('title', 'Apply Leave')
@section('page_title', 'Apply Leave')
@section('content')
<section class="panel-card">
    <h2>Leave Application</h2>
    <form method="POST" action="{{ route('leaves.store') }}" class="form-grid">
        @csrf
        @if(auth()->user()->role !== 'employee')
            <label>Employee
                <select name="employee_id" required><option value="">Select Employee</option>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_no }} - {{ $employee->name }}</option>@endforeach</select>
            </label>
        @endif
        <label>Leave Type
            <select name="leave_type" required>
                @foreach(['Annual','Medical','Casual','Emergency','Other'] as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach
            </select>
        </label>
        <label>Start Date<input type="date" name="start_date" required></label>
        <label>End Date<input type="date" name="end_date" required></label>
        <label class="span-2">Reason<textarea name="reason" rows="4"></textarea></label>
        <div class="form-actions span-2"><button class="primary-btn">Submit Leave</button><a class="secondary-btn" href="{{ route('leaves.index') }}">Cancel</a></div>
    </form>
</section>
@endsection
