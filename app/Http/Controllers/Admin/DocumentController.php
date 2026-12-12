<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use App\Notifications\InternalUpdate;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DocumentController extends Controller
{
    private const ALLOWED_EXTENSIONS = 'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,mp3,wav,ogg,m4a';

    private const ALLOWED_MIME_TYPES = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'txt' => ['text/plain'],
        'csv' => ['text/plain', 'text/csv', 'application/csv'],
        'mp3' => ['audio/mpeg', 'audio/mp3', 'audio/x-mpeg'],
        'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave', 'audio/vnd.wave'],
        'ogg' => ['audio/ogg'],
        'm4a' => ['audio/mp4', 'audio/x-m4a'],
    ];

    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function create(): View
    {
        return view('admin.documents.create', [
            'document' => null,
            'categories' => Document::CATEGORIES,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    public function edit(Document $document): View
    {
        return view('admin.documents.edit', [
            'document' => $document->load('departments'),
            'categories' => Document::CATEGORIES,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDocument($request, true);

        $file = $validated['file'];
        $path = $file->store('documents', 'private');
        $document = Document::create([
            'uploaded_by_id' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'visibility' => $validated['visibility'],
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'extension' => strtolower($file->getClientOriginalExtension()),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ]);
        $this->syncDepartment($document, $validated['visibility'], $validated['department_id'] ?? null);

        $this->activityRecorder->record('document.uploaded', $document, "Uploaded document: {$document->title}.");
        $recipients = User::employees()->where('is_active', true);

        if ($document->visibility === Document::VISIBILITY_DEPARTMENT) {
            $recipients->where('department_id', $validated['department_id']);
        }

        $recipients->orderBy('id')->chunkById(100, function ($employees) use ($document): void {
            foreach ($employees as $employee) {
                $employee->notify(new InternalUpdate(
                    'New shared document',
                    $document->title,
                    route('documents.download', $document, false),
                    ['document_id' => $document->id],
                ));
            }
        });

        return redirect()->route('documents.index')->with('status', 'The document was uploaded.');
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        $validated = $this->validateDocument($request, false);
        $file = $validated['file'] ?? null;
        $visibility = $validated['visibility'];
        $departmentId = $validated['department_id'] ?? null;
        unset($validated['file'], $validated['department_id']);

        $oldPath = $document->path;
        if ($file !== null) {
            $validated['path'] = $file->store('documents', 'private');
            $validated['original_name'] = $file->getClientOriginalName();
            $validated['extension'] = strtolower($file->getClientOriginalExtension());
            $validated['mime_type'] = $file->getMimeType();
            $validated['size_bytes'] = $file->getSize();
        }

        $document->update($validated);
        $this->syncDepartment($document, $visibility, $departmentId);

        if ($file !== null && Storage::disk('private')->exists($oldPath)) {
            Storage::disk('private')->delete($oldPath);
        }

        $this->activityRecorder->record('document.updated', $document, "Updated document: {$document->title}.");

        return redirect()->route('documents.index')->with('status', 'The document was updated.');
    }

    public function archive(Document $document): RedirectResponse
    {
        $document->update(['archived_at' => now()]);
        $this->activityRecorder->record('document.archived', $document, "Archived document: {$document->title}.");

        return redirect()->route('documents.index')->with('status', 'The document was archived.');
    }

    public function destroy(Document $document): RedirectResponse
    {
        if (Storage::disk('private')->exists($document->path)) {
            Storage::disk('private')->delete($document->path);
        }

        $this->activityRecorder->record('document.deleted', $document, "Deleted document: {$document->title}.");
        $document->delete();

        return redirect()->route('documents.index')->with('status', 'The document was deleted.');
    }

    private function validateDocument(Request $request, bool $fileRequired): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(Document::CATEGORIES)],
            'visibility' => ['sometimes', Rule::in([Document::VISIBILITY_COMPANY, Document::VISIBILITY_DEPARTMENT])],
            'department_id' => [
                'exclude_unless:visibility,department',
                'required',
                'integer',
                Rule::exists('departments', 'id'),
            ],
            'file' => [
                $fileRequired ? 'required' : 'nullable',
                'file',
                'extensions:'.self::ALLOWED_EXTENSIONS,
                'mimetypes:'.implode(',', array_unique(array_merge(...array_values(self::ALLOWED_MIME_TYPES)))),
                'max:20480',
                function (string $attribute, mixed $file, \Closure $fail): void {
                    if ($file === null) {
                        return;
                    }

                    $extension = strtolower($file->getClientOriginalExtension());
                    $mimeType = $file->getMimeType();

                    if (! in_array($mimeType, self::ALLOWED_MIME_TYPES[$extension] ?? [], true)) {
                        $fail('The file contents do not match the selected file type.');
                    }
                },
            ],
        ]);

        $validated['visibility'] ??= Document::VISIBILITY_COMPANY;

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncDepartment(Document $document, string $visibility, ?int $departmentId): void
    {
        if ($visibility === Document::VISIBILITY_DEPARTMENT && $departmentId !== null) {
            $document->departments()->sync([$departmentId]);

            return;
        }

        $document->departments()->detach();
    }
}
