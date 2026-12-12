@extends('layouts.app')

@section('title', 'Edit department')
@section('breadcrumb', 'Edit department')
@section('eyebrow', 'Administration')
@section('heading', 'Edit department')
@section('description', 'Update the department name and description.')

@section('content')
    @include('admin.departments.form')
@endsection
