import React, { useEffect, useRef } from 'react';
import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import Placeholder from '@tiptap/extension-placeholder';
import Image from '@tiptap/extension-image';
import { ensurePteStyles } from './styles';

export interface RichTextEditorProps {
  /** Current value as HTML (plain text is accepted and normalized). */
  value: string;
  /** Called with the new HTML on every edit. */
  onChange: (html: string) => void;
  placeholder?: string;
  /** Minimum height (px) of the editable area. */
  minHeight?: number;
  disabled?: boolean;
  id?: string;
  ariaLabel?: string;
  className?: string;
}

const HTML_RE = /<\/?[a-z][^>]*>/i;

function escapeHtml(text: string): string {
  return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

/**
 * Legacy plain-text values (multi-line) would collapse inside the rich
 * editor, so escape them and turn line breaks into <br> first.
 */
export function toEditorHtml(value: string): string {
  if (!value) return '';
  if (HTML_RE.test(value)) return value;
  return value
    .split(/\r?\n/)
    .map(escapeHtml)
    .join('<br>');
}

const svgProps = {
  viewBox: '0 0 24 24',
  fill: 'none',
  stroke: 'currentColor',
  strokeWidth: 1.75,
  strokeLinecap: 'round' as const,
  strokeLinejoin: 'round' as const,
};

const IconUndo = () => (
  <svg {...svgProps}>
    <path d="M4 9h9a5 5 0 0 1 0 10H8" />
    <polyline points="7.5 5.5 4 9 7.5 12.5" />
  </svg>
);
const IconRedo = () => (
  <svg {...svgProps}>
    <path d="M20 9h-9a5 5 0 0 0 0 10h5" />
    <polyline points="16.5 5.5 20 9 16.5 12.5" />
  </svg>
);
const IconBulletList = () => (
  <svg {...svgProps}>
    <line x1="9" y1="6" x2="21" y2="6" />
    <line x1="9" y1="12" x2="21" y2="12" />
    <line x1="9" y1="18" x2="21" y2="18" />
    <circle cx="4.5" cy="6" r="1.2" fill="currentColor" stroke="none" />
    <circle cx="4.5" cy="12" r="1.2" fill="currentColor" stroke="none" />
    <circle cx="4.5" cy="18" r="1.2" fill="currentColor" stroke="none" />
  </svg>
);
const IconOrderedList = () => (
  <svg {...svgProps}>
    <line x1="10" y1="6" x2="21" y2="6" />
    <line x1="10" y1="12" x2="21" y2="12" />
    <line x1="10" y1="18" x2="21" y2="18" />
    <text x="2.5" y="8.2" fontSize="7.5" fill="currentColor" stroke="none" fontFamily="sans-serif">1</text>
    <text x="2.5" y="14.2" fontSize="7.5" fill="currentColor" stroke="none" fontFamily="sans-serif">2</text>
    <text x="2.5" y="20.2" fontSize="7.5" fill="currentColor" stroke="none" fontFamily="sans-serif">3</text>
  </svg>
);
const IconQuote = () => (
  <svg {...svgProps}>
    <path d="M16 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z" />
    <path d="M5 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z" />
  </svg>
);
const IconCode = () => (
  <svg {...svgProps}>
    <polyline points="16 18 22 12 16 6" />
    <polyline points="8 6 2 12 8 18" />
  </svg>
);
const IconLink = () => (
  <svg {...svgProps}>
    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
    <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
  </svg>
);
const IconImage = () => (
  <svg {...svgProps}>
    <rect x="3" y="3" width="18" height="18" rx="2" />
    <circle cx="9" cy="9" r="2" />
    <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
  </svg>
);
const IconClear = () => (
  <svg {...svgProps}>
    <path d="M4 7V4h16v3" />
    <path d="M5 20h6" />
    <path d="M13 4 8 20" />
    <path d="m15 15 5 5" />
    <path d="m20 15-5 5" />
  </svg>
);

interface BtnProps {
  title: string;
  active?: boolean;
  disabled?: boolean;
  onClick: () => void;
  children?: React.ReactNode;
  glyph?: string;
  head?: string;
}

const Btn: React.FC<BtnProps> = ({ title, active, disabled, onClick, children, glyph, head }) => (
  <button
    type="button"
    className={`pte-btn${active ? ' pte-on' : ''}${glyph ? ` pte-glyph pte-${glyph}` : ''}${head ? ' pte-head' : ''}`}
    title={title}
    aria-label={title}
    aria-pressed={active}
    disabled={disabled}
    onClick={onClick}
  >
    {head ?? children}
  </button>
);

export const RichTextEditor: React.FC<RichTextEditorProps> = ({
  value,
  onChange,
  placeholder = 'Nhập nội dung…',
  minHeight = 200,
  disabled = false,
  id,
  ariaLabel,
  className,
}) => {
  ensurePteStyles();

  const onChangeRef = useRef(onChange);
  useEffect(() => {
    onChangeRef.current = onChange;
  }, [onChange]);

  const editor = useEditor({
    editable: !disabled,
    extensions: [
      StarterKit.configure({
        heading: { levels: [2, 3] },
        link: { openOnClick: false },
      }),
      Placeholder.configure({ placeholder }),
      Image.configure({ allowBase64: false }),
    ],
    content: toEditorHtml(value),
    onUpdate: ({ editor: e }) => onChangeRef.current(e.getHTML()),
  });

  useEffect(() => {
    if (!editor) return;
    const incoming = toEditorHtml(value);
    if (incoming !== editor.getHTML()) {
      editor.commands.setContent(incoming, { emitUpdate: false });
    }
  }, [editor, value]);

  useEffect(() => {
    if (!editor) return;
    editor.setEditable(!disabled);
  }, [editor, disabled]);

  const state = useEditorState({
    editor,
    selector: ({ editor: e }) =>
      e
        ? {
            bold: e.isActive('bold'),
            italic: e.isActive('italic'),
            strike: e.isActive('strike'),
            underline: e.isActive('underline'),
            h2: e.isActive('heading', { level: 2 }),
            h3: e.isActive('heading', { level: 3 }),
            bulletList: e.isActive('bulletList'),
            orderedList: e.isActive('orderedList'),
            blockquote: e.isActive('blockquote'),
            codeBlock: e.isActive('codeBlock'),
            link: e.isActive('link'),
            canUndo: e.can().undo(),
            canRedo: e.can().redo(),
          }
        : null,
  });

  if (!editor) return null;

  const onLink = () => {
    if (editor.isActive('link')) {
      const href = window.prompt('URL liên kết:', editor.getAttributes('link').href ?? '');
      if (href === null) return;
      const trimmed = href.trim();
      if (trimmed === '') {
        editor.chain().focus().extendMarkRange('link').unsetLink().run();
      } else {
        editor.chain().focus().extendMarkRange('link').setLink({ href: trimmed }).run();
      }
      return;
    }
    const href = window.prompt('URL liên kết:', 'https://');
    if (!href) return;
    const trimmed = href.trim();
    if (trimmed === '' || trimmed === 'https://') return;
    editor.chain().focus().setLink({ href: trimmed }).run();
  };

  const onImage = () => {
    const src = window.prompt('URL hình ảnh:', 'https://');
    if (!src) return;
    const trimmed = src.trim();
    if (trimmed === '' || trimmed === 'https://') return;
    editor.chain().focus().setImage({ src: trimmed, alt: '' }).run();
  };

  return (
    <div className={`pte-wrap${disabled ? ' pte-disabled' : ''}${className ? ` ${className}` : ''}`} id={id}>
      <div className="pte-toolbar" role="toolbar" aria-label={ariaLabel ?? 'Thanh công cụ soạn thảo'} onMouseDown={(e) => e.preventDefault()}>
        <Btn title="Hoàn tác (Ctrl+Z)" disabled={!state?.canUndo} onClick={() => editor.chain().focus().undo().run()}>
          <IconUndo />
        </Btn>
        <Btn title="Làm lại (Ctrl+Shift+Z)" disabled={!state?.canRedo} onClick={() => editor.chain().focus().redo().run()}>
          <IconRedo />
        </Btn>
        <span className="pte-sep" />
        <Btn title="Tiêu đề 2" head="H2" active={state?.h2} onClick={() => editor.chain().focus().toggleHeading({ level: 2 }).run()} />
        <Btn title="Tiêu đề 3" head="H3" active={state?.h3} onClick={() => editor.chain().focus().toggleHeading({ level: 3 }).run()} />
        <span className="pte-sep" />
        <Btn title="Đậm (Ctrl+B)" glyph="bold" active={state?.bold} onClick={() => editor.chain().focus().toggleBold().run()}>
          B
        </Btn>
        <Btn title="Nghiêng (Ctrl+I)" glyph="italic" active={state?.italic} onClick={() => editor.chain().focus().toggleItalic().run()}>
          I
        </Btn>
        <Btn title="Gạch ngang" glyph="strike" active={state?.strike} onClick={() => editor.chain().focus().toggleStrike().run()}>
          S
        </Btn>
        <Btn title="Gạch chân (Ctrl+U)" glyph="underline" active={state?.underline} onClick={() => editor.chain().focus().toggleUnderline().run()}>
          U
        </Btn>
        <span className="pte-sep" />
        <Btn title="Danh sách dấu đầu dòng" active={state?.bulletList} onClick={() => editor.chain().focus().toggleBulletList().run()}>
          <IconBulletList />
        </Btn>
        <Btn title="Danh sách đánh số" active={state?.orderedList} onClick={() => editor.chain().focus().toggleOrderedList().run()}>
          <IconOrderedList />
        </Btn>
        <Btn title="Trích dẫn" active={state?.blockquote} onClick={() => editor.chain().focus().toggleBlockquote().run()}>
          <IconQuote />
        </Btn>
        <Btn title="Khối mã" active={state?.codeBlock} onClick={() => editor.chain().focus().toggleCodeBlock().run()}>
          <IconCode />
        </Btn>
        <span className="pte-sep" />
        <Btn title="Liên kết (Ctrl+K)" active={state?.link} onClick={onLink}>
          <IconLink />
        </Btn>
        <Btn title="Chèn hình ảnh" onClick={onImage}>
          <IconImage />
        </Btn>
        <span className="pte-sep" />
        <Btn title="Xóa định dạng" onClick={() => editor.chain().focus().unsetAllMarks().clearNodes().run()}>
          <IconClear />
        </Btn>
      </div>
      <div className="pte-body" style={{ minHeight }}>
        <EditorContent editor={editor} aria-label={ariaLabel} />
      </div>
    </div>
  );
};

export default RichTextEditor;
