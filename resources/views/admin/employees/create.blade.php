@extends('layouts.app')

@section('title', 'Add employee')
@section('breadcrumb', 'Add employee')
@section('eyebrow', 'People administration')
@section('heading', 'Add employee')
@section('description', 'Create an employee profile and sign-in account.')

@section('content')
    @include('admin.employees.form')
@endsection
