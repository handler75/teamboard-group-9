@extends('layouts.app')

@section('title', 'Edit employee')
@section('breadcrumb', 'Edit employee')
@section('eyebrow', 'People administration')
@section('heading', 'Edit employee')
@section('description', 'Update contact details, department assignment, and employment status.')

@section('content')
    @include('admin.employees.form')
@endsection
