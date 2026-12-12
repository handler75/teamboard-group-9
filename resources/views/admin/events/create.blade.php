@extends('layouts.app')

@section('title', 'Create event')
@section('breadcrumb')
    <a href="{{ route('events.index') }}">Events</a>
    <span aria-hidden="true">/</span>
    Create event
@endsection
@section('eyebrow', 'Event management')
@section('heading', 'Create an event')
@section('description', 'Share a company event with your colleagues.')

@section('content')
    @include('admin.events.form')
@endsection
