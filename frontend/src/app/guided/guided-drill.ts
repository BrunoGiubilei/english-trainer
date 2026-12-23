import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../api.service';
import { AudioPlayerService } from '../audio-player.service';
import { AttemptResult, InterviewFeedbackResult, InterviewResult, Text } from '../models';
import { RecorderService } from '../recorder.service';
import {
  DrillProgress,
  MAX_LEVEL,
  PASS_SCORE,
  completeSentence,
  enterAnswerStage,
  goToLevel,
  goToSentence,
  initialProgress,
  isFinished,
  maskSentence,
  restartSentence,
} from './guided-logic';

const LEGACY_STORAGE_KEY = 'english-trainer.guided.v1';
const V2_STORAGE_PREFIX = 'english-trainer.guided.v2';

function storageKey(textId: number): string {
  return `english-trainer.guided.v3.${textId}`;
}

@Component({
  selector: 'app-guided-drill',
  imports: [FormsModule],
  templateUrl: './guided-drill.html',
  styleUrl: './guided-drill.scss',
})
export class GuidedDrill implements OnInit {
  private readonly api = inject(ApiService);
  private readonly recorder = inject(RecorderService);
  protected readonly player = inject(AudioPlayerService);

  protected readonly maxLevel = MAX_LEVEL;
  protected readonly passScore = PASS_SCORE;
  protected readonly levels = Array.from({ length: MAX_LEVEL + 1 }, (_, index) => index);

  protected readonly texts = signal<Text[]>([]);
  protected readonly selectedTextId = signal<number | null>(null);
  protected readonly sentences = computed(() => {
    const id = this.selectedTextId();
    const text = this.texts().find((item) => item.id === id) ?? this.texts()[0];

    return text?.sentences ?? [];
  });
  protected readonly progress = signal<DrillProgress>(initialProgress(0));
  protected readonly stage = computed(() => this.progress().stage ?? 'repeat');

  protected readonly repeatResult = signal<AttemptResult | null>(null);
  protected readonly answerResult = signal<InterviewResult | null>(null);
  protected readonly feedback = signal<InterviewFeedbackResult | null>(null);
  protected readonly feedbackEnabled = signal(false);
  protected readonly feedbackLoading = signal(false);
  protected readonly answerLoading = signal(false);
  protected readonly expectedOpen = signal(true);
  protected readonly message = signal<string | null>(null);
  protected readonly error = signal<string | null>(null);
  protected readonly loading = signal(true);
  protected readonly uploading = signal(false);
  protected readonly hasRecording = signal(false);
  protected readonly recording = this.recorder.recording;

  protected readonly current = computed(() => this.sentences()[this.progress().index] ?? null);
  protected readonly masked = computed(() => {
    const sentence = this.current();
    const answer = sentence?.answer_en ?? '';

    return answer ? maskSentence(answer, this.progress().level) : [];
  });
  protected readonly finished = computed(() => isFinished(this.progress()));
  protected readonly uncertainSegments = computed(
    () => this.answerResult()?.segments.filter((segment) => segment.uncertain) ?? [],
  );
  protected readonly recordLabel = computed(() => {
    if (this.recording()) return 'Parar';
    if (this.uploading()) return 'Analisando...';

    return this.stage() === 'repeat' ? 'Gravar repetição' : 'Responder';
  });

  private yourBlob: Blob | null = null;
  private recordingStage: 'repeat' | 'answer' | null = null;

  ngOnInit(): void {
    this.api.getTexts('interview').subscribe({
      next: (texts) => {
        this.texts.set(texts);
        const defaultText = texts.find((text) => text.title === 'Interview questions') ?? texts[0];
        this.selectedTextId.set(defaultText?.id ?? null);
        this.progress.set(
          this.restore(defaultText?.id ?? null, defaultText?.sentences.length ?? 0),
        );
        this.loading.set(false);
      },
      error: () => {
        this.error.set('Falha ao carregar as perguntas.');
        this.loading.set(false);
      },
    });

    this.api.getFeedbackStatus().subscribe({
      next: (status) => this.feedbackEnabled.set(status.enabled),
      error: () => this.feedbackEnabled.set(false),
    });
  }

