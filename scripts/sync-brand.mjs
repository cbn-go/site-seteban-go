#!/usr/bin/env node
/**
 * Copia os ativos de marca de resources/brand/ para public/brand/ (sem symlinks,
 * compatível com Hostinger e Windows/Linux), ignorando arquivos de documentação (.md).
 */
import { cpSync, mkdirSync, rmSync } from 'node:fs';
import { dirname, extname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const src = resolve(root, 'resources', 'brand');
const dest = resolve(root, 'public', 'brand');

rmSync(dest, { recursive: true, force: true });
mkdirSync(dest, { recursive: true });
cpSync(src, dest, {
  recursive: true,
  filter: (path) => extname(path).toLowerCase() !== '.md',
});

console.log('Marca sincronizada em public/brand/');
