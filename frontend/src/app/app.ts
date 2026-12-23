import { Component, inject, signal } from '@angular/core';
import { ApiService } from './api.service';
import { AudioPlayerService } from './audio-player.service';
import { Configure } from './configure/configure';
import { Interview } from './interview/interview';
import { Listen } from './listen/listen';
import { Practice } from './practice/practice';
import { Progress } from './progress/progress';
import { Vocabulary } from './vocabulary/vocabulary';

type View = 'practice' | 'interview' | 'listen' | 'vocabulary' | 'progress' | 'configure';

@Component({
  imports: [Practice, Interview, Listen, Vocabulary, Progress, Configure],
  selector: 'app-root',
  styleUrl: './app.scss',
  templateUrl: './app.html',
  host: {
    '(document:mouseup)': 'onSelectionChange()',
    '(document:keyup)': 'onSelectionChange()',
    '(document:mousedown)': 'onDocumentMouseDown($event)',
  },
})
export class App {
  private readonly api = inject(ApiService);
  protected readonly player = inject(AudioPlayerService);

  protected readonly view = signal<View>('practice');
  protected readonly selectedText = signal('');
  protected readonly selectionPos = signal<{ top: number; left: number } | null>(null);

  protected floatingAction(): 'play' | 'stop' | null {
    if (this.player.playing() === 'seleção') return 'stop';

    return this.selectedText() ? 'play' : null;
  }

  onSelectionChange(): void {
    const selection = window.getSelection();
    const text = (selection?.toString() ?? '').replace(/_+/g, ' ').replace(/\s+/g, ' ').trim();

    if (!text || !selection || selection.rangeCount === 0) {
      this.selectedText.set('');
      return;
    }

    const rect = selection.getRangeAt(0).getBoundingClientRect();
    const top = Math.min(Math.max(8, rect.bottom + 8), window.innerHeight - 48);
    const left = Math.min(
      Math.max(8, rect.left + rect.width / 2 - 90),
      Math.max(8, window.innerWidth - 188),
    );

    this.selectionPos.set({ top, left });
    this.selectedText.set(text.slice(0, 2000));
  }

  onDocumentMouseDown(event: MouseEvent): void {
    const target = event.target as HTMLElement | null;
    if (!target?.closest('.selection-reader')) {
      this.selectedText.set('');
    }
  }

  onFloatingClick(): void {
    if (this.floatingAction() === 'stop') {
      this.player.stop();
      return;
    }

    const text = this.selectedText();
    if (!text) return;

    this.api.tts(text).subscribe({
      next: (blob) => this.player.play(blob, 'seleção'),
      error: () => {},
    });
  }
}
