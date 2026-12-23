<?php

namespace App\Http\Controllers;

use App\Models\Generation;
use App\Models\Target;
use App\Services\GenerationService;
use App\Services\LlmException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GenerationController extends Controller
{
    public function store(Request $request, GenerationService $service): JsonResponse
    {
        $data = $request->validate([
            'target_id' => ['required', 'integer', 'exists:targets,id'],
            'options' => ['nullable', 'array'],
            'options.intro' => ['nullable', 'boolean'],
            'options.interview' => ['nullable', 'boolean'],
            'options.tech' => ['nullable', 'boolean'],
            'options.glossary' => ['nullable', 'boolean'],
            'options.questions' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $options = array_merge(
            ['intro' => true, 'interview' => true, 'tech' => true, 'glossary' => true, 'questions' => 10],
            $data['options'] ?? []
        );

        try {
            $generation = $service->generate(Target::findOrFail($data['target_id']), $options);
        } catch (LlmException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        return response()->json([
            'id' => $generation->id,
            'status' => $generation->status,
            'model' => $generation->llm_model,
            'content' => $generation->response_json,
        ], 201);
    }

    public function approve(Generation $generation, GenerationService $service): JsonResponse
    {
        try {
            $result = $service->approve($generation);
        } catch (LlmException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        return response()->json([...$result, 'status' => 'approved']);
    }

    public function discard(Generation $generation, GenerationService $service): JsonResponse
    {
        return response()->json($service->discard($generation));
    }
}
