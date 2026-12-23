<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(Profile::current());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:160'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'english_level' => ['nullable', 'string', 'max:30'],
            'personal_intro' => ['nullable', 'string', 'max:5000'],
        ]);

        $profile = Profile::current();
        $profile->update($data);

        return response()->json($profile);
    }
}
