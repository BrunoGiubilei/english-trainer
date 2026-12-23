import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../api.service';
import { AudioPlayerService } from '../audio-player.service';

interface HistoryItem {
  id: string;
  text: string;
}

const DRAFT_KEY = 'english-trainer.listen.text';
const HISTORY_KEY = 'english-trainer.listen.history';
const MAX_CHARS = 5000;

function makeId(): string {
  return typeof crypto !== 'undefined' && 'randomUUID' in crypto
    ? crypto.randomUUID()
    : `${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

function loadHistory(): HistoryItem[] {
  try {
    const parsed = JSON.parse(localStorage.getItem(HISTORY_KEY) ?? '[]');

    if (!Array.isArray(parsed)) return [];

    return parsed
      .filter((item) => item && typeof item.text === 'string')
      .map((item) => ({ id: String(item.id ?? makeId()), text: String(item.text) }));
  } catch {
    return [];
  }
}

@Component({
  selector: 'app-listen',
  imports: [FormsModule],
  templateUrl: './listen.html',
  styleUrl: './listen.scss',
})
export class Listen {
  private readonly api = inject(ApiService);
  protected readonly player = inject(AudioPlayerService);

  protected readonly maxChars = MAX_CHARS;
  protected readonly draft = signal(localStorage.getItem(DRAFT_KEY) ?? '');
  protected readonly history = signal<HistoryItem[]>(loadHistory());
  protected readonly loadingId = signal<string | null>(null);
  protected readonly error = signal<string | null>(null);

  updateDraft(value: string): void {
    const limited = value.slice(0, MAX_CHARS);
    this.draft.set(limited);
    localStorage.setItem(DRAFT_KEY, limited);
  }

  /** Enter adiciona ao histórico; Shift+Enter mantém a quebra de linha. */
  onKeydown(event: KeyboardEvent): void {
    if (event.key !== 'Enter' || event.shiftKey) return;

    event.preventDefault();
    this.addToHistory();
  }

  addToHistory(): void {
    const text = this.draft().trim();
    if (!text) return;

    // mais recente primeiro para aparecer sem precisar rolar
    this.setHistory([{ id: makeId(), text }, ...this.history()]);
    this.updateDraft('');
  }

  remove(id: string): void {
    this.setHistory(this.history().filter((item) => item.id !== id));
  }

  clearHistory(): void {
    this.setHistory([]);
  }

  speak(item: HistoryItem): void {
    this.error.set(null);
    this.loadingId.set(item.id);

    this.api.tts(item.text).subscribe({
      next: (blob) => {
        this.player.play(blob, 'texto');
        this.loadingId.set(null);
      },
      error: () => {
        this.error.set('Falha ao gerar o áudio. Verifique o serviço de fala.');
        this.loadingId.set(null);
      },
    });
  }

  private setHistory(items: HistoryItem[]): void {
    this.history.set(items);
    localStorage.setItem(HISTORY_KEY, JSON.stringify(items));
  }
}
