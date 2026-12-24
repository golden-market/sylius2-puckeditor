// Renders tests/fixtures/parity.json with the editor blocks. tests/fixtures/parity.html is that output;
// the PHP test ContentRendererTest checks that Twig renders the same page.
import { readFileSync, writeFileSync } from 'node:fs';
import { Render } from '@puckeditor/core';
import { renderToStaticMarkup } from 'react-dom/server';
import { buildConfig } from '../src/config';

const fixture = (name) => new URL(`../../../tests/fixtures/${name}`, import.meta.url);
const data = JSON.parse(readFileSync(fixture('parity.json'), 'utf8'));
const html = `${renderToStaticMarkup(<Render config={buildConfig('en')} data={data} />)}\n`;

if (process.argv.includes('--update')) {
  writeFileSync(fixture('parity.html'), html);
  console.log('parity.html written');
} else if (readFileSync(fixture('parity.html'), 'utf8') !== html) {
  console.error('The editor no longer renders parity.html: run "npm run parity:update", then the PHP tests.');
  process.exit(1);
} else {
  console.log('Editor rendering matches parity.html');
}
