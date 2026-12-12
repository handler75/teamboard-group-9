@extends('layouts.app')

@section('title', 'Edit '.$event->title)
@section('breadcrumb')
    <a href="{{ route('events.index') }}">Events</a>
    <span aria-hidden="true">/</span>
    Edit event
@endsection
@section('eyebrow', 'Event management')
@section('heading', 'Edit event')
@section('description', $event->title)

@section('content')
    @include('admin.events.form')
@endsection
