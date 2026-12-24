/** The colours of the theme as swatches, any other colour with the browser picker. */
export const colorField = (t, label, env) => ({
  type: 'custom',
  label,
  render: ({ value, onChange }) => (
    <fieldset className="puck-field">
      <legend>{label}</legend>
      <div className="puck-swatches">
        <button type="button" className="puck-swatch puck-swatch--none" aria-pressed={!value} title={t('Default')} aria-label={t('Default')} onClick={() => onChange('')}>×</button>
        {(env?.options.colors || []).map((color) => (
          <button type="button" key={color} className="puck-swatch" style={{ background: color }} aria-pressed={value === color} title={color} aria-label={color} onClick={() => onChange(color)} />
        ))}
        <input type="color" aria-label={t('Another colour')} title={t('Another colour')} value={/^#[0-9a-f]{6}$/i.test(value || '') ? value : '#000000'} onChange={(event) => onChange(event.target.value)} />
      </div>
    </fieldset>
  ),
});
