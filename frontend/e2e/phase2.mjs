// Teste e2e da Fase 2: filtro por tipo de texto, uma tentativa e painel de
// progresso com histórico/WPM.
//
// Pré-requisitos: serviços rodando (./scripts/english-trainer.sh start)
// Uso: cd frontend && node e2e/phase2.mjs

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

  // filtro por tag/tipo: só textos de entrevista
  await page.getByRole('button', { name: 'Entrevista', exact: true }).click();
  await page.waitForResponse((r) => r.url().includes('/api/texts?kind=interview'));
  const titles = await page.locator('.library h3').allTextContents();
  console.log('Filtro Entrevista:', titles.join(' | '));
  if (titles.some((t) => t.includes('Tell me about yourself'))) {
    throw new Error('Filtro não aplicado: intro apareceu em Entrevista');
  }
  if (!titles.some((t) => t.includes('Interview questions'))) {
    throw new Error('Textos de entrevista não apareceram');
  }

  // volta para todos e grava uma tentativa na frase 1
  const allTexts = page.waitForResponse(
    (r) => r.url().includes('/api/texts') && !r.url().includes('kind=')
  );
  await page.getByRole('button', { name: 'Todos', exact: true }).click();
  await allTexts;
  await page.locator('.sentences button').first().click();
  await page.getByRole('button', { name: 'Gravar' }).click();
  await page.waitForTimeout(2500);
  await page.getByRole('button', { name: 'Parar' }).click();
  await page.locator('.score').waitFor({ timeout: 120_000 });
  console.log('Tentativa gravada:', (await page.locator('.score strong').textContent())?.trim());

  // aba de progresso
  await page.getByRole('button', { name: 'Progresso' }).click();
  await page.locator('.cards').waitFor({ timeout: 30_000 });

  const attemptsText = (await page.locator('.card strong').first().textContent())?.trim() ?? '0';
  const bars = await page.locator('.evolution .bar').count();
  const recent = await page.locator('.recent li').count();
  console.log(`Progresso: ${attemptsText} tentativas, ${bars} barras de evolução, ${recent} no histórico`);
  if (Number(attemptsText) < 1) throw new Error('Nenhuma tentativa no painel');
  if (bars === 0) throw new Error('Gráfico de evolução vazio');
  if (recent === 0) throw new Error('Histórico recente vazio');

  // filtro do progresso por texto
  const progressResponse = page.waitForResponse((r) => r.url().includes('/api/progress?text_id='));
  await page.locator('#progress-filter').selectOption({ label: 'Tell me about yourself' });
  await progressResponse;

  const recentTitles = await page.locator('.recent .info small').allTextContents();
  const onlyIntro = recentTitles.every((t) => t.includes('Tell me about yourself'));
  console.log(`Filtro do progresso: ${recentTitles.length} tentativas, todas do intro: ${onlyIntro}`);
  if (recentTitles.length === 0) throw new Error('Filtro do progresso não retornou tentativas');
  if (!onlyIntro) throw new Error('Filtro do progresso misturou textos');

  console.log('OK: Fase 2 validada no navegador.');
} finally {
  await browser.close();
}
