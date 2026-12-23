import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { ApiService } from '../api.service';
import { ProgressResponse, Target, Text } from '../models';

@Component({
  selector: 'app-progress',
  imports: [],
  templateUrl: './progress.html',
  styleUrl: './progress.scss',
})
export class Progress implements OnInit {
  private readonly api = inject(ApiService);

  protected readonly texts = signal<Text[]>([]);
  protected readonly targets = signal<Target[]>([]);
  protected readonly data = signal<ProgressResponse | null>(null);
  protected readonly loading = signal(true);
  protected readonly error = signal<string | null>(null);
  protected readonly filterTextId = signal<number | null>(null);
  protected readonly filterTargetId = signal<number | null>(null);

  protected readonly distribution = computed(() => {
    const dist = this.data()?.score_distribution ?? {};
    const max = Math.max(1, ...Object.values(dist));

    return Object.entries(dist).map(([key, count]) => ({
      key,
      count,
      percent: Math.round((count / max) * 100),
      mid: key === '100' ? 100 : key === '80-99' ? 90 : key === '60-79' ? 70 : 30,
    }));
  });

  ngOnInit(): void {
    this.api.getTexts().subscribe((texts) => this.texts.set(texts));
    this.api.getTargets().subscribe((targets) => this.targets.set(targets));
    this.load();
  }

  onFilter(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    this.filterTextId.set(value ? Number(value) : null);
    this.load();
  }

  onTargetFilter(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    this.filterTargetId.set(value ? Number(value) : null);
    this.load();
  }

  chipClass(score: number): string {
    if (score >= 80) return 'good';
    if (score >= 60) return 'ok';
    return 'bad';
  }

  formatDate(iso: string): string {
    return new Date(iso).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
  }

  private load(): void {
    this.loading.set(true);
    this.api.getProgress({
      textId: this.filterTextId() ?? undefined,
      targetId: this.filterTargetId() ?? undefined,
    }).subscribe({
      next: (data) => {
        this.data.set(data);
        this.loading.set(false);
      },
      error: () => {
        this.error.set('Falha ao carregar o progresso.');
        this.loading.set(false);
      },
    });
  }
}
