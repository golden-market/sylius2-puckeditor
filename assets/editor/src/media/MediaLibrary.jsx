import { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { rememberAlt } from './alt';

const ERRORS = {
  unknown_directory: 'This directory is not available.',
  read_only: 'Uploads are not allowed here.',
  no_file: 'No file was received.',
  too_large: 'This file is too large.',
  not_an_image: 'Only JPEG, PNG, GIF and WebP images can be sent.',
  not_writable: 'The server cannot write in this directory.',
  unknown_file: 'This image is not available.',
  not_a_document: 'Only PDF, office, text, CSV and ZIP files can be sent.',
};

const request = async (url, init) => {
  const response = await fetch(url, init);
  // An expired session answers with the login page, which is not JSON.
  const body = await response.json().catch(() => null);
  if (!response.ok || !body) throw new Error(body?.error || '');
  return body;
};

const IMAGE_TYPES = 'image/jpeg,image/png,image/gif,image/webp';
const DOCUMENT_TYPES = '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp,.txt,.csv,.zip';

/** The dialog browsing the directories of the shop: search, pages, folders, upload. */
export const MediaLibrary = ({ t, media, onSelect, onClose, documents = false }) => {
  const title = t(documents ? 'Document library' : 'Image library');
  const dialog = useRef(null);
  const [query, setQuery] = useState({ directory: '', folder: '', q: '', page: 1 });
  const [search, setSearch] = useState('');
  const [listing, setListing] = useState(null);
  const [error, setError] = useState('');
  const [sending, setSending] = useState(false);
  const [dragging, setDragging] = useState(false);
  const [saved, setSaved] = useState('');

  useEffect(() => dialog.current.showModal(), []);

  // The search starts when the typing pauses.
  useEffect(() => {
    const timer = setTimeout(() => setQuery((current) => (current.q === search ? current : { ...current, q: search, page: 1 })), 300);
    return () => clearTimeout(timer);
  }, [search]);

  const fail = (exception) => setError(t(ERRORS[exception.message] || 'The request failed. Reload the page if your session expired.'));

  useEffect(() => {
    let outdated = false;
    setError('');
    request(`${media.url}?${new URLSearchParams({ ...query, locale: media.locale, type: documents ? 'documents' : 'images' })}`)
      .then((body) => !outdated && setListing(body))
      .catch((exception) => !outdated && fail(exception));
    return () => {
      outdated = true;
    };
  }, [query]);

  const upload = async (file) => {
    if (!file || sending) return;
    const form = new FormData();
    form.set('directory', listing.directory);
    form.set('folder', listing.folder);
    form.set('file', file);
    setSending(true);
    setError('');
    try {
      const body = await request(media.url, { method: 'POST', headers: { 'X-CSRF-Token': media.token }, body: form });
      choose(body.file);
    } catch (exception) {
      fail(exception);
      setSending(false);
    }
  };

  const thumbnail = (file) =>
    `${media.url}/thumbnail?${new URLSearchParams({ directory: listing.directory, path: file.path, v: file.version })}`;

  const choose = (file) => {
    rememberAlt(file.url, file.alt);
    onSelect(file);
  };

  const saveAlt = async (file, alt) => {
    if (alt === file.alt) return;
    const form = new FormData();
    form.set('directory', listing.directory);
    form.set('path', file.path);
    form.set('locale', media.locale);
    form.set('alt', alt);
    setError('');
    setSaved('');
    try {
      const body = await request(`${media.url}/alt`, { method: 'POST', headers: { 'X-CSRF-Token': media.token }, body: form });
      setListing((current) => current && { ...current, files: current.files.map((other) => (other.url === file.url ? { ...other, alt: body.alt } : other)) });
      setSaved(t('Alternative text saved.'));
    } catch (exception) {
      fail(exception);
    }
  };

  const open = (folder) => {
    setSearch('');
    setQuery({ directory: listing.directory, folder, q: '', page: 1 });
  };
  const writable = listing?.directories.find((directory) => directory.key === listing.directory)?.writable;

  return createPortal(
    <dialog
      ref={dialog}
      className={`puck-media${dragging ? ' puck-media--drop' : ''}`}
      aria-label={title}
      onClose={onClose}
      // Keys typed here must not reach the shortcuts of the editor (delete the selected block…).
      onKeyDown={(event) => event.stopPropagation()}
      // A file dropped anywhere on the window is uploaded to the folder shown.
      onDragOver={(event) => {
        if (writable) event.preventDefault();
        setDragging(Boolean(writable));
      }}
      onDragLeave={() => setDragging(false)}
      onDrop={(event) => {
        event.preventDefault();
        setDragging(false);
        if (writable) upload(event.dataTransfer.files[0]);
      }}
    >
      <header className="puck-media__bar">
        <strong>{title}</strong>
        {listing ? (
          <label>
            {t('Directory')}
            <select
              value={listing.directory}
              onChange={(event) => {
                setSearch('');
                setQuery({ directory: event.target.value, folder: '', q: '', page: 1 });
              }}
            >
              {listing.directories.map((directory) => <option key={directory.key} value={directory.key}>{directory.label}</option>)}
            </select>
          </label>
        ) : null}
        <input type="search" aria-label={t('Search')} placeholder={t('Search by file name')} value={search} onChange={(event) => setSearch(event.target.value)} />
        {writable ? (
          <label className="puck-media-button puck-media-button--primary">
            {t(sending ? 'Sending…' : documents ? 'Upload a file' : 'Upload')}
            <input type="file" className="puck-media__file" accept={documents ? DOCUMENT_TYPES : IMAGE_TYPES} disabled={sending} onChange={(event) => {
              const [file] = event.target.files;
              event.target.value = '';
              upload(file);
            }} />
          </label>
        ) : <span className="puck-media__muted">{listing ? t('Read only') : ''}</span>}
        <button type="button" className="puck-media-button" onClick={() => dialog.current.close()}>{t('Close')}</button>
      </header>

      {error ? <p className="puck-media__error" role="alert">{error}</p> : null}
      {!listing && !error ? <p>{t('Loading…')}</p> : null}

      {listing ? (
        <>
          <div className="puck-media__folders">
            {listing.folder ? (
              <button type="button" className="puck-media-button" onClick={() => open(listing.folder.split('/').slice(0, -1).join('/'))}>
                ← {t('Parent folder')} ({listing.folder})
              </button>
            ) : null}
            {listing.folders.map((folder) => (
              <button type="button" key={folder} className="puck-media-button" onClick={() => open(listing.folder ? `${listing.folder}/${folder}` : folder)}>
                📁 {folder}
              </button>
            ))}
          </div>

          <ul className="puck-media__grid">
            {listing.files.map((file) => (
              <li key={file.path}>
                <button type="button" title={file.path} aria-label={file.alt || file.name} onClick={() => choose(file)}>
                  {documents ? <b aria-hidden="true">📄</b> : <img src={thumbnail(file)} alt={file.alt} loading="lazy" />}
                  {/* A name made of a hash says nothing: the picture does. */}
                  {/^[0-9a-f]{20,}\./i.test(file.name) ? null : <span>{file.name}</span>}
                </button>
                {documents ? null : (
                  <input
                    key={`${file.url}:${file.alt}`}
                    type="text"
                    className="puck-media__alt"
                    maxLength={255}
                    defaultValue={file.alt}
                    placeholder={t('Alternative text')}
                    aria-label={`${t('Alternative text')}: ${file.name}`}
                    onBlur={(event) => saveAlt(file, event.target.value.trim())}
                    onKeyDown={(event) => event.key === 'Enter' && event.currentTarget.blur()}
                  />
                )}
              </li>
            ))}
          </ul>
          {listing.total === 0 ? <p>{t(documents ? 'No document found.' : 'No image found.')}</p> : null}
          {listing.truncated ? <p className="puck-media__muted">{t('The search stopped early: refine it.')}</p> : null}

          <footer className="puck-media__bar">
            <span className="puck-media__muted">{t(documents ? 'Documents found:' : 'Images found:')} {listing.total}</span>
            <span className="puck-media__muted" role="status">{saved}</span>
            <button type="button" className="puck-media-button" disabled={listing.page <= 1} onClick={() => setQuery({ ...query, page: listing.page - 1 })}>{t('Previous')}</button>
            <span>{listing.page} / {listing.pages}</span>
            <button type="button" className="puck-media-button" disabled={listing.page >= listing.pages} onClick={() => setQuery({ ...query, page: listing.page + 1 })}>{t('Next')}</button>
          </footer>
        </>
      ) : null}
    </dialog>,
    document.body,
  );
};