  selectText(textId: number): void {
    if (this.selectedTextId() === textId) return;

    this.persist(this.progress(), this.selectedTextId());
    this.selectedTextId.set(textId);
    this.clearResults();

    const total = this.texts().find((text) => text.id === textId)?.sentences.length ?? 0;
    this.progress.set(this.restore(textId, total));
  }

  async toggleRecording(): Promise<void> {
    this.error.set(null);

    if (this.recording()) {
      const blob = await this.recorder.stop();
      const stage = this.recordingStage;
      this.recordingStage = null;

      if (stage === 'repeat') this.uploadRepeat(blob);
      else this.uploadAnswer(blob);

      return;
    }

    this.recordingStage = this.stage();
    this.message.set(null);

    try {
      await this.recorder.start();
    } catch {
      this.recordingStage = null;
      this.error.set('Não foi possível acessar o microfone. Verifique a permissão do navegador.');
    }
  }

  playQuestion(): void {
    const sentence = this.current();
    if (!sentence) return;

    this.api.tts(sentence.en).subscribe({
      next: (blob) => this.player.play(blob, 'pergunta'),
      error: () => this.error.set('Falha ao gerar o áudio da pergunta.'),
    });
  }

  playExpected(): void {
    const answer = this.current()?.answer_en;
    if (!answer) return;

    this.api.tts(answer).subscribe({
      next: (blob) => this.player.play(blob, 'resposta'),
      error: () => this.error.set('Falha ao gerar o áudio da resposta.'),
    });
  }

  playSuggested(): void {
    const suggested = this.feedback()?.suggested_answer;
    if (!suggested) return;

    this.api.tts(suggested).subscribe({
      next: (blob) => this.player.play(blob, 'sugestão'),
      error: () => this.error.set('Falha ao gerar o áudio da sugestão.'),
    });
  }

  playYourRecording(): void {
    if (!this.yourBlob) return;
    this.player.play(this.yourBlob, 'você');
  }

  setLevel(level: number): void {
    this.updateProgress(goToLevel(this.progress(), level));
  }

  jumpTo(index: number): void {
    this.clearResults();
    this.updateProgress(goToSentence(this.progress(), index, this.sentences().length));
  }

  restart(): void {
    this.clearResults();
    this.updateProgress(restartSentence(this.progress()));
    this.message.set('Pergunta reiniciada. Ouça e repita antes de responder.');
  }

  skipRepeat(): void {
    this.clearResults();
    this.updateProgress(enterAnswerStage(this.progress()));
    this.message.set('Resposta liberada. Grave sua resposta.');
  }

  nextQuestion(): void {
    this.clearResults();
    const next = completeSentence(this.progress(), this.sentences().length);
    this.updateProgress(next);

    if (isFinished(next)) {
      this.message.set('Todas as perguntas respondidas! 🎉');
    }
  }

  resetAll(): void {
    const textId = this.selectedTextId();
    if (textId !== null) {
      localStorage.removeItem(storageKey(textId));
    }
    this.clearResults();
    this.progress.set(initialProgress(this.sentences().length));
  }

  generateAnswer(): void {
    const sentence = this.current();
    if (!sentence) return;

    this.answerLoading.set(true);
    this.api.generateExpectedAnswer(sentence.id).subscribe({
      next: (response) => {
        this.texts.set(
          this.texts().map((text) =>
            text.id === sentence.text_id
              ? {
                  ...text,
                  sentences: text.sentences.map((item) =>
                    item.id === sentence.id
                      ? { ...item, answer_en: response.answer_en, tips_pt: response.tips_pt }
                      : item,
                  ),
                }
              : text,
          ),
        );
        this.answerLoading.set(false);
      },
      error: (err) => {
        this.error.set(err?.error?.message ?? 'Falha ao gerar a resposta esperada.');
        this.answerLoading.set(false);
      },
    });
  }

  requestFeedback(): void {
    const result = this.answerResult();
    if (!result) return;

    this.feedbackLoading.set(true);
    this.feedback.set(null);
    this.api.getInterviewFeedback(result.attempt_id).subscribe({
      next: (feedback) => {
        this.feedback.set(feedback);
        this.feedbackLoading.set(false);
      },
      error: (err) => {
        this.error.set(err?.error?.message ?? 'Falha ao validar a resposta.');
        this.feedbackLoading.set(false);
      },
    });
  }

