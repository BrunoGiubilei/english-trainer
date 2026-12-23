// Teste e2e da aba "Ouvir": escreve uma frase, confirma com Enter, ela entra no
// histórico e o Piper gera o áudio ao clicar em ouvir.
//
// Pré-requisitos: serviços rodando (./scripts/english-trainer.sh start)
// Uso: cd frontend && node e2e/listen.mjs

import { chromium } from 'playwright';

const browser = await chromium.launch();

try {
  const page = await browser.newPage();
  await page.addInitScript(() => localStorage.clear());
  await page.goto('http://localhost:4200/');

  await page.getByRole('navigation').getByRole('button', { name: 'Ouvir' }).click();

  const input = page.locator('textarea');
  await input.fill('Hello, this is a test of the listen area.');
  await input.press('Enter');

  const item = page.locator('.history-item').first();
  await item.waitFor({ timeout: 10_000 });

  const text = (await item.locator('.history-text').textContent())?.trim();
  if (text !== 'Hello, this is a test of the listen area.') {
    throw new Error(`Frase inesperada no histórico: ${text}`);
  }

  // o campo é limpo depois de adicionar
  if ((await input.inputValue()) !== '') throw new Error('O campo não foi limpo após o Enter');

  await item.locator('.play').click();
  await page.getByRole('button', { name: /Parar \(texto\)/ }).waitFor({ timeout: 30_000 });

  console.log('OK: Enter adicionou ao histórico e o áudio foi reproduzido.');
} finally {
  await browser.close();
}
