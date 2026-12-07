#!/usr/bin/env node
/**
 * SETEBAN-GO — Verificação de contraste WCAG 2.1 dos tokens de cor.
 *
 * Lê as cores de tailwind.config.js e calcula a razão de contraste
 * (WCAG 2.1, critérios 1.4.3, 1.4.6 e 1.4.11) dos pares realmente usados
 * no site. Sai com código 1 se algum par obrigatório não atingir o mínimo.
 *
 * Uso:
 *   node scripts/check-contrast.mjs        # relatório no terminal
 *   node scripts/check-contrast.mjs --md   # tabela Markdown (docs/design-tokens-seteban-go.md)
 *
 * Referência: https://github.com/cbn-go/site-seteban-go/issues/6
 */
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { colors } = require('../tailwind.config.js').theme.extend;

// Níveis: text = 4.5:1 (AA texto normal), large = 3:1 (AA texto ≥ 24px ou ≥ 18.66px bold),
// ui = 3:1 (componentes e foco, 1.4.11), avoid = combinação proibida (documentada, não falha).
const MIN = { text: 4.5, large: 3, ui: 3, avoid: 0 };

const PAIRS = [
  // Texto sobre fundos claros
  ['primary.900', 'neutral.0', 'text', 'Texto corrido e títulos (Azul Profundo) sobre branco'],
  ['primary.900', 'neutral.50', 'text', 'Texto corrido e títulos sobre fundo cinza-claro'],
  ['neutral.600', 'neutral.0', 'text', 'Texto de apoio / legendas (Cinza de Apoio) sobre branco'],
  ['neutral.600', 'neutral.50', 'text', 'Texto de apoio sobre fundo cinza-claro'],
  ['primary.700', 'neutral.0', 'text', 'Links'],
  ['accent.500', 'neutral.0', 'text', 'Sobretítulo / destaque vermelho sobre branco'],
  ['accent.600', 'neutral.0', 'text', 'Sobretítulo / texto pequeno vermelho (classe .eyebrow) sobre branco'],
  ['accent.600', 'neutral.50', 'text', 'Sobretítulo / texto pequeno vermelho sobre fundo cinza-claro'],
  // Texto sobre fundos escuros
  ['neutral.0', 'primary.900', 'text', 'Texto branco no header/rodapé (Azul Profundo)'],
  ['primary.200', 'primary.900', 'text', 'Texto secundário no rodapé'],
  ['accent.300', 'primary.900', 'text', 'Destaque vermelho claro sobre Azul Profundo'],
  ['accent.500', 'primary.900', 'large', 'Vermelho Chama sobre Azul Profundo (só texto grande, ex.: "GO")'],
  // Botões
  ['neutral.0', 'accent.500', 'text', 'Botão primário (CTA) — branco sobre Vermelho Chama'],
  ['neutral.0', 'accent.600', 'text', 'Botão primário (hover)'],
  ['neutral.0', 'primary.900', 'text', 'Botão secundário — branco sobre Azul Profundo'],
  ['neutral.0', 'primary.700', 'text', 'Botão secundário (hover)'],
  ['primary.900', 'neutral.0', 'text', 'Botão inverso — Azul Profundo sobre branco'],
  ['neutral.0', 'whatsapp.darker', 'text', 'Botão “Falar no WhatsApp” (texto)'],
  // Badges
  ['primary.800', 'primary.100', 'text', 'Badge modalidade “Presencial”'],
  ['accent.800', 'accent.50', 'text', 'Badge “Semipresencial”'],
  ['success.800', 'success.100', 'text', 'Badge “Inscrições abertas”'],
  ['neutral.700', 'neutral.200', 'text', 'Badge “Encerrado” / unidade'],
  // Alertas
  ['success.800', 'success.50', 'text', 'Alerta de sucesso'],
  ['info.800', 'info.50', 'text', 'Alerta informativo'],
  ['warning.800', 'warning.50', 'text', 'Alerta de atenção'],
  ['danger.800', 'danger.50', 'text', 'Alerta de erro'],
  ['danger.700', 'neutral.0', 'text', 'Mensagem de erro de campo'],
  // Layout de página (issue #7)
  ['neutral.600', 'neutral.100', 'text', 'Placeholder de conteúdo pendente'],
  ['primary.200', 'primary.800', 'text', 'Placeholder sobre fundo azul (rodapé/hero)'],
  ['warning.800', 'warning.100', 'text', 'Tag “A confirmar”'],
  ['accent.600', 'neutral.0', 'text', 'Item de menu ativo / data da linha do tempo'],
  ['primary.900', 'primary.50', 'text', 'Item de menu em hover'],
  // Layout institucional da Home (revisão)
  ['primary.200', 'primary.950', 'text', 'Barra superior: contatos'],
  ['neutral.0', 'primary.950', 'text', 'Texto branco no carrossel'],
  ['accent.600', 'accent.50', 'ui', 'Ícone do acesso rápido'],
  ['primary.100', 'primary.950', 'text', 'Legenda de foto sobre degradê'],
  ['accent.500', 'primary.950', 'ui', 'Indicador ativo do carrossel'],
  ['primary.300', 'primary.950', 'text', 'Nota do protótipo no rodapé'],
  ['primary.200', 'primary.900', 'text', 'Links do rodapé'],
  // Componentes / foco (1.4.11)
  ['neutral.0', 'whatsapp.dark', 'ui', 'Ícone branco no botão flutuante do WhatsApp'],
  ['primary.600', 'neutral.0', 'ui', 'Anel de foco sobre fundo claro'],
  ['neutral.0', 'primary.900', 'ui', 'Anel de foco (branco) sobre Azul Profundo'],
  ['neutral.500', 'neutral.0', 'ui', 'Borda de campos de formulário'],
  ['accent.500', 'neutral.0', 'ui', 'Borda/realce vermelho (ex.: linha de seção)'],
  // Combinações proibidas (documentadas)
  ['accent.500', 'primary.900', 'avoid', 'Vermelho Chama como texto normal sobre Azul Profundo'],
  ['neutral.0', 'whatsapp.DEFAULT', 'avoid', 'Texto branco sobre verde WhatsApp #25D366'],
  ['neutral.400', 'neutral.0', 'avoid', 'Cinza 400 como texto'],
  ['accent.300', 'neutral.0', 'avoid', 'Vermelho claro como texto sobre branco'],
  ['accent.500', 'neutral.50', 'avoid', 'Vermelho Chama como texto pequeno sobre cinza-claro (usar accent.600)'],
];

