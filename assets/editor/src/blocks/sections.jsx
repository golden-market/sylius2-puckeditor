// Page sections, drawn here and by templates/shop/block: keep both identical (the parity test checks it).
// They carry their own class names and no frame: a shop restyles them.
import { imageField } from '../media/ImageField';
import { altFromLibrary } from '../media/alt';
import { anchor, classes, url } from '../values';

const empty = (puck, text) => (puck.isEditing ? <div className="border rounded p-3 text-center text-muted">{text}</div> : null);
const anchorField = (t) => ({ type: 'text', label: t('Anchor for menu links (letters, digits, hyphens)') });

const sectionIntro = (t) => ({
  label: t('Section introduction'),
  fields: {
    kicker: { type: 'text', label: t('Small heading') },
    title: { type: 'text', label: t('Title') },
    text: { type: 'textarea', label: t('Text') },
    anchor: anchorField(t),
  },
  defaultProps: { kicker: '', title: t('Title'), text: '', anchor: '' },
  render: ({ kicker, title, text, anchor: target, puck }) => {
    if (!kicker && !title && !text) return empty(puck, t('Write the introduction'));
    // The small heading is the heading of the section when there is one.
    const Title = kicker ? 'h3' : 'h2';

    return (
      <section className="puck-section puck-intro" id={anchor(target)}>
        <div className="puck-section__inner">
          {kicker ? <h2 className="puck-kicker">{kicker}</h2> : null}
          {title ? <Title>{title}</Title> : null}
          {text ? <p className="puck-pre puck-intro__text">{text}</p> : null}
        </div>
      </section>
    );
  },
});

const numberedSection = (t, env) => ({
  label: t('Image and numbered list'),
  fields: {
    src: imageField(t, t('Image'), env?.media),
    alt: { type: 'text', label: t('Alternative text') },
    title: { type: 'text', label: t('Title') },
    kicker: { type: 'text', label: t('Small heading') },
    items: {
      type: 'array',
      label: t('Points'),
      arrayFields: { title: { type: 'text', label: t('Title') }, text: { type: 'textarea', label: t('Text') } },
      defaultItemProps: { title: t('Title'), text: '' },
      getItemSummary: (item) => item.title || t('Points'),
    },
    note: { type: 'textarea', label: t('Note under the list') },
    background: { type: 'select', label: t('Background'), options: [{ label: t('None'), value: 'none' }, { label: t('Tinted'), value: 'tinted' }] },
    anchor: anchorField(t),
  },
  defaultProps: { src: '', alt: '', title: t('Title'), kicker: '', items: [{ title: t('Title'), text: '' }], note: '', background: 'none', anchor: '' },
  resolveData: altFromLibrary,
  render: ({ src, alt, title, kicker, items = [], note, background, anchor: target, puck }) => {
    const points = items.filter((item) => item.title || item.text);
    if (!url(src) && !title && !kicker && !points.length && !note) return empty(puck, t('Add a title and points'));

    return (
      <section className={classes('puck-section', 'puck-numbered', background === 'tinted' && 'puck-numbered--tinted')} id={anchor(target)}>
        <div className="puck-section__inner puck-numbered__grid">
          {url(src) ? (
            <div className="puck-numbered__image">
              <img src={url(src)} alt={alt || ''} loading="lazy" />
            </div>
          ) : null}
          <div className="puck-numbered__body">
            {title ? <h2>{title}</h2> : null}
            {kicker ? <p className="puck-kicker">{kicker}</p> : null}
            {points.length ? (
              <ul className="puck-numbered__list">
                {points.map((item, index) => (
                  <li key={index}>
                    <span aria-hidden="true">{String(index + 1).padStart(2, '0')}</span>
                    {item.title ? <h3>{item.title}</h3> : null}
                    {item.text ? <p className="puck-pre">{item.text}</p> : null}
                  </li>
                ))}
              </ul>
            ) : null}
            {note ? <p className="puck-pre puck-numbered__note">{note}</p> : null}
          </div>
        </div>
      </section>
    );
  },
});

const nameColumns = (t, env) => ({
  label: t('Names in two columns'),
  fields: {
    label: { type: 'text', label: t('Name of the list (read aloud by screen readers)') },
    items: {
      type: 'array',
      label: t('Names'),
      arrayFields: { name: { type: 'text', label: t('Name') } },
      defaultItemProps: { name: t('Name') },
      getItemSummary: (item) => item.name || t('Name'),
    },
    image: imageField(t, t('Image under the list (optional)'), env?.media),
    anchor: anchorField(t),
  },
  defaultProps: { label: '', items: [], image: '', anchor: '' },
  render: ({ label, items = [], image, anchor: target, puck }) => {
    const names = items.map((item) => item.name).filter(Boolean);
    if (!names.length && !url(image)) return empty(puck, t('Add names'));
    const half = Math.ceil(names.length / 2);

    return (
      <section className="puck-section puck-names" id={anchor(target)}>
        {names.length ? (
          <div className="puck-names__columns" role="group" aria-label={label || undefined}>
            {[names.slice(0, half), names.slice(half)].filter((column) => column.length).map((column, index) => (
              <ul key={index}>
                {column.map((name, line) => <li key={line}>{name}</li>)}
              </ul>
            ))}
          </div>
        ) : null}
        {url(image) ? <img className="puck-names__image" src={url(image)} alt="" loading="lazy" /> : null}
      </section>
    );
  },
});

export const sectionBlocks = (t, env) => ({
  SectionIntro: sectionIntro(t),
  NumberedSection: numberedSection(t, env),
  NameColumns: nameColumns(t, env),
});
