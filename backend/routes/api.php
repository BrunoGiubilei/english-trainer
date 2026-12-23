<?php

use App\Http\Controllers\AttemptController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\GenerationController;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\LlmSettingsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\SpeechController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\TextController;
use App\Http\Controllers\WordController;
use Illuminate\Support\Facades\Route;

// configuração
Route::get('/profile', [ProfileController::class, 'show']);
Route::put('/profile', [ProfileController::class, 'update']);

Route::get('/targets', [TargetController::class, 'index']);
Route::post('/targets', [TargetController::class, 'store']);
Route::put('/targets/{target}', [TargetController::class, 'update']);
Route::delete('/targets/{target}', [TargetController::class, 'destroy']);

Route::get('/settings/llm', [LlmSettingsController::class, 'show']);
Route::put('/settings/llm', [LlmSettingsController::class, 'update']);
Route::post('/settings/llm/test', [LlmSettingsController::class, 'test']);

// geração de conteúdo
Route::post('/generations', [GenerationController::class, 'store']);
Route::post('/generations/{generation}/approve', [GenerationController::class, 'approve']);
Route::post('/generations/{generation}/discard', [GenerationController::class, 'discard']);

// prática
Route::get('/texts', [TextController::class, 'index']);
Route::get('/texts/{text}', [TextController::class, 'show']);
Route::patch('/texts/{text}/archive', [TextController::class, 'archive']);

Route::post('/attempts', [AttemptController::class, 'store']);
Route::post('/interview', [InterviewController::class, 'store']);
Route::post('/interview/feedback', [InterviewController::class, 'feedback']);
Route::post('/interview/answer', [InterviewController::class, 'answer']);

Route::get('/words/due', [WordController::class, 'due']);
Route::post('/words/{word}/review', [WordController::class, 'review']);

Route::get('/progress', [ProgressController::class, 'index']);

Route::get('/feedback/status', [FeedbackController::class, 'status']);
Route::post('/feedback', [FeedbackController::class, 'store']);

Route::post('/transcribe', [SpeechController::class, 'transcribe']);
Route::post('/tts', [SpeechController::class, 'tts']);
