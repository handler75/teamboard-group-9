<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KnowledgeCentreController extends Controller
{
    public function index(Request $request): View
    {
        return view('knowledge.index', [
            'documents' => Document::visibleTo($request->user())
                ->whereIn('category', ['Policy', 'Templates', 'Knowledge'])
                ->with(['uploader', 'departments'])
                ->latest()
                ->paginate(12),
        ]);
    }
}
