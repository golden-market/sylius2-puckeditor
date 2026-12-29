import { Button, Puck } from '@puckeditor/core';
import { useEffect, useMemo, useRef, useState } from 'react';
import { request } from '../api';
import { buildConfig } from '../config';
import { puckDictionary, translator } from '../i18n';
import { check } from './checks';
import { Dialog } from './Dialog';
import { templates } from './templates';

// The database does not keep the order of the keys: compare with them sorted.
const stable = (value) => {
  if (Array.isArray(value)) return `[${value.map(stable).join()}]`;
  if (value && typeof value === 'object') {
    return `{${Object.keys(value).sort().filter((key) => value[key] !== undefined).map((key) => `${JSON.stringify(key)}:${stable(value[key])}`).join()}}`;
  }
  return JSON.stringify(value);
};
const fingerprint = (data) => (data ? stable([data.content, data.root?.props || {}]) : '');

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

const AUTOSAVE_DELAY = 1500;

export const Editor = ({ options, initialData, extraBlocks }) => {
  const t = translator(options.uiLocale);
  const env = useMemo(() => ({ options, media: { url: options.mediaUrl, token: options.mediaToken, locale: options.locale }, unavailable: new Map() }), [options]);
  const config = useMemo(() => buildConfig(options.uiLocale, extraBlocks, env), [env]);

  const data = useRef(initialData);
  const saved = useRef(fingerprint(initialData));
  const published = useRef(fingerprint(options.published));
  const version = useRef(options.version);
  const queue = useRef(Promise.resolve());
  const timer = useRef(null);
  const conflict = useRef(false);
  // A new key remounts Puck with another content (template, restored version).
  const [canvas, setCanvas] = useState({ key: 0, data: initialData });
  const [status, setStatus] = useState('');
  const [unpublished, setUnpublished] = useState(fingerprint(initialData) !== published.current);
  const [dialog, setDialog] = useState(options.templates !== false && initialData.content.length === 0 && !options.published ? { type: 'templates' } : null);
  const previewForm = useRef(null);
  const previewField = useRef(null);

  const unsaved = () => fingerprint(data.current) !== saved.current;

  useEffect(() => {
    const warn = (event) => {
      if (unsaved()) event.preventDefault();
    };
    window.addEventListener('beforeunload', warn);
    return () => window.removeEventListener('beforeunload', warn);
  }, []);

  // One request at a time: each one needs the version returned by the previous one.
  const send = (address, message) => {
    queue.current = queue.current.then(async () => {
      if (conflict.current) return false;
      const sent = data.current;
      setStatus(t('Saving…'));
      try {
        const body = await request(address, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': options.csrfToken, 'X-Draft-Version': version.current },
          body: JSON.stringify(sent),
        });
        version.current = body.version;
        saved.current = fingerprint(sent);
        if (address === options.publishUrl) published.current = saved.current;
        setUnpublished(fingerprint(data.current) !== published.current);
        setStatus(t(message));
        return true;
      } catch (error) {
        console.error(error);
        if (error.status === 409) {
          conflict.current = true;
          setDialog({ type: 'conflict' });
        }
        setStatus(t('The page could not be saved.'));
        return false;
      }
    });
    return queue.current;
  };

  const save = () => {
    clearTimeout(timer.current);
    return send(options.saveUrl, 'Draft saved.');
  };

  const change = (value) => {
    data.current = value;
    setUnpublished(fingerprint(value) !== published.current);
    clearTimeout(timer.current);
    if (unsaved()) {
      setStatus('');
      timer.current = setTimeout(save, AUTOSAVE_DELAY);
    }
  };

  const publish = async (confirmed = false) => {
    const warnings = confirmed ? [] : check(data.current, env.unavailable, t);
    if (warnings.length) {
      setDialog({ type: 'checks', warnings });
      return;
    }
    setDialog(null);
    clearTimeout(timer.current);
    await send(options.publishUrl, 'Published.');
  };

  const load = (content) => {
    const next = { ...data.current, ...content };
    setCanvas((current) => ({ key: current.key + 1, data: next }));
    setDialog(null);
    change(next);
  };

  const preview = () => {
    previewField.current.value = JSON.stringify(data.current);
    previewForm.current.submit();
  };

  const history = async () => {
    try {
      setDialog({ type: 'history', revisions: (await request(options.revisionsUrl)).revisions });
    } catch (error) {
      setStatus(t('The request failed. Reload the page if your session expired.'));
    }
  };

  const restore = async (id) => load((await request(`${options.revisionsUrl}?revision=${id}`)).content);

  const close = () => setDialog(null);
  const dialogProps = { onClose: close, closeLabel: t('Close') };

  return (
    <>
      <form ref={previewForm} method="post" action={options.previewUrl} target="_blank" hidden>
        <input type="hidden" name="_token" value={options.csrfToken} />
        <input type="hidden" name="content" ref={previewField} />
      </form>
      <Puck
        key={canvas.key}
        config={config}
        data={canvas.data}
        headerTitle={options.title}
        dictionary={puckDictionary(options.uiLocale)}
        // Puck's own screen sizes, with translated names
        viewports={[
          { width: 360, height: 'auto', icon: 'Smartphone', label: t('Small') },
          { width: 768, height: 'auto', icon: 'Tablet', label: t('Medium') },
          { width: 1280, height: 'auto', icon: 'Monitor', label: t('Large') },
          { width: '100%', height: 'auto', icon: 'FullWidth', label: t('Full width') },
        ]}
        onChange={change}
        overrides={{
          iframe: ShopStyles,
          headerActions: () => (
            <div className="puck-header">
              <span className={`puck-badge${unpublished ? ' puck-badge--draft' : ''}`}>{t(unpublished ? 'Not published' : 'Published')}</span>
              <span role="status" className="puck-status">{status}</span>
              {options.locales.length > 1 ? (
                <select aria-label={t('Language')} value={options.locale} onChange={async (event) => {
                  const next = options.locales.find((locale) => locale.code === event.target.value);
                  await save();
                  window.location.href = next.url;
                }}>
                  {options.locales.map((locale) => <option key={locale.code} value={locale.code}>{locale.code}</option>)}
                </select>
              ) : <span>{options.locale}</span>}
              <a className="puck-action" href={options.backUrl}>{t('Back')}</a>
              {options.templates === false ? null : <button type="button" className="puck-action" onClick={() => setDialog({ type: 'templates' })}>{t('Templates')}</button>}
              {options.revisionsUrl ? <button type="button" className="puck-action" onClick={history}>{t('History')}</button> : null}
              {options.viewUrl ? <a className="puck-action" href={options.viewUrl} target="_blank" rel="noreferrer">{t('View in shop')}</a> : null}
              <button type="button" className="puck-action" onClick={preview}>{t('Preview')}</button>
              <button type="button" className="puck-action" onClick={save}>{t('Save draft')}</button>
              <Button type="button" onClick={() => publish()}>{t('Publish')}</Button>
            </div>
          ),
        }}
      />

      {dialog?.type === 'conflict' ? (
        <Dialog title={t('Someone else changed this page')} className="puck-media--small" {...dialogProps}>
          <p>{t('Your changes are no longer saved, so that theirs are not overwritten. Copy what you need, then reload the page.')}</p>
          <button type="button" className="puck-media-button puck-media-button--primary" onClick={() => { saved.current = fingerprint(data.current); window.location.reload(); }}>{t('Reload')}</button>
        </Dialog>
      ) : null}

      {dialog?.type === 'checks' ? (
        <Dialog title={t('Check before publishing')} className="puck-media--small" {...dialogProps}>
          <ul className="puck-checks">{dialog.warnings.map((warning, index) => <li key={index}>{warning}</li>)}</ul>
          <button type="button" className="puck-media-button puck-media-button--primary" onClick={() => publish(true)}>{t('Publish anyway')}</button>
        </Dialog>
      ) : null}

      {dialog?.type === 'history' ? (
        <Dialog title={t('Published versions')} className="puck-media--small" {...dialogProps}>
          {dialog.revisions.length === 0 ? <p>{t('This page has not been published yet.')}</p> : (
            <ul className="puck-checks">
              {dialog.revisions.map((revision) => (
                <li key={revision.id}>
                  {new Date(revision.createdAt).toLocaleString(options.uiLocale.replace('_', '-'))} {revision.author ? `— ${revision.author}` : ''}{' '}
                  <button type="button" className="puck-media-button" onClick={() => restore(revision.id)}>{t('Restore as draft')}</button>
                </li>
              ))}
            </ul>
          )}
        </Dialog>
      ) : null}

      {dialog?.type === 'templates' ? (
        <Dialog title={t('Start from a template')} className="puck-media--small" {...dialogProps}>
          <p>{t(data.current.content.length ? 'A template replaces the current content of the draft.' : 'Or close this window to start from a blank page.')}</p>
          <div className="puck-templates">
            {templates(t).map((template) => (
              <button type="button" key={template.name} className="puck-media-button" onClick={() => load({ content: template.content() })}>{template.name}</button>
            ))}
          </div>
        </Dialog>
      ) : null}
    </>
  );
};
