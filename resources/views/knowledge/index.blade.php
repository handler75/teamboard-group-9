@extends('layouts.app')

@section('title', 'Knowledge centre')
@section('breadcrumb', 'Knowledge centre')
@section('eyebrow', 'Policies and guides')
@section('heading', 'Knowledge centre')
@section('description', 'Find practical policies, procedures, templates, and internal guides.')
@section('page_actions')
    @can('manage-documents')
        <a class="btn btn-primary" href="{{ route('admin.documents.create') }}">Add a resource</a>
    @endcan
@endsection

@section('content')
    <section class="surface-panel">
        @forelse ($documents as $document)
            <article class="document-row document-library-row">
                <span class="file-type-mark file-type-{{ Str::slug($document->extension) }}">{{ strtoupper($document->extension) }}</span>
                <div class="document-row-copy">
                    <a href="{{ route('documents.download', $document) }}">{{ $document->title }}</a>
                    @if ($document->description)<span>{{ $document->description }}</span>@endif
                    <span>{{ $document->category }} · {{ $document->formattedSize() }} · Updated {{ $document->updated_at->format('d M Y') }}</span>
                </div>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('documents.download', $document) }}">Open resource</a>
            </article>
        @empty
            <div class="empty-state"><h2 class="h6">The knowledge centre is ready for its first resource</h2><p class="text-secondary mb-0">Policies, procedures, and internal guides appear here when shared.</p></div>
        @endforelse
        @if ($documents->hasPages())<div class="p-3 border-top">{{ $documents->links() }}</div>@endif
    </section>
@endsection
