#!/usr/bin/env node
/**
 * Sincroniza ativos estáticos para public/ (sem symlinks, compatível com Hostinger):
 * - resources/brand/ -> public/brand/ (ignorando .md)
 * - resources/js/app.js -> public/assets/app.js
 */
import { copyFileSync, cpSync, existsSync, mkdirSync, rmSync } from 'node:fs';
import { dirname, extname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');

const brandSrc = resolve(root, 'resources', 'brand');
const brandDest = resolve(root, 'public', 'brand');
rmSync(brandDest, { recursive: true, force: true });
mkdirSync(brandDest, { recursive: true });
cpSync(brandSrc, brandDest, {
  recursive: true,
  filter: (path) => extname(path).toLowerCase() !== '.md',
});

const jsSrc = resolve(root, 'resources', 'js', 'app.js');
const jsDest = resolve(root, 'public', 'assets', 'app.js');
if (existsSync(jsSrc)) {
  mkdirSync(dirname(jsDest), { recursive: true });
  copyFileSync(jsSrc, jsDest);
}

console.log('Ativos sincronizados em public/brand/ e public/assets/app.js');
