import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { ApiService } from '../api.service';
import { DueWordsResponse, Word, WordReviewResult } from '../models';

@Component({
  selector: 'app-vocabulary',
  imports: [],
  templateUrl: './vocabulary.html',
  styleUrl: './vocabulary.scss',
})
export class Vocabulary implements OnInit {
  private readonly api = inject(ApiService);

  protected readonly queue = signal<Word[]>([]);
  protected readonly index = signal(0);
  protected readonly stats = signal<DueWordsResponse['stats'] | null>(null);
  protected readonly revealed = signal(false);
  protected readonly loading = signal(true);
  protected readonly error = signal<string | null>(null);
  protected readonly lastResult = signal<WordReviewResult | null>(null);
  protected readonly current = computed(() => this.queue()[this.index()] ?? null);

  ngOnInit(): void {
    this.load();
  }

  review(quality: number): void {
    const word = this.current();
    if (!word) return;

    this.api.reviewWord(word.id, quality).subscribe({
      next: (result) => {
        this.lastResult.set(result);
        this.revealed.set(false);

        if (this.index() + 1 < this.queue().length) {
          this.index.update((index) => index + 1);
        } else {
          this.load();
        }
      },
      error: () => this.error.set('Falha ao registrar a revisão.'),
    });
  }

  private load(): void {
    this.loading.set(true);
    this.error.set(null);

    this.api.getDueWords().subscribe({
      next: (response) => {
        this.queue.set(response.due);
        this.stats.set(response.stats);
        this.index.set(0);
        this.revealed.set(false);
        this.loading.set(false);
      },
      error: () => {
        this.error.set('Falha ao carregar as palavras.');
        this.loading.set(false);
      },
    });
  }
}
