@extends('layouts.app')
@section('title', 'Add Employee')
@section('page_title', 'Add Employee')
@section('content')
<section class="panel-card">
    <h2>Register Employee & Biometric Data</h2>
    <form method="POST" action="{{ route('employees.store') }}">
        @include('employees._form')
    </form>
</section>
@endsection
