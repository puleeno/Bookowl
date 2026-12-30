import { onCleanup, onMount, createSignal } from 'solid-js';

/* ── Toast UI styles ── */
import '@toast-ui/chart/dist/toastui-chart.css';
import '@toast-ui/editor/dist/toastui-editor.css';
import '@toast-ui/calendar/dist/toastui-calendar.css';
import 'tui-grid/dist/tui-grid.css';
import 'tui-image-editor/dist/tui-image-editor.css';

/* ── Toast UI libraries (vanilla JS) ── */
import Chart from '@toast-ui/chart';
import Editor from '@toast-ui/editor';
import Calendar from '@toast-ui/calendar';
import Grid from 'tui-grid';
import ImageEditor from 'tui-image-editor';

type ToastInstance = { destroy?: () => void; off?: () => void; clear?: () => void } & Record<string, unknown>;

function useToastUI(init: (el: HTMLElement) => ToastInstance | null) {
  const [el, setEl] = createSignal<HTMLElement | null>(null);
  const instance = createSignal<ToastInstance | null>(null);

  onMount(() => {
    const node = el();
    if (!node) return;
    try {
      instance.set(init(node));
    } catch (e) {
      console.warn('[Toast UI] init failed:', e);
      instance.set(null);
    }
  });

  onCleanup(() => {
    const inst = instance();
    if (!inst) return;
    try {
      if (typeof inst.destroy === 'function') inst.destroy();
      else if (typeof inst.clear === 'function') inst.clear();
      else if (typeof inst.off === 'function') inst.off();
    } catch (e) {
      console.warn('[Toast UI] destroy failed:', e);
    }
    instance.set(null);
  });

  return { setEl };
}

function section(title: string, hint: string, children: JSX.Element) {
  return (
    <div class="wp-card flex flex-col gap-3">
      <div class="card-header px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-xl bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold text-xs uppercase tracking-widest">{title.charAt(0)}</div>
          <h4 class="font-bold text-sm tracking-tight text-slate-800">{title}</h4>
        </div>
        <span class="text-[9px] font-black font-mono text-indigo-600 bg-indigo-50 border border-indigo-100 px-2 py-0.5 rounded-md">TOAST UI</span>
      </div>
      <div class="card-body p-4">
        <p class="text-[10px] text-slate-400 font-mono uppercase tracking-wider mb-3">{hint}</p>
        {children}
      </div>
    </div>
  );
}

