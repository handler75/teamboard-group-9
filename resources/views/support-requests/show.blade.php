@extends('layouts.app')

@section('title', $supportRequest->subject)
@section('breadcrumb')
    <a href="{{ route('support-requests.index') }}">Support requests</a>
    <span aria-hidden="true">/</span>
    {{ Str::limit($supportRequest->subject, 36) }}
@endsection
@section('eyebrow', $supportRequest->category.' support request')
@section('heading', $supportRequest->subject)
@section('description', 'Submitted by '.$supportRequest->requester->name.' · '.$supportRequest->created_at->format('d M Y H:i'))

@section('content')
    <div class="support-request-grid">
        <section class="surface-panel">
            <div class="surface-panel-body">
                <p class="support-request-description">{{ $supportRequest->description }}</p>
                @if ($supportRequest->resolution)
                    <div class="alert alert-success"><strong>Resolution</strong><p class="mb-0 mt-1">{{ $supportRequest->resolution }}</p></div>
                @endif
                <h2 class="h5 mt-4">Conversation</h2>
                <div class="support-comment-list">
                    @forelse ($supportRequest->comments as $comment)
                        <article class="support-comment"><strong>{{ $comment->author->name }}</strong><time>{{ $comment->created_at->format('d M Y · H:i') }}</time><p>{{ $comment->body }}</p></article>
                    @empty
                        <p class="text-secondary">No updates have been posted yet.</p>
                    @endforelse
                </div>
                @if (! in_array($supportRequest->status, ['closed'], true))
                    <form class="mt-4" method="POST" action="{{ route('support-requests.comments.store', $supportRequest) }}">
                        @csrf
                        <label class="form-label" for="body">Add an update</label>
                        <textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body" rows="3" maxlength="5000" required>{{ old('body') }}</textarea>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button class="btn btn-primary btn-sm mt-2" type="submit">Post update</button>
                    </form>
                @endif
            </div>
        </section>
        @can('manage-support')
            <aside class="surface-panel">
                <div class="surface-panel-header"><h2>Request management</h2></div>
                <div class="surface-panel-body">
                    <form method="POST" action="{{ route('admin.support-requests.update', $supportRequest) }}">
                        @csrf
                        @method('PATCH')
                        <label class="form-label" for="assigned_to_id">Assign to IT colleague</label>
                        <select class="form-select mb-3" id="assigned_to_id" name="assigned_to_id">
                            <option value="">Unassigned</option>
                            @foreach ($supportAgents as $agent)
                                <option value="{{ $agent->id }}" @selected($supportRequest->assigned_to_id === $agent->id)>{{ $agent->name }}</option>
                            @endforeach
                        </select>
                        <label class="form-label" for="status">Status</label>
                        <select class="form-select mb-3" id="status" name="status" required>
                            @foreach (\App\Models\SupportRequest::STATUSES as $status)
                                <option value="{{ $status }}" @selected($supportRequest->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                            @endforeach
                        </select>
                        <label class="form-label" for="priority">Priority</label>
                        <select class="form-select mb-3" id="priority" name="priority" required>
                            @foreach (\App\Models\SupportRequest::PRIORITIES as $priority)
                                <option value="{{ $priority }}" @selected($supportRequest->priority === $priority)>{{ ucfirst($priority) }}</option>
                            @endforeach
                        </select>
                        <label class="form-label" for="resolution">Resolution summary</label>
                        <textarea class="form-control @error('resolution') is-invalid @enderror" id="resolution" name="resolution" rows="3" maxlength="5000">{{ old('resolution', $supportRequest->resolution) }}</textarea>
                        @error('resolution')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button class="btn btn-primary mt-3" type="submit">Save request</button>
                    </form>
                </div>
            </aside>
        @endcan
    </div>
@endsection
