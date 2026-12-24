import { Button, Puck } from '@puckeditor/core';
import '@puckeditor/core/puck.css';
import * as React from 'react';
import { useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { buildConfig } from './config';
import { translator } from './i18n';
import './media/media.css';
import { imageField } from './media/ImageField';

// A shop adds its blocks from a script loaded after this one: GoldenMarketPuckEditor.blocks.Name = { fields, render }
window.GoldenMarketPuckEditor = { React, blocks: {} };
// The same image picker for a shop block: GoldenMarketPuckEditor.imageField('Label').
// The page has the element before the scripts, so this works as soon as the shop script runs.
const pageOptions = JSON.parse(document.getElementById('puck-editor')?.dataset.options || '{}');
window.GoldenMarketPuckEditor.imageField = (label) =>
  imageField(translator(pageOptions.uiLocale), label, { url: pageOptions.mediaUrl, token: pageOptions.mediaToken });

// The stylesheets of the shop, listed by the page in <template id="puck-shop-styles">.
const shopStylesheets = () => [...(document.getElementById('puck-shop-styles')?.content.querySelectorAll('link[rel="stylesheet"]') || [])]
  .map((link) => link.getAttribute('href'));

/** Puck empties the head of its preview frame: the stylesheets go with the content instead. */
const ShopStyles = ({ children }) => (
  <>
    {shopStylesheets().map((href) => <link key={href} rel="stylesheet" href={href} />)}
    {children}
  </>
);

const Editor = ({ options, initialData }) => {
  const t = translator(options.uiLocale);
  const config = React.useMemo(
    () => buildConfig(options.uiLocale, window.GoldenMarketPuckEditor.blocks, { url: options.mediaUrl, token: options.mediaToken }),
    [options],
  );
  const data = useRef(initialData);
  const dirty = useRef(false);
  const [status, setStatus] = useState('');
  const previewForm = useRef(null);
  const previewField = useRef(null);

  useEffect(() => {
    const warn = (event) => {
      if (dirty.current) event.preventDefault();
    };
    window.addEventListener('beforeunload', warn);
    return () => window.removeEventListener('beforeunload', warn);
  }, []);

  const save = async () => {
    setStatus(t('Saving…'));
    try {
      const response = await fetch(options.saveUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': options.csrfToken },
        body: JSON.stringify(data.current),
      });
      // An expired session answers with the login page: that is not a success.
      if (!response.ok || !(await response.json()).success) throw new Error(String(response.status));
      dirty.current = false;
      setStatus(t('Page saved.'));
    } catch (error) {
      console.error(error);
      setStatus(t('The page could not be saved.'));
    }
  };

  const preview = () => {
    previewField.current.value = JSON.stringify(data.current);
    previewForm.current.submit();
  };

  return (
    <>
      <form ref={previewForm} method="post" action={options.previewUrl} target="_blank" hidden>
        <input type="hidden" name="_token" value={options.csrfToken} />
        <input type="hidden" name="content" ref={previewField} />
      </form>
      <Puck
        config={config}
        data={initialData}
        headerTitle={options.title}
        onChange={(value) => {
          data.current = value;
          dirty.current = true;
          if (status) setStatus('');
        }}
        overrides={{
          iframe: ShopStyles,
          headerActions: () => (
            <>
              <span role="status">{status}</span>
              <Button href={options.backUrl} variant="secondary">{t('Back')}</Button>
              <Button type="button" onClick={preview} variant="secondary">{t('Preview')}</Button>
              <Button type="button" onClick={save}>{t('Save')}</Button>
            </>
          ),
        }}
      />
    </>
  );
};

const mount = () => {
  const element = document.getElementById('puck-editor');
  if (!element) return;
  const options = JSON.parse(element.dataset.options);
  const initialData = JSON.parse(document.getElementById('puck-data').textContent);
  createRoot(element).render(<Editor options={options} initialData={initialData} />);
};

document.addEventListener('DOMContentLoaded', mount);
