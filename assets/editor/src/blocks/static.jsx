// Blocks drawn here and by templates/shop/block: keep both identical (the parity test checks it).
import { colorField } from '../fields/ColorField';
import { itemAltFromLibrary } from '../media/alt';
import { fileField } from '../media/FileField';
import { imageField } from '../media/ImageField';
import { linkField } from '../fields/LinkField';
import { ALIGN_CLASSES, classes, color, nowrap, url, video } from '../values';
import { alignmentField } from './heading';

const yesNo = (t) => [{ label: t('No'), value: false }, { label: t('Yes'), value: true }];
const options = (t, pairs) => pairs.map(([label, value]) => ({ label: t(label), value }));
const alignments = (t) => ({ ...alignmentField(t), options: alignmentField(t).options.filter((option) => option.value !== 'justify') });
const empty = (puck, text) => (puck.isEditing ? <div className="border rounded p-3 text-center text-muted">{text}</div> : null);
const list = (t, label, arrayFields, defaultItemProps, summary) => ({
  type: 'array',
  label,
  arrayFields,
  defaultItemProps,
  getItemSummary: (item) => item[summary] || label,
});

const hero = (t, env) => ({
  label: t('Hero banner'),
  fields: {
    image: imageField(t, t('Image'), env?.media),
    mobileImage: imageField(t, t('Image on mobile (optional)'), env?.media),
    imageAlt: { type: 'text', label: t('Alternative text') },
    title: { type: 'text', label: t('Title') },
    text: { type: 'textarea', label: t('Text') },
    buttonLabel: { type: 'text', label: t('Button label') },
    buttonUrl: linkField(t, t('Button link'), env),
    alignment: alignments(t),
    height: { type: 'select', label: t('Height'), options: options(t, [['Small', 'small'], ['Medium', 'medium'], ['Large', 'large']]) },
  },
  defaultProps: { image: '', mobileImage: '', imageAlt: '', title: t('Title'), text: '', buttonLabel: '', buttonUrl: '', alignment: 'center', height: 'medium' },
  render: ({ image, mobileImage, imageAlt, title, text, buttonLabel, buttonUrl, alignment, height }) => (
    <section
      className={classes(
        'puck-hero',
        `puck-hero--${['small', 'medium', 'large'].includes(height) ? height : 'medium'}`,
        url(image) ? 'puck-hero--image' : 'bg-light',
        ALIGN_CLASSES[alignment],
      )}
    >
      {url(image) ? (
        <picture>
          {url(mobileImage) ? <source media="(max-width: 767px)" srcSet={url(mobileImage)} /> : null}
          <img src={url(image)} alt={imageAlt || ''} fetchPriority="high" />
        </picture>
      ) : null}
      <div className="puck-hero__body">
        {title ? <h2 className="display-5">{title}</h2> : null}
        {text ? <p className="lead">{text}</p> : null}
        {url(buttonUrl) && buttonLabel ? <a className="btn btn-primary btn-lg" href={url(buttonUrl)}>{buttonLabel}</a> : null}
      </div>
    </section>
  ),
});

const BUTTON_STYLES = ['primary', 'secondary', 'outline-primary', 'link'];

const button = (t, env) => ({
  label: t('Button'),
  fields: {
    label: { type: 'text', label: t('Button label') },
    url: linkField(t, t('Link'), env),
    style: { type: 'select', label: t('Style'), options: options(t, [['Main', 'primary'], ['Secondary', 'secondary'], ['Outline', 'outline-primary'], ['Text link', 'link']]) },
    size: { type: 'select', label: t('Size'), options: options(t, [['Small', 'small'], ['Normal', 'normal'], ['Large', 'large']]) },
    alignment: alignments(t),
    newWindow: { type: 'radio', label: t('Open in a new window'), options: yesNo(t) },
  },
  defaultProps: { label: t('Discover'), url: '', style: 'primary', size: 'normal', alignment: 'left', newWindow: false },
  render: ({ label, url: target, style, size, alignment, newWindow, puck }) => {
    if (!url(target) || !label) return empty(puck, t('Give the button a label and a link'));

    return (
      <div className={classes('puck-button', 'mb-3', ALIGN_CLASSES[alignment])}>
        <a
          className={classes('btn', `btn-${BUTTON_STYLES.includes(style) ? style : 'primary'}`, { small: 'btn-sm', large: 'btn-lg' }[size])}
          href={url(target)}
          target={newWindow ? '_blank' : undefined}
          rel={newWindow ? 'noopener' : undefined}
        >
          {label}
        </a>
      </div>
    );
  },
});

