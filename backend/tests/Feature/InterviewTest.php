<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Sentence;
use App\Models\Text;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InterviewTest extends TestCase
{
    use RefreshDatabase;

    private function question(): Sentence
    {
        $text = Text::create(['title' => 'Interview questions', 'kind' => 'interview']);

        return $text->sentences()->create([
            'position' => 1,
            'en' => 'Tell me about yourself.',
        ]);
    }

    public function test_interview_answer_is_transcribed_analyzed_and_stored(): void
    {
        Storage::fake('audio');
        Http::fake([
            '*/transcribe' => Http::response([
                'text' => 'I I think, uh, this is a good answer.',
                'duration' => 6.0,
            ]),
        ]);

        $question = $this->question();

        $response = $this->postJson('/api/interview', [
            'question_id' => $question->id,
            'audio' => UploadedFile::fake()->create('answer.webm', 10, 'audio/webm'),
        ]);

        $response->assertOk()
            ->assertJsonPath('transcript', 'I I think, uh, this is a good answer.')
            ->assertJsonPath('filler_total', 1)
            ->assertJsonPath('repetition_total', 1)
            ->assertJsonPath('word_count', 9)
            ->assertJsonPath('wpm', 90);

        $attempt = Attempt::firstOrFail();
        $this->assertSame('interview', $attempt->mode);
        $this->assertSame($question->id, $attempt->sentence_id);
        Storage::disk('audio')->assertExists($attempt->audio_path);
    }

    public function test_interview_speech_failure_returns_502(): void
    {
        Storage::fake('audio');
        Http::fake([
            '*/transcribe' => Http::response(['message' => 'boom'], 500),
        ]);

        $this->postJson('/api/interview', [
            'question_id' => $this->question()->id,
            'audio' => UploadedFile::fake()->create('answer.webm', 10, 'audio/webm'),
        ])->assertStatus(502);

        $this->assertDatabaseCount('attempts', 0);
    }

    public function test_interview_returns_segments_with_confidence_flags(): void
    {
        Storage::fake('audio');
        Http::fake([
            '*/transcribe' => Http::response([
                'text' => 'I worked with payments and queues.',
                'duration' => 5.0,
                'segments' => [
                    ['start' => 0.0, 'end' => 2.0, 'text' => 'I worked with payments', 'avg_logprob' => -0.2],
                    ['start' => 2.0, 'end' => 5.0, 'text' => 'and queues', 'avg_logprob' => -1.4],
                ],
            ]),
        ]);

        $response = $this->postJson('/api/interview', [
            'question_id' => $this->question()->id,
            'audio' => UploadedFile::fake()->create('answer.webm', 10, 'audio/webm'),
        ]);

        $response->assertOk()
            ->assertJsonPath('segments.0.uncertain', false)
            ->assertJsonPath('segments.1.uncertain', true)
            ->assertJsonPath('low_confidence_total', 1);
    }

    public function test_interview_feedback_requires_configuration(): void
    {
        $attempt = $this->interviewAttempt();

        $this->postJson('/api/interview/feedback', ['attempt_id' => $attempt->id])
            ->assertStatus(503);
    }

    public function test_interview_feedback_is_generated_when_configured(): void
    {
        $this->configureLlm();
        Http::fake([
            'llm.test/*' => Http::response([
                'choices' => [['message' => ['content' => json_encode([
                    'answers_question' => 'partially',
                    'verdict' => 'A resposta foi relevante, mas faltou um exemplo concreto.',
                    'strengths' => ['Tom claro'],
                    'improvements' => ['Cite um projeto específico'],
                    'suggested_answer' => 'In my last project I worked with payments and queues.',
                ])]]],
            ]),
        ]);

        $attempt = $this->interviewAttempt();

        $this->postJson('/api/interview/feedback', ['attempt_id' => $attempt->id])
            ->assertOk()
            ->assertJsonPath('answers_question', 'partially')
            ->assertJsonPath('improvements.0', 'Cite um projeto específico');

        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'], 'Tell me about yourself')
            && str_contains($request['messages'][1]['content'], 'payments and queues'));
    }

    public function test_interview_feedback_llm_failure_returns_502(): void
    {
        $this->configureLlm();
        Http::fake(['*' => Http::response(['error' => 'boom'], 500)]);

        $this->postJson('/api/interview/feedback', ['attempt_id' => $this->interviewAttempt()->id])
            ->assertStatus(502);
    }

    public function test_expected_answer_is_generated_and_saved(): void
    {
        $this->configureLlm();
        Http::fake([
            'llm.test/*' => Http::response([
                'choices' => [['message' => ['content' => json_encode([
                    'answer_en' => "Hi, I'm Bruno. I'm a backend developer.",
                    'tips_pt' => 'Comece com nome e papel.',
                ])]]],
            ]),
        ]);

        $question = $this->question();

        $this->postJson('/api/interview/answer', ['question_id' => $question->id])
            ->assertOk()
            ->assertJsonPath('answer_en', "Hi, I'm Bruno. I'm a backend developer.");

        $this->assertSame(
            "Hi, I'm Bruno. I'm a backend developer.",
            $question->fresh()->answer_en
        );
    }

    private function interviewAttempt(): Attempt
    {
        return Attempt::create([
            'sentence_id' => $this->question()->id,
            'mode' => 'interview',
            'transcript' => 'I worked with payments and queues.',
            'score' => 0,
            'diff_json' => [
                'wpm' => 120,
                'filler_total' => 1,
                'repetition_total' => 0,
                'segments' => [
                    ['text' => 'and queues', 'avg_logprob' => -1.4, 'uncertain' => true],
                ],
            ],
            'wpm' => 120,
        ]);
    }

    private function configureLlm(): void
    {
        $settings = app(SettingsService::class);
        $settings->set(SettingsService::LLM_API_KEY, 'test-key');
        $settings->set(SettingsService::LLM_BASE_URL, 'https://llm.test/v1');
        $settings->set(SettingsService::LLM_MODEL, 'test-model');
    }
}
