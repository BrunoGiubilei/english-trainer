import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import {
  ApproveResult,
  AttemptResult,
  DueWordsResponse,
  FeedbackResult,
  FeedbackStatus,
  Generation,
  GenerationOptions,
  InterviewFeedbackResult,
  InterviewResult,
  LlmSettings,
  Profile,
  ProgressResponse,
  Target,
  Text,
  TextKind,
  WordReviewResult,
} from './models';

@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);

  // ---- configuração ----
  getProfile(): Observable<Profile> {
    return this.http.get<Profile>('/api/profile');
  }

  updateProfile(data: Partial<Profile>): Observable<Profile> {
    return this.http.put<Profile>('/api/profile', data);
  }

  getTargets(): Observable<Target[]> {
    return this.http.get<Target[]>('/api/targets');
  }

  createTarget(data: Partial<Target>): Observable<Target> {
    return this.http.post<Target>('/api/targets', data);
  }

  updateTarget(id: number, data: Partial<Target>): Observable<Target> {
    return this.http.put<Target>(`/api/targets/${id}`, data);
  }

  deleteTarget(id: number): Observable<{ deleted: boolean }> {
    return this.http.delete<{ deleted: boolean }>(`/api/targets/${id}`);
  }

  getLlmSettings(): Observable<LlmSettings> {
    return this.http.get<LlmSettings>('/api/settings/llm');
  }

  updateLlmSettings(data: {
    base_url?: string | null;
    model?: string | null;
    api_key?: string;
    clear_key?: boolean;
  }): Observable<LlmSettings> {
    return this.http.put<LlmSettings>('/api/settings/llm', data);
  }

  testLlm(): Observable<{ ok: boolean; message: string }> {
    return this.http.post<{ ok: boolean; message: string }>('/api/settings/llm/test', {});
  }

  // ---- geração ----
  generate(targetId: number, options: GenerationOptions): Observable<Generation> {
    return this.http.post<Generation>('/api/generations', { target_id: targetId, options });
  }

  approveGeneration(id: number): Observable<ApproveResult> {
    return this.http.post<ApproveResult>(`/api/generations/${id}/approve`, {});
  }

  discardGeneration(id: number): Observable<Generation> {
    return this.http.post<Generation>(`/api/generations/${id}/discard`, {});
  }

  // ---- prática ----
  getTexts(kind?: TextKind | 'all', targetId?: number | null): Observable<Text[]> {
    const params: Record<string, string | number> = {};
    if (kind && kind !== 'all') params['kind'] = kind;
    if (targetId) params['target_id'] = targetId;
    return this.http.get<Text[]>('/api/texts', { params });
  }

  archiveText(id: number, archived: boolean): Observable<Text> {
    return this.http.patch<Text>(`/api/texts/${id}/archive`, { archived });
  }

  createAttempt(
    sentenceId: number,
    audio: Blob,
    mode?: 'reading' | 'question_repeat',
  ): Observable<AttemptResult> {
    const form = new FormData();
    form.append('sentence_id', String(sentenceId));
    if (mode) form.append('mode', mode);
    form.append('audio', audio, 'recording.webm');
    return this.http.post<AttemptResult>('/api/attempts', form);
  }

  createInterview(questionId: number, audio: Blob): Observable<InterviewResult> {
    const form = new FormData();
    form.append('question_id', String(questionId));
    form.append('audio', audio, 'answer.webm');
    return this.http.post<InterviewResult>('/api/interview', form);
  }

  getInterviewFeedback(attemptId: number): Observable<InterviewFeedbackResult> {
    return this.http.post<InterviewFeedbackResult>('/api/interview/feedback', {
      attempt_id: attemptId,
    });
  }

  generateExpectedAnswer(
    questionId: number,
  ): Observable<{ answer_en: string; tips_pt: string | null }> {
    return this.http.post<{ answer_en: string; tips_pt: string | null }>('/api/interview/answer', {
      question_id: questionId,
    });
  }

  getDueWords(): Observable<DueWordsResponse> {
    return this.http.get<DueWordsResponse>('/api/words/due');
  }

  reviewWord(wordId: number, quality: number): Observable<WordReviewResult> {
    return this.http.post<WordReviewResult>(`/api/words/${wordId}/review`, { quality });
  }

  getProgress(filters?: { textId?: number; targetId?: number }): Observable<ProgressResponse> {
    const params: Record<string, string | number> = {};
    if (filters?.textId) params['text_id'] = filters.textId;
    if (filters?.targetId) params['target_id'] = filters.targetId;
    return this.http.get<ProgressResponse>('/api/progress', { params });
  }

  getFeedbackStatus(): Observable<FeedbackStatus> {
    return this.http.get<FeedbackStatus>('/api/feedback/status');
  }

  getFeedback(attemptId: number): Observable<FeedbackResult> {
    return this.http.post<FeedbackResult>('/api/feedback', { attempt_id: attemptId });
  }

  tts(text: string): Observable<Blob> {
    return this.http.post('/api/tts', { text }, { responseType: 'blob' });
  }
}
