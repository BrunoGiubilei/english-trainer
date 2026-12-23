import { Component, inject, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../api.service';
import { Generation, Target } from '../models';

@Component({
  selector: 'app-generator',
  imports: [FormsModule],
  templateUrl: './generator.html',
  styleUrl: './generator.scss',
})
export class Generator {
  private readonly api = inject(ApiService);

  readonly targets = input<Target[]>([]);

  protected targetId: number | null = null;
  protected questions = 10;
  protected includeIntro = true;
  protected includeInterview = true;
  protected includeTech = true;
  protected includeGlossary = true;

  protected readonly generating = signal(false);
  protected readonly approving = signal(false);
  protected readonly generation = signal<Generation | null>(null);
  protected readonly message = signal<string | null>(null);
  protected readonly error = signal<string | null>(null);

  generate(): void {
    if (!this.targetId) {
      this.error.set('Escolha uma vaga antes de gerar.');
      return;
    }

    this.generating.set(true);
    this.error.set(null);
    this.message.set(null);
    this.generation.set(null);

    this.api.generate(this.targetId, {
      intro: this.includeIntro,
      interview: this.includeInterview,
      tech: this.includeTech,
      glossary: this.includeGlossary,
      questions: this.questions,
    }).subscribe({
      next: (generation) => {
        this.generation.set(generation);
        this.generating.set(false);
      },
      error: (err) => {
        this.error.set(err?.error?.message ?? 'Falha ao gerar o conteúdo.');
        this.generating.set(false);
      },
    });
  }

  approve(): void {
    const generation = this.generation();
    if (!generation) return;

    this.approving.set(true);
    this.api.approveGeneration(generation.id).subscribe({
      next: (result) => {
        this.message.set(`${result.texts} textos e ${result.words} palavras salvos na biblioteca.`);
        this.generation.set(null);
        this.approving.set(false);
      },
      error: (err) => {
        this.error.set(err?.error?.message ?? 'Falha ao salvar o conteúdo.');
        this.approving.set(false);
      },
    });
  }

  discard(): void {
    const generation = this.generation();
    if (!generation) return;

    this.api.discardGeneration(generation.id).subscribe(() => this.generation.set(null));
  }
}
