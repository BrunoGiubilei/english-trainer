// Teste e2e da Fase 1: seleciona a frase 1 do intro, ouve o Piper, grava
// (microfone simulado) e verifica score + diff na tela.
//
// Pré-requisitos: serviços rodando (./scripts/english-trainer.sh start)
// Uso: cd frontend && node e2e/phase1.mjs

import path from 'node:path';
import { chromium } from 'playwright';

const audioFile = path.resolve('e2e/fixtures/generic-speech.wav');

const browser = await chromium.launch({
  args: [
    '--use-fake-ui-for-media-stream',
    '--use-fake-device-for-media-stream',
    `--use-file-for-fake-audio-capture=${audioFile}`,
  ],
});

try {
  const page = await browser.newPage();
  await page.goto('http://localhost:4200/');

  // seleciona a primeira frase do texto de intro
  await page.locator('.sentences button').first().click();
  await page.locator('.target').waitFor();

  // Piper: clica e verifica que o WAV voltou do backend
  const ttsResponse = page.waitForResponse(
    (response) => response.url().includes('/api/tts') && response.status() === 200
  );
  await page.getByRole('button', { name: /Ouvir \(Piper\)/ }).click();
  await ttsResponse;
  console.log('Piper OK: /api/tts respondeu 200');

  // grava ~2.5s e para
  await page.getByRole('button', { name: 'Gravar' }).click();
  await page.waitForTimeout(2500);
  await page.getByRole('button', { name: 'Parar' }).click();

  // espera o resultado do scoring
  await page.locator('.score').waitFor({ timeout: 120_000 });

  const scoreText = (await page.locator('.score strong').textContent())?.trim() ?? '';
  const score = Number.parseFloat(scoreText);
  const equalTokens = await page.locator('.tok.equal').count();
  const diffTokens = await page.locator('.tok').count();
  const transcript = (await page.locator('.transcript').textContent())?.trim() ?? '';
  const playMine = await page.getByRole('button', { name: /Ouvir você/ }).count();

  console.log(`Score: ${scoreText}`);
  console.log(`Diff: ${equalTokens}/${diffTokens} tokens iguais`);
  console.log(`Transcrição: "${transcript}"`);
  console.log(`Playback do seu áudio disponível: ${playMine > 0 ? 'sim' : 'não'}`);

  if (!(score >= 60)) throw new Error(`Score baixo demais: ${score}`);
  if (equalTokens === 0) throw new Error('Nenhum token igual no diff');
  if (playMine === 0) throw new Error('Playback do áudio gravado não apareceu');
  console.log('OK: Fase 1 validada no navegador.');
} finally {
  await browser.close();
}
