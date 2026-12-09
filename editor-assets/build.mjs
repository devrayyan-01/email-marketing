import { copyFileSync, cpSync, mkdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

const root = dirname(fileURLToPath(import.meta.url));
const output = resolve(root, '../public/vendor/email-editor');
mkdirSync(output, { recursive: true });
for (const [source, destination] of [
  ['grapesjs/dist/grapes.min.js', 'grapes.min.js'],
  ['grapesjs/dist/css/grapes.min.css', 'grapes.min.css'],
  ['grapesjs-preset-newsletter/dist/index.js', 'newsletter.min.js'],
  ['grapesjs/LICENSE', 'GRAPESJS-LICENSE.txt'],
  ['grapesjs-preset-newsletter/LICENSE', 'NEWSLETTER-PRESET-LICENSE.txt'],
  ['summernote/dist/summernote-bs4.min.css', 'summernote-bs4.min.css'],
  ['summernote/dist/summernote-bs4.min.js', 'summernote-bs4.min.js'],
  ['summernote/LICENSE', 'SUMMERNOTE-LICENSE.txt'],
]) {
  copyFileSync(resolve(root, 'node_modules', source), resolve(output, destination));
}
cpSync(resolve(root, 'node_modules/summernote/dist/font'), resolve(output, 'font'), { recursive: true });
