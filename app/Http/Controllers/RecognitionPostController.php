<?php

namespace App\Http\Controllers;

use App\Models\RecognitionPost;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecognitionPostController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $posts = RecognitionPost::query()
            ->where(function ($query) use ($user): void {
                $query->where('visibility', 'company');

                if ($user->department_id !== null) {
                    $query->orWhere(fn ($departmentQuery) => $departmentQuery
                        ->where('visibility', 'department')
                        ->where('department_id', $user->department_id));
                }
            })
            ->with(['author', 'recipient.department'])
            ->latest()
            ->paginate(12);

        return view('recognition.index', [
            'posts' => $posts,
            'employees' => User::employees()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'department_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isEmployee(), 403);

        $validated = $request->validate([
            'recipient_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_EMPLOYEE)->where('is_active', true),
            ],
            'message' => ['required', 'string', 'max:1500'],
            'visibility' => ['required', 'in:company,department'],
        ]);

        $recipient = User::findOrFail($validated['recipient_id']);

        if ($validated['visibility'] === 'department'
            && ($request->user()->department_id === null || $recipient->department_id !== $request->user()->department_id)) {
            throw ValidationException::withMessages([
                'visibility' => 'Department recognition is available only for colleagues in your department.',
            ]);
        }

        RecognitionPost::create([
            'author_id' => $request->user()->id,
            'recipient_id' => $recipient->id,
            'message' => $validated['message'],
            'visibility' => $validated['visibility'],
            'department_id' => $validated['visibility'] === 'department' ? $request->user()->department_id : null,
        ]);

        return redirect()->route('recognition.index')->with('status', 'Your appreciation was shared.');
    }
}
