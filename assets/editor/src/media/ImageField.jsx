import { useState } from 'react';
import { MediaLibrary } from './MediaLibrary';

/** A Puck field whose value is the address of an image: picked in the library, or typed. */
export const imageField = (t, label, media) => ({
  type: 'custom',
  label,
  render: ({ value, onChange, readOnly }) => (
    <ImageInput t={t} label={label} media={media} value={value || ''} onChange={onChange} readOnly={readOnly} />
  ),
});

const ImageInput = ({ t, label, media, value, onChange, readOnly }) => {
  const [open, setOpen] = useState(false);

  return (
    <div className="puck-media-field">
      <div className="puck-media-field__label">{label}</div>
      {value ? <img className="puck-media-field__preview" src={value} alt="" /> : null}
      {media && !readOnly ? (
        <div className="puck-media-field__actions">
          <button type="button" className="puck-media-button" onClick={() => setOpen(true)}>
            {t(value ? 'Change the image' : 'Choose an image')}
          </button>
          {value ? <button type="button" className="puck-media-button" onClick={() => onChange('')}>{t('Remove the image')}</button> : null}
        </div>
      ) : null}
      <label className="puck-media-field__address">
        {t('Or type its address')}
        <input type="text" name="src" value={value} readOnly={readOnly} placeholder="/media/…" onChange={(event) => onChange(event.target.value)} />
      </label>
      {open ? (
        <MediaLibrary
          t={t}
          media={media}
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
