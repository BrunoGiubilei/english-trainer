// Teste e2e da Fase 4: badge de melhor score, navegação "próxima frase",
// correção por IA oculta sem configuração e painel com estatísticas extras.
//
// Pré-requisitos: serviços rodando (./scripts/english-trainer.sh start)
// Uso: cd frontend && node e2e/phase4.mjs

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

  // grava a frase 3 (o áudio não corresponde -> gera erros e palavras fracas)
  await page.locator('.sentences button').nth(2).click();
  const targetBefore = (await page.locator('.target').textContent())?.trim();
  await page.getByRole('button', { name: 'Gravar' }).click();
  await page.waitForTimeout(2500);
  await page.getByRole('button', { name: 'Parar' }).click();
  await page.locator('.score').waitFor({ timeout: 120_000 });
  console.log('Score da frase 3:', (await page.locator('.score strong').textContent())?.trim());

  // badge de melhor score na lista
  await page.locator('.sentences .best').first().waitFor({ timeout: 15_000 });
  const badges = await page.locator('.sentences .best').count();
  console.log(`Badges de melhor score na lista: ${badges}`);
  if (badges === 0) throw new Error('Badge de melhor score não apareceu');

  // navegação para a próxima frase
  await page.getByRole('button', { name: /Próxima frase/ }).click();
  const targetAfter = (await page.locator('.target').textContent())?.trim();
  console.log(`Próxima frase: "${targetAfter?.slice(0, 40)}..."`);
  if (targetAfter === targetBefore) throw new Error('Não navegou para a próxima frase');

  // LLM não configurado -> botão de correção por IA não aparece
  const aiButtons = await page.getByRole('button', { name: /Correção por IA/ }).count();
  console.log(`Botão de correção por IA (desabilitado no .env): ${aiButtons}`);
  if (aiButtons !== 0) throw new Error('Botão de IA deveria estar oculto sem configuração');

  // painel de progresso com estatísticas extras
  await page.getByRole('navigation').getByRole('button', { name: 'Progresso' }).click();
  await page.locator('.cards').waitFor({ timeout: 30_000 });

  const cards = await page.locator('.cards .card').count();
  const buckets = await page.locator('.distribution .bucket').count();
  const hasWeakWords = await page.getByRole('heading', { name: 'Palavras fracas' }).count();
  const hasHardest = await page.locator('table.hardest').count();

  console.log(`Cards: ${cards} | buckets de score: ${buckets} | palavras fracas: ${hasWeakWords} | tabela difíceis: ${hasHardest}`);
  if (cards < 5) throw new Error('Falta card de sequência/estatística');
  if (buckets !== 4) throw new Error('Distribuição de scores incompleta');
  if (hasWeakWords === 0) throw new Error('Seção de palavras fracas ausente');
  if (hasHardest === 0) throw new Error('Tabela de frases difíceis ausente');

  console.log('OK: Fase 4 validada no navegador.');
} finally {
  await browser.close();
}
