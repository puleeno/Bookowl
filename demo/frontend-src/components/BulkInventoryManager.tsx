import React, { useState, useMemo } from 'react';
import {
  Scale,
  Truck,
  Boxes,
  Plus,
  ArrowRight,
  TrendingUp,
  FileText,
  Printer,
  Barcode,
  Search,
  CheckCircle2,
  AlertTriangle,
  RotateCcw,
  Sparkles,
  Package,
  Layers,
  ChevronDown,
  DollarSign,
  Tag,
  Eye,
  Sliders,
  X,
  Check,
  Calendar,
  Building,
} from 'lucide-react';
import { BulkWeightLotItem, InventoryBookItem } from '../types';

interface BulkInventoryManagerProps {
  onUnpackBooksToRetail: (lot: BulkWeightLotItem, countToUnpack: number) => void;
  onToast: (msg: string) => void;
}

const INITIAL_BULK_LOTS: BulkWeightLotItem[] = [
  {
    id: 'lot-1',
    lotCode: 'LOT-TAN-01',
    name: '3.2 Tn S�ch Vn Hc & K Nng Tn Kho NXB',
    supplier: 'Kho Tng Hp NXB Vn Hc - H� Ni',
    dateImported: '01/10/2026',
    grossWeightKg: 3380,
    tareWeightKg: 180,
    netWeightKg: 3200,
    netWeightTons: 3.2,
    estimatedBooksCount: 10600,
    avgBookWeightGrams: 300,
    costPerTon: 24000000,
    costPerKg: 24000,
    estimatedCostPerBook: 7200,
    totalLotCost: 76800000,
    qualityGrade: 'A',
    categoryFocus: 'Vn hc, K nng sng',
    palletZone: 'Zone P1 - Pallet 12 & 13',
    unpackStatus: 'unpacking',
    unpackedCount: 6500,
    truckPlate: '29C-772.18',
    notes: 'Kin pallet qun m�ng co bo v, tem xut bn nguy�n bn, s�ch mi 98%.',
  },
  {
    id: 'lot-2',
    lotCode: 'LOT-TAN-02',
    name: '1.8 Tn Truyn Tranh & Manga Thanh L� Th Vin',
    supplier: 'Thu Mua Th Vin Thiu Nhi TP.HCM',
    dateImported: '28/09/2026',
    grossWeightKg: 1910,
    tareWeightKg: 110,
    netWeightKg: 1800,
    netWeightTons: 1.8,
    estimatedBooksCount: 10000,
    avgBookWeightGrams: 180,
    costPerTon: 18000000,
    costPerKg: 18000,
    estimatedCostPerBook: 3240,
    totalLotCost: 32400000,
    qualityGrade: 'B',
    categoryFocus: 'Manga, Thiu nhi',
    palletZone: 'Zone P2 - Pallet 04',
    unpackStatus: 'completed',
    unpackedCount: 10000,
    truckPlate: '51D-891.44',
    notes: '� b�c kin v� �ng g�i combo manga 5kg, 10kg cho tim s�ch cafe.',
  },
  {
    id: 'lot-3',
    lotCode: 'LOT-TAN-03',
    name: '5.0 Tn S�ch Ngoi Vn Ting Anh (Nhp Container)',
    supplier: 'C�ng Ty Logistics Hi Ph�ng - Container M',
    dateImported: '03/10/2026',
    grossWeightKg: 5250,
    tareWeightKg: 250,
    netWeightKg: 5000,
    netWeightTons: 5.0,
    estimatedBooksCount: 11100,
    avgBookWeightGrams: 450,
    costPerTon: 28000000,
    costPerKg: 28000,
    estimatedCostPerBook: 12600,
    totalLotCost: 140000000,
    qualityGrade: 'A',
    categoryFocus: 'S�ch ngoi vn, Kinh t, B�a cng',
    palletZone: 'Zone P3 - Pallet 21 n 25',
    unpackStatus: 'pending',
    unpackedCount: 1200,
    truckPlate: '15C-409.82',
    notes: 'S�ch nhp khu M nguy�n kin container 20ft, nhiu ta bestseller th gii.',
  },
  {
    id: 'lot-4',
    lotCode: 'LOT-TAN-04',
    name: '2.8 Tn S�ch X Kho Hi S�ch M�a Thu',
    supplier: 'Ban T Chc Hi S�ch C�ng Vi�n L� Vn T�m',
    dateImported: '04/10/2026',
    grossWeightKg: 2950,
    tareWeightKg: 150,
    netWeightKg: 2800,
    netWeightTons: 2.8,
    estimatedBooksCount: 9300,
    avgBookWeightGrams: 300,
    costPerTon: 15000000,
    costPerKg: 15000,
    estimatedCostPerBook: 4500,
    totalLotCost: 42000000,
    qualityGrade: 'D',
    categoryFocus: 'Tng hp x c�n k�',
    palletZone: 'Zone P4 - Pallet 08 & 09',
    unpackStatus: 'pending',
    unpackedCount: 0,
    truckPlate: '60C-312.56',
    notes: 'Chuy�n d�ng cho chng tr�nh B�n S�ch C�n K� 89.000/kg hoc Combo.',
  },
];

