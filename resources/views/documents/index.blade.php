@extends('layouts.app')

@section('title', 'Document library')
@section('breadcrumb', 'Documents')
@section('eyebrow', 'Company resources')
@section('heading', 'Document library')
@section('description', 'Browse and download shared policies, templates, and company resources.')

@section('page_actions')
    @can('manage-documents')
        <a class="btn btn-primary responsive-icon-button" href="{{ route('admin.documents.create') }}"
           aria-label="Upload document" title="Upload document">
            <x-ui-icon name="upload" />
            <span class="responsive-action-label">Upload document</span>
        </a>
    @endcan
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <section class="surface-panel mb-4" aria-label="Filter documents">
        <form class="directory-filters" method="GET" action="{{ route('documents.index') }}">
            <div class="form-field-wide">
                <label class="form-label" for="document-search">Search documents</label>
                <input class="form-control" id="document-search" name="search" type="search" value="{{ request('search') }}" placeholder="Title, description, or filename">
            </div>
            <div>
                <label class="form-label" for="document-category">Category</label>
                <select class="form-select" id="document-category" name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="document-type">File type</label>
                <select class="form-select" id="document-type" name="extension">
                    <option value="">All file types</option>
                    @foreach ($extensions as $extension)
                        <option value="{{ $extension }}" @selected(request('extension') === $extension)>{{ strtoupper($extension) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="directory-filter-actions">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                @if (request()->hasAny(['search', 'category', 'extension']))
                    <a class="btn btn-outline-secondary" href="{{ route('documents.index') }}">Clear</a>
                @endif
            </div>
        </form>
    </section>

    <section class="surface-panel" aria-labelledby="document-list-heading">
        <div class="surface-panel-header">
            <h2 id="document-list-heading">Shared files</h2>
            <span class="text-secondary small">{{ $documents->total() }} {{ Str::plural('file', $documents->total()) }}</span>
        </div>
        @if ($documents->isNotEmpty())
            <div class="document-list">
                @foreach ($documents as $document)
                    <article class="document-row document-library-row">
                        <span class="file-type-mark {{ in_array($document->extension, ['mp3', 'wav', 'ogg', 'm4a'], true) ? 'file-type-audio' : 'file-type-'.Str::slug($document->extension) }}">
                            @if (in_array($document->extension, ['mp3', 'wav', 'ogg', 'm4a'], true))
                                <x-ui-icon name="audio" />
                            @else
                                {{ strtoupper($document->extension) }}
                            @endif
                        </span>
                        <div class="document-row-copy">
                            <a href="{{ route('documents.download', $document) }}">{{ $document->title }}</a>
                            @if ($document->description)<span>{{ Str::limit($document->description, 140) }}</span>@endif
                            <span>{{ $document->category }} · {{ $document->original_name }} · {{ $document->formattedSize() }}</span>
                            <span>Shared by {{ $document->uploader?->name ?: 'Former employee' }} · {{ $document->created_at->format('d M Y') }}</span>
                        </div>
                        <div class="document-row-actions">
                            <a class="btn btn-outline-secondary btn-sm document-icon-action"
                               href="{{ route('documents.download', $document) }}"
                               aria-label="Download {{ $document->title }}" title="Download">
                                <x-ui-icon name="download" />
                            </a>
                            @can('manage-documents')
                                <form method="POST" action="{{ route('admin.documents.destroy', $document) }}" onsubmit="return confirm('Delete this document? Employees will no longer be able to download it.');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm document-icon-action" type="submit"
                                            aria-label="Delete {{ $document->title }}" title="Delete">
                                        <x-ui-icon name="trash" />
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>
            @if ($documents->hasPages())
                <div class="p-3 border-top">{{ $documents->links() }}</div>
            @endif
        @else
            <div class="empty-state">
                <span class="empty-state-mark" aria-hidden="true">D</span>
                <h3 class="h6">No documents found</h3>
                <p class="text-secondary mb-3">Try changing your filters or check back when company resources are shared.</p>
                @can('manage-documents')
                    <a class="btn btn-primary btn-sm responsive-icon-button" href="{{ route('admin.documents.create') }}"
                       aria-label="Upload a document" title="Upload a document">
                        <x-ui-icon name="upload" />
                        <span class="responsive-action-label">Upload a document</span>
                    </a>
                @endcan
            </div>
        @endif
    </section>
@endsection
