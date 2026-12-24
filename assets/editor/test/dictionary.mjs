// Every string of Puck's own interface has a French translation.
import { readdirSync, readFileSync } from 'node:fs';
import { PUCK_FR } from '../src/puckFr.js';

const dist = new URL('../node_modules/@puckeditor/core/dist/', import.meta.url);
const source = readdirSync(dist)
  .filter((file) => file.endsWith('.d.ts'))
  .map((file) => readFileSync(new URL(file, dist), 'utf8'))
  .find((content) => content.includes('declare const defaultDictionary'));
const keys = [...(source?.match(/declare const defaultDictionary: \{([\s\S]*?)\n\};/)?.[1] ?? '').matchAll(/"([^"]+)":/g)].map((m) => m[1]);
const missing = keys.filter((key) => !PUCK_FR[key]);

if (!keys.length || missing.length) {
  console.error(keys.length ? `Missing French strings: ${missing.join(', ')}` : "Puck's dictionary was not found.");
  process.exit(1);
}
console.log(`French covers the ${keys.length} strings of Puck.`);
