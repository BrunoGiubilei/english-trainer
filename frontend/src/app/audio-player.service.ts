import { Injectable, signal } from '@angular/core';

/**
 * Reprodução de áudio centralizada: só um áudio toca por vez e sempre há
 * como pará-lo. `playing` guarda o rótulo da fonte ('Piper', 'você', ...).
 */
@Injectable({ providedIn: 'root' })
export class AudioPlayerService {
  readonly playing = signal<string | null>(null);

  private audio: HTMLAudioElement | null = null;
  private url: string | null = null;

  play(blob: Blob, label: string): void {
    this.stop();

    this.url = URL.createObjectURL(blob);
    this.audio = new Audio(this.url);
    this.playing.set(label);

    const audio = this.audio;
    audio.addEventListener('ended', () => this.finish(audio), { once: true });
    audio.addEventListener('error', () => this.finish(audio), { once: true });
    void audio.play();
  }

  stop(): void {
    this.audio?.pause();
    this.release();
  }

  private finish(audio: HTMLAudioElement): void {
    if (this.audio === audio) {
      this.release();
    }
  }

  private release(): void {
    this.audio = null;
    if (this.url) {
      URL.revokeObjectURL(this.url);
      this.url = null;
    }
    this.playing.set(null);
  }
}
