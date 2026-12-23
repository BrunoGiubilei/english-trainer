export type TextKind = 'intro' | 'interview' | 'tech' | 'other';

export interface Sentence {
  id: number;
  text_id: number;
  position: number;
  en: string;
  answer_en?: string | null;
  tips_pt?: string | null;
  best_score?: number | null;
  attempts_count?: number;
}

export interface Text {
  id: number;
  title: string;
  kind: TextKind;
  body: string | null;
  sentences: Sentence[];
}

export type DiffType = 'equal' | 'missing' | 'extra' | 'replace';

export interface DiffToken {
  type: DiffType;
  word?: string;
  target?: string;
  spoken?: string;
  category?: string;
}

export interface AttemptResult {
  attempt_id: number;
  transcript: string;
  score: number;
  correct: number;
  target_total: number;
  diff: DiffToken[];
  errors: Record<string, number>;
  wpm: number | null;
  duration: number;
}

export interface TranscriptSegment {
  start: number;
  end: number;
  text: string;
  avg_logprob: number;
  uncertain: boolean;
}

export interface InterviewResult {
  attempt_id: number;
  question: string;
  transcript: string;
  duration: number;
  word_count: number;
  wpm: number | null;
  fillers: Record<string, number>;
  filler_total: number;
  repetitions: Record<string, number>;
  repetition_total: number;
  segments: TranscriptSegment[];
  low_confidence_total: number;
}

export type AnswerVerdict = 'yes' | 'partially' | 'no';

export interface InterviewFeedbackResult {
  answers_question: AnswerVerdict;
  verdict: string;
  strengths: string[];
  improvements: string[];
  suggested_answer: string;
}

export interface WordReviewState {
  ease: number;
  interval_days: number;
  due_at: string | null;
  lapses: number;
}

export interface Word {
  id: number;
  term: string;
  translation_pt: string | null;
  tech_tag: string | null;
  phonetic: string | null;
  review: WordReviewState | null;
}

export interface DueWordsResponse {
  due: Word[];
  stats: { total: number; due: number; reviewed: number };
}

export interface WordReviewResult {
  word_id: number;
  term: string;
  ease: number;
  interval_days: number;
  due_at: string;
  lapses: number;
}

export interface ProgressTotals {
  attempts: number;
  avg_score: number;
  best_score: number;
  avg_wpm: number;
  streak_days: number;
}

export interface TextProgress {
  text_id: number;
  title: string;
  kind: TextKind;
  attempts: number;
  avg_score: number;
  best_score: number;
  avg_wpm: number;
}

export interface RecentAttempt {
  id: number;
  sentence_id: number;
  sentence: string;
  text_title: string;
  text_kind: TextKind;
  score: number;
  wpm: number | null;
  created_at: string;
}

export interface EvolutionPoint {
  date: string;
  score: number;
}

export interface ProgressResponse {
  totals: ProgressTotals;
  by_text: TextProgress[];
  recent: RecentAttempt[];
  evolution: EvolutionPoint[];
  weak_words: WeakWord[];
  hardest_sentences: HardestSentence[];
  score_distribution: Record<string, number>;
}

export interface Profile {
  id: number;
  name: string | null;
  headline: string | null;
  location: string | null;
  years_experience: number | null;
  english_level: string | null;
  personal_intro: string | null;
}

export interface Target {
  id: number;
  title: string;
  company: string | null;
  job_description: string | null;
  technologies: string[] | null;
  base_text: string | null;
  status: 'active' | 'archived';
  texts_count?: number;
}

export interface LlmSettings {
  base_url: string;
  model: string;
  configured: boolean;
}

export interface GeneratedText {
  title: string;
  kind: TextKind;
  sentences: string[];
}

export interface GeneratedWord {
  term: string;
  translation_pt?: string | null;
  phonetic?: string | null;
  tech_tag?: string | null;
}

export interface GeneratedContent {
  texts: GeneratedText[];
  words: GeneratedWord[];
}

export interface Generation {
  id: number;
  status: 'draft' | 'approved' | 'discarded';
  model: string | null;
  content: GeneratedContent;
}

export interface GenerationOptions {
  intro: boolean;
  interview: boolean;
  tech: boolean;
  glossary: boolean;
  questions: number;
}

export interface ApproveResult {
  texts: number;
  words: number;
  status: string;
}

export interface WeakWord {
  word: string;
  errors: number;
  missing: number;
  replace: number;
  extra: number;
}

export interface HardestSentence {
  sentence_id: number;
  sentence: string;
  text_title: string;
  attempts: number;
  avg_score: number;
  best_score: number;
}

export interface FeedbackStatus {
  enabled: boolean;
}

export interface FeedbackResult {
  feedback: string;
}
