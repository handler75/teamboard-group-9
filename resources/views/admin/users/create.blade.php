@extends('layouts.app')

@section('title', 'Add account')
@section('breadcrumb', 'Add account')
@section('eyebrow', 'Administration')
@section('heading', 'Add account')
@section('description', 'Create login credentials and choose the account’s access level.')

@section('content')
    @include('admin.users.form', ['user' => $user])
@endsection
