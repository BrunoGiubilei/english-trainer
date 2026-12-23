<?php

namespace App\Http\Controllers;

use App\Models\Target;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TargetController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Target::withCount('texts')->orderByDesc('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $target = Target::create($this->validated($request));

        return response()->json($target, 201);
    }

    public function update(Request $request, Target $target): JsonResponse
    {
        $target->update($this->validated($request));

        return response()->json($target);
    }

    public function destroy(Target $target): JsonResponse
    {
        // os textos continuam existindo (target_id vira null)
        $target->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:120'],
            'job_description' => ['nullable', 'string', 'max:10000'],
            'technologies' => ['nullable', 'array', 'max:50'],
            'technologies.*' => ['string', 'max:60'],
            'base_text' => ['nullable', 'string', 'max:10000'],
            'status' => ['nullable', 'in:active,archived'],
        ]);
    }
}
