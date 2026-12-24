// Extensions added to Puck's editor so that HTML from an old site survives a save.
// Pass them to a field: { type: 'richtext', tiptap: { extensions: legacyExtensions } }.
import { Extension, Mark, Node, mergeAttributes } from '@tiptap/core';
import Image from '@tiptap/extension-image';
import { TableKit } from '@tiptap/extension-table';

const KEPT = ['class', 'style', 'id', 'align', 'width', 'height', 'border', 'cellpadding', 'cellspacing', 'valign', 'bgcolor', 'title', 'scope'];

const KeepAttributes = Extension.create({
  name: 'keepAttributes',
  addGlobalAttributes() {
    return [{
      types: ['paragraph', 'heading', 'div', 'span', 'image', 'link', 'table', 'tableRow', 'tableCell', 'tableHeader',
        'bulletList', 'orderedList', 'listItem', 'blockquote', 'horizontalRule', 'bold', 'italic', 'underline'],
      attributes: Object.fromEntries(KEPT.map((name) => [name, {
        default: null,
        parseHTML: (element) => element.getAttribute(name),
        renderHTML: (attributes) => (attributes[name] == null ? {} : { [name]: attributes[name] }),
      }])),
    }];
  },
});

const Div = Node.create({
  name: 'div',
  group: 'block',
  content: 'block*',
  parseHTML: () => [{ tag: 'div' }],
  renderHTML: ({ HTMLAttributes }) => ['div', mergeAttributes(HTMLAttributes), 0],
});

const Span = Mark.create({
  name: 'span',
  excludes: '',
  parseHTML: () => [{ tag: 'span' }],
  renderHTML: ({ HTMLAttributes }) => ['span', mergeAttributes(HTMLAttributes), 0],
});

const tagMark = (tag) => Mark.create({
  name: tag,
  parseHTML: () => [{ tag }],
  renderHTML: ({ HTMLAttributes }) => [tag, mergeAttributes(HTMLAttributes), 0],
});

export const legacyExtensions = [Div, Span, tagMark('sup'), tagMark('sub'), tagMark('cite'), Image.configure({ inline: true }), TableKit, KeepAttributes];
