import { colorField } from '../fields/ColorField';
import { legacyExtensions } from '../richtext';
import { ALIGN_CLASSES, PADDING_CLASSES, classes, color } from '../values';
import { alignmentField } from './heading';

export const textBlock = (t, env) => ({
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
    textColor: colorField(t, t('Text colour'), env),
    backgroundColor: colorField(t, t('Background colour'), env),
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
