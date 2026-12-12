@extends('layouts.app')

@section('title', 'New support request')
@section('breadcrumb')
    <a href="{{ route('support-requests.index') }}">Support requests</a>
    <span aria-hidden="true">/</span>
    New request
@endsection
@section('eyebrow', 'Internal help desk')
@section('heading', 'How can we help?')
@section('description', 'Provide enough detail for the right team to respond.')

@section('content')
    <section class="surface-panel form-panel form-panel-wide">
        <div class="surface-panel-body">
            @if ($errors->any())<div class="alert alert-danger" role="alert">Please review the highlighted fields.</div>@endif
            <form method="POST" action="{{ route('support-requests.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="form-field-wide"><label class="form-label" for="subject">Request title</label><input class="form-control @error('subject') is-invalid @enderror" id="subject" name="subject" value="{{ old('subject') }}" maxlength="180" required>@error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div><label class="form-label" for="category">Category</label><select class="form-select" id="category" name="category" required>@foreach ($categories as $category)<option value="{{ $category }}" @selected(old('category', 'IT') === $category)>{{ $category }}</option>@endforeach</select></div>
                    <div><label class="form-label" for="priority">Priority</label><select class="form-select" id="priority" name="priority" required>@foreach (['low', 'normal', 'high', 'urgent'] as $priority)<option value="{{ $priority }}" @selected(old('priority', 'normal') === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select></div>
                    <div class="form-field-wide"><label class="form-label" for="description">Describe what you need</label><textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="6" maxlength="5000" required>{{ old('description') }}</textarea>@error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                </div>
                <div class="form-actions"><button class="btn btn-primary" type="submit">Submit request</button><a class="btn btn-outline-secondary" href="{{ route('support-requests.index') }}">Cancel</a></div>
            </form>
        </div>
    </section>
@endsection
