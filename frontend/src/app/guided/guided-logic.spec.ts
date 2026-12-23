import { describe, expect, it } from 'vitest';
import {
  MAX_LEVEL,
  applyResult,
  completeSentence,
  enterAnswerStage,
  goToLevel,
  goToSentence,
  initialProgress,
  isFinished,
  maskSentence,
  restartSentence,
} from './guided-logic';

describe('maskSentence', () => {
  const sentence = 'one two three four five six seven eight';

  it('shows everything at level 0', () => {
    const words = maskSentence(sentence, 0);
    expect(words.every((word) => !word.hidden)).toBe(true);
  });

  it('hides everything at max level', () => {
    const words = maskSentence(sentence, MAX_LEVEL);
    expect(words.every((word) => word.hidden)).toBe(true);
    expect(words.every((word) => word.display.startsWith('_'))).toBe(true);
  });

  it('hides more words as the level grows', () => {
    const counts = [0, 1, 2, 3, 4].map(
      (level) => maskSentence(sentence, level).filter((word) => word.hidden).length,
    );
    expect(counts).toEqual([...counts].sort((a, b) => a - b));
    expect(counts[0]).toBe(0);
    expect(counts[4]).toBe(8);
  });

  it('keeps the original words for display when visible', () => {
    expect(maskSentence('Hello world.', 0)[0]).toEqual({
      word: 'Hello',
      hidden: false,
      display: 'Hello',
    });
  });
});

describe('applyResult', () => {
  it('ignores a failing score', () => {
    const progress = initialProgress(3);
    expect(applyResult(progress, 50, 3)).toEqual(progress);
  });

  it('raises the hint level on success', () => {
    const progress = applyResult(initialProgress(3), 100, 3);
    expect(progress.level).toBe(1);
    expect(progress.index).toBe(0);
  });

  it('completes the sentence at max level and moves to the next one', () => {
    const progress = { index: 0, level: MAX_LEVEL, done: [false, false, false] };
    const next = applyResult(progress, 95, 3);

    expect(next.index).toBe(1);
    expect(next.level).toBe(0);
    expect(next.done).toEqual([true, false, false]);
  });

  it('finishes the drill when the last sentence is completed', () => {
    const progress = { index: 2, level: MAX_LEVEL, done: [true, true, false] };
    const next = applyResult(progress, 100, 3);

    expect(next.index).toBe(2);
    expect(isFinished(next)).toBe(true);
  });
});

describe('navegação do modo guiado', () => {
  it('goToLevel respeita os limites', () => {
    const progress = initialProgress(3);
    expect(goToLevel(progress, -2).level).toBe(0);
    expect(goToLevel(progress, 99).level).toBe(MAX_LEVEL);
    expect(goToLevel(progress, 2).level).toBe(2);
  });

  it('goToSentence pula para a pergunta e reinicia a etapa', () => {
    const progress = enterAnswerStage({ ...initialProgress(3), index: 0, level: 3 });
    const next = goToSentence(progress, 2, 3);

    expect(next.index).toBe(2);
    expect(next.level).toBe(0);
    expect(next.stage).toBe('repeat');
  });

  it('goToSentence não passa do total', () => {
    expect(goToSentence(initialProgress(3), 9, 3).index).toBe(2);
  });

  it('restartSentence reinicia a pergunta atual', () => {
    const progress = {
      index: 1,
      level: 3,
      stage: 'answer' as const,
      done: [true, true, false],
    };
    const next = restartSentence(progress);

    expect(next.level).toBe(0);
    expect(next.stage).toBe('repeat');
    expect(next.done).toEqual([true, false, false]);
  });

  it('enterAnswerStage libera a resposta', () => {
    expect(enterAnswerStage(initialProgress(1)).stage).toBe('answer');
  });

  it('completeSentence marca a atual e avança', () => {
    const next = completeSentence(initialProgress(2), 2);

    expect(next.index).toBe(1);
    expect(next.done).toEqual([true, false]);
    expect(next.stage).toBe('repeat');
  });

  it('completeSentence na última pergunta mantém o índice', () => {
    const progress = { index: 1, level: 0, stage: 'answer' as const, done: [true, false] };
    const next = completeSentence(progress, 2);

    expect(next.index).toBe(1);
    expect(next.done).toEqual([true, true]);
  });
});
