@extends('layouts.app')

@section('title', 'Edit document')
@section('breadcrumb', 'Edit document')
@section('eyebrow', 'Company resources')
@section('heading', 'Edit document')
@section('description', 'Update the document details or replace the private file.')

@section('content')
    @include('admin.documents.form')
@endsection
