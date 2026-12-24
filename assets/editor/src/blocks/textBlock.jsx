import { legacyExtensions } from '../richtext';
import { ALIGN_CLASSES, PADDING_CLASSES, classes, color } from '../values';
import { alignmentField } from './heading';

export const textBlock = (t) => ({
  label: t('Text'),
  fields: {
    content: { type: 'richtext', label: t('Content'), contentEditable: true, tiptap: { extensions: legacyExtensions } },
    alignment: alignmentField(t),
    padding: {
      type: 'select',
      label: t('Padding'),
      options: [
        { label: t('None'), value: 'none' },
        { label: t('Small'), value: 'small' },
        { label: t('Normal'), value: 'normal' },
        { label: t('Large'), value: 'large' },
      ],
    },
    textColor: { type: 'text', label: t('Text colour'), placeholder: '#000000' },
    backgroundColor: { type: 'text', label: t('Background colour'), placeholder: '#ffffff' },
    border: { type: 'radio', label: t('Border'), options: [{ label: t('No'), value: false }, { label: t('Yes'), value: true }] },
  },
  defaultProps: { content: `<p>${t('Text')}</p>`, alignment: 'left', padding: 'none', textColor: '', backgroundColor: '', border: false },
  render: ({ content, alignment, padding, textColor, backgroundColor, border }) => (
    <div
      className={classes('puck-text', PADDING_CLASSES[padding], ALIGN_CLASSES[alignment], border && 'border')}
      style={{
        color: color(textColor),
        backgroundColor: color(backgroundColor),
        textAlign: alignment === 'justify' ? 'justify' : undefined,
      }}
    >
      {content}
    </div>
  ),
});
