// Gera as fixtures de áudio usadas pelos testes e2e, a partir do serviço de
// fala local. Elas não são versionadas (.gitignore) porque são áudio gerado.
//
// Pré-requisitos: serviços rodando (./scripts/english-trainer.sh start)
// Uso: cd frontend && node e2e/generate-fixtures.mjs

import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

const SPEECH_URL = process.env['SPEECH_URL'] ?? 'http://127.0.0.1:8710';
const API_URL = process.env['API_URL'] ?? 'http://127.0.0.1:8080';
const dir = path.resolve('e2e/fixtures');

async function tts(text) {
  const response = await fetch(`${SPEECH_URL}/tts`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ text }),
  });
  if (!response.ok) throw new Error(`TTS falhou: ${response.status}`);
  return Buffer.from(await response.arrayBuffer());
}

const texts = await (await fetch(`${API_URL}/api/texts?kind=interview`)).json();
const templates = texts.find((text) => text.title === 'Answer templates') ?? texts[0];
const template = templates?.sentences?.[0]?.en;

if (!template) {
  throw new Error('Não encontrei a frase do template no banco (rode o seed antes).');
}

await mkdir(dir, { recursive: true });
await writeFile(path.join(dir, 'hello-world.wav'), await tts('Hello world.'));
await writeFile(path.join(dir, 'generic-speech.wav'), await tts('Hi, I am Alex.'));
await writeFile(path.join(dir, 'template-1.wav'), await tts(template));

console.log(`fixtures geradas em ${dir}`);
