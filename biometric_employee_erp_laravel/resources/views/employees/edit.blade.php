@extends('layouts.app')
@section('title', 'Edit Employee')
@section('page_title', 'Edit Employee')
@section('content')
<section class="panel-card">
    <h2>Edit Employee</h2>
    <form method="POST" action="{{ route('employees.update', $employee) }}">
        @method('PUT')
        @include('employees._form')
    </form>
</section>
@endsection