  chipClass(score: number): string {
    if (score >= 80) return 'good';
    if (score >= 60) return 'ok';
    return 'bad';
  }

  entries(values: Record<string, number>): [string, number][] {
    return Object.entries(values);
  }

  verdictLabel(verdict: 'yes' | 'partially' | 'no'): string {
    return verdict === 'yes'
      ? 'Responde à pergunta'
      : verdict === 'partially'
        ? 'Responde em parte'
        : 'Não responde à pergunta';
  }

  private uploadRepeat(blob: Blob): void {
    const sentence = this.current();
    if (!sentence || blob.size === 0) return;

    this.uploading.set(true);
    this.storeYourAudio(blob);

    this.api.createAttempt(sentence.id, blob, 'question_repeat').subscribe({
      next: (result) => {
        this.repeatResult.set(result);
        this.uploading.set(false);

        if (result.score >= PASS_SCORE) {
          this.message.set('Boa! Pergunta repetida. Agora responda.');
          this.updateProgress(enterAnswerStage(this.progress()));
        } else {
          this.message.set(
            `Repita a pergunta com calma (${PASS_SCORE}% libera a resposta) ou pule.`,
          );
        }
      },
      error: (err) => {
        this.error.set(err?.error?.message ?? 'Falha ao avaliar a repetição.');
        this.uploading.set(false);
      },
    });
  }

  private uploadAnswer(blob: Blob): void {
    const sentence = this.current();
    if (!sentence || blob.size === 0) return;

    this.uploading.set(true);
    this.storeYourAudio(blob);

    this.api.createInterview(sentence.id, blob).subscribe({
      next: (result) => {
        this.answerResult.set(result);
        this.feedback.set(null);
        this.uploading.set(false);
        this.markCurrentDone();
      },
      error: (err) => {
        this.error.set(err?.error?.message ?? 'Falha ao analisar a resposta.');
        this.uploading.set(false);
      },
    });
  }

  private markCurrentDone(): void {
    const progress = this.progress();
    this.updateProgress({
      ...progress,
      done: progress.done.map((value, index) => (index === progress.index ? true : value)),
    });
  }

  private storeYourAudio(blob: Blob): void {
    this.yourBlob = blob;
    this.hasRecording.set(true);
  }

  private clearResults(): void {
    this.repeatResult.set(null);
    this.answerResult.set(null);
    this.feedback.set(null);
    this.message.set(null);
  }

  private updateProgress(progress: DrillProgress): void {
    this.progress.set(progress);
    this.persist(progress);
  }

  private persist(progress: DrillProgress, textId = this.selectedTextId()): void {
    if (textId === null) return;
    localStorage.setItem(storageKey(textId), JSON.stringify(progress));
  }

  private restore(textId: number | null, total: number): DrillProgress {
    const fresh = initialProgress(total);
    if (textId === null) return fresh;

    let raw = localStorage.getItem(storageKey(textId));

    // migra v2 (sem etapa) e v1 (chave única) sem perder o progresso
    if (!raw) raw = localStorage.getItem(`${V2_STORAGE_PREFIX}.${textId}`);
    if (!raw) {
      const legacy = localStorage.getItem(LEGACY_STORAGE_KEY);
      if (legacy) {
        raw = legacy;
        localStorage.removeItem(LEGACY_STORAGE_KEY);
      }
    }

    if (!raw) return fresh;

    try {
      const saved = JSON.parse(raw) as Partial<DrillProgress>;
      const done = Array.isArray(saved.done) ? saved.done.map(Boolean).slice(0, total) : [];
      const index = Math.min(Math.max(0, Number(saved.index) || 0), Math.max(0, total - 1));

      return {
        index,
        level: Math.min(Math.max(0, Number(saved.level) || 0), MAX_LEVEL),
        done: Array.from({ length: total }, (_, i) => done[i] ?? false),
        stage: saved.stage === 'answer' ? 'answer' : 'repeat',
      };
    } catch {
      return fresh;
    }
  }
}
