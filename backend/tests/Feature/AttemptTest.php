<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Sentence;
use App\Models\Text;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttemptTest extends TestCase
{
    use RefreshDatabase;

    private function makeSentence(): Sentence
    {
        $text = Text::create(['title' => 'Intro', 'kind' => 'intro']);

        return $text->sentences()->create([
            'position' => 1,
            'en' => 'I am a backend developer',
        ]);
    }

    public function test_attempt_is_transcribed_scored_and_stored(): void
    {
        Storage::fake('audio');
        Http::fake([
            '*/transcribe' => Http::response([
                'text' => 'i am a backend developer',
                'duration' => 3.0,
            ]),
        ]);

        $sentence = $this->makeSentence();

        $response = $this->postJson('/api/attempts', [
            'sentence_id' => $sentence->id,
            'audio' => UploadedFile::fake()->create('audio.webm', 10, 'audio/webm'),
        ]);

        $response->assertOk()
            ->assertJsonPath('score', 100)
            ->assertJsonPath('transcript', 'i am a backend developer')
            ->assertJsonPath('wpm', 100);

        $attempt = Attempt::firstOrFail();
        $this->assertSame($sentence->id, $attempt->sentence_id);
        Storage::disk('audio')->assertExists($attempt->audio_path);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/transcribe')
            && str_contains($request->body(), 'name="hint"')
            && str_contains($request->body(), 'I am a backend developer'));
    }

    public function test_speech_service_failure_returns_502(): void
    {
        Storage::fake('audio');
        Http::fake([
            '*/transcribe' => Http::response(['message' => 'boom'], 500),
        ]);

        $sentence = $this->makeSentence();

        $this->postJson('/api/attempts', [
            'sentence_id' => $sentence->id,
            'audio' => UploadedFile::fake()->create('audio.webm', 10, 'audio/webm'),
        ])->assertStatus(502);

        $this->assertDatabaseCount('attempts', 0);
    }

    public function test_sentence_must_exist(): void
    {
        $this->postJson('/api/attempts', [
            'sentence_id' => 999,
            'audio' => UploadedFile::fake()->create('audio.webm', 10, 'audio/webm'),
        ])->assertStatus(422);
    }

    public function test_question_repeat_mode_is_stored(): void
    {
        Storage::fake('audio');
        Http::fake([
            '*/transcribe' => Http::response(['text' => 'tell me about yourself', 'duration' => 3.0]),
        ]);

        $sentence = $this->makeSentence();

        $this->postJson('/api/attempts', [
            'sentence_id' => $sentence->id,
            'audio' => UploadedFile::fake()->create('audio.webm', 10, 'audio/webm'),
            'mode' => 'question_repeat',
        ])->assertOk();

        $this->assertSame('question_repeat', Attempt::firstOrFail()->mode);
    }

    public function test_invalid_mode_is_rejected(): void
    {
        $this->postJson('/api/attempts', [
            'sentence_id' => $this->makeSentence()->id,
            'audio' => UploadedFile::fake()->create('audio.webm', 10, 'audio/webm'),
            'mode' => 'hacking',
        ])->assertStatus(422);
    }
}
