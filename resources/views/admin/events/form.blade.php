@php($isEditing = $event !== null)

<section class="surface-panel form-panel form-panel-wide">
    <div class="surface-panel-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">Please review the highlighted fields and try again.</div>
        @endif
        <form method="POST" action="{{ $isEditing ? route('admin.events.update', $event) : route('admin.events.store') }}">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif
            <div class="form-grid">
                <div class="form-field-wide">
                    <label class="form-label" for="title">Event title</label>
                    <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $event?->title) }}" maxlength="180" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="category">Category</label>
                    <select class="form-select @error('category') is-invalid @enderror" id="category" name="category" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $event?->category ?? 'General') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="location">Location</label>
                    <input class="form-control @error('location') is-invalid @enderror" id="location" name="location" value="{{ old('location', $event?->location) }}" maxlength="180">
                    @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="starts_at">Starts</label>
                    <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $event?->starts_at?->format('Y-m-d\TH:i')) }}" required>
                    @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="ends_at">Ends</label>
                    <input class="form-control @error('ends_at') is-invalid @enderror" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $event?->ends_at?->format('Y-m-d\TH:i')) }}" required>
                    @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-field-wide">
                    <label class="form-label" for="description">Description</label>
                    <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="5" maxlength="5000">{{ old('description', $event?->description) }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ $isEditing ? 'Save event' : 'Create event' }}</button>
                <a class="btn btn-outline-secondary" href="{{ $isEditing ? route('events.show', $event) : route('events.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</section>
