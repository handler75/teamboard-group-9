@extends('layouts.app')

@section('title', 'Create poll')
@section('breadcrumb')
    <a href="{{ route('polls.index') }}">Employee polls</a>
    <span aria-hidden="true">/</span>
    Create poll
@endsection
@section('eyebrow', 'Communications')
@section('heading', 'Create an employee poll')
@section('description', 'Ask a focused question and collect one response from each employee.')

@section('content')
    <section class="surface-panel form-panel form-panel-wide poll-create-panel">
        <div class="poll-create-intro">
            <span class="poll-card-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false">
                    <path d="M5 4h14v16H5z"/>
                    <path d="M8 8h8M8 12h5M8 16h3"/>
                </svg>
            </span>
            <div>
                <h2>Make it clear and easy to answer</h2>
                <p>Keep the question focused, add at least two distinct choices, and set a closing time if needed.</p>
            </div>
        </div>

        <div class="surface-panel-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">Please review the highlighted fields before publishing.</div>
            @endif
            <form method="POST" action="{{ route('admin.polls.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="form-field-wide">
                        <label class="form-label" for="title">Poll question</label>
                        <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title') }}" maxlength="180" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-field-wide">
                        <label class="form-label" for="description">Context <span class="text-secondary fw-normal">(optional)</span></label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" maxlength="3000">{{ old('description') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="poll-create-options" aria-label="Answer choices">
                        @for ($optionIndex = 0; $optionIndex < 2; $optionIndex++)
                            <div class="poll-create-option">
                                <label class="form-label" for="option_{{ $optionIndex }}">Option {{ $optionIndex + 1 }}</label>
                                <input class="form-control @error('options.'.$optionIndex) is-invalid @enderror" id="option_{{ $optionIndex }}" name="options[]" value="{{ old("options.$optionIndex") }}" maxlength="180" @required($optionIndex < 2)>
                                @error('options.'.$optionIndex)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endfor
                    </div>

                    <div>
                        <label class="form-label" for="ends_at">Closing date and time <span class="text-secondary fw-normal">(optional)</span></label>
                        <input class="form-control @error('ends_at') is-invalid @enderror" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}">
                        @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="poll-anonymous-setting">
                        <div class="form-check">
                            <input class="form-check-input" id="is_anonymous" name="is_anonymous" value="1" type="checkbox" @checked(old('is_anonymous'))>
                            <label class="form-check-label" for="is_anonymous">Anonymous responses</label>
                        </div>
                        <p>Only aggregate results are shared with employees.</p>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">Publish poll</button>
                    <a class="btn btn-outline-secondary" href="{{ route('polls.index') }}">Cancel</a>
                </div>
            </form>
        </div>
    </section>
@endsection
