import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../api.service';
import { Generator } from '../generator/generator';
import { LlmSettings, Target } from '../models';

@Component({
  selector: 'app-configure',
  imports: [FormsModule, Generator],
  templateUrl: './configure.html',
  styleUrl: './configure.scss',
})
export class Configure implements OnInit {
  private readonly api = inject(ApiService);

  protected readonly targets = signal<Target[]>([]);
  protected readonly llm = signal<LlmSettings | null>(null);
  protected readonly loading = signal(true);
  protected readonly error = signal<string | null>(null);
  protected readonly busy = signal(false);
  protected readonly testingLlm = signal(false);

  protected readonly profileMessage = signal<string | null>(null);
  protected readonly llmMessage = signal<string | null>(null);
  protected readonly llmOk = signal<boolean | null>(null);
  protected readonly targetMessage = signal<string | null>(null);

  protected profileForm = {
    name: '',
    headline: '',
    location: '',
    years_experience: null as number | null,
    english_level: '',
    personal_intro: '',
  };

  protected llmForm = { base_url: '', model: '', api_key: '' };

  protected targetForm = {
    title: '',
    company: '',
    job_description: '',
    technologies: '',
    base_text: '',
  };
  protected editingTargetId: number | null = null;

  ngOnInit(): void {
    this.api.getProfile().subscribe({
      next: (profile) => {
        this.profileForm = {
          name: profile.name ?? '',
          headline: profile.headline ?? '',
          location: profile.location ?? '',
          years_experience: profile.years_experience,
          english_level: profile.english_level ?? '',
          personal_intro: profile.personal_intro ?? '',
        };
      },
      error: () => this.error.set('Falha ao carregar o perfil.'),
    });

    this.api.getLlmSettings().subscribe({
      next: (llm) => {
        this.llm.set(llm);
        this.llmForm = { base_url: llm.base_url, model: llm.model, api_key: '' };
      },
      error: () => this.error.set('Falha ao carregar as configurações do LLM.'),
    });

    this.loadTargets();
  }

  saveProfile(): void {
    this.busy.set(true);
    this.profileMessage.set(null);

    this.api.updateProfile({
      ...this.profileForm,
      years_experience: this.profileForm.years_experience ? Number(this.profileForm.years_experience) : null,
    }).subscribe({
      next: () => {
        this.profileMessage.set('Perfil salvo.');
        this.busy.set(false);
      },
      error: () => {
        this.profileMessage.set('Falha ao salvar o perfil.');
        this.busy.set(false);
      },
    });
  }

  saveLlm(): void {
    this.busy.set(true);
    this.llmMessage.set(null);

    this.api.updateLlmSettings({
      base_url: this.llmForm.base_url || null,
      model: this.llmForm.model || null,
      api_key: this.llmForm.api_key || undefined,
    }).subscribe({
      next: (llm) => {
        this.llm.set(llm);
        this.llmForm.api_key = '';
        this.llmMessage.set('Configuração salva.');
        this.llmOk.set(true);
        this.busy.set(false);
      },
      error: () => {
        this.llmMessage.set('Falha ao salvar a configuração.');
        this.llmOk.set(false);
        this.busy.set(false);
      },
    });
  }

  testLlm(): void {
    this.testingLlm.set(true);
    this.llmMessage.set(null);

    this.api.testLlm().subscribe({
      next: (result) => {
        this.llmOk.set(result.ok);
        this.llmMessage.set(result.message);
        this.testingLlm.set(false);
      },
      error: () => {
        this.llmOk.set(false);
        this.llmMessage.set('Falha ao testar a conexão.');
        this.testingLlm.set(false);
      },
    });
  }

  saveTarget(): void {
    if (!this.targetForm.title.trim()) return;

    this.busy.set(true);
    this.targetMessage.set(null);

    const payload = {
      title: this.targetForm.title.trim(),
      company: this.targetForm.company.trim() || null,
      job_description: this.targetForm.job_description.trim() || null,
      technologies: this.targetForm.technologies
        .split(',')
        .map((tech) => tech.trim())
        .filter(Boolean),
      base_text: this.targetForm.base_text.trim() || null,
    };

    const request$ = this.editingTargetId
      ? this.api.updateTarget(this.editingTargetId, payload)
      : this.api.createTarget(payload);

    request$.subscribe({
      next: () => {
        this.targetMessage.set(this.editingTargetId ? 'Vaga atualizada.' : 'Vaga adicionada.');
        this.cancelTargetEdit();
        this.loadTargets();
        this.busy.set(false);
      },
      error: () => {
        this.targetMessage.set('Falha ao salvar a vaga.');
        this.busy.set(false);
      },
    });
  }

  editTarget(target: Target): void {
    this.editingTargetId = target.id;
    this.targetForm = {
      title: target.title,
      company: target.company ?? '',
      job_description: target.job_description ?? '',
      technologies: (target.technologies ?? []).join(', '),
      base_text: target.base_text ?? '',
    };
  }

  cancelTargetEdit(): void {
    this.editingTargetId = null;
    this.targetForm = {
      title: '',
      company: '',
      job_description: '',
      technologies: '',
      base_text: '',
    };
  }

  deleteTarget(target: Target): void {
    if (!confirm(`Excluir a vaga "${target.title}"? Os textos dela continuam existindo, mas sem vaga.`)) {
      return;
    }

    this.api.deleteTarget(target.id).subscribe(() => this.loadTargets());
  }

  private loadTargets(): void {
    this.loading.set(true);
    this.api.getTargets().subscribe({
      next: (targets) => {
        this.targets.set(targets);
        this.loading.set(false);
      },
      error: () => {
        this.error.set('Falha ao carregar as vagas.');
        this.loading.set(false);
      },
    });
  }
}
