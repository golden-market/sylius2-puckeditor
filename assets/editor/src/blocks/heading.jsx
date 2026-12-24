import { colorField } from '../fields/ColorField';
import { ALIGN_CLASSES, HEADING_LEVELS, classes, color } from '../values';

export const heading = (t, env) => ({
  label: t('Heading'),
  fields: {
    text: { type: 'text', label: t('Text'), contentEditable: true },
    level: { type: 'select', label: t('Level'), options: HEADING_LEVELS.map((value) => ({ label: value.toUpperCase(), value })) },
    alignment: alignmentField(t),
    color: colorField(t, t('Text colour'), env),
  },
  defaultProps: { text: t('Heading'), level: 'h2', alignment: 'left', color: '' },
  render: ({ text, level, alignment, color: textColor, puck }) => {
    const Tag = HEADING_LEVELS.includes(level) ? level : 'h2';
    if (!text && !puck.isEditing) return null;
    const style = { color: color(textColor), textAlign: alignment === 'justify' ? 'justify' : undefined };

    return <Tag className={classes(ALIGN_CLASSES[alignment])} style={style}>{text}</Tag>;
  },
});

export const alignmentField = (t) => ({
  type: 'select',
  label: t('Alignment'),
  options: [
    { label: t('Left'), value: 'left' },
    { label: t('Centre'), value: 'center' },
    { label: t('Right'), value: 'right' },
    { label: t('Justified'), value: 'justify' },
  ],
});
