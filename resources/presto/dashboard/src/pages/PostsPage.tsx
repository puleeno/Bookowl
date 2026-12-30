import { Show, onMount, createSignal, createEffect } from 'solid-js';
import { Search, Plus } from 'lucide-solid';
import Grid from 'tui-grid';
import 'tui-grid/dist/tui-grid.css';
import { WPPost } from '../types';

interface PostsPageProps {
  postSearch: () => string;
  setPostSearch: (v: string) => void;
  postCategoryFilter: () => string;
  setPostCategoryFilter: (v: string) => void;
  filteredPosts: () => WPPost[];
  togglePostStatus: (id: number) => void;
  handleDeletePost: (id: number, title: string) => void;
  setIsAddPostOpen: (v: boolean) => void;
  goTo: (screen: string, extra?: string) => void;
}

export default function PostsPage(props: PostsPageProps) {
  const gridRef = createSignal<HTMLElement | null>(null);
  const gridInstance = createSignal<any>(null);

  const renderGrid = () => {
    const inst = gridInstance();
    if (!inst) return;
    const posts = props.filteredPosts();
    inst.resetData(posts as any);
  };

  onMount(() => {
    const el = gridRef.el;
    if (!el) return;
    try {
      const instance = new (Grid as any)(el, {
        bodyHeight: 420,
        width: '100%',
        showVerticalBorder: true,
        columns: [
          { header: 'Tiêu đề', name: 'title', minWidth: 260, align: 'left' },
          { header: 'Tác giả', name: 'author', minWidth: 140, align: 'left' },
          { header: 'Danh mục', name: 'category', minWidth: 140, align: 'left' },
          { header: 'Trạng thái', name: 'status', minWidth: 130, align: 'center' },
          { header: 'Ngày', name: 'date', minWidth: 150, align: 'center' },
        ],
        data: [],
        columnOptions: { frozenCount: 0 },
        scrollX: true,
        pageOptions: { useClient: true, perPage: 10 },
        useInstance: true,
      } as any);

      instance.on('click', (ev: any) => {
        const row = ev.row;
        if (!row) return;
        const post: WPPost = row;
        if (ev.columnName === 'status') {
          props.togglePostStatus(post.id);
          renderGrid();
        } else if (ev.columnName === 'title') {
          props.goTo('post', String(post.id));
        }
      });

      gridInstance.set(instance);
      renderGrid();
    } catch (e) {
      console.warn('[Toast UI] grid init failed:', e);
    }
  });

  createEffect(() => {
    const inst = gridInstance();
    if (inst) {
      renderGrid();
    }
  });

  return (
    <div class="space-y-6">

      <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4 bg-white p-5 border border-slate-150/60 rounded-2xl shadow-sm">

        <div class="relative flex-grow max-w-md">
          <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
            <Search size={14} />
          </span>
          <input
            type="text"
            placeholder="Search posts by title, category or tags..."
            value={props.postSearch()}
            onInput={(e) => props.setPostSearch(e.currentTarget.value)}
            class="w-full text-xs font-semibold bg-[#f8fafc] border border-slate-200 focus:border-indigo-650 rounded-xl pl-10 pr-4 py-3 outline-none transition-all focus:bg-white"
          />
        </div>

        <div class="flex items-center gap-3 flex-wrap">
          <select
            value={props.postCategoryFilter()}
            onChange={(e) => props.setPostCategoryFilter(e.target.value)}
            class="text-xs font-semibold bg-[#f8fafc] border border-slate-200 hover:bg-slate-50 px-3.5 py-3 rounded-xl outline-none cursor-pointer transition-colors"
          >
            <option value="All">All Categories</option>
            <option value="Development">Development</option>
            <option value="Performance">Performance</option>
            <option value="E-Commerce">E-Commerce</option>
            <option value="Design">Design</option>
            <option value="Security">Security</option>
          </select>

          <button
            onClick={() => props.goTo('post-new')}
            class="bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-extrabold text-xs tracking-tight px-5 py-3 rounded-xl flex items-center gap-2 cursor-pointer shadow-md shadow-indigo-200 transition-all duration-200 hover:scale-[1.02]"
          >
            <Plus size={14} strokeWidth={2.5} />
            <span>Write New Post</span>
          </button>
        </div>
      </div>

      <div class="wp-card overflow-hidden">
        <div ref={gridRef.el} class="w-full h-[520px] rounded-lg border border-slate-150 overflow-hidden" />
      </div>

      <Show when={props.filteredPosts().length === 0}>
        <div class="flex flex-col items-center justify-center py-16 text-center">
          <p class="text-xs font-bold text-slate-400 font-mono tracking-wider uppercase">Không tìm thấy bài viết nào phù hợp.</p>
        </div>
      </Show>

    </div>
  );
}
