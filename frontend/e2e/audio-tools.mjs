// Teste e2e: botão de parar áudio (Piper e gravação) e leitor de texto
// selecionado.
//
// Pré-requisitos: serviços rodando (./scripts/english-trainer.sh start)
// Uso: cd frontend && node e2e/audio-tools.mjs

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

  // frase 3 (longa) para o áudio demorar o suficiente para testar o stop
  await page.locator('.sentences button').nth(2).click();

  // --- stop do Piper ---
  let tts = page.waitForResponse((r) => r.url().includes('/api/tts') && r.status() === 200);
  await page.getByRole('button', { name: /Ouvir \(Piper\)/ }).click();
  await tts;

  const stopPiper = page.locator('.stop');
  await stopPiper.waitFor({ timeout: 15_000 });
  console.log('Botão de stop (Piper):', (await stopPiper.textContent())?.replace(/\s+/g, ' ').trim());
  await stopPiper.click();
  await page.waitForFunction(() => !document.querySelector('.stop'));
  console.log('Piper parado.');

  // --- grava e testa o stop da própria gravação ---
  await page.getByRole('button', { name: 'Gravar' }).click();
  await page.waitForTimeout(2500);
  await page.getByRole('button', { name: 'Parar' }).click();
  await page.locator('.score').waitFor({ timeout: 120_000 });

  await page.getByRole('button', { name: /Ouvir você/ }).click();
  const stopMine = page.locator('.stop');
  await stopMine.waitFor({ timeout: 15_000 });
  const mineLabel = (await stopMine.textContent())?.replace(/\s+/g, ' ').trim();
  console.log('Botão de stop (gravação):', mineLabel);
  if (!mineLabel?.includes('você')) throw new Error('Stop da gravação não apareceu');
  await stopMine.click();

  // --- leitor de texto selecionado ---
  await page.evaluate(() => {
    const el = document.querySelector('.target');
    const range = document.createRange();
    range.selectNodeContents(el);
    const selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
    document.dispatchEvent(new MouseEvent('mouseup', { bubbles: true }));
  });

  const reader = page.locator('.selection-reader');
  await reader.waitFor({ timeout: 10_000 });
  console.log('Botão flutuante:', (await reader.textContent())?.replace(/\s+/g, ' ').trim());

  tts = page.waitForResponse((r) => r.url().includes('/api/tts') && r.status() === 200);
  await reader.click();
  await tts;
  await page.waitForFunction(() =>
    document.querySelector('.selection-reader')?.textContent?.includes('Parar')
  );

  const playingLabel = (await reader.textContent())?.replace(/\s+/g, ' ').trim();
  console.log('Enquanto toca:', playingLabel);
  if (!playingLabel?.includes('Parar')) throw new Error('Leitor não virou botão de parar');

  await reader.click();
  await page.waitForFunction(() =>
    document.querySelector('.selection-reader')?.textContent?.includes('Ouvir texto selecionado')
  );
  const afterStop = (await reader.textContent())?.replace(/\s+/g, ' ').trim();
  console.log('Depois de parar:', afterStop);
  if (!afterStop?.includes('Ouvir texto selecionado')) throw new Error('Não voltou para o botão de ouvir');

  await page.evaluate(() => window.getSelection()?.removeAllRanges());
  await page.locator('h1').click();
  await page.waitForFunction(() => !document.querySelector('.selection-reader'));

  console.log('OK: stop de áudio e leitura de seleção validados.');
} finally {
  await browser.close();
}
