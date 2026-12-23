// Teste e2e do modo guiado da entrevista: navegação pelas bolinhas, reinício da
// pergunta, resposta esperada e gravação da resposta.
//
// Pré-requisitos: serviços rodando (./scripts/english-trainer.sh start)
// Uso: cd frontend && node e2e/guided.mjs

import path from 'node:path';
import { chromium } from 'playwright';

const audioFile = path.resolve('e2e/fixtures/template-1.wav');

const browser = await chromium.launch({
  args: [
    '--use-fake-ui-for-media-stream',
    '--use-fake-device-for-media-stream',
    `--use-file-for-fake-audio-capture=${audioFile}`,
  ],
});

try {
  const page = await browser.newPage();
  await page.addInitScript(() => localStorage.clear());
  await page.goto('http://localhost:4200/');

  await page.getByRole('navigation').getByRole('button', { name: 'Entrevista' }).click();
  await page.getByRole('button', { name: 'Modo guiado' }).click();

  await page.locator('.question-card').waitFor({ timeout: 30_000 });

  const position = (await page.locator('.position').textContent())?.replace(/\s+/g, ' ').trim();
  console.log(`Início: ${position}`);
  if (!position?.includes('Pergunta 1 de')) throw new Error('Não começou na pergunta 1');

  // pergunta + resposta esperada juntas
  if ((await page.locator('.expected .masked').count()) === 0) {
    throw new Error('Resposta esperada não aparece junto da pergunta');
  }

  // navegação pelas bolinhas de progresso
  const dots = page.locator('.question-dots .qdot');
  const dotCount = await dots.count();
  if (dotCount < 2) throw new Error('Deveria haver mais de uma pergunta');
  await dots.nth(1).click();
  await page.waitForFunction(() =>
    document.querySelector('.position')?.textContent?.includes('Pergunta 2'),
  );

  // reiniciar volta para a etapa de repetição
  await page.getByRole('button', { name: '↺ Reiniciar pergunta' }).click();
  await page.getByText('1. Ouça e repita a pergunta').waitFor();
  console.log('Navegação e reinício OK');

  // pular a repetição e gravar uma resposta livre
  await page.getByRole('button', { name: 'Pular para resposta' }).click();
  await page.getByText('2. Responda em voz alta').waitFor();

  await page.getByRole('button', { name: 'Responder' }).click();
  await page.waitForTimeout(12_000);
  await page.getByRole('button', { name: 'Parar' }).click();

  await page.locator('.metrics').waitFor({ timeout: 120_000 });
  const transcript = (await page.locator('.transcript').textContent())?.trim();
  console.log(`Transcrição: ${transcript}`);

  if (!transcript) throw new Error('Transcrição vazia');

  console.log('OK: modo guiado da entrevista validado no navegador.');
} finally {
  await browser.close();
}
