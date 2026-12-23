// Lógica pura do modo guiado: mascaramento progressivo da frase e avanço
// de nível/frase conforme o score.

export const MAX_LEVEL = 4;
export const PASS_SCORE = 90;

export interface MaskedWord {
  word: string;
  hidden: boolean;
  display: string;
}

export interface DrillProgress {
  index: number;
  level: number;
  done: boolean[];
  /** Etapa do fluxo guiado: repetir a pergunta ou responder. */
  stage?: 'repeat' | 'answer';
}

export function initialProgress(total: number): DrillProgress {
  return {
    index: 0,
    level: 0,
    done: Array.from({ length: total }, () => false),
    stage: 'repeat',
  };
}

function clamp(value: number, min: number, max: number): number {
  return Math.min(Math.max(value, min), max);
}

/** Volta/avança o nível de dica da pergunta atual. */
export function goToLevel(
  progress: DrillProgress,
  level: number,
  maxLevel = MAX_LEVEL,
): DrillProgress {
  return { ...progress, level: clamp(level, 0, maxLevel) };
}

/** Pula para outra pergunta, reiniciando a etapa e a dica. */
export function goToSentence(progress: DrillProgress, index: number, total: number): DrillProgress {
  return {
    ...progress,
    index: clamp(index, 0, Math.max(0, total - 1)),
    level: 0,
    stage: 'repeat',
  };
}

/** Reinicia a pergunta atual (etapa de repetição, dica zero, não concluída). */
export function restartSentence(progress: DrillProgress): DrillProgress {
  return {
    ...progress,
    level: 0,
    stage: 'repeat',
    done: progress.done.map((value, index) => (index === progress.index ? false : value)),
  };
}

/** Libera a etapa de resposta depois de repetir a pergunta (ou pular). */
export function enterAnswerStage(progress: DrillProgress): DrillProgress {
  return { ...progress, stage: 'answer' };
}

/** Marca a pergunta como concluída e avança para a próxima. */
export function completeSentence(progress: DrillProgress, total: number): DrillProgress {
  const done = progress.done.map((value, index) => (index === progress.index ? true : value));
  const nextIndex = progress.index + 1;

  if (nextIndex >= total) {
    return { ...progress, done, stage: 'answer' };
  }

  return { index: nextIndex, level: 0, done, stage: 'repeat' };
}

/**
 * Nível 0 mostra a frase toda; no nível máximo todas as palavras ficam ocultas.
 * As palavras são escondidas numa ordem determinística e espalhada.
 */
export function maskSentence(sentence: string, level: number, maxLevel = MAX_LEVEL): MaskedWord[] {
  const words = sentence.split(/\s+/).filter(Boolean);
  if (words.length === 0) return [];

  const clamped = Math.max(0, Math.min(level, maxLevel));
  const hiddenCount = Math.round((words.length * clamped) / maxLevel);

  const order = words
    .map((_, index) => index)
    .sort((a, b) => ((a * 37) % words.length) - ((b * 37) % words.length));
  const hidden = new Set(order.slice(0, hiddenCount));

  return words.map((word, index) => {
    const isHidden = hidden.has(index);
    const clean = word.replace(/[^\p{L}'-]/gu, '');
    const size = Math.max(3, Math.min(12, clean.length));

    return {
      word,
      hidden: isHidden,
      display: isHidden ? '_'.repeat(size) : word,
    };
  });
}

/**
 * Acertou (>= PASS_SCORE): sobe um nível de dificuldade. No nível máximo
 * (frase decorada), marca a frase como concluída e vai para a próxima.
 * Errou: permanece no mesmo nível para tentar de novo.
 */
export function applyResult(progress: DrillProgress, score: number, total: number): DrillProgress {
  if (score < PASS_SCORE) {
    return progress;
  }

  if (progress.level < MAX_LEVEL) {
    return { ...progress, level: progress.level + 1 };
  }

  const done = progress.done.map((value, index) => (index === progress.index ? true : value));
  const nextIndex = progress.index + 1;

  if (nextIndex >= total) {
    return { index: progress.index, level: MAX_LEVEL, done };
  }

  return { index: nextIndex, level: 0, done };
}

export function isFinished(progress: DrillProgress): boolean {
  return progress.done.length > 0 && progress.done.every(Boolean);
}
