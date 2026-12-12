@extends('layouts.app')

@section('title', 'Write announcement')
@section('breadcrumb', 'New announcement')
@section('eyebrow', 'Communications')
@section('heading', 'Write announcement')
@section('description', 'Create an internal update and choose when it should be visible.')

@section('content')
    @include('admin.announcements.form')
@endsection
