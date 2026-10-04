import { Mark, Node } from '@tiptap/core';
import { Paragraph } from '@tiptap/extension-paragraph';
import { Heading } from '@tiptap/extension-heading';
import TextAlign from '@tiptap/extension-text-align';
import { Mention } from '@tiptap/extension-mention';
import CodeBlockLowlight from '@tiptap/extension-code-block-lowlight';
import { common, createLowlight } from 'lowlight';

export const lowlight = createLowlight(common);

export const ForumParagraph = Paragraph.extend({
  renderMarkdown(node, h, ctx) {
    const rendered = this.parent ? this.parent(node, h, ctx) : '';
    const align = node?.attrs?.textAlign;
    if (align && align !== 'left') {
      return '<p style="text-align: ' + align + ';">' + rendered + '</p>';
    }
    return rendered;
  },
});

export const ForumHeading = Heading.extend({
  renderMarkdown(node, h, ctx) {
    const rendered = this.parent ? this.parent(node, h, ctx) : '';
    const align = node?.attrs?.textAlign;
    if (align && align !== 'left') {
      const level = node?.attrs?.level || 1;
      const text = rendered.replace(new RegExp('^#{1,6}\\s*'), '');
      return '<h' + level + ' style="text-align: ' + align + ';">' + text + '</h' + level + '>';
    }
    return rendered;
  },
});

export const ForumTextAlign = TextAlign.extend({
  addGlobalAttributes() {
    return [{
      types: this.options.types,
      attributes: {
        textAlign: {
          default: this.options.defaultAlignment,
          parseHTML: element => {
            const styleAlign = element && element.style ? element.style['textAlign'] : null;
            const attrAlign = element && typeof element.getAttribute === 'function' ? element.getAttribute('align') : null;
            const classAlign = element && element.classList ? (
              element.classList.contains('text-center') ? 'center' :
              element.classList.contains('text-right') ? 'right' :
              element.classList.contains('text-justify') ? 'justify' : null
            ) : null;
            const align = styleAlign || attrAlign || classAlign;
            return this.options.alignments.includes(align) ? align : this.options.defaultAlignment;
          },
          renderHTML: attributes => {
            if (!attributes.textAlign || attributes.textAlign === 'left') return {};
            return {
              style: 'text-align: ' + attributes.textAlign + ';',
              class: 'text-' + attributes.textAlign,
            };
          },
        },
      },
    }];
  },
});

export const ForumCodeBlock = CodeBlockLowlight.extend({
  addAttributes() {
    return {
      ...this.parent?.(),
      language: {
        default: 'plaintext',
        parseHTML: element => {
          const code = element.querySelector('code') || element;
          const match = new RegExp('(?:language-|lang-)(\\\\w+)').exec(code.className || '');
          return match ? match[1] : (element.getAttribute('data-language') || 'plaintext');
        },
        renderHTML: attributes => {
          return {
            'data-language': attributes.language || 'plaintext',
          };
        },
      },
    };
  },
  renderHTML({ node, HTMLAttributes }) {
    const lang = node.attrs.language || 'plaintext';
    return [
      'pre',
      {
        'class': 'rich-editor-code-block',
        'data-language': lang,
      },
      [
        'code',
        {
          ...HTMLAttributes,
          'class': 'hljs language-' + lang,
        },
        0,
      ],
    ];
  },
});

export const ForumUnderline = Mark.create({
  name: 'underline',
  addCommands() {
    return {
      setUnderline: () => ({ commands }) => commands.setMark(this.name),
      toggleUnderline: () => ({ commands }) => commands.toggleMark(this.name),
      unsetUnderline: () => ({ commands }) => commands.unsetMark(this.name),
    };
  },
  parseHTML() {
    return [{ tag: 'u' }];
  },
  renderHTML() {
    return ['u', 0];
  },
  renderMarkdown(node, helpers) {
    return '[u]' + helpers.renderChildren(node) + '[/u]';
  },
  parseMarkdown(token, helpers) {
    return {
      mark: 'underline',
      content: helpers.parseInline(token.tokens),
    };
  },
  markdownTokenizer: {
    name: 'underline',
    level: 'inline',
    start(src) {
      const match = new RegExp('\\\[u\\\]', 'i').exec(src);
      return match ? match.index : undefined;
    },
    tokenize(src, _tokens, helper) {
      const match = new RegExp('^\\\[u\\\]([\\s\\S]*?)\\\[\\\/u\\\]', 'i').exec(src);
      if (!match) return;
      return {
        type: 'underline',
        raw: match[0],
        text: match[1],
        tokens: helper.inlineTokens(match[1]),
      };
    },
  },
});

