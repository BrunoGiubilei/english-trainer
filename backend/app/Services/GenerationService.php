<?php

namespace App\Services;

use App\Models\Generation;
use App\Models\Profile;
use App\Models\Target;
use App\Models\Text;
use App\Models\Word;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class GenerationService
{
    public function __construct(private readonly LlmService $llm) {}

    /**
     * @param  array{intro: bool, interview: bool, tech: bool, glossary: bool, questions: int}  $options
     */
    public function generate(Target $target, array $options): Generation
    {
        $profile = Profile::current();
        $prompt = $this->buildPrompt($profile, $target, $options);

        $content = $this->llm->chat(
            [
                [
                    'role' => 'system',
                    'content' => 'You generate English practice content for a developer interview trainer. Reply with JSON only.',
                ],
                ['role' => 'user', 'content' => $prompt],
            ],
            $this->schema(),
            180
        );

        $data = $this->parse($content);

        return Generation::create([
            'target_id' => $target->id,
            'llm_model' => $this->llm->model(),
            'prompt' => $prompt,
            'response_json' => $data,
            'status' => 'draft',
        ]);
    }

    /**
     * @return array{texts: int, words: int}
     *
     * @throws ValidationException
     */
    public function approve(Generation $generation): array
    {
        if ($generation->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => 'Esta geração já foi aprovada ou descartada.',
            ]);
        }

        $content = $this->parse(json_encode($generation->response_json));
        $texts = 0;
        $words = 0;

        foreach ($content['texts'] as $item) {
            $text = Text::create([
                'target_id' => $generation->target_id,
                'title' => $item['title'],
                'kind' => $item['kind'],
                'source' => 'ai',
                'body' => implode(' ', $item['sentences']),
            ]);

            foreach ($item['sentences'] as $index => $sentence) {
                $text->sentences()->create([
                    'position' => $index + 1,
                    'en' => $sentence,
                ]);
            }

            $texts++;
        }

        foreach ($content['words'] ?? [] as $word) {
            Word::updateOrCreate(
                ['term' => $word['term']],
                [
                    'translation_pt' => $word['translation_pt'] ?? null,
                    'phonetic' => $word['phonetic'] ?? null,
                    'tech_tag' => $word['tech_tag'] ?? null,
                    'source' => 'ai',
                ]
            );
            $words++;
        }

        $generation->update(['status' => 'approved']);

        return ['texts' => $texts, 'words' => $words];
    }

    public function discard(Generation $generation): Generation
    {
        $generation->update(['status' => 'discarded']);

        return $generation;
    }

    /**
     * @return array{texts: array<int, array{title: string, kind: string, sentences: array<int, string>}>, words: array<int, array<string, string>>}
     *
     * @throws LlmException
     */
    private function parse(?string $content): array
    {
        $data = json_decode((string) $content, true);

        if (! is_array($data)) {
            throw new LlmException('O LLM não retornou um JSON válido.');
        }

        $validator = Validator::make($data, [
            'texts' => ['required', 'array', 'min:1', 'max:10'],
            'texts.*.title' => ['required', 'string', 'max:120'],
            'texts.*.kind' => ['required', 'in:intro,interview,tech,other'],
            'texts.*.sentences' => ['required', 'array', 'min:1', 'max:60'],
            'texts.*.sentences.*' => ['string', 'max:500'],
            'words' => ['array', 'max:100'],
            'words.*.term' => ['required', 'string', 'max:80'],
            'words.*.translation_pt' => ['nullable', 'string', 'max:160'],
            'words.*.phonetic' => ['nullable', 'string', 'max:80'],
            'words.*.tech_tag' => ['nullable', 'string', 'max:40'],
        ]);

        if ($validator->fails()) {
            throw new LlmException('O conteúdo gerado veio incompleto: '.$validator->errors()->first());
        }

        $validated = $validator->validated();
        $validated['words'] ??= [];

        return $validated;
    }

    /**
     * @param  array{intro: bool, interview: bool, tech: bool, glossary: bool, questions: int}  $options
     */
    private function buildPrompt(Profile $profile, Target $target, array $options): string
    {
        $technologies = implode(', ', $target->technologies ?? []);
        $wanted = [];

        if ($options['intro']) {
            $wanted[] = 'one intro text (kind "intro") with 6-10 spoken sentences about the person';
        }
        if ($options['interview']) {
            $wanted[] = "one interview questions text (kind \"interview\") with {$options['questions']} realistic questions for this job";
            $wanted[] = 'one answer templates text (kind "interview") with 5-8 spoken sentences the person can use to answer';
        }
        if ($options['tech']) {
            $wanted[] = 'one tech talk text (kind "tech") about the listed technologies, with 6-10 spoken sentences';
        }
        if ($options['glossary']) {
            $wanted[] = 'glossary words for the main technologies (term in English, translation_pt, phonetic in readable spelling, tech_tag)';
        }

        $wantedList = implode("\n- ", $wanted);

        return <<<PROMPT
        You generate English practice content for a Brazilian developer preparing for job interviews.

        PERSON
        - Name: {$profile->name}
        - Headline: {$profile->headline}
        - Location: {$profile->location}
        - Years of experience: {$profile->years_experience}
        - English level: {$profile->english_level}
        - Personal intro written by the person: {$profile->personal_intro}

        TARGET JOB
        - Title: {$target->title}
        - Company: {$target->company}
        - Job description: {$target->job_description}
        - Technologies: {$technologies}
        - Extra text from the person: {$target->base_text}

        GENERATE
        - {$wantedList}

        RULES
        - All practice sentences in English, natural spoken style; first person for intro and answer templates.
        - Only use facts from PERSON. Never invent companies, degrees, dates or achievements.
        - Keep each sentence short enough to say out loud (max ~25 words).
        - Questions must be realistic for this specific job.
        - Glossary: translation_pt in Brazilian Portuguese, phonetic as a simple readable spelling.
        - Reply with JSON only, exactly in the requested shape.
        PROMPT;
    }

    /**
     * JSON Schema usado no response_format estruturado do LLM.
     *
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'texts' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'properties' => [
                            'title' => ['type' => 'string'],
                            'kind' => ['type' => 'string', 'enum' => ['intro', 'interview', 'tech', 'other']],
                            'sentences' => ['type' => 'array', 'items' => ['type' => 'string']],
                        ],
                        'required' => ['title', 'kind', 'sentences'],
                    ],
                ],
                'words' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'properties' => [
                            'term' => ['type' => 'string'],
                            'translation_pt' => ['type' => 'string'],
                            'phonetic' => ['type' => 'string'],
                            'tech_tag' => ['type' => 'string'],
                        ],
                        'required' => ['term', 'translation_pt', 'phonetic', 'tech_tag'],
                    ],
                ],
            ],
            'required' => ['texts', 'words'],
        ];
    }
}
