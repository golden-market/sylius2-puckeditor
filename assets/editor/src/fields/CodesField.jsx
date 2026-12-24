import { useEffect, useState } from 'react';
import { request } from '../api';
import { useSearch } from './search';

/**
 * Picks products or categories by their code. The value is the list of codes in display order,
 * or a single code when `single` is set.
 */
export const codesField = (t, label, env, type, { single = false, max = 24 } = {}) => ({
  type: 'custom',
  label,
  render: ({ value, onChange }) => (
    <CodesInput t={t} label={label} env={env} type={type} single={single} max={max} value={value} onChange={onChange} />
  ),
});

const names = new Map();

const CodesInput = ({ t, label, env, type, single, max, value, onChange }) => {
  const codes = single ? [value].filter(Boolean) : value || [];
  const [term, setTerm] = useState('');
  const [open, setOpen] = useState(false);
  const [, setLoaded] = useState(0);
  const results = useSearch(env, type, term, open);
  results.forEach((result) => names.set(`${type}:${result.code}`, result.label));

  // The names of the codes chosen earlier.
  useEffect(() => {
    codes.filter((code) => env && !names.has(`${type}:${code}`)).forEach((code) => {
      request(`${env.options.searchUrl}?${new URLSearchParams({ type, q: code })}`).then((body) => {
        names.set(`${type}:${code}`, body.results.find((result) => result.code === code)?.label || `${code} ⚠`);
        setLoaded((count) => count + 1);
      }).catch(() => {});
    });
  }, [codes.join()]);

  const set = (next) => onChange(single ? next[0] || '' : next);
  const move = (index, by) => {
    const next = [...codes];
    [next[index], next[index + by]] = [next[index + by], next[index]];
    set(next);
  };

  return (
    <fieldset className="puck-field">
      <legend>{label}</legend>
      <ol className="puck-chosen">
        {codes.map((code, index) => (
          <li key={code}>
            <span>{names.get(`${type}:${code}`) || code}</span>
            {!single && index > 0 ? <button type="button" aria-label={t('Move up')} onClick={() => move(index, -1)}>↑</button> : null}
            {!single && index < codes.length - 1 ? <button type="button" aria-label={t('Move down')} onClick={() => move(index, 1)}>↓</button> : null}
            <button type="button" aria-label={t('Remove')} onClick={() => set(codes.filter((other) => other !== code))}>×</button>
          </li>
        ))}
      </ol>
      <input type="search" aria-label={`${t('Search')} — ${label}`} placeholder={t('Search by name or code')} value={term} onFocus={() => setOpen(true)} onChange={(event) => setTerm(event.target.value)} />
      {open ? (
        <ul className="puck-results">
          {results.filter((result) => !codes.includes(result.code)).map((result) => (
            <li key={result.code}>
              <button
                type="button"
                disabled={!single && codes.length >= max}
                onClick={() => {
                  set(single ? [result.code] : [...codes, result.code]);
                  if (single) setOpen(false);
                }}
              >
                {result.label} <small>{result.code}</small>
              </button>
            </li>
          ))}
        </ul>
      ) : null}
    </fieldset>
  );
};
