import { useState } from 'react';
import { MediaLibrary } from './MediaLibrary';

/** A Puck field whose value is the address of a document: picked in the library, or typed. */
export const fileField = (t, label, media) => ({
  type: 'custom',
  label,
  render: ({ value, onChange, readOnly }) => (
    <FileInput t={t} label={label} media={media} value={value || ''} onChange={onChange} readOnly={readOnly} />
  ),
});

const FileInput = ({ t, label, media, value, onChange, readOnly }) => {
  const [open, setOpen] = useState(false);

  return (
    <div className="puck-media-field">
      <label className="puck-media-field__address">
        {label}
        <input type="text" value={value} readOnly={readOnly} placeholder="/media/…" onChange={(event) => onChange(event.target.value)} />
      </label>
      {media && !readOnly ? (
        <div className="puck-media-field__actions">
          <button type="button" className="puck-media-button" onClick={() => setOpen(true)}>{t('Choose a file')}</button>
        </div>
      ) : null}
      {open ? (
        <MediaLibrary
          t={t}
          media={media}
          documents
          onClose={() => setOpen(false)}
          onSelect={(file) => {
            onChange(file.url);
            setOpen(false);
          }}
        />
      ) : null}
    </div>
  );
};