const reassurance = (t, env) => ({
  label: t('Reassurance bar'),
  fields: {
    items: list(t, t('Points'), {
      title: { type: 'text', label: t('Title') },
      text: { type: 'text', label: t('Text') },
      image: imageField(t, t('Icon'), env?.media),
    }, { title: t('Title'), text: '', image: '' }, 'title'),
  },
  defaultProps: {
    items: [
      { title: t('Delivery'), text: '', image: '' },
      { title: t('Returns'), text: '', image: '' },
      { title: t('Secure payment'), text: '', image: '' },
    ],
  },
  render: ({ items = [] }) => (
    <ul className={`puck-reassurance list-unstyled row row-cols-1 row-cols-md-${Math.min(4, Math.max(1, items.length))} g-3 text-center`}>
      {items.map((item, index) => (
        <li className="col" key={index}>
          {url(item.image) ? <img className="puck-icon" src={url(item.image)} alt="" loading="lazy" /> : null}
          <strong className="d-block">{item.title}</strong>
          {item.text ? <span className="text-muted">{item.text}</span> : null}
        </li>
      ))}
    </ul>
  ),
});

const faq = (t) => ({
  label: t('Questions and answers'),
  fields: {
    title: { type: 'text', label: t('Title') },
    items: list(t, t('Questions'), {
      question: { type: 'text', label: t('Question') },
      answer: { type: 'textarea', label: t('Answer') },
    }, { question: t('Question'), answer: '' }, 'question'),
  },
  defaultProps: { title: '', items: [{ question: t('Question'), answer: t('Answer') }] },
  render: ({ title, items = [], puck }) => (
    <div className="puck-faq mb-3">
      {title ? <h2>{title}</h2> : null}
      {items.map((item, index) => (
        // Closed in the shop; open here so that the answers can be read.
        <details className="border-bottom py-2" key={index} open={puck.isEditing || undefined}>
          <summary className="fw-semibold">{item.question}</summary>
          <p className="puck-pre mt-2 mb-0">{item.answer}</p>
        </details>
      ))}
    </div>
  ),
});

const logos = (t, env) => ({
  label: t('Logos (brands, partners)'),
  fields: {
    items: list(t, t('Logos'), {
      src: imageField(t, t('Image'), env?.media),
      alt: { type: 'text', label: t('Name') },
      link: linkField(t, t('Link'), env),
    }, { src: '', alt: '', link: '' }, 'alt'),
  },
  defaultProps: { items: [] },
  resolveData: itemAltFromLibrary,
  render: ({ items = [], puck }) => {
    if (!items.some((item) => url(item.src))) return empty(puck, t('Add logos'));

    return (
      <ul className="puck-logos list-unstyled">
        {items.filter((item) => url(item.src)).map((item, index) => {
          const picture = <img src={url(item.src)} alt={item.alt || ''} loading="lazy" />;
          return <li key={index}>{url(item.link) ? <a href={url(item.link)}>{picture}</a> : picture}</li>;
        })}
      </ul>
    );
  },
});

const promoBanner = (t, env) => ({
  label: t('Promotion banner'),
  fields: {
    text: { type: 'text', label: t('Text') },
    linkLabel: { type: 'text', label: t('Link label') },
    url: linkField(t, t('Link'), env),
    start: { type: 'text', label: t('Shown from (YYYY-MM-DD)') },
    end: { type: 'text', label: t('Shown until (YYYY-MM-DD)') },
    textColor: colorField(t, t('Text colour'), env),
    backgroundColor: colorField(t, t('Background colour'), env),
  },
  defaultProps: { text: t('Promotion'), linkLabel: '', url: '', start: '', end: '', textColor: '', backgroundColor: '' },
  render: ({ text, linkLabel, url: target, textColor, backgroundColor, puck }) => {
    if (!text) return empty(puck, t('Write the message'));
    const background = color(backgroundColor);

    return (
      <div className={classes('puck-promo', 'text-center', 'p-3', 'mb-3', 'rounded', !background && 'bg-warning-subtle')} style={{ color: color(textColor), backgroundColor: background }}>
        <strong>{text}</strong>
        {url(target) && linkLabel ? <> <a className="ms-2" href={url(target)}>{linkLabel}</a></> : null}
      </div>
    );
  },
});

