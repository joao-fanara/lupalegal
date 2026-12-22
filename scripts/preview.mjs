import { spawn, spawnSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const raiz = dirname(dirname(fileURLToPath(import.meta.url)));
const phpLocal = join(raiz, 'working files', 'php', 'php.exe');
const php = existsSync(phpLocal) ? phpLocal : 'php';
const alvo = join(raiz, 'tmp', 'painel-http');
const configuracao = join(alvo, 'config', 'config.php');
const router = join(raiz, 'scripts', 'preview-router.php');
const args = process.argv.slice(2);

function argumento(nome, padrao) {
  const indice = args.indexOf(`--${nome}`);
  if (indice >= 0) {
    const seguinte = args[indice + 1];
    return seguinte && !seguinte.startsWith('--') ? seguinte : (nome === 'host' ? '0.0.0.0' : padrao);
  }
  const comIgual = args.find((arg) => arg.startsWith(`--${nome}=`));
  return comIgual ? comIgual.slice(nome.length + 3) : padrao;
}

const host = argumento('host', '127.0.0.1');
const porta = Number(argumento('port', '7100'));
if (!Number.isInteger(porta) || porta < 1 || porta > 65535) {
  console.error('Porta inválida. Use um número entre 1 e 65535.');
  process.exit(1);
}
if (!existsSync(configuracao)) {
  console.error('A fixture da prévia não existe. Rode antes:');
  console.error(`  "${php}" tests/provar_contratacoes.php`);
  console.error(`  "${php}" tests/provar_painel_http.php`);
  process.exit(1);
}

const temp = join(raiz, 'working files', 'php-tmp');
const env = {
  ...process.env,
  DOERJ_PORT: process.env.DOERJ_PORT || '3307',
  TEMP: temp,
  TMP: temp,
};
const alvoPhp = alvo.replaceAll('\\', '/').replaceAll("'", "\\'");
const preparar = spawnSync(php, ['-r',
  `require '${alvoPhp}/app/bootstrap.php'; require '${alvoPhp}/app/PainelAcesso.php'; ` +
  "echo PainelAcesso::criar('Previa local', 'Base ficticia de testes', 24, 'preview-local');",
], { cwd: raiz, env, encoding: 'utf8' });
if (preparar.status !== 0 || !/^[0-9a-f]{64}\s*$/.test(preparar.stdout)) {
  console.error('Não foi possível preparar o acesso fictício à prévia.');
  console.error(preparar.stderr || preparar.stdout);
  process.exit(preparar.status || 1);
}

const filho = spawn(php, [
  '-d', 'opcache.enable=0',
  '-d', 'opcache.enable_cli=0',
  '-S', `${host}:${porta}`,
  '-t', join(alvo, 'public'),
  router,
], {
  cwd: alvo,
  env: { ...env, LUPALEGAL_PREVIA_TOKEN: preparar.stdout.trim() },
  stdio: 'inherit',
});

console.log(`Prévia local com dados fictícios: http://${host === '0.0.0.0' ? '127.0.0.1' : host}:${porta}/`);
console.log('Tela pública de entrada: /entrada');

let encerrando = false;
function encerrar() {
  if (encerrando) return;
  encerrando = true;
  if (!filho.killed) filho.kill('SIGTERM');
}
process.on('SIGINT', encerrar);
process.on('SIGTERM', encerrar);
filho.on('exit', (codigo, sinal) => {
  process.exitCode = codigo ?? (sinal ? 0 : 1);
});
