@extends('layouts.app')

@section('title', 'Edit announcement')
@section('breadcrumb', 'Edit announcement')
@section('eyebrow', 'Communications')
@section('heading', 'Edit announcement')
@section('description', 'Update the announcement, publication schedule, or visibility.')

@section('content')
    @include('admin.announcements.form')
@endsection
