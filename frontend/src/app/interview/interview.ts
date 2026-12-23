import { Component, OnInit, inject, signal } from '@angular/core';
import { ApiService } from '../api.service';
import { AudioPlayerService } from '../audio-player.service';
import { GuidedDrill } from '../guided/guided-drill';
import { InterviewResult, Sentence, Text } from '../models';
import { RecorderService } from '../recorder.service';

@Component({
  selector: 'app-interview',
  imports: [GuidedDrill],
  templateUrl: './interview.html',
  styleUrl: './interview.scss',
})
export class Interview implements OnInit {
  private readonly api = inject(ApiService);
  private readonly recorder = inject(RecorderService);
  protected readonly player = inject(AudioPlayerService);

  protected readonly mode = signal<'free' | 'guided'>('free');

  protected readonly texts = signal<Text[]>([]);
  protected readonly selected = signal<Sentence | null>(null);
  protected readonly result = signal<InterviewResult | null>(null);
  protected readonly error = signal<string | null>(null);
  protected readonly loading = signal(true);
  protected readonly uploading = signal(false);
  protected readonly hasRecording = signal(false);
  protected readonly recording = this.recorder.recording;

  private yourBlob: Blob | null = null;

  ngOnInit(): void {
    this.api.getTexts('interview').subscribe({
      next: (texts) => {
        this.texts.set(texts);
        this.loading.set(false);
      },
      error: () => {
        this.error.set('Falha ao carregar as perguntas.');
        this.loading.set(false);
      },
    });
  }

  select(sentence: Sentence): void {
    this.selected.set(sentence);
    this.result.set(null);
    this.error.set(null);
    this.hasRecording.set(false);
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

  playQuestion(): void {
    const question = this.selected();
    if (!question) return;

    this.api.tts(question.en).subscribe({
      next: (blob) => this.player.play(blob, 'Piper'),
      error: () => this.error.set('Falha ao gerar o áudio da pergunta.'),
    });
  }

  playYourRecording(): void {
    if (!this.yourBlob) return;
    this.player.play(this.yourBlob, 'você');
  }

  entries(values: Record<string, number>): [string, number][] {
    return Object.entries(values);
  }

  private upload(blob: Blob): void {
    const question = this.selected();
    if (!question || blob.size === 0) return;

    this.uploading.set(true);
    this.storeYourAudio(blob);

    this.api.createInterview(question.id, blob).subscribe({
      next: (result) => {
        this.result.set(result);
        this.uploading.set(false);
      },
      error: (err) => {
        this.error.set(err?.error?.message ?? 'Falha ao analisar a resposta.');
        this.uploading.set(false);
      },
    });
  }

  private storeYourAudio(blob: Blob): void {
    this.yourBlob = blob;
    this.hasRecording.set(true);
  }
}
