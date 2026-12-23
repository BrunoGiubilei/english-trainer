// Teste e2e da Fase 3: modo entrevista com métricas e drill de vocabulário
// com SM-2.
//
// Pré-requisitos: serviços rodando (./scripts/english-trainer.sh start)
// Uso: cd frontend && node e2e/phase3.mjs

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

  // ---- Entrevista ----
  await page.getByRole('navigation').getByRole('button', { name: 'Entrevista' }).click();
  await page.locator('.questions .sentences button').first().click();
  await page.getByRole('button', { name: 'Responder' }).click();
  await page.waitForTimeout(2500);
  await page.getByRole('button', { name: 'Parar' }).click();

  await page.locator('.metrics').waitFor({ timeout: 120_000 });
  const metrics = await page.locator('.metric').allTextContents();
  const transcript = (await page.locator('.transcript').textContent())?.trim() ?? '';
  console.log('Métricas da entrevista:', metrics.map((m) => m.replace(/\s+/g, ' ')).join(' | '));
  console.log(`Transcrição: "${transcript}"`);
  if (!metrics.some((m) => m.includes('WPM'))) throw new Error('Métrica de WPM ausente');
  if (!metrics.some((m) => m.includes('Fillers'))) throw new Error('Métrica de fillers ausente');
  if (transcript.length === 0) throw new Error('Transcrição vazia');

  // ---- Vocabulário ----
  await page.getByRole('navigation').getByRole('button', { name: 'Vocabulário' }).click();
  await page.locator('.card').waitFor({ timeout: 30_000 });

  const term = (await page.locator('.term').textContent())?.trim() ?? '';
  const dueBefore = Number((await page.locator('.stat strong').first().textContent())?.trim() ?? '0');
  console.log(`Palavra sorteada: ${term} (vencidas: ${dueBefore})`);

  await page.getByRole('button', { name: 'Mostrar tradução' }).click();
  await page.locator('.translation').waitFor();
  const translation = (await page.locator('.translation').textContent())?.trim();
  console.log(`Tradução: ${translation}`);

  await page.getByRole('button', { name: 'Bom', exact: true }).click();
  await page.locator('.feedback').waitFor({ timeout: 15_000 });
  const feedback = (await page.locator('.feedback').textContent())?.replace(/\s+/g, ' ').trim();
  console.log(`Feedback SM-2: ${feedback}`);

  const position = (await page.locator('.position').textContent())?.trim();
  console.log(`Próxima posição: ${position}`);
  if (dueBefore < 1) throw new Error('Nenhuma palavra vencida antes da revisão');
  if (!feedback?.includes('próxima em')) throw new Error('Feedback do SM-2 ausente');

  console.log('OK: Fase 3 validada no navegador.');
} finally {
  await browser.close();
}
