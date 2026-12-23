// Teste e2e da aba Configurar: perfil, painel do LLM, CRUD de vagas e
// validação do gerador. Não chama o LLM de verdade.
//
// Pré-requisitos: serviços rodando (./scripts/english-trainer.sh start)
// Uso: cd frontend && node e2e/configure.mjs

import { chromium } from 'playwright';

const browser = await chromium.launch();

try {
  const page = await browser.newPage();
  page.on('dialog', (dialog) => dialog.accept());
  await page.goto('http://localhost:4200/');

  await page.getByRole('navigation').getByRole('button', { name: 'Configurar' }).click();
  await page.locator('app-configure .panel').first().waitFor({ timeout: 30_000 });

  // ---- perfil: salva os mesmos valores carregados ----
  const nameValue = await page.locator('input[name=name]').inputValue();
  const profileSaved = page.waitForResponse(
    (r) => r.url().includes('/api/profile') && r.request().method() === 'PUT' && r.status() === 200
  );
  await page.getByRole('button', { name: 'Salvar perfil' }).click();
  await profileSaved;
  await page.locator('.ok', { hasText: 'Perfil salvo.' }).waitFor();
  console.log(`Perfil salvo (name="${nameValue}").`);

  // ---- LLM: chave configurada, mas nunca exibida ----
  await page.locator('.badge.ok', { hasText: 'chave configurada' }).waitFor();
  const keyInput = page.locator('input[name=apiKey]');
  const keyType = await keyInput.getAttribute('type');
  const keyValue = await keyInput.inputValue();
  console.log(`Chave: badge ok, input type=${keyType}, valor vazio=${keyValue === ''}`);
  if (keyType !== 'password') throw new Error('Campo da chave deveria ser password');
  if (keyValue !== '') throw new Error('A chave não deveria ser devolvida ao frontend');

  // ---- vaga: cria e exclui ----
  await page.locator('input[name=title]').fill('E2E Vaga Temporária');
  await page.locator('textarea[name=jd]').fill('Vaga de teste com PHP e Kafka.');
  await page.locator('input[name=tech]').fill('PHP, Kafka');

  const targetCreated = page.waitForResponse(
    (r) => r.url().endsWith('/api/targets') && r.request().method() === 'POST' && r.status() === 201
  );
  await page.getByRole('button', { name: 'Adicionar vaga' }).click();
  await targetCreated;

  const targetItem = page.locator('.targets li', { hasText: 'E2E Vaga Temporária' });
  await targetItem.waitFor({ timeout: 15_000 });
  console.log('Vaga criada e listada.');

  const targetDeleted = page.waitForResponse(
    (r) => r.url().includes('/api/targets/') && r.request().method() === 'DELETE' && r.status() === 200
  );
  await targetItem.getByRole('button', { name: 'excluir' }).click();
  await targetDeleted;
  await targetItem.waitFor({ state: 'detached', timeout: 15_000 });
  console.log('Vaga excluída.');

  // ---- gerador: valida escolha obrigatória de vaga ----
  await page.getByRole('button', { name: 'Gerar conteúdo' }).click();
  await page.locator('.generator .error', { hasText: 'Escolha uma vaga' }).waitFor({ timeout: 10_000 });
  console.log('Gerador exige uma vaga antes de chamar o LLM.');

  console.log('OK: aba Configurar validada no navegador.');
} finally {
  await browser.close();
}