export default function ToastUIDemoPage() {
  /* ── 1. Chart ── */
  const { setEl: setChartEl } = useToastUI((el) => {
    const instance = new (Chart as any).Chart(el, {
      theme: { fontFamily: '"Plus Jakarta Sans", sans-serif' },
      chart: { width: 'container', height: 300, title: 'Monthly book sales' },
      series: [{ data: [12500, 16800, 14200, 19500, 22000, 18400, 24500, 21000] }],
      categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug'],
      xAxis: { title: 'Month' },
      yAxis: { title: 'Revenue (đ)', format: (value: number) => value.toLocaleString() },
      plot: { pointLabel: true },
    } as any);
    return instance;
  });

  /* ── 2. Editor ── */
  const { setEl: setEditorEl } = useToastUI((el) => {
    const instance = new (Editor as any)(el, {
      initialValue: `<h2>Chào mừng đến với BookPress</h2>
<p>Đây là <strong>nội dung mẫu</strong> được soạn thảo bằng <em>TOAST UI Editor</em> trong dashboard quản trị.</p>
<ul>
  <li>Sản phẩm sách đầu tiên</li>
  <li>Chính sách vận chuyển</li>
  <li>Hướng dẫn thanh toán COD</li>
</ul>
<table>
  <thead><tr><th>STT</th><th>Sách</th><th>Giá</th></tr></thead>
  <tbody>
    <tr><td>1</td><td>Lập trình PHP</td><td>120.000 đ</td></tr>
    <tr><td>2</td><td>Thiết kế web</td><td>95.000 đ</td></tr>
  </tbody>
</table>`,
      previewStyle: 'vertical',
      height: '340px',
      initialEditType: 'wysiwyg',
      toolbarItems: [
        ['heading', 'bold', 'italic', 'strike'],
        ['hr', 'quote'],
        ['ul', 'ol'],
        ['table', 'image', 'link'],
        ['code', 'codeblock'],
      ],
    } as any);
    return instance;
  });

  /* ── 3. Grid ── */
  const { setEl: setGridEl } = useToastUI((el) => {
    const instance = new (Grid as any)(el, {
      bodyHeight: 260,
      width: '100%',
      columns: [
        { header: 'Mã đơn', name: 'code', align: 'center', minWidth: 120 },
        { header: 'Khách hàng', name: 'customer', minWidth: 160 },
        { header: 'Sách', name: 'product', minWidth: 200 },
        { header: 'Trạng thái', name: 'status', align: 'center', minWidth: 120 },
        { header: 'Tổng tiền', name: 'total', align: 'right', minWidth: 120 },
        { header: 'Ngày', name: 'date', align: 'center', minWidth: 140 },
      ],
      data: [
        { code: 'ORD-2612-A1', customer: 'Nguyễn Văn A', product: 'Lập trình PHP - Quốc Văn', status: 'pending', total: '120.000 đ', date: '26/12/2026' },
        { code: 'ORD-2612-B2', customer: 'Trần Thị B', product: 'Thiết kế web hiện đại', status: 'confirmed', total: '215.000 đ', date: '25/12/2026' },
        { code: 'ORD-2612-C3', customer: 'Lê Hoàng C', product: 'Truyền thuyết Sơn Tinh', status: 'shipped', total: '78.000 đ', date: '24/12/2026' },
        { code: 'ORD-2612-D4', customer: 'Phạm Minh D', product: 'Python cho người mới', status: 'delivered', total: '150.000 đ', date: '23/12/2026' },
        { code: 'ORD-2612-E5', customer: 'Hoàng Ngọc E', product: 'Kiến trúc phần mềm', status: 'cancelled', total: '0 đ', date: '22/12/2026' },
      ],
      columnOptions: { frozenCount: 0 },
      scrollX: true,
      scrollY: true,
      pageOptions: { useClient: true, perPage: 10 },
    } as any);
    return instance;
  });

  /* ── 4. Calendar ── */
  const { setEl: setCalendarEl } = useToastUI((el) => {
    const instance = new (Calendar as any)(el, {
      defaultView: 'week',
      taskView: true,
      template: { milestone: ({ title }: any) => `<span style="color:#e11d48;font-weight:700">${title}</span>` },
      week: { daynames: ['CN', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'] },
      month: { daynames: ['CN', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'] },
      hourStart: 8,
      hourEnd: 20,
    } as any);
    const today = new Date();
    const yy = today.getFullYear(), mm = String(today.getMonth() + 1).padStart(2, '0'), dd = String(today.getDate()).padStart(2, '0');
    instance.createSchedules([{
      id: '1',
      calendarId: '1',
      title: 'Giao sách đơn ORD-2612-A1',
      body: 'Khách: Nguyễn Văn A - 120.000 đ',
      start: `${yy}-${mm}-${dd}T09:00:00`,
      end: `${yy}-${mm}-${dd}T10:30:00`,
      category: 'time',
      dueDateClass: '',
      isReadOnly: false,
      state: 'Busy',
      color: '#4f46e5',
    }, {
      id: '2',
      calendarId: '1',
      title: 'Đóng doanh thu tháng 12',
      body: 'Kết xuất báo cáo doanh thu sách',
      start: `${yy}-${mm}-${dd}T14:00:00`,
      end: `${yy}-${mm}-${dd}T15:00:00`,
      category: 'task',
      state: 'Pending',
      color: '#10b981',
    }] as any);
    return instance;
  });

  /* ── 5. Image editor ── */
  const { setEl: setImageEl } = useToastUI((el) => {
    const instance = new (ImageEditor as any)(el, {
      cssPath: '../../../public/assets/admin/spa/css/admin-spa.css',
      initMenu: 'filter',
      menuBarPosition: 'bottom',
      loadImage: {
        path: 'https://picsum.photos/seed/bookowl/800/500',
        name: 'Sample Book Cover',
      },
      usageStatistics: false,
    } as any);
    return instance;
  });

  return (
    <div class="space-y-6">
      <div class="p-8 md:p-10 bg-slate-950 border border-slate-900 rounded-2xl text-white shadow-xl relative overflow-hidden">
        <div class="absolute -right-8 -top-8 w-48 h-48 rounded-full bg-indigo-500/10 blur-3xl"></div>
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center text-white font-bold text-lg">T</div>
          <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Toast UI Components</h2>
            <p class="text-slate-400 text-[12px]">Chart · Editor · Grid · Calendar · Image Editor — dữ liệu mẫu (samples)</p>
          </div>
        </div>
        <div class="flex flex-wrap gap-2 mt-4">
          <span class="text-xs bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 px-2 py-0.5 rounded">@toast-ui/chart</span>
          <span class="text-xs bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 px-2 py-0.5 rounded">@toast-ui/editor</span>
          <span class="text-xs bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 px-2 py-0.5 rounded">@toast-ui/calendar</span>
          <span class="text-xs bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 px-2 py-0.5 rounded">tui-grid</span>
          <span class="text-xs bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 px-2 py-0.5 rounded">tui-image-editor</span>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {section('Chart', 'Doanh thu bán sách theo tháng (dữ liệu mẫu)', (
          <div ref={setChartEl} class="w-full h-[300px] bg-white rounded-lg border border-slate-150" />
        ))}
        {section('Editor', 'Soạn thảo nội dung trang (dữ liệu mẫu)', (
          <div ref={setEditorEl} class="w-full h-[340px] rounded-lg border border-slate-150" />
        ))}
        {section('Grid', 'Bảng đơn hàng bán sách (dữ liệu mẫu)', (
          <div ref={setGridEl} class="w-full h-[300px] rounded-lg border border-slate-150 overflow-hidden" />
        ))}
        {section('Calendar', 'Lịch công tác giao hàng (dữ liệu mẫu)', (
          <div ref={setCalendarEl} class="w-full h-[340px] rounded-lg border border-slate-150" />
        ))}
        {section('Image editor', 'Chỉnh sửa ảnh bìa sách (dữ liệu mẫu)', (
          <div ref={setImageEl} class="w-full h-[340px] rounded-lg border border-slate-150 bg-slate-50 flex items-center justify-center" />
        ))}
      </div>
    </div>
  );
}
