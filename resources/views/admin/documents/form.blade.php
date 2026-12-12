@php($isEditing = $document !== null)

<section class="surface-panel form-panel form-panel-wide">
    <div class="surface-panel-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">Please review the highlighted fields and try again.</div>
        @endif
        <form method="POST"
              action="{{ $isEditing ? route('admin.documents.update', $document) : route('admin.documents.store') }}"
              enctype="multipart/form-data">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif
            <div class="form-grid">
                <div class="form-field-wide">
                    <label class="form-label" for="title">Document title</label>
                    <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $document?->title) }}" maxlength="180" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="category">Category</label>
                    <select class="form-select @error('category') is-invalid @enderror" id="category" name="category" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $document?->category ?? 'General') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="visibility">Who can access this file?</label>
                    <select class="form-select @error('visibility') is-invalid @enderror" id="visibility" name="visibility" required>
                        <option value="company" @selected(old('visibility', $document?->visibility ?? 'company') === 'company')>Everyone in the company</option>
                        <option value="department" @selected(old('visibility', $document?->visibility) === 'department')>One department</option>
                    </select>
                    @error('visibility')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-field-wide">
                    <label class="form-label" for="department_id">Department access</label>
                    <select class="form-select @error('department_id') is-invalid @enderror" id="department_id" name="department_id">
                        <option value="">Select a department when access is limited</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id', $document?->departments?->first()?->id) === (string) $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                    @error('department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-field-wide">
                    <label class="form-label" for="description">Description</label>
                    <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" maxlength="2000">{{ old('description', $document?->description) }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-field-wide">
                    <label class="form-label" for="file">{{ $isEditing ? 'Replace file (optional)' : 'Choose a file' }}</label>
                    <input class="form-control @error('file') is-invalid @enderror" id="file" name="file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.mp3,.wav,.ogg,.m4a" @required(! $isEditing)>
                    <div class="form-text">PDF, Office documents, text, CSV, or audio (MP3, WAV, OGG, M4A). Maximum size: 20 MB. Files are stored privately.</div>
                    @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary responsive-icon-button" type="submit"
                        aria-label="{{ $isEditing ? 'Save document' : 'Upload document' }}"
                        title="{{ $isEditing ? 'Save document' : 'Upload document' }}">
                    <x-ui-icon name="{{ $isEditing ? 'check' : 'upload' }}" />
                    <span class="responsive-action-label">{{ $isEditing ? 'Save document' : 'Upload document' }}</span>
                </button>
                <a class="btn btn-outline-secondary" href="{{ route('documents.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</section>