function resolve(token) {
  const [group, shade] = token.split('.');
  const value = colors[group]?.[shade];
  if (!value) throw new Error(`Token inexistente em tailwind.config.js: ${token}`);
  return value;
}

function luminance(hex) {
  const n = hex.replace('#', '');
  const [r, g, b] = [0, 2, 4].map((i) => {
    const c = parseInt(n.slice(i, i + 2), 16) / 255;
    return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function ratio(a, b) {
  const [l1, l2] = [luminance(a), luminance(b)].sort((x, y) => y - x);
  return (l1 + 0.05) / (l2 + 0.05);
}

function grade(r) {
  if (r >= 7) return 'AAA';
  if (r >= 4.5) return 'AA';
  if (r >= 3) return 'AA grande / UI';
  return 'Reprova';
}

const rows = PAIRS.map(([fg, bg, level, use]) => {
  const r = ratio(resolve(fg), resolve(bg));
  const ok = level === 'avoid' ? r < MIN.text : r >= MIN[level];
  return { fg, bg, level, use, r, ok, fgHex: resolve(fg), bgHex: resolve(bg) };
});

const failures = rows.filter((x) => !x.ok);

if (process.argv.includes('--md')) {
  const need = { text: 'Texto ≥ 4.5', large: 'Texto grande ≥ 3', ui: 'UI ≥ 3', avoid: 'Proibido' };
  console.log('| Uso | Frente | Fundo | Razão | Nível | Exigido | Status |');
  console.log('| --- | --- | --- | --- | --- | --- | --- |');
  for (const x of rows) {
    const status = x.level === 'avoid' ? (x.ok ? '🚫 não usar' : '⚠️ revisar') : x.ok ? '✅' : '❌';
    console.log(
      `| ${x.use} | \`${x.fg}\` ${x.fgHex} | \`${x.bg}\` ${x.bgHex} | ${x.r.toFixed(2)}:1 | ${grade(x.r)} | ${need[x.level]} | ${status} |`,
    );
  }
} else {
  for (const x of rows) {
    const mark = x.level === 'avoid' ? '·' : x.ok ? '✓' : '✗';
    console.log(
      `${mark} ${x.r.toFixed(2).padStart(5)}:1  ${grade(x.r).padEnd(14)} ${x.level.padEnd(5)}  ${x.fg} / ${x.bg} — ${x.use}`,
    );
  }
  console.log(
    failures.length
      ? `\n${failures.length} par(es) fora do mínimo exigido.`
      : `\nTodos os ${rows.length} pares estão dentro do esperado.`,
  );
}

process.exit(failures.length ? 1 : 0);
