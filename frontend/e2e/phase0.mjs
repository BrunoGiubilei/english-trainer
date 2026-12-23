// Teste e2e da Fase 0: grava áudio (microfone simulado) no navegador e
// verifica se a transcrição do Whisper aparece na tela.
//
// Pré-requisitos: serviços rodando (./scripts/english-trainer.sh start)
// Uso: cd frontend && node e2e/phase0.mjs

import path from 'node:path';
import { chromium } from 'playwright';

const audioFile = path.resolve('e2e/fixtures/hello-world.wav');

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

  await page.getByRole('button', { name: 'Gravar' }).click();
  await page.waitForTimeout(2500);
  await page.getByRole('button', { name: 'Parar' }).click();

  const transcript = page.locator('.transcript');
  await transcript.waitFor({ timeout: 120_000 });
  const text = (await transcript.textContent())?.trim() ?? '';

  console.log(`Transcrição: "${text}"`);
  if (!/hello world/i.test(text)) {
    throw new Error(`Transcrição inesperada: "${text}"`);
  }
  console.log('OK: Fase 0 validada no navegador.');
} finally {
  await browser.close();
}
