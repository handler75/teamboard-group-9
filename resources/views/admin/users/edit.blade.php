@extends('layouts.app')

@section('title', 'Edit account')
@section('breadcrumb', 'Edit account')
@section('eyebrow', 'Administration')
@section('heading', 'Edit account')
@section('description', 'Update the account details and access level.')

@section('content')
    @include('admin.users.form', ['user' => $user])
@endsection