export const ForumSpoiler = Node.create({
  name: 'spoiler',
  group: 'block',
  content: 'block+',
  defining: true,
  addAttributes() {
    return {
      title: { default: '' },
      type: { default: 'collapse' },
    };
  },
  parseHTML() {
    return [
      {
        tag: 'div[data-spoiler]',
        getAttrs: el => ({
          title: el.getAttribute('data-title') || '',
          type: el.getAttribute('data-type') || 'collapse',
        }),
      },
    ];
  },
  renderHTML({ node, HTMLAttributes }) {
    return ['div', { 'class': 'rich-editor-spoiler', 'data-spoiler': 'true', 'data-title': node.attrs.title, 'data-type': node.attrs.type, ...HTMLAttributes }, 0];
  },
  renderMarkdown(node, helpers) {
    const titleAttr = node.attrs.title ? ' title="' + node.attrs.title + '"' : '';
    const typeAttr = node.attrs.type && node.attrs.type !== 'collapse' ? ' type="' + node.attrs.type + '"' : '';
    return '[spoiler' + titleAttr + typeAttr + ']\n' + helpers.renderChildren(node, '\n') + '\n[/spoiler]';
  },
  parseMarkdown(token, helpers) {
    return helpers.createNode(
      'spoiler',
      { title: token.title || '', type: token.spoilerType || 'collapse' },
      helpers.parseBlockChildren(token.tokens)
    );
  },
  markdownTokenizer: {
    name: 'spoiler',
    level: 'block',
    start(src) {
      const match = new RegExp('\\\[spoiler', 'i').exec(src);
      return match ? match.index : undefined;
    },
    tokenize(src, _tokens, helper) {
      const match = new RegExp('^\\\[spoiler(?:\\s+title="([^"]*)")?(?:\\s+type="([^"]*)")?\\\]([\\s\\S]*?)\\\[\\\/spoiler\\\]', 'i').exec(src);
      if (!match) return;
      return {
        type: 'spoiler',
        raw: match[0],
        title: match[1] || '',
        spoilerType: match[2] || 'collapse',
        tokens: helper.blockTokens(match[3].trim()),
      };
    },
  },
});

export const ForumEmbed = Node.create({
  name: 'embed',
  group: 'block',
  atom: true,
  addAttributes() {
    return {
      provider: { default: 'youtube' },
      id: { default: '' },
      kind: { default: 'video' },
    };
  },
  parseHTML() {
    return [
      {
        tag: 'div[data-embed-provider]',
        getAttrs: el => ({
          provider: el.getAttribute('data-embed-provider') || 'youtube',
          id: el.getAttribute('data-embed-id') || '',
          kind: el.getAttribute('data-embed-kind') || 'video',
        }),
      },
    ];
  },
  renderHTML({ node, HTMLAttributes }) {
    return ['div', {
      'class': 'rich-editor-embed-card',
      'data-embed-provider': node.attrs.provider,
      'data-embed-id': node.attrs.id,
      'data-embed-kind': node.attrs.kind,
      ...HTMLAttributes,
    }, [
      'div',
      { 'class': 'rich-editor-embed-preview' },
      node.attrs.provider.toUpperCase() + ': ' + node.attrs.id,
    ]];
  },
  renderMarkdown(node) {
    return '[[embed provider="' + node.attrs.provider + '" id="' + node.attrs.id + '" kind="' + node.attrs.kind + '"]]';
  },
  parseMarkdown(token, helpers) {
    return helpers.createNode('embed', {
      provider: token.provider,
      id: token.id,
      kind: token.kind,
    });
  },
  markdownTokenizer: {
    name: 'embed',
    level: 'block',
    start(src) {
      const match = new RegExp('\\\[\\\[embed', 'i').exec(src);
      return match ? match.index : undefined;
    },
    tokenize(src) {
      const match = new RegExp('^\\\[\\\[embed\\s+provider="([^"]+)"\\s+id="([^"]+)"(?:\\s+kind="([^"]+)")?\\\]\\\]', 'i').exec(src);
      if (!match) return;
      return {
        type: 'embed',
        raw: match[0],
        provider: match[1],
        id: match[2],
        kind: match[3] || 'video',
      };
    },
  },
});

export const ForumMention = Mention.extend({
  renderMarkdown(node) {
    return '@' + (node.attrs.label || node.attrs.id);
  },
  parseMarkdown(token, helpers) {
    return helpers.createNode('mention', {
      id: token.username,
      label: token.username,
    });
  },
  markdownTokenizer: {
    name: 'mention',
    level: 'inline',
    start(src) {
      const match = new RegExp('@[a-zA-Z0-9_-]+').exec(src);
      return match ? match.index : undefined;
    },
    tokenize(src) {
      const match = new RegExp('^@([a-zA-Z0-9_-]+)').exec(src);
      if (!match) return;
      return {
        type: 'mention',
        raw: match[0],
        username: match[1],
      };
    },
  },
});
