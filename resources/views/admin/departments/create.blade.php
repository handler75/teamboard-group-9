@extends('layouts.app')

@section('title', 'Add department')
@section('breadcrumb', 'Add department')
@section('eyebrow', 'Administration')
@section('heading', 'Add department')
@section('description', 'Create a department for organising employees.')

@section('content')
    @include('admin.departments.form')
@endsection
