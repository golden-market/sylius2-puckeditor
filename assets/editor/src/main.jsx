import '@puckeditor/core/puck.css';
import * as React from 'react';
import { createRoot } from 'react-dom/client';
import { Editor } from './editor/Editor';
import { translator } from './i18n';
import './media/media.css';
import './editor/editor.css';
import { imageField } from './media/ImageField';

// A shop adds its blocks from a script loaded after this one: GoldenMarketPuckEditor.blocks.Name = { fields, render }
window.GoldenMarketPuckEditor = { React, blocks: {} };
// The same image picker for a shop block: GoldenMarketPuckEditor.imageField('Label').
// The page has the element before the scripts, so this works as soon as the shop script runs.
const pageOptions = JSON.parse(document.getElementById('puck-editor')?.dataset.options || '{}');
window.GoldenMarketPuckEditor.imageField = (label) =>
  imageField(translator(pageOptions.uiLocale), label, { url: pageOptions.mediaUrl, token: pageOptions.mediaToken, locale: pageOptions.locale });

const mount = () => {
  const element = document.getElementById('puck-editor');
  if (!element) return;
  const initialData = JSON.parse(document.getElementById('puck-data').textContent);
  createRoot(element).render(<Editor options={pageOptions} initialData={initialData} extraBlocks={window.GoldenMarketPuckEditor.blocks} />);
};

document.addEventListener('DOMContentLoaded', mount);
