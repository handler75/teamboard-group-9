@extends('layouts.app')

@section('title', 'Recognition')
@section('breadcrumb', 'Recognition')
@section('eyebrow', 'Team appreciation')
@section('heading', 'Recognition')
@section('description', 'Celebrate colleagues and the work that helps our teams thrive.')

@section('content')
    <section class="recognition-composer surface-panel mb-4" aria-labelledby="recognition-composer-heading">
        <div class="recognition-composer-banner">
            <span class="recognition-composer-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false">
                    <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>
                </svg>
            </span>
            <div class="recognition-composer-copy">
                <p class="page-eyebrow">Good work deserves to be seen</p>
                <h2 id="recognition-composer-heading">Give a colleague a shout-out</h2>
                <p>Share a specific thank-you for the care, effort, or teamwork that made a difference.</p>
            </div>
        </div>

        <div class="surface-panel-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">Please review the highlighted fields.</div>
            @endif
            <form method="POST" action="{{ route('recognition.store') }}">
                @csrf
                <div class="form-grid">
                    <div>
                        <label class="form-label" for="recipient_id">Recognise a colleague</label>
                        <select class="form-select @error('recipient_id') is-invalid @enderror" id="recipient_id" name="recipient_id" required>
                            <option value="">Choose colleague</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected(old('recipient_id') == $employee->id)>{{ $employee->name }}</option>
                            @endforeach
                        </select>
                        @error('recipient_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="visibility">Share with</label>
                        <select class="form-select @error('visibility') is-invalid @enderror" id="visibility" name="visibility" required>
                            <option value="company" @selected(old('visibility', 'company') === 'company')>The whole company</option>
                            <option value="department" @selected(old('visibility') === 'department')>My department only</option>
                        </select>
                        <div class="form-text">Department recognition is limited to teammates in your department.</div>
                        @error('visibility')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-field-wide">
                        <label class="form-label" for="message">Your message</label>
                        <textarea class="form-control @error('message') is-invalid @enderror" id="message" name="message" rows="4" maxlength="1500" placeholder="What did they do, and why did it matter?" required>{{ old('message') }}</textarea>
                        <div class="form-text">A personal, specific note is more meaningful than a general thank-you.</div>
                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="recognition-form-footer">
                    <p>Recognition is shared with the audience you select above.</p>
                    <button class="btn btn-primary" type="submit">Share recognition</button>
                </div>
            </form>
        </div>
    </section>

    <section aria-labelledby="recognition-feed-heading">
        <div class="section-heading recognition-section-heading">
            <div>
                <h2 class="section-title" id="recognition-feed-heading">Appreciation from across TeamBoard</h2>
                <p class="recognition-section-description">A little gratitude can make someone's whole week.</p>
            </div>
            <span class="recognition-post-count">{{ $posts->total() }} {{ Str::plural('post', $posts->total()) }}</span>
        </div>

        <div class="recognition-feed" aria-label="Recent colleague recognition">
            @forelse ($posts as $post)
                <article class="surface-panel recognition-card">
                    <div class="recognition-card-topline">
                        <span class="recognition-audience-pill {{ $post->visibility === 'department' ? 'recognition-audience-department' : '' }}">
                            {{ $post->visibility === 'department' ? ($post->department?->name ?: 'Department').' appreciation' : 'Company appreciation' }}
                        </span>
                        <time datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->diffForHumans() }}</time>
                    </div>

                    <div class="recognition-recipient">
                        <x-user-avatar :user="$post->recipient" size="regular" />
                        <div>
                            <p class="recognition-recipient-label">Recognised teammate</p>
                            <h3>{{ $post->recipient->name }}</h3>
                            <p>{{ $post->recipient->job_title ?: 'TeamBoard colleague' }}@if ($post->recipient->department) · {{ $post->recipient->department->name }}@endif</p>
                        </div>
                    </div>

                    <blockquote class="recognition-message">
                        <p>{{ $post->message }}</p>
                    </blockquote>

                    <footer class="recognition-card-footer">
                        <x-user-avatar :user="$post->author" size="tiny" />
                        <span>Shared by <strong>{{ $post->author->name }}</strong></span>
                    </footer>
                </article>
            @empty
                <div class="empty-state surface-panel recognition-empty-state">
                    <span class="empty-state-mark" aria-hidden="true">R</span>
                    <h2 class="h6">Start the appreciation feed</h2>
                    <p class="text-secondary mb-0">Recognise a colleague above and let the team celebrate their contribution.</p>
                </div>
            @endforelse
        </div>
    </section>

    @if ($posts->hasPages())
        <div class="surface-panel mt-3 p-3">{{ $posts->links() }}</div>
    @endif
@endsection
