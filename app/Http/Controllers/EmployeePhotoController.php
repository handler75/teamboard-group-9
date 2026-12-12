<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeePhotoController extends Controller
{
    public function show(Request $request, User $employee): StreamedResponse
    {
        $isOwnPhoto = $employee->is($request->user());
        abort_unless(
            ($employee->isEmployee() && ($employee->is_active || $request->user()->can('manage-employees'))) || $isOwnPhoto,
            404,
        );
        abort_unless($employee->photo_path && Storage::disk('private')->exists($employee->photo_path), 404);

        return Storage::disk('private')->response(
            $employee->photo_path,
            $employee->name,
            ['Cache-Control' => 'private, no-store'],
            'inline',
        );
    }
}
