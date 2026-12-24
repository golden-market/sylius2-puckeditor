import { ALIGN_CLASSES, IMAGE_WIDTHS, classes, url } from '../values';
import { alignmentField } from './heading';
import { linkField } from '../fields/LinkField';
import { altFromLibrary } from '../media/alt';
import { imageField } from '../media/ImageField';

const yesNo = (t) => [{ label: t('No'), value: false }, { label: t('Yes'), value: true }];

export const image = (t, env) => ({
  label: t('Image'),
  fields: {
    src: imageField(t, t('Image'), env?.media),
    alt: { type: 'text', label: t('Alternative text') },
    caption: { type: 'text', label: t('Caption') },
    link: linkField(t, t('Link'), env),
    newWindow: { type: 'radio', label: t('Open in a new window'), options: yesNo(t) },
    width: { type: 'select', label: t('Width'), options: IMAGE_WIDTHS.map((value) => ({ label: `${value} %`, value })) },
    alignment: { ...alignmentField(t), options: alignmentField(t).options.filter((option) => option.value !== 'justify') },
    rounded: { type: 'radio', label: t('Rounded corners'), options: yesNo(t) },
  },
  defaultProps: { src: '', alt: '', caption: '', link: '', newWindow: false, width: 100, alignment: 'left', rounded: false },
  resolveData: altFromLibrary,
  render: ({ src, alt, caption, link, newWindow, width, alignment, rounded, puck }) => {
    if (!url(src)) {
      return puck.isEditing ? <div className="border rounded p-4 text-center text-muted">{t('No image')}</div> : null;
    }
    const picture = (
      <img
        src={url(src)}
        alt={alt || ''}
        className={classes('img-fluid', rounded && 'rounded')}
        style={IMAGE_WIDTHS.includes(width) && width !== 100 ? { width: `${width}%` } : undefined}
        loading="lazy"
      />
    );

    return (
      <figure className={classes('figure', 'd-block', ALIGN_CLASSES[alignment])}>
        {url(link) ? (
          <a href={url(link)} target={newWindow ? '_blank' : undefined} rel={newWindow ? 'noopener' : undefined}>{picture}</a>
        ) : picture}
        {caption ? <figcaption className="figure-caption">{caption}</figcaption> : null}
      </figure>
    );
  },
});
