// Loads HTML fragments through Puck's rich text editor setup and reports what a save would lose.
// Usage: node roundtrip.mjs <file.json: array of HTML strings>. Prints counts only, never the content.
import { readdirSync, readFileSync } from 'node:fs';
import { generateHTML, generateJSON } from '@tiptap/html';
import { Window } from 'happy-dom';
import { legacyExtensions } from '../src/richtext.js';

const dist = new URL('../node_modules/@puckeditor/core/dist/', import.meta.url);
const chunk = readdirSync(dist).find((f) => f.endsWith('.mjs') && readFileSync(new URL(f, dist), 'utf8').includes('var PuckRichText ='));
const { PuckRichText } = await import(new URL(chunk, dist));

const SAME = { b: 'strong', i: 'em', strike: 's' };
const window = new Window();

function inventory(html) {
  const body = window.document.createElement('div');
  body.innerHTML = html;
  // An inline element holding nothing (no text, no media) shows nothing: dropping it is not a loss.
  for (const element of [...body.querySelectorAll('a,b,strong,i,em,u,s,span,sup,sub,font')].reverse()) {
    if (element.textContent.trim() === '' && !element.querySelector('img,br,iframe') && !element.getAttribute('class')) {
      element.replaceWith(...element.childNodes);
    }
  }
  const found = new Map();
  const add = (key) => found.set(key, (found.get(key) ?? 0) + 1);
  for (const element of body.querySelectorAll('*')) {
    const tag = SAME[element.tagName.toLowerCase()] ?? element.tagName.toLowerCase();
    add(`<${tag}>`);
    for (const { name, value } of element.attributes) {
      if (name === 'style') {
        for (const rule of value.split(';')) {
          const [property, ...rest] = rule.split(':');
          if (rest.length) add(`style ${property.trim().toLowerCase()}`);
        }
      } else {
        add(`${tag}[${name}]`);
      }
    }
  }
  return { found, text: body.textContent.replace(/\s+/g, '') };
}

// What a reader sees: the formatting each visible character ends up with, whatever tags carry it.
const INHERITED = ['color', 'font-size', 'font-family', 'font-weight', 'font-style', 'text-align', 'text-decoration', 'line-height', 'white-space'];
const TAGS = { strong: 'bold', b: 'bold', em: 'italic', i: 'italic', u: 'underline', s: 'strike', sup: 'sup', sub: 'sub', li: 'list item', td: 'table cell', th: 'table cell' };

function appearance(html) {
  const body = window.document.createElement('div');
  body.innerHTML = html;
  const characters = [];
  const walk = (node, seen) => {
    if (node.nodeType === 3) {
      for (const character of node.textContent) if (/\S/.test(character)) characters.push(seen);
      return;
    }
    if (node.nodeType !== 1) return;
    const next = { ...seen };
    const tag = node.tagName.toLowerCase();
    if (TAGS[tag]) next[TAGS[tag]] = 'yes';
    if (/^h[1-6]$/.test(tag)) next.heading = tag;
    if (tag === 'a' && node.getAttribute('href') && !/^javascript:/i.test(node.getAttribute('href'))) next.link = node.getAttribute('href');
    for (const rule of (node.getAttribute('style') ?? '').split(';')) {
      const [property, ...rest] = rule.split(':');
      const name = property.trim().toLowerCase();
      if (INHERITED.includes(name) && rest.length) next[name] = rest.join(':').replace(/\s+/g, '').toLowerCase();
    }
    // The same look written as a style or as a tag.
    if (/underline/.test(next['text-decoration'] ?? '')) next.underline = 'yes';
    if (/^(bold|[6-9]00)/.test(next['font-weight'] ?? '')) next.bold = 'yes';
    if (next['font-style'] === 'italic') next.italic = 'yes';
    for (const child of node.childNodes) walk(child, next);
  };
  for (const child of body.childNodes) walk(child, {});
  return characters;
}

const fragments = JSON.parse(readFileSync(process.argv[2], 'utf8'));
for (const [label, extensions] of [['Puck default', [PuckRichText]], ['Puck + legacy extensions', [PuckRichText, ...legacyExtensions]]]) {
  const lost = new Map();
  let damaged = 0;
  let textChanged = 0;
  let failed = 0;
  const visible = new Map();
  let looksDifferent = 0;
  for (const source of fragments) {
    let output;
    try {
      output = generateHTML(generateJSON(source, extensions), extensions);
    } catch {
      failed++;
      continue;
    }
    const before = inventory(source);
    const after = inventory(output);
    let loses = false;
    for (const [key, count] of before.found) {
      const missing = count - (after.found.get(key) ?? 0);
      if (missing > 0) {
        loses = true;
        lost.set(key, (lost.get(key) ?? 0) + missing);
      }
    }
    if (before.text !== after.text) textChanged++;
    if (loses || before.text !== after.text) damaged++;
    const was = appearance(source);
    const is = appearance(output);
    const changed = new Set();
    was.forEach((format, i) => {
      for (const key of new Set([...Object.keys(format), ...Object.keys(is[i] ?? {})])) {
        if (['font-weight', 'font-style', 'text-decoration'].includes(key)) continue;
        if (format[key] !== is[i]?.[key]) changed.add(`${key} ${format[key] === undefined ? 'added' : 'lost'}`);
      }
    });
    for (const key of changed) visible.set(key, (visible.get(key) ?? 0) + 1);
    if (changed.size) looksDifferent++;
  }
  console.log(`\n== ${label}: ${fragments.length} fragments, ${damaged} with a loss, ${textChanged} with changed text, ${failed} failed`);
  console.log([...lost].sort((a, b) => b[1] - a[1]).slice(0, 30).map(([k, n]) => `  ${k}: ${n}`).join('\n'));
  console.log(`  text formatted differently in ${looksDifferent} fragments: ${[...visible].map(([k, n]) => `${k} ${n}`).join(', ') || 'none'}`);
}
await window.happyDOM.close();
