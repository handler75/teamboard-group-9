@php($isEditing = $announcement !== null)

<section class="surface-panel form-panel form-panel-wide">
    <div class="surface-panel-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">Please review the highlighted fields and try again.</div>
        @endif
        <form method="POST" action="{{ $isEditing ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif
            <div class="form-grid">
                <div class="form-field-wide">
                    <label class="form-label" for="title">Announcement title</label>
                    <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $announcement?->title) }}" maxlength="180" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="category">Category</label>
                    <select class="form-select @error('category') is-invalid @enderror" id="category" name="category" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $announcement?->category ?? 'General') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                        <option value="draft" @selected(old('status', $announcement?->status ?? 'draft') === 'draft')>Draft</option>
                        <option value="published" @selected(old('status', $announcement?->status) === 'published')>Published</option>
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-field-wide">
                    <label class="form-label" for="content">Announcement content</label>
                    <textarea class="form-control announcement-editor @error('content') is-invalid @enderror" id="content" name="content" rows="12" maxlength="30000" required>{{ old('content', $announcement?->content) }}</textarea>
                    <div class="form-text">Content is displayed as plain text; HTML is not accepted.</div>
                    @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="published_at">Publication date and time</label>
                    <input class="form-control @error('published_at') is-invalid @enderror" id="published_at" name="published_at" type="datetime-local" max="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('published_at', $announcement?->published_at?->format('Y-m-d\TH:i')) }}">
                    <div class="form-text">Leave blank to publish immediately when status is Published.</div>
                    @error('published_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="expires_at">Expiry date and time</label>
                    <input class="form-control @error('expires_at') is-invalid @enderror" id="expires_at" name="expires_at" type="datetime-local" value="{{ old('expires_at', $announcement?->expires_at?->format('Y-m-d\TH:i')) }}">
                    <div class="form-text">Optional. Must be after the publication date.</div>
                    @error('expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-field-wide">
                    <input type="hidden" name="is_pinned" value="0">
                    <div class="form-check">
                        <input class="form-check-input" id="is_pinned" name="is_pinned" type="checkbox" value="1" @checked(old('is_pinned', $announcement?->is_pinned ?? false))>
                        <label class="form-check-label" for="is_pinned">Pin this announcement for employees</label>
                    </div>
                </div>
                <div class="form-field-wide">
                    <input type="hidden" name="requires_acknowledgement" value="0">
                    <div class="form-check">
                        <input class="form-check-input @error('requires_acknowledgement') is-invalid @enderror" id="requires_acknowledgement" name="requires_acknowledgement" type="checkbox" value="1" @checked(old('requires_acknowledgement', $announcement?->requires_acknowledgement ?? false))>
                        <label class="form-check-label" for="requires_acknowledgement">Require employees to acknowledge this announcement</label>
                    </div>
                    <div class="form-text">Employees will see a confirmation action, and their acknowledgement will be timestamped.</div>
                    @error('requires_acknowledgement')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ $isEditing ? 'Save announcement' : 'Create announcement' }}</button>
                <a class="btn btn-outline-secondary" href="{{ $isEditing ? route('announcements.show', $announcement) : route('announcements.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</section>