// Rows become cards on a phone (see blocks.css): each cell repeats its column heading in data-label.
const dataTable = (t, env) => ({
  label: t('Table'),
  fields: {
    title: { type: 'text', label: t('Title') },
    columns: list(t, t('Column headings'), { label: { type: 'text', label: t('Title') } }, { label: '' }, 'label'),
    rows: {
      type: 'array',
      label: t('Rows'),
      arrayFields: {
        cells: {
          type: 'array',
          label: t('Cells (one per column, in order)'),
          arrayFields: {
            text: { type: 'textarea', label: t('Text') },
            link: linkField(t, t('Link'), env),
            image: imageField(t, t('Image'), env?.media),
            alt: { type: 'text', label: t('Alternative text') },
          },
          defaultItemProps: { text: '', link: '', image: '', alt: '' },
          getItemSummary: (cell) => cell.text || cell.alt || t('Cell'),
        },
      },
      defaultItemProps: { cells: [] },
      getItemSummary: (row) => row.cells?.find((cell) => cell.text || cell.alt)?.text || t('Row'),
    },
  },
  defaultProps: { title: '', columns: [{ label: '' }, { label: '' }], rows: [] },
  render: ({ title, columns = [], rows = [], puck }) => {
    if (!columns.length || !rows.length) return empty(puck, t('Add column headings and rows'));

    return (
      <div className="puck-data-table mb-3">
        {title ? <h2>{title}</h2> : null}
        <table className="table puck-table">
          {columns.some((column) => column.label) ? (
            <thead>
              <tr>{columns.map((column, index) => <th scope="col" key={index}>{nowrap(column.label)}</th>)}</tr>
            </thead>
          ) : null}
          <tbody>
            {rows.map((row, line) => (
              <tr key={line}>
                {columns.map((column, index) => {
                  const cell = row.cells?.[index] || {};
                  const content = (
                    <>
                      {url(cell.image) ? <img src={url(cell.image)} alt={cell.alt || ''} loading="lazy" /> : null}
                      {cell.text ? <span className="puck-pre d-block">{nowrap(cell.text)}</span> : null}
                    </>
                  );

                  return (
                    <td data-label={nowrap(column.label)} key={index}>
                      {url(cell.link) && (cell.text || url(cell.image)) ? <a href={url(cell.link)}>{content}</a> : content}
                    </td>
                  );
                })}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    );
  },
});

const videoBlock = (t) => ({
  label: t('Video'),
  fields: {
    url: { type: 'text', label: t('Video address (YouTube, Vimeo, MP4)') },
    title: { type: 'text', label: t('Title') },
  },
  defaultProps: { url: '', title: '' },
  render: ({ url: address, title, puck }) => {
    const player = video(address);
    if (!player) return empty(puck, t('Paste the address of a video'));

    return player.type === 'frame' ? (
      <div className="puck-video ratio ratio-16x9 mb-3">
        <iframe src={player.src} title={title || ''} loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowFullScreen />
      </div>
    ) : (
      <video className="puck-video w-100 mb-3" src={player.src} title={title || ''} controls preload="metadata" />
    );
  },
});

const downloads = (t, env) => ({
  label: t('Downloads'),
  fields: {
    title: { type: 'text', label: t('Title') },
    items: list(t, t('Files'), {
      label: { type: 'text', label: t('Name') },
      url: fileField(t, t('File address'), env?.media),
      description: { type: 'text', label: t('Description') },
    }, { label: '', url: '', description: '' }, 'label'),
  },
  defaultProps: { title: t('Downloads'), items: [] },
  render: ({ title, items = [] }) => (
    <div className="puck-downloads mb-3">
      {title ? <h2>{title}</h2> : null}
      <ul className="list-group">
        {items.filter((item) => url(item.url)).map((item, index) => (
          <li className="list-group-item" key={index}>
            <a href={url(item.url)} download>{item.label || url(item.url)}</a>
            {item.description ? <span className="d-block small text-muted">{item.description}</span> : null}
          </li>
        ))}
      </ul>
    </div>
  ),
});

export const staticBlocks = (t, env) => ({
  Hero: hero(t, env),
  Button: button(t, env),
  Reassurance: reassurance(t, env),
  Faq: faq(t),
  Logos: logos(t, env),
  PromoBanner: promoBanner(t, env),
  DataTable: dataTable(t, env),
  Video: videoBlock(t),
  Downloads: downloads(t, env),
});
