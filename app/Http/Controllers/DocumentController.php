<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(Document::CATEGORIES)],
            'extension' => ['nullable', 'string', 'max:12'],
        ]);

        $query = $request->user()->can('manage-documents')
            ? Document::query()
            : Document::visibleTo($request->user());

        $documents = $query
            ->with('uploader')
            ->when(filled($filters['search'] ?? null), function (Builder $query) use ($filters) {
                $search = '%'.$filters['search'].'%';
                $query->where(fn (Builder $query) => $query
                    ->where('title', 'like', $search)
                    ->orWhere('description', 'like', $search)
                    ->orWhere('original_name', 'like', $search));
            })
            ->when(filled($filters['category'] ?? null), fn (Builder $query) => $query->where('category', $filters['category']))
            ->when(filled($filters['extension'] ?? null), fn (Builder $query) => $query->where('extension', strtolower($filters['extension'])))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('documents.index', [
            'documents' => $documents,
            'categories' => Document::CATEGORIES,
            'extensions' => Document::query()->select('extension')->distinct()->orderBy('extension')->pluck('extension'),
        ]);
    }

    public function download(Document $document): StreamedResponse
    {
        abort_unless($document->isVisibleTo(auth()->user()), 404);
        abort_unless(Storage::disk('private')->exists($document->path), 404);

        return Storage::disk('private')->download(
            $document->path,
            $document->original_name,
            [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
