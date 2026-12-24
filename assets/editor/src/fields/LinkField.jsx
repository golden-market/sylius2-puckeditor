import { useState } from 'react';
import { useSearch } from './search';

/** An address: typed, or found among the pages, products and categories of the shop. */
export const linkField = (t, label, env) => ({
  type: 'custom',
  label,
  render: ({ value, onChange }) => <LinkInput t={t} label={label} env={env} value={value || ''} onChange={onChange} />,
});

const LinkInput = ({ t, label, env, value, onChange }) => {
  const [type, setType] = useState('page');
  const [term, setTerm] = useState('');
  const [open, setOpen] = useState(false);
  const results = useSearch(env, type, term, open);

  return (
    <fieldset className="puck-field">
      <legend>{label}</legend>
      <input type="text" aria-label={label} placeholder="https://… /…" value={value} onChange={(event) => onChange(event.target.value)} />
      {env ? <button type="button" className="puck-media-button" aria-expanded={open} onClick={() => setOpen(!open)}>{t('Find in the shop')}</button> : null}
      {open ? (
        <>
          <div className="puck-link-search">
            <select aria-label={t('Type of link')} value={type} onChange={(event) => setType(event.target.value)}>
              <option value="page">{t('Page')}</option>
              <option value="category">{t('Category')}</option>
              <option value="product">{t('Product')}</option>
            </select>
            <input type="search" aria-label={t('Search')} value={term} onChange={(event) => setTerm(event.target.value)} />
          </div>
          <ul className="puck-results">
            {results.map((result) => (
              <li key={result.code}>
                <button type="button" onClick={() => { onChange(result.url); setOpen(false); }}>{result.label}</button>
              </li>
            ))}
          </ul>
        </>
      ) : null}
    </fieldset>
  );
};
