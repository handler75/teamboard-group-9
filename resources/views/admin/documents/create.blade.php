@extends('layouts.app')

@section('title', 'Upload document')
@section('breadcrumb', 'Upload document')
@section('eyebrow', 'Company resources')
@section('heading', 'Upload document')
@section('description', 'Share a company file securely with employees.')

@section('content')
    @include('admin.documents.form')
@endsection
