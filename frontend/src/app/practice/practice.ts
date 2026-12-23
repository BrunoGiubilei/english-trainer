import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { ApiService } from '../api.service';
import { AudioPlayerService } from '../audio-player.service';
import { AttemptResult, Sentence, Target, Text, TextKind } from '../models';
import { RecorderService } from '../recorder.service';

const KIND_OPTIONS: { value: TextKind | 'all'; label: string }[] = [
  { value: 'all', label: 'Todos' },
  { value: 'intro', label: 'Intro' },
  { value: 'interview', label: 'Entrevista' },
  { value: 'tech', label: 'Tech' },
];

@Component({
  selector: 'app-practice',
  imports: [],
  templateUrl: './practice.html',
  styleUrl: './practice.scss',
})
export class Practice implements OnInit {
  private readonly api = inject(ApiService);
  private readonly recorder = inject(RecorderService);
  protected readonly player = inject(AudioPlayerService);

  protected readonly kindOptions = KIND_OPTIONS;
  protected readonly kind = signal<TextKind | 'all'>('all');
  protected readonly targets = signal<Target[]>([]);
  protected readonly targetId = signal<number | null>(null);
  protected readonly texts = signal<Text[]>([]);
  protected readonly selected = signal<Sentence | null>(null);
  protected readonly result = signal<AttemptResult | null>(null);
  protected readonly error = signal<string | null>(null);
  protected readonly loading = signal(true);
  protected readonly uploading = signal(false);
  protected readonly hasRecording = signal(false);
  protected readonly feedbackEnabled = signal(false);
  protected readonly feedback = signal<string | null>(null);
  protected readonly feedbackLoading = signal(false);
  protected readonly recording = this.recorder.recording;

  protected readonly errorEntries = computed(() =>
    Object.entries(this.result()?.errors ?? {}).map(([key, count]) => ({
      key,
      count,
      label: ERROR_LABELS[key] ?? key,
    }))
  );

  private yourBlob: Blob | null = null;

  ngOnInit(): void {
    this.loadTexts();
    this.api.getTargets().subscribe({
      next: (targets) => this.targets.set(targets),
      error: () => {},
    });
    this.api.getFeedbackStatus().subscribe({
      next: (status) => this.feedbackEnabled.set(status.enabled),
      error: () => this.feedbackEnabled.set(false),
    });
  }

  setTarget(targetId: number | null): void {
    if (this.targetId() === targetId) return;
    this.targetId.set(targetId);
    this.selected.set(null);
    this.result.set(null);
    this.hasRecording.set(false);
    this.loadTexts();
  }

  archive(text: Text): void {
    if (!confirm(`Arquivar o texto "${text.title}"? As tentativas continuam salvas.`)) {
      return;
    }

    this.api.archiveText(text.id, true).subscribe(() => {
      this.selected.set(null);
      this.loadTexts();
    });
  }

  setKind(kind: TextKind | 'all'): void {
    if (this.kind() === kind) return;
    this.kind.set(kind);
    this.selected.set(null);
    this.result.set(null);
    this.hasRecording.set(false);
    this.loadTexts();
  }

  select(sentence: Sentence): void {
    this.selected.set(sentence);
    this.result.set(null);
    this.error.set(null);
    this.hasRecording.set(false);
    this.feedback.set(null);
  }

  async toggleRecording(): Promise<void> {
    this.error.set(null);

    if (this.recording()) {
      const blob = await this.recorder.stop();
      this.upload(blob);
      return;
    }

    this.result.set(null);
    try {
      await this.recorder.start();
    } catch {
      this.error.set('Não foi possível acessar o microfone. Verifique a permissão do navegador.');
    }
  }

  playYourRecording(): void {
    if (!this.yourBlob) return;
    this.player.play(this.yourBlob, 'você');
  }

  playPiper(): void {
    const sentence = this.selected();
    if (!sentence) return;

    this.api.tts(sentence.en).subscribe({
      next: (blob) => this.player.play(blob, 'Piper'),
      error: () => this.error.set('Falha ao gerar o áudio da frase.'),
    });
  }

  scoreClass(): string {
    const score = this.result()?.score ?? 0;
    if (score >= 80) return 'score good';
    if (score >= 60) return 'score ok';
    return 'score bad';
  }

  nextSentence(): Sentence | null {
    const all = this.texts().flatMap((text) => text.sentences);
    const index = all.findIndex((sentence) => sentence.id === this.selected()?.id);

    return index >= 0 && index + 1 < all.length ? all[index + 1] : null;
  }

  requestFeedback(): void {
    const result = this.result();
    if (!result) return;

    this.feedbackLoading.set(true);
    this.feedback.set(null);
    this.api.getFeedback(result.attempt_id).subscribe({
      next: (response) => {
        this.feedback.set(response.feedback);
        this.feedbackLoading.set(false);
      },
      error: (err) => {
        this.error.set(err?.error?.message ?? 'Falha ao gerar a correção.');
        this.feedbackLoading.set(false);
      },
    });
  }

  private loadTexts(): void {
    this.loading.set(true);
    this.api.getTexts(this.kind(), this.targetId()).subscribe({
      next: (texts) => {
        this.texts.set(texts);
        this.loading.set(false);
      },
      error: () => {
        this.error.set('Falha ao carregar os textos.');
        this.loading.set(false);
      },
    });
  }

  private upload(blob: Blob): void {
    const sentence = this.selected();
    if (!sentence || blob.size === 0) return;

    this.uploading.set(true);
    this.storeYourAudio(blob);

    this.api.createAttempt(sentence.id, blob).subscribe({
      next: (result) => {
        this.result.set(result);
        this.uploading.set(false);
        this.loadTexts();
      },
      error: (err) => {
        this.error.set(err?.error?.message ?? 'Falha ao avaliar o áudio.');
        this.uploading.set(false);
      },
    });
  }

  private storeYourAudio(blob: Blob): void {
    this.yourBlob = blob;
    this.hasRecording.set(true);
  }
}

const ERROR_LABELS: Record<string, string> = {
  article: 'artigos (a / an / the)',
  plural: 'plural (-s / -es)',
  ed: 'passado (-ed)',
  ing: 'gerúndio (-ing)',
  word: 'palavra trocada',
  missing: 'palavras faltando',
  extra: 'palavras extras',
  filler: 'fillers (uh / um / like)',
};