export const BulkInventoryManager: React.FC<BulkInventoryManagerProps> = ({
  onUnpackBooksToRetail,
  onToast,
}) => {
  const [bulkLots, setBulkLots] = useState<BulkWeightLotItem[]>(INITIAL_BULK_LOTS);
  const [filterGrade, setFilterGrade] = useState<string>('all');
  const [filterStatus, setFilterStatus] = useState<string>('all');
  const [searchQuery, setSearchQuery] = useState('');

  // Modal: To Phiu Nhp S�ch Theo Tn
  const [showInboundModal, setShowInboundModal] = useState(false);
  const [lotName, setLotName] = useState('');
  const [supplier, setSupplier] = useState('Kho X H�ng NXB Tr - B�nh T�n');
  const [truckPlate, setTruckPlate] = useState('51C-892.40');
  const [grossTons, setGrossTons] = useState<number | ''>(3.5);
  const [tareKg, setTareKg] = useState<number | ''>(150);
  const [costPerTon, setCostPerTon] = useState<number | ''>(24000000);
  const [avgBookWeightGrams, setAvgBookWeightGrams] = useState<number>(300);
  const [qualityGrade, setQualityGrade] = useState<'A' | 'B' | 'C' | 'D'>('A');
  const [categoryFocus, setCategoryFocus] = useState('Vn hc, Kinh t');
  const [palletZone, setPalletZone] = useState('Zone P2 - Pallet 16');
  const [notes, setNotes] = useState('');

  // Modal: Phiu C�n in T View
  const [viewingTicketLot, setViewingTicketLot] = useState<BulkWeightLotItem | null>(null);

  // Modal: B�c Kin L�n K B�n L
  const [unpackingLot, setUnpackingLot] = useState<BulkWeightLotItem | null>(null);
  const [unpackCount, setUnpackCount] = useState<number>(500);

  // Modal: B�n S�ch C�n K� (Wholesale / Retail by Weight)
  const [showWeightSaleModal, setShowWeightSaleModal] = useState(false);
  const [selectedKgPackage, setSelectedKgPackage] = useState<number>(10);

  // Interactive Smart Ton Calculator Widget state
  const [calcTons, setCalcTons] = useState<number>(2.5);
  const [calcAvgGram, setCalcAvgGram] = useState<number>(300);
  const [calcPricePerTon, setCalcPricePerTon] = useState<number>(22000000);
  const [calcRetailPricePerBook, setCalcRetailPricePerBook] = useState<number>(49000);

  // Derived Calculator figures
  const calcTotalKg = calcTons * 1000;
  const calcBooksCount = Math.round((calcTotalKg * 1000) / calcAvgGram);
  const calcCostPerBook = Math.round(calcPricePerTon / (1000 / (calcAvgGram / 1000)));
  const calcTotalCost = calcTons * calcPricePerTon;
  const calcTotalRevenue = calcBooksCount * calcRetailPricePerBook;
  const calcGrossProfit = calcTotalRevenue - calcTotalCost;
  const calcRoi = calcTotalCost > 0 ? Math.round((calcGrossProfit / calcTotalCost) * 100) : 0;

  // KPIs
  const totalTons = bulkLots.reduce((acc, lot) => acc + lot.netWeightTons, 0);
  const totalBooksEstimated = bulkLots.reduce((acc, lot) => acc + lot.estimatedBooksCount, 0);
  const totalValue = bulkLots.reduce((acc, lot) => acc + lot.totalLotCost, 0);
  const totalUnpacked = bulkLots.reduce((acc, lot) => acc + lot.unpackedCount, 0);

  // Filtered lots
  const filteredLots = useMemo(() => {
    return bulkLots.filter((lot) => {
      const matchSearch =
        lot.name.toLowerCase().includes(searchQuery.toLowerCase()) ||
        lot.lotCode.toLowerCase().includes(searchQuery.toLowerCase()) ||
        lot.supplier.toLowerCase().includes(searchQuery.toLowerCase());
      const matchGrade = filterGrade === 'all' || lot.qualityGrade === filterGrade;
      const matchStatus = filterStatus === 'all' || lot.unpackStatus === filterStatus;
      return matchSearch && matchGrade && matchStatus;
    });
  }, [bulkLots, searchQuery, filterGrade, filterStatus]);

  // Submit Inbound Receipt
  const handleCreateInboundLot = (e: React.FormEvent) => {
    e.preventDefault();
    const grossKg = Number(grossTons) * 1000;
    const tare = Number(tareKg) || 0;
    const netKg = Math.max(0, grossKg - tare);
    const netTonsVal = Number((netKg / 1000).toFixed(2));
    const estimatedBooks = Math.round((netKg * 1000) / avgBookWeightGrams);
    const pricePerKg = Math.round(Number(costPerTon) / 1000);
    const costPerBook = Math.round(pricePerKg * (avgBookWeightGrams / 1000));
    const totalCost = Math.round(netTonsVal * Number(costPerTon));

    const newLot: BulkWeightLotItem = {
      id: 'lot-' + Date.now(),
      lotCode: `LOT-TAN-${bulkLots.length + 1 < 10 ? '0' : ''}${bulkLots.length + 1}`,
      name: lotName || `${netTonsVal} Tn S�ch ${categoryFocus} Nhp Kho`,
      supplier: supplier || 'Nh� Cung Cp Tng Hp',
      dateImported: new Date().toLocaleDateString('vi-VN'),
      grossWeightKg: grossKg,
      tareWeightKg: tare,
      netWeightKg: netKg,
      netWeightTons: netTonsVal,
      estimatedBooksCount: estimatedBooks,
      avgBookWeightGrams: avgBookWeightGrams,
      costPerTon: Number(costPerTon),
      costPerKg: pricePerKg,
      estimatedCostPerBook: costPerBook,
      totalLotCost: totalCost,
      qualityGrade,
      categoryFocus,
      palletZone,
      unpackStatus: 'pending',
      unpackedCount: 0,
      truckPlate,
      notes: notes || 'Phiu c�n xe ti in t c lp ti trm c�n kho BookOwl.',
    };

    setBulkLots([newLot, ...bulkLots]);
    setShowInboundModal(false);
    onToast(`� to th�nh c�ng Phiu Nhp Kho L� [${newLot.lotCode}] - ${newLot.netWeightTons} Tn!`);
  };

  // Perform Unpacking into Retail Inventory
  const handleExecuteUnpack = () => {
    if (!unpackingLot) return;
    const count = Number(unpackCount);
    if (count <= 0) return;

    const newUnpackedCount = Math.min(
      unpackingLot.estimatedBooksCount,
      unpackingLot.unpackedCount + count
    );
    const newStatus =
      newUnpackedCount >= unpackingLot.estimatedBooksCount ? 'completed' : 'unpacking';

    setBulkLots((prev) =>
      prev.map((l) =>
        l.id === unpackingLot.id
          ? { ...l, unpackedCount: newUnpackedCount, unpackStatus: newStatus }
          : l
      )
    );

    onUnpackBooksToRetail(unpackingLot, count);
    onToast(`� b�c kin v� chuyn ${count} cun t L� ${unpackingLot.lotCode} v�o kho b�n l!`);
    setUnpackingLot(null);
  };

  return (
    <div className="space-y-6">
      {/* TOP HEADER & ACTION BUTTONS */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-900 text-white p-5 rounded-3xl shadow-md relative overflow-hidden">
        <div className="space-y-1 z-10">
          <div className="flex items-center gap-2">
            <span className="bg-blue-500/20 text-cyan-300 border border-cyan-400/30 text-[10px] font-black px-2.5 py-0.5 rounded-full uppercase tracking-wider flex items-center gap-1">
              <Scale className="w-3.5 h-3.5 text-cyan-400" /> H Thng C�n & Nhp Kho Theo Tn
            </span>
            <span className="text-[10px] font-semibold text-blue-200">
              Chuy�n dng s�ch thanh l� NXB, kin container & s�ch c�n k�
            </span>
          </div>
          <h2 className="text-lg sm:text-xl font-black tracking-tight text-white">
            Qun L� L� H�ng Khi Lng Ln (Tn / Kin Pallet)
          </h2>
          <p className="text-xs text-blue-200/80 max-w-2xl">
            T ng quy i khi lng Tn sang s lng cun, t�nh gi� vn b�nh qu�n, kim nh cht
            lng v� b�c kin ph�n r� trc tip l�n k s�ch b�n l.
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2 z-10">
          <button
            onClick={() => setShowInboundModal(true)}
            className="px-4 py-2.5 bg-gradient-to-r from-blue-500 to-cyan-500 hover:from-blue-400 hover:to-cyan-400 text-white font-extrabold text-xs rounded-xl shadow-lg shadow-blue-500/30 transition-all flex items-center gap-1.5 cursor-pointer active:scale-95 whitespace-nowrap"
          >
            <Plus className="w-4 h-4" />
            <span>To Phiu Nhp Xe Ti (Tn)</span>
          </button>

          <button
            onClick={() => setShowWeightSaleModal(true)}
            className="px-4 py-2.5 bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold text-xs rounded-xl transition-all flex items-center gap-1.5 cursor-pointer active:scale-95 whitespace-nowrap"
          >
            <Tag className="w-4 h-4 text-amber-300" />
            <span>B�n S�ch C�n K� (Kg)</span>
          </button>
        </div>
      </div>

      {/* 4 SUMMARY STAT CARDS (TONS & BOOKS INVENTORY) */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        {/* Card 1: Tng Khi Lng */}
        <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs space-y-1">
          <div className="flex items-center justify-between text-slate-500">
            <span className="text-xs font-bold">Tng Khi Lng Kho</span>
            <div className="p-1.5 bg-blue-50 rounded-lg text-blue-600">
              <Scale className="w-4 h-4" />
            </div>
          </div>
          <p className="text-2xl font-black text-slate-900 tabular-nums">
            {totalTons.toFixed(1)} Tn
          </p>
          <p className="text-[10px] text-slate-500 font-medium">
            Tng ng {(totalTons * 1000).toLocaleString('vi-VN')} Kg
          </p>
        </div>

        {/* Card 2: Quy i S Cun */}
        <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs space-y-1">
          <div className="flex items-center justify-between text-slate-500">
            <span className="text-xs font-bold">Quy i c T�nh</span>
            <div className="p-1.5 bg-emerald-50 rounded-lg text-emerald-600">
              <Boxes className="w-4 h-4" />
            </div>
          </div>
          <p className="text-2xl font-black text-emerald-600 tabular-nums">
            ~ {totalBooksEstimated.toLocaleString('vi-VN')} cun
          </p>
          <p className="text-[10px] text-emerald-700 font-semibold">
            � b�c kin l�n k: {totalUnpacked.toLocaleString('vi-VN')} cun
          </p>
        </div>

        {/* Card 3: Gi� Vn Trung B�nh */}
        <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs space-y-1">
          <div className="flex items-center justify-between text-slate-500">
            <span className="text-xs font-bold">Gi� Vn B�nh Qu�n</span>
            <div className="p-1.5 bg-amber-50 rounded-lg text-amber-600">
              <DollarSign className="w-4 h-4" />
            </div>
          </div>
          <p className="text-2xl font-black text-slate-900 tabular-nums">
            {(Math.round(totalValue / (totalTons * 1000 || 1))).toLocaleString('vi-VN')} / kg
          </p>
          <p className="text-[10px] text-blue-600 font-semibold">
            Ch ~ {(Math.round(totalValue / (totalBooksEstimated || 1))).toLocaleString('vi-VN')} / cun!
          </p>
        </div>

        {/* Card 4: Tng Gi� Tr Kho Tn */}
        <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs space-y-1">
          <div className="flex items-center justify-between text-slate-500">
            <span className="text-xs font-bold">Tng Vn Nhp L�</span>
            <div className="p-1.5 bg-indigo-50 rounded-lg text-indigo-600">
              <Truck className="w-4 h-4" />
            </div>
          </div>
          <p className="text-2xl font-black text-slate-900 tabular-nums">
            {(Math.round(totalValue / 1000000)).toLocaleString('vi-VN')} Triu 
          </p>
          <p className="text-[10px] text-slate-500 font-medium">
            {bulkLots.length} L� h�ng Pallet ang lu
          </p>
        </div>
      </div>

      {/* SMART TON-TO-BOOK CONVERTER & ROI CALCULATOR WIDGET */}
      <div className="bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white rounded-3xl p-5 sm:p-6 shadow-md border border-indigo-900 space-y-4">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-white/10 pb-3">
          <div className="flex items-center gap-2">
            <div className="p-2 bg-blue-500/20 text-cyan-300 rounded-xl">
              <Sliders className="w-5 h-5" />
            </div>
            <div>
              <h3 className="text-sm sm:text-base font-bold text-white">
                C�ng C D To�n & Quy i Nhp S�ch Theo Tn
              </h3>
              <p className="text-xs text-blue-200/70">
                M� phng tc th� s lng cun, gi� vn tr�n tng cun v� bi�n li nhun khi x b�n l
              </p>
            </div>
          </div>
          <span className="text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-3 py-1 rounded-full w-fit">
            ROI D Kin: +{calcRoi}%
          </span>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-4 gap-4 pt-1">
          <div>
            <label className="text-xs font-semibold text-blue-200 block mb-1">
              S Tn Nhp Kho: <strong className="text-white">{calcTons} Tn</strong>
            </label>
            <input
              type="range"
              min="0.5"
              max="20"
              step="0.5"
              value={calcTons}
              onChange={(e) => setCalcTons(Number(e.target.value))}
              className="w-full accent-blue-500 cursor-pointer"
            />
            <div className="flex justify-between text-[10px] text-blue-300/60 mt-1">
              <span>0.5 Tn</span>
              <span>10 Tn</span>
              <span>20 Tn (Cont 40ft)</span>
            </div>
          </div>

          <div>
            <label className="text-xs font-semibold text-blue-200 block mb-1">
              nh Lng S�ch Trung B�nh:
            </label>
            <select
              value={calcAvgGram}
              onChange={(e) => setCalcAvgGram(Number(e.target.value))}
              className="w-full px-3 py-1.5 rounded-xl bg-white/10 border border-white/20 text-xs font-bold text-white focus:outline-hidden"
            >
              <option value={180} className="text-slate-900">Truyn tranh, Manga (~180g)</option>
              <option value={300} className="text-slate-900">S�ch b�a mm ti�u chun (~300g)</option>
              <option value={450} className="text-slate-900">S�ch kinh t, t�m l� (~450g)</option>
              <option value={650} className="text-slate-900">S�ch ngoi vn, b�a cng (~650g)</option>
            </select>
          </div>

          <div>
            <label className="text-xs font-semibold text-blue-200 block mb-1">
              n Gi� Nhp / Tn:
            </label>
            <select
              value={calcPricePerTon}
              onChange={(e) => setCalcPricePerTon(Number(e.target.value))}
              className="w-full px-3 py-1.5 rounded-xl bg-white/10 border border-white/20 text-xs font-bold text-white focus:outline-hidden"
            >
              <option value={15000000} className="text-slate-900">15.000.000 / Tn (S�ch x c�n)</option>
              <option value={22000000} className="text-slate-900">22.000.000 / Tn (Tn kho NXB)</option>
              <option value={28000000} className="text-slate-900">28.000.000 / Tn (S�ch mi loi A)</option>
              <option value={35000000} className="text-slate-900">35.000.000 / Tn (Ngoi vn Cont)</option>
            </select>
          </div>

          <div>
            <label className="text-xs font-semibold text-blue-200 block mb-1">
              Gi� B�n L D Kin / Cun:
            </label>
            <input
              type="number"
              value={calcRetailPricePerBook}
              onChange={(e) => setCalcRetailPricePerBook(Number(e.target.value))}
              className="w-full px-3 py-1.5 rounded-xl bg-white/10 border border-white/20 text-xs font-bold text-white focus:outline-hidden tabular-nums"
            />
          </div>
        </div>

        {/* Calculation Result Row */}
        <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2 bg-white/5 p-3 rounded-2xl border border-white/10 text-center">
          <div>
            <span className="text-[11px] text-blue-200 block">S Cun Quy i:</span>
            <span className="text-base sm:text-lg font-black text-cyan-300 tabular-nums">
              ~ {calcBooksCount.toLocaleString('vi-VN')} cun
            </span>
          </div>

          <div>
            <span className="text-[11px] text-blue-200 block">Gi� Vn Tr�n 1 Cun:</span>
            <span className="text-base sm:text-lg font-black text-amber-300 tabular-nums">
              {calcCostPerBook.toLocaleString('vi-VN')} / cun
            </span>
          </div>

          <div>
            <span className="text-[11px] text-blue-200 block">Tng Chi Ph� Nhp:</span>
            <span className="text-base sm:text-lg font-black text-white tabular-nums">
              {(calcTotalCost / 1000000).toFixed(1)} Triu 
            </span>
          </div>

          <div>
            <span className="text-[11px] text-blue-200 block">Li Nhun Gp c T�nh:</span>
            <span className="text-base sm:text-lg font-black text-emerald-400 tabular-nums">
              +{(calcGrossProfit / 1000000).toFixed(1)} Triu 
            </span>
          </div>
        </div>
      </div>

      {/* FILTER & SEARCH BAR FOR BULK LOTS */}
      <div className="p-3 bg-white rounded-2xl border border-slate-200 shadow-2xs flex flex-wrap items-center justify-between gap-3">
        <div className="flex flex-wrap items-center gap-2 text-xs">
          <select
            value={filterGrade}
            onChange={(e) => setFilterGrade(e.target.value)}
            className="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:outline-hidden"
          >
            <option value="all">Ph�n hng: Tt c</option>
            <option value="A"> Hng A (Mi 98% nguy�n m�ng co)</option>
            <option value="B"> Hng B (Likenew 85-90%)</option>
            <option value="C"> Hng C (S�ch c su tm)</option>
            <option value="D"> Hng D (S�ch x c�n k�)</option>
          </select>

          <select
            value={filterStatus}
            onChange={(e) => setFilterStatus(e.target.value)}
            className="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:outline-hidden"
          >
            <option value="all">Tin : Tt c</option>
            <option value="pending">Ch b�c kin</option>
            <option value="unpacking">ang b�c kin l�n k</option>
            <option value="completed">� b�c kin 100%</option>
          </select>
        </div>

        <div className="flex-1 max-w-xs relative">
          <Search className="w-3.5 h-3.5 absolute left-3 top-2.5 text-slate-400" />
          <input
            type="text"
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            placeholder="T�m theo m� l�, ngun h�ng..."
            className="w-full pl-8 pr-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-800 focus:outline-hidden focus:ring-1 focus:ring-blue-500"
          />
        </div>
      </div>

      {/* TABLE: DANH S�CH L� NHP S�CH THEO TN */}
      <div className="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-xs">
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs border-collapse">
            <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
              <tr>
                <th className="p-3.5">M� L� & T�n L� H�ng</th>
                <th className="p-3.5">Khi Lng C�n Xe</th>
                <th className="p-3.5">Quy i S Cun</th>
                <th className="p-3.5">Gi� Nhp & Gi� Vn</th>
                <th className="p-3.5">V Tr� Pallet & Hng</th>
                <th className="p-3.5 text-center">Tin  B�c Kin</th>
                <th className="p-3.5 text-right">Thao T�c</th>
              </tr>
            </thead>

            <tbody className="divide-y divide-slate-100">
              {filteredLots.length === 0 ? (
                <tr>
                  <td colSpan={7} className="p-8 text-center text-slate-400 font-semibold">
                    Kh�ng t�m thy l� h�ng n�o ph� hp vi b lc.
                  </td>
                </tr>
              ) : (
                filteredLots.map((lot) => {
                  const percentUnpacked = Math.round(
                    (lot.unpackedCount / lot.estimatedBooksCount) * 100
                  );
                  return (
                    <tr key={lot.id} className="hover:bg-blue-50/30 transition-colors">
                      {/* M� L� & T�n */}
                      <td className="p-3.5">
                        <div className="space-y-1 max-w-xs">
                          <div className="flex items-center gap-1.5">
                            <span className="font-mono font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200/60">
                              {lot.lotCode}
                            </span>
                            {lot.truckPlate && (
                              <span className="text-[10px] font-mono text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded">
                                Xe: {lot.truckPlate}
                              </span>
                            )}
                          </div>
                          <p className="font-bold text-slate-900 text-xs leading-snug line-clamp-2">
                            {lot.name}
                          </p>
                          <p className="text-[10px] text-slate-500 font-medium">
                            Ngun: {lot.supplier} � {lot.dateImported}
                          </p>
                        </div>
                      </td>

                      {/* Khi Lng */}
                      <td className="p-3.5 whitespace-nowrap">
                        <div className="space-y-0.5">
                          <p className="font-black text-slate-900 text-sm tabular-nums flex items-center gap-1">
                            <Scale className="w-3.5 h-3.5 text-blue-600" />
                            {lot.netWeightTons} Tn
                          </p>
                          <p className="text-[10px] text-slate-500 tabular-nums">
                            Tnh: {lot.netWeightKg.toLocaleString('vi-VN')} kg
                          </p>
                          <p className="text-[9px] text-slate-400 tabular-nums">
                            B�: {lot.tareWeightKg} kg (Pallet)
                          </p>
                        </div>
                      </td>

                      {/* Quy i */}
                      <td className="p-3.5 whitespace-nowrap">
                        <div className="space-y-0.5">
                          <p className="font-extrabold text-emerald-600 text-xs tabular-nums">
                            ~ {lot.estimatedBooksCount.toLocaleString('vi-VN')} cun
                          </p>
                          <p className="text-[10px] text-slate-500">
                            nh lng: {lot.avgBookWeightGrams}g/cun
                          </p>
                        </div>
                      </td>

                      {/* Gi� Nhp & Vn */}
                      <td className="p-3.5 whitespace-nowrap">
                        <div className="space-y-0.5">
                          <p className="font-extrabold text-slate-900 text-xs tabular-nums">
                            {(lot.totalLotCost / 1000000).toFixed(1)} Triu 
                          </p>
                          <p className="text-[10px] text-blue-600 font-semibold tabular-nums">
                            Vn: {lot.estimatedCostPerBook.toLocaleString('vi-VN')} / cun
                          </p>
                          <p className="text-[9px] text-slate-400 tabular-nums">
                            {lot.costPerKg.toLocaleString('vi-VN')} / kg
                          </p>
                        </div>
                      </td>

                      {/* Pallet & Hng */}
                      <td className="p-3.5 whitespace-nowrap">
                        <div className="space-y-1">
                          <span
                            className={`inline-block text-[10px] font-extrabold px-2 py-0.5 rounded-full ${
                              lot.qualityGrade === 'A'
                                ? 'bg-emerald-100 text-emerald-800'
                                : lot.qualityGrade === 'B'
                                ? 'bg-blue-100 text-blue-800'
                                : lot.qualityGrade === 'C'
                                ? 'bg-amber-100 text-amber-800'
                                : 'bg-slate-200 text-slate-700'
                            }`}
                          >
                            Hng {lot.qualityGrade}
                          </span>
                          <p className="text-[10px] text-slate-600 font-mono">
                            {lot.palletZone}
                          </p>
                        </div>
                      </td>

                      {/* Tin  b�c kin */}
                      <td className="p-3.5 whitespace-nowrap text-center">
                        <div className="w-28 mx-auto space-y-1">
                          <div className="flex justify-between text-[10px] font-semibold text-slate-600">
                            <span>{lot.unpackedCount.toLocaleString('vi-VN')} cun</span>
                            <span className="font-bold text-blue-600">{percentUnpacked}%</span>
                          </div>
                          <div className="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                            <div
                              className="bg-blue-600 h-full rounded-full transition-all duration-500"
                              style={{ width: `${percentUnpacked}%` }}
                            />
                          </div>
                          <span
                            className={`inline-block text-[9px] font-bold ${
                              lot.unpackStatus === 'completed'
                                ? 'text-emerald-600'
                                : lot.unpackStatus === 'unpacking'
                                ? 'text-blue-600'
                                : 'text-slate-400'
                            }`}
                          >
                            {lot.unpackStatus === 'completed'
                              ? ' L�n k 100%'
                              : lot.unpackStatus === 'unpacking'
                              ? 'ang b�c kin'
                              : 'Cha b�c'}
                          </span>
                        </div>
                      </td>

                      {/* Thao t�c */}
                      <td className="p-3.5 whitespace-nowrap text-right">
                        <div className="flex items-center justify-end gap-1.5">
                          {/* N�t b�c kin v�o kho l */}
                          <button
                            onClick={() => {
                              setUnpackingLot(lot);
                              setUnpackCount(
                                Math.min(1000, lot.estimatedBooksCount - lot.unpackedCount)
                              );
                            }}
                            disabled={lot.unpackStatus === 'completed'}
                            className="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 disabled:opacity-40 rounded-xl text-xs font-bold transition-all cursor-pointer flex items-center gap-1"
                            title="B�c kin v� chuyn s�ch l�n k b�n l"
                          >
                            <Layers className="w-3.5 h-3.5" />
                            <span className="hidden sm:inline">B�c Kin</span>
                          </button>

                          {/* N�t in phiu c�n in t */}
                          <button
                            onClick={() => setViewingTicketLot(lot)}
                            className="p-1.5 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-600 transition-colors cursor-pointer"
                            title="Xem & in phiu c�n in t xe ti"
                          >
                            <FileText className="w-3.5 h-3.5 text-slate-700" />
                          </button>
                        </div>
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* =========================================================================
          MODAL 1: TO PHIU C�N & NHP KHO XE TI THEO TN
         ========================================================================= */}
      {showInboundModal && (
        <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 animate-in fade-in">
          <div className="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto animate-in zoom-in-95">
            <div className="p-4 sm:p-5 bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-900 text-white flex items-center justify-between">
              <div className="flex items-center gap-2">
                <div className="p-2 bg-blue-500/20 text-cyan-300 rounded-xl">
                  <Scale className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="font-black text-base">To Phiu Nhp S�ch Theo Tn (C�n Xe Ti)</h3>
                  <p className="text-[11px] text-blue-200/80">
                    Ghi nhn trng lng c�n xe, tr b� pallet v� t�nh to�n quy i s cun
                  </p>
                </div>
              </div>
              <button
                onClick={() => setShowInboundModal(false)}
                className="p-1 rounded-full bg-white/10 hover:bg-white/20 text-white cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <form onSubmit={handleCreateInboundLot} className="p-5 space-y-4 text-xs font-semibold">
              <div className="space-y-1">
                <label className="text-slate-700 block">T�n L� H�ng / Din Gii:</label>
                <input
                  type="text"
                  required
                  value={lotName}
                  onChange={(e) => setLotName(e.target.value)}
                  placeholder="V� d: 3.5 Tn S�ch Vn Hc Tn Kho NXB Nh� Nam & Tr..."
                  className="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500"
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div className="space-y-1">
                  <label className="text-slate-700 block">Ngun H�ng / Nh� Cung Cp:</label>
                  <input
                    type="text"
                    required
                    value={supplier}
                    onChange={(e) => setSupplier(e.target.value)}
                    placeholder="Kho X H�ng NXB Tr, Thu Mua Th Vin..."
                    className="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 focus:bg-white focus:outline-hidden"
                  />
                </div>

                <div className="space-y-1">
                  <label className="text-slate-700 block">Bin S Xe Ti C�n:</label>
                  <input
                    type="text"
                    value={truckPlate}
                    onChange={(e) => setTruckPlate(e.target.value)}
                    placeholder="51C-892.40"
                    className="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 focus:bg-white focus:outline-hidden font-mono"
                  />
                </div>
              </div>

              {/* KHI LNG & C�N XE */}
              <div className="p-3.5 rounded-2xl bg-blue-50/70 border border-blue-100 space-y-3">
                <h4 className="font-bold text-blue-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
                  <Scale className="w-4 h-4 text-blue-600" /> Trng Lng C�n Xe & Tr B� Pallet
                </h4>

                <div className="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                  <div className="space-y-1">
                    <label className="text-slate-600 text-[11px] block">C�n Tng (Gross):</label>
                    <div className="relative">
                      <input
                        type="number"
                        step="0.1"
                        required
                        value={grossTons}
                        onChange={(e) => setGrossTons(e.target.value ? Number(e.target.value) : '')}
                        className="w-full px-3 py-1.5 rounded-xl border border-blue-200 bg-white font-black text-slate-900 tabular-nums"
                      />
                      <span className="absolute right-2 top-2 text-[10px] text-slate-400 font-bold">
                        Tn
                      </span>
                    </div>
                  </div>

                  <div className="space-y-1">
                    <label className="text-slate-600 text-[11px] block">Tr B� Pallet/Bao b�:</label>
                    <div className="relative">
                      <input
                        type="number"
                        value={tareKg}
                        onChange={(e) => setTareKg(e.target.value ? Number(e.target.value) : '')}
                        className="w-full px-3 py-1.5 rounded-xl border border-blue-200 bg-white font-black text-slate-900 tabular-nums"
                      />
                      <span className="absolute right-2 top-2 text-[10px] text-slate-400 font-bold">
                        Kg
                      </span>
                    </div>
                  </div>

                  <div className="space-y-1 col-span-2 sm:col-span-1">
                    <label className="text-slate-600 text-[11px] block">Khi Lng Tnh (Net):</label>
                    <div className="px-3 py-1.5 rounded-xl bg-blue-600 text-white font-black text-xs text-center tabular-nums">
                      {((Number(grossTons) * 1000 - (Number(tareKg) || 0)) / 1000).toFixed(2)} Tn (
                      {(Number(grossTons) * 1000 - (Number(tareKg) || 0)).toLocaleString('vi-VN')} kg)
                    </div>
                  </div>
                </div>
              </div>

              {/* N GI� & PH�N HNG */}
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div className="space-y-1">
                  <label className="text-slate-700 block">n Gi� Nhp / Tn:</label>
                  <div className="relative">
                    <input
                      type="number"
                      required
                      value={costPerTon}
                      onChange={(e) => setCostPerTon(e.target.value ? Number(e.target.value) : '')}
                      placeholder="24000000"
                      className="w-full px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-900 tabular-nums"
                    />
                    <span className="absolute right-2 top-2 text-[10px] text-slate-400">/tn</span>
                  </div>
                  <span className="text-[10px] text-blue-600 font-semibold block">
                    = {(Number(costPerTon) / 1000).toLocaleString('vi-VN')} / kg
                  </span>
                </div>

                <div className="space-y-1">
                  <label className="text-slate-700 block">nh Lng S�ch / Cun:</label>
                  <select
                    value={avgBookWeightGrams}
                    onChange={(e) => setAvgBookWeightGrams(Number(e.target.value))}
                    className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 font-bold"
                  >
                    <option value={180}>Truyn tranh, Manga (~180g)</option>
                    <option value={300}>S�ch b�a mm chun (~300g)</option>
                    <option value={450}>S�ch kinh t (~450g)</option>
                    <option value={600}>S�ch ngoi vn, b�a cng (~600g)</option>
                  </select>
                </div>

                <div className="space-y-1">
                  <label className="text-slate-700 block">Ph�n Hng Cht Lng:</label>
                  <select
                    value={qualityGrade}
                    onChange={(e) => setQualityGrade(e.target.value as any)}
                    className="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 font-bold"
                  >
                    <option value="A"> Hng A (Mi 98% m�ng co)</option>
                    <option value="B"> Hng B (Likenew 85-90%)</option>
                    <option value="C"> Hng C (S�ch c su tm)</option>
                    <option value="D"> Hng D (S�ch x c�n k�)</option>
                  </select>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div className="space-y-1">
                  <label className="text-slate-700 block">Th Loi S�ch Trong L�:</label>
                  <input
                    type="text"
                    value={categoryFocus}
                    onChange={(e) => setCategoryFocus(e.target.value)}
                    placeholder="Vn hc, K nng sng..."
                    className="w-full px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900"
                  />
                </div>

                <div className="space-y-1">
                  <label className="text-slate-700 block">V Tr� Lu Kho / Pallet:</label>
                  <input
                    type="text"
                    value={palletZone}
                    onChange={(e) => setPalletZone(e.target.value)}
                    placeholder="Zone P2 - Pallet 16"
                    className="w-full px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900"
                  />
                </div>
              </div>

              <div className="space-y-1">
                <label className="text-slate-700 block">Ghi Ch� Kim nh:</label>
                <textarea
                  rows={2}
                  value={notes}
                  onChange={(e) => setNotes(e.target.value)}
                  placeholder="Kim nh m�ng co, tem chng gi, t�nh trng giy..."
                  className="w-full px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-900"
                />
              </div>

              <div className="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setShowInboundModal(false)}
                  className="px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 cursor-pointer"
                >
                  Hy
                </button>
                <button
                  type="submit"
                  className="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md cursor-pointer flex items-center gap-1.5"
                >
                  <Check className="w-4 h-4" />
                  <span>X�c Nhn Nhp Kho L� Tn</span>
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL 2: B�C KIN L�N K S�CH L (UNPACK BULK LOT TO RETAIL)
         ========================================================================= */}
      {unpackingLot && (
        <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 animate-in fade-in">
          <div className="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-md w-full p-5 space-y-4 animate-in zoom-in-95">
            <div className="flex items-center justify-between border-b pb-3">
              <div>
                <h3 className="font-bold text-base text-slate-900">
                  B�c Kin & T�ch S�ch L�n K B�n L
                </h3>
                <p className="text-xs text-slate-500 font-mono">
                  {unpackingLot.lotCode} � {unpackingLot.name}
                </p>
              </div>
              <button
                onClick={() => setUnpackingLot(null)}
                className="p-1 rounded-full hover:bg-slate-100 text-slate-500 cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="p-3 rounded-2xl bg-blue-50 border border-blue-200 space-y-1.5 text-xs text-slate-700">
              <div className="flex justify-between">
                <span>Tng s cun ca l�:</span>
                <strong className="text-slate-900">
                  {unpackingLot.estimatedBooksCount.toLocaleString('vi-VN')} cun
                </strong>
              </div>
              <div className="flex justify-between">
                <span>� b�c kin l�n k trc �:</span>
                <strong className="text-emerald-700">
                  {unpackingLot.unpackedCount.toLocaleString('vi-VN')} cun
                </strong>
              </div>
              <div className="flex justify-between">
                <span>C�n li trong kin pallet:</span>
                <strong className="text-blue-700 font-black">
                  {(unpackingLot.estimatedBooksCount - unpackingLot.unpackedCount).toLocaleString(
                    'vi-VN'
                  )}{' '}
                  cun
                </strong>
              </div>
            </div>

            <div className="space-y-1.5">
              <label className="text-xs font-bold text-slate-700 block">
                S lng cun cn b�c ln n�y:
              </label>
              <input
                type="number"
                min="10"
                max={unpackingLot.estimatedBooksCount - unpackingLot.unpackedCount}
                value={unpackCount}
                onChange={(e) => setUnpackCount(Number(e.target.value))}
                className="w-full px-3.5 py-2 rounded-xl border border-blue-400 bg-white text-sm font-black text-blue-600 focus:outline-hidden tabular-nums"
              />
              <p className="text-[10px] text-slate-500">
                S�ch sau khi b�c kin s c t ng ng b sang tab{' '}
                <strong>"Qun L� Kho S�ch Tng Cun"</strong>  in m� vch v� ph�n loi k.
              </p>
            </div>

            <div className="pt-2 flex items-center justify-end gap-2 border-t">
              <button
                onClick={() => setUnpackingLot(null)}
                className="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold cursor-pointer"
              >
                Hy
              </button>
              <button
                onClick={handleExecuteUnpack}
                className="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md cursor-pointer flex items-center gap-1.5"
              >
                <Check className="w-4 h-4" />
                <span>X�c Nhn B�c {unpackCount} Cun</span>
              </button>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL 3: PHIU C�N IN T XE TI (WEIGHBRIDGE TICKET)
         ========================================================================= */}
      {viewingTicketLot && (
        <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 animate-in fade-in">
          <div className="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 space-y-4 animate-in zoom-in-95">
            {/* Header Ticket */}
            <div className="flex items-start justify-between border-b border-slate-200 pb-3">
              <div className="space-y-0.5">
                <div className="flex items-center gap-1.5">
                  <Scale className="w-5 h-5 text-blue-600" />
                  <span className="font-black text-sm text-slate-900">
                    PHIU C�N IN T XE TI
                  </span>
                </div>
                <p className="text-[10px] text-slate-400 font-mono">
                  TRM C�N TNG KHO S�CH BOOKHUB � ISO 9001:2015
                </p>
              </div>
              <button
                onClick={() => setViewingTicketLot(null)}
                className="p-1 rounded-full hover:bg-slate-100 text-slate-400 cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {/* Ticket details */}
            <div className="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-2 font-mono text-xs">
              <div className="flex justify-between border-b pb-1.5 text-slate-600">
                <span>S phiu c�n:</span>
                <strong className="text-blue-700">{viewingTicketLot.lotCode}</strong>
              </div>
              <div className="flex justify-between border-b pb-1.5 text-slate-600">
                <span>Bin s xe:</span>
                <strong className="text-slate-900">{viewingTicketLot.truckPlate || '29C-772.18'}</strong>
              </div>
              <div className="flex justify-between border-b pb-1.5 text-slate-600">
                <span>Kh�ch h�ng / Ngun:</span>
                <span className="text-right truncate max-w-[200px] text-slate-800">
                  {viewingTicketLot.supplier}
                </span>
              </div>
              <div className="flex justify-between border-b pb-1.5 text-slate-600">
                <span>Ng�y c�n:</span>
                <span className="text-slate-800">{viewingTicketLot.dateImported}</span>
              </div>
              <div className="flex justify-between pt-1">
                <span>Trng lng xe + h�ng (Gross):</span>
                <strong className="tabular-nums">
                  {viewingTicketLot.grossWeightKg.toLocaleString('vi-VN')} kg
                </strong>
              </div>
              <div className="flex justify-between">
                <span>Trng lng xe kh�ng ti (Tare):</span>
                <strong className="tabular-nums text-slate-500">
                  - {viewingTicketLot.tareWeightKg.toLocaleString('vi-VN')} kg
                </strong>
              </div>
              <div className="flex justify-between pt-1.5 border-t border-slate-300 text-sm font-black text-blue-700">
                <span>TRNG LNG H�NG TNH (NET):</span>
                <span className="tabular-nums">
                  {viewingTicketLot.netWeightKg.toLocaleString('vi-VN')} kg ({viewingTicketLot.netWeightTons} TN)
                </span>
              </div>
              <div className="flex justify-between text-emerald-700 font-bold pt-1">
                <span>Quy i s cun c t�nh:</span>
                <span>~ {viewingTicketLot.estimatedBooksCount.toLocaleString('vi-VN')} cun</span>
              </div>
            </div>

            <div className="flex items-center justify-between pt-2">
              <div className="text-[10px] text-slate-400">
                <Barcode className="w-24 h-6 text-slate-700" />
                <span>M� X�C THC: *{viewingTicketLot.lotCode}*</span>
              </div>

              <div className="flex items-center gap-2">
                <button
                  onClick={() => {
                    onToast('� gi lnh in phiu c�n in t!');
                    setViewingTicketLot(null);
                  }}
                  className="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-xs cursor-pointer"
                >
                  <Printer className="w-4 h-4" /> In Phiu
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          MODAL 4: B�N S�CH C�N K� (WEIGHT-BASED WHOLESALE SALE)
         ========================================================================= */}
      {showWeightSaleModal && (
        <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 animate-in fade-in">
          <div className="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 animate-in zoom-in-95">
            <div className="flex items-center justify-between border-b pb-3">
              <div className="flex items-center gap-2">
                <div className="p-2 bg-amber-50 text-amber-600 rounded-xl">
                  <Tag className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="font-bold text-base text-slate-900">
                    B�n S�ch C�n K� / B�n Bu�n Theo Khi Lng
                  </h3>
                  <p className="text-xs text-slate-500">
                    �ng g�i theo combo c�n nng cho hi s�ch, tim cafe & i l�
                  </p>
                </div>
              </div>
              <button
                onClick={() => setShowWeightSaleModal(false)}
                className="p-1 rounded-full hover:bg-slate-100 text-slate-400 cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="space-y-3">
              <p className="text-xs font-bold text-slate-700">Chn g�i khi lng xut b�n:</p>
              <div className="grid grid-cols-3 gap-2.5">
                {[
                  { kg: 5, label: 'G�i 5 Kg', books: '~16 cun', price: 245000, discount: 'Gim 60%' },
                  { kg: 20, label: 'G�i 20 Kg', books: '~68 cun', price: 890000, discount: 'B�n chy' },
                  { kg: 100, label: 'Kin 100 Kg', books: '~340 cun', price: 3900000, discount: 'Gi� s i l�' },
                ].map((pkg) => (
                  <div
                    key={pkg.kg}
                    onClick={() => setSelectedKgPackage(pkg.kg)}
                    className={`p-3 rounded-2xl border text-center space-y-1 cursor-pointer transition-all ${
                      selectedKgPackage === pkg.kg
                        ? 'border-blue-600 bg-blue-50/70 shadow-xs ring-2 ring-blue-500/20'
                        : 'border-slate-200 bg-slate-50 hover:bg-slate-100'
                    }`}
                  >
                    <span className="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full block mx-auto w-fit">
                      {pkg.discount}
                    </span>
                    <h4 className="font-black text-sm text-slate-900">{pkg.label}</h4>
                    <p className="text-[10px] text-slate-500">{pkg.books}</p>
                    <p className="text-xs font-black text-blue-600 tabular-nums">
                      {pkg.price.toLocaleString('vi-VN')}
                    </p>
                  </div>
                ))}
              </div>
            </div>

            <div className="p-3 bg-slate-50 rounded-2xl border border-slate-200 text-xs space-y-1.5 text-slate-600">
              <div className="flex justify-between">
                <span>Tr�ch xut t l� kho:</span>
                <strong className="text-slate-900">LOT-TAN-04 (2.8 Tn X Kho)</strong>
              </div>
              <div className="flex justify-between">
                <span>T ng tr khi lng kho:</span>
                <strong className="text-rose-600 font-bold">-{selectedKgPackage} Kg</strong>
              </div>
              <div className="flex justify-between">
                <span>H�nh thc xut h�ng:</span>
                <span className="text-slate-800">�ng bao gai / Hp carton chu lc</span>
              </div>
            </div>

            <div className="pt-2 flex items-center justify-end gap-2 border-t">
              <button
                onClick={() => setShowWeightSaleModal(false)}
                className="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold cursor-pointer"
              >
                �ng
              </button>
              <button
                onClick={() => {
                  onToast(`� to n xut b�n s ${selectedKgPackage} Kg s�ch th�nh c�ng!`);
                  setShowWeightSaleModal(false);
                }}
                className="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md cursor-pointer flex items-center gap-1.5"
              >
                <Check className="w-4 h-4" />
                <span>X�c Nhn Xut B�n {selectedKgPackage} Kg</span>
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
