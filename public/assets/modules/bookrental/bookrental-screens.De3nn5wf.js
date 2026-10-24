import se, { useState as I, useMemo as ae } from "react";
import { useQueryClient as ne, useQuery as D } from "@tanstack/react-query";
import { BookOpen as le, DollarSign as oe, Calendar as ie } from "lucide-react";
var E = { exports: {} }, g = {};
/**
 * @license React
 * react-jsx-runtime.production.js
 *
 * Copyright (c) Meta Platforms, Inc. and affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */
var V;
function ce() {
  if (V) return g;
  V = 1;
  var d = Symbol.for("react.transitional.element"), h = Symbol.for("react.fragment");
  function i(x, c, o) {
    var p = null;
    if (o !== void 0 && (p = "" + o), c.key !== void 0 && (p = "" + c.key), "key" in c) {
      o = {};
      for (var u in c)
        u !== "key" && (o[u] = c[u]);
    } else o = c;
    return c = o.ref, {
      $$typeof: d,
      type: x,
      key: p,
      ref: c !== void 0 ? c : null,
      props: o
    };
  }
  return g.Fragment = h, g.jsx = i, g.jsxs = i, g;
}
var v = {};
/**
 * @license React
 * react-jsx-runtime.development.js
 *
 * Copyright (c) Meta Platforms, Inc. and affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */
var M;
function de() {
  return M || (M = 1, process.env.NODE_ENV !== "production" && (function() {
    function d(e) {
      if (e == null) return null;
      if (typeof e == "function")
        return e.$$typeof === ee ? null : e.displayName || e.name || null;
      if (typeof e == "string") return e;
      switch (e) {
        case R:
          return "Fragment";
        case J:
          return "Profiler";
        case U:
          return "StrictMode";
        case B:
          return "Suspense";
        case H:
          return "SuspenseList";
        case Q:
          return "Activity";
        case Z:
          return "ViewTransition";
      }
      if (typeof e == "object")
        switch (typeof e.tag == "number" && console.error(
          "Received an unexpected object in getComponentNameFromType(). This is likely a bug in React. Please file an issue."
        ), e.$$typeof) {
          case W:
            return "Portal";
          case G:
            return e.displayName || "Context";
          case z:
            return (e._context.displayName || "Context") + ".Consumer";
          case X:
            var s = e.render;
            return e = e.displayName, e || (e = s.displayName || s.name || "", e = e !== "" ? "ForwardRef(" + e + ")" : "ForwardRef"), e;
          case K:
            return s = e.displayName || null, s !== null ? s : d(e.type) || "Memo";
          case w:
            s = e._payload, e = e._init;
            try {
              return d(e(s));
            } catch {
            }
        }
      return null;
    }
    function h(e) {
      return "" + e;
    }
    function i(e) {
      try {
        h(e);
        var s = !1;
      } catch {
        s = !0;
      }
      if (s) {
        s = console;
        var a = s.error, n = typeof Symbol == "function" && Symbol.toStringTag && e[Symbol.toStringTag] || e.constructor.name || "Object";
        return a.call(
          s,
          "The provided key is an unsupported type %s. This value must be coerced to a string before using it here.",
          n
        ), h(e);
      }
    }
    function x(e) {
      if (e === R) return "<>";
      if (typeof e == "object" && e !== null && e.$$typeof === w)
        return "<...>";
      try {
        var s = d(e);
        return s ? "<" + s + ">" : "<...>";
      } catch {
        return "<...>";
      }
    }
    function c() {
      var e = k.A;
      return e === null ? null : e.getOwner();
    }
    function o() {
      return Error("react-stack-top-frame");
    }
    function p(e) {
      if (A.call(e, "key")) {
        var s = Object.getOwnPropertyDescriptor(e, "key").get;
        if (s && s.isReactWarning) return !1;
      }
      return e.key !== void 0;
    }
    function u(e, s) {
      function a() {
        C || (C = !0, console.error(
          "%s: `key` is not a prop. Trying to access it will result in `undefined` being returned. If you need to access the same value within the child component, you should pass it as a different prop. (https://react.dev/link/special-props)",
          s
        ));
      }
      a.isReactWarning = !0, Object.defineProperty(e, "key", {
        get: a,
        configurable: !0
      });
    }
    function T() {
      var e = d(this.type);
      return L[e] || (L[e] = !0, console.error(
        "Accessing element.ref was removed in React 19. ref is now a regular prop. It will be removed from the JSX Element type in a future release."
      )), e = this.props.ref, e !== void 0 ? e : null;
    }
    function y(e, s, a, n, f, m) {
      var l = a.ref;
      return e = {
        $$typeof: P,
        type: e,
        key: s,
        props: a,
        _owner: n
      }, (l !== void 0 ? l : null) !== null ? Object.defineProperty(e, "ref", {
        enumerable: !1,
        get: T
      }) : Object.defineProperty(e, "ref", { enumerable: !1, value: null }), e._store = {}, Object.defineProperty(e._store, "validated", {
        configurable: !1,
        enumerable: !1,
        writable: !0,
        value: 0
      }), Object.defineProperty(e, "_debugInfo", {
        configurable: !1,
        enumerable: !1,
        writable: !0,
        value: null
      }), Object.defineProperty(e, "_debugStack", {
        configurable: !1,
        enumerable: !1,
        writable: !0,
        value: f
      }), Object.defineProperty(e, "_debugTask", {
        configurable: !1,
        enumerable: !1,
        writable: !0,
        value: m
      }), Object.freeze && (Object.freeze(e.props), Object.freeze(e)), e;
    }
    function N(e, s, a, n, f, m) {
      var l = s.children;
      if (l !== void 0)
        if (n)
          if (te(l)) {
            for (n = 0; n < l.length; n++)
              r(l[n]);
            Object.freeze && Object.freeze(l);
          } else
            console.error(
              "React.jsx: Static children should always be an array. You are likely explicitly calling React.jsxs or React.jsxDEV. Use the Babel transform instead."
            );
        else r(l);
      if (A.call(s, "key")) {
        l = d(e);
        var j = Object.keys(s).filter(function(re) {
          return re !== "key";
        });
        n = 0 < j.length ? "{key: someKey, " + j.join(": ..., ") + ": ...}" : "{key: someKey}", F[l + n] || (j = 0 < j.length ? "{" + j.join(": ..., ") + ": ...}" : "{}", console.error(
          `A props object containing a "key" prop is being spread into JSX:
  let props = %s;
  <%s {...props} />
React keys must be passed directly to JSX without using spread:
  let props = %s;
  <%s key={someKey} {...props} />`,
          n,
          l,
          j,
          l
        ), F[l + n] = !0);
      }
      if (l = null, a !== void 0 && (i(a), l = "" + a), p(s) && (i(s.key), l = "" + s.key), "key" in s) {
        a = {};
        for (var O in s)
          O !== "key" && (a[O] = s[O]);
      } else a = s;
      return l && u(
        a,
        typeof e == "function" ? e.displayName || e.name || "Unknown" : e
      ), y(
        e,
        l,
        a,
        c(),
        f,
        m
      );
    }
    function r(e) {
      b(e) ? e._store && (e._store.validated = 1) : typeof e == "object" && e !== null && e.$$typeof === w && (e._payload.status === "fulfilled" ? b(e._payload.value) && e._payload.value._store && (e._payload.value._store.validated = 1) : e._store && (e._store.validated = 1));
    }
    function b(e) {
      return typeof e == "object" && e !== null && e.$$typeof === P;
    }
    var _ = se, P = Symbol.for("react.transitional.element"), W = Symbol.for("react.portal"), R = Symbol.for("react.fragment"), U = Symbol.for("react.strict_mode"), J = Symbol.for("react.profiler"), z = Symbol.for("react.consumer"), G = Symbol.for("react.context"), X = Symbol.for("react.forward_ref"), B = Symbol.for("react.suspense"), H = Symbol.for("react.suspense_list"), K = Symbol.for("react.memo"), w = Symbol.for("react.lazy"), Q = Symbol.for("react.activity"), Z = Symbol.for("react.view_transition"), ee = Symbol.for("react.client.reference"), k = _.__CLIENT_INTERNALS_DO_NOT_USE_OR_WARN_USERS_THEY_CANNOT_UPGRADE, A = Object.prototype.hasOwnProperty, te = Array.isArray, S = console.createTask ? console.createTask : function() {
      return null;
    };
    _ = {
      react_stack_bottom_frame: function(e) {
        return e();
      }
    };
    var C, L = {}, $ = _.react_stack_bottom_frame.bind(
      _,
      o
    )(), Y = S(x(o)), F = {};
    v.Fragment = R, v.jsx = function(e, s, a) {
      var n = 1e4 > k.recentlyCreatedOwnerStacks++;
      if (n) {
        var f = Error.stackTraceLimit;
        Error.stackTraceLimit = 10;
        var m = Error("react-stack-top-frame");
        Error.stackTraceLimit = f;
      } else m = $;
      return N(
        e,
        s,
        a,
        !1,
        m,
        n ? S(x(e)) : Y
      );
    }, v.jsxs = function(e, s, a) {
      var n = 1e4 > k.recentlyCreatedOwnerStacks++;
      if (n) {
        var f = Error.stackTraceLimit;
        Error.stackTraceLimit = 10;
        var m = Error("react-stack-top-frame");
        Error.stackTraceLimit = f;
      } else m = $;
      return N(
        e,
        s,
        a,
        !0,
        m,
        n ? S(x(e)) : Y
      );
    };
  })()), v;
}
var q;
function ue() {
  return q || (q = 1, process.env.NODE_ENV === "production" ? E.exports = ce() : E.exports = de()), E.exports;
}
var t = ue();
const xe = async () => {
  var i;
  return ((i = (await (await fetch("/api/rental")).json()).data) == null ? void 0 : i.items) || [];
}, me = async () => {
  var i;
  return ((i = (await (await fetch("/api/rental/tiers")).json()).data) == null ? void 0 : i.items) || [];
}, be = () => {
  ne();
  const { data: d = [], isLoading: h } = D({ queryKey: ["book-rental"], queryFn: xe }), { data: i = [] } = D({ queryKey: ["book-rental-tiers"], queryFn: me }), [x, c] = I("rentals"), [o, p] = I("all"), u = ae(() => o === "all" ? d : d.filter((r) => r.status === o), [d, o]), T = u.reduce((r, b) => r + (b.deposit_amount || 0), 0), y = u.reduce((r, b) => r + (b.rental_fee_total || 0), 0), N = (r) => r ? new Date(r * 1e3).toLocaleDateString("vi-VN") : "-";
  return /* @__PURE__ */ t.jsxs("div", { className: "space-y-4 animate-in fade-in duration-200 max-w-7xl mx-auto", children: [
    /* @__PURE__ */ t.jsxs("div", { className: "flex items-center justify-between", children: [
      /* @__PURE__ */ t.jsxs("div", { children: [
        /* @__PURE__ */ t.jsx("h1", { className: "text-xl sm:text-2xl font-bold text-slate-900", children: "Cho thuê sách" }),
        /* @__PURE__ */ t.jsx("p", { className: "text-sm text-slate-500 mt-1", children: "Cọc tiền, giao sách, thu về và trừ phí thuê theo ngạch giá ngày" })
      ] }),
      /* @__PURE__ */ t.jsxs("div", { className: "flex items-center gap-2", children: [
        /* @__PURE__ */ t.jsx("button", { onClick: () => c("rentals"), className: `px-3 py-1.5 rounded-lg text-sm ${x === "rentals" ? "bg-blue-600 text-white" : "bg-slate-100 text-slate-700"}`, children: "Phiếu thuê" }),
        /* @__PURE__ */ t.jsx("button", { onClick: () => c("tiers"), className: `px-3 py-1.5 rounded-lg text-sm ${x === "tiers" ? "bg-blue-600 text-white" : "bg-slate-100 text-slate-700"}`, children: "Ngạch giá theo ngày" })
      ] })
    ] }),
    x === "rentals" && /* @__PURE__ */ t.jsxs(t.Fragment, { children: [
      /* @__PURE__ */ t.jsxs("div", { className: "grid grid-cols-1 gap-3 sm:grid-cols-3 mb-4", children: [
        /* @__PURE__ */ t.jsx("div", { className: "bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-sm", children: /* @__PURE__ */ t.jsxs("div", { className: "flex items-center justify-between", children: [
          /* @__PURE__ */ t.jsxs("div", { children: [
            /* @__PURE__ */ t.jsx("p", { className: "text-xs font-medium text-slate-500", children: "Tổng phiếu thuê" }),
            /* @__PURE__ */ t.jsx("p", { className: "text-2xl font-bold text-slate-900", children: u.length })
          ] }),
          /* @__PURE__ */ t.jsx(le, { className: "w-6 h-6 text-blue-600" })
        ] }) }),
        /* @__PURE__ */ t.jsx("div", { className: "bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-sm", children: /* @__PURE__ */ t.jsxs("div", { className: "flex items-center justify-between", children: [
          /* @__PURE__ */ t.jsxs("div", { children: [
            /* @__PURE__ */ t.jsx("p", { className: "text-xs font-medium text-slate-500", children: "Tổng tiền cọc" }),
            /* @__PURE__ */ t.jsxs("p", { className: "text-2xl font-bold text-emerald-700", children: [
              T.toLocaleString("vi-VN"),
              "đ"
            ] })
          ] }),
          /* @__PURE__ */ t.jsx(oe, { className: "w-6 h-6 text-emerald-600" })
        ] }) }),
        /* @__PURE__ */ t.jsx("div", { className: "bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-sm", children: /* @__PURE__ */ t.jsxs("div", { className: "flex items-center justify-between", children: [
          /* @__PURE__ */ t.jsxs("div", { children: [
            /* @__PURE__ */ t.jsx("p", { className: "text-xs font-medium text-slate-500", children: "Tổng phí thuê" }),
            /* @__PURE__ */ t.jsxs("p", { className: "text-2xl font-bold text-amber-700", children: [
              y.toLocaleString("vi-VN"),
              "đ"
            ] })
          ] }),
          /* @__PURE__ */ t.jsx(ie, { className: "w-6 h-6 text-amber-600" })
        ] }) })
      ] }),
      /* @__PURE__ */ t.jsx("div", { className: "flex items-center gap-2 mb-2", children: /* @__PURE__ */ t.jsxs("select", { value: o, onChange: (r) => p(r.target.value), className: "px-3 py-2 border border-slate-200 rounded-lg text-sm", children: [
        /* @__PURE__ */ t.jsx("option", { value: "all", children: "Tất cả trạng thái" }),
        /* @__PURE__ */ t.jsx("option", { value: "renting", children: "Đang thuê" }),
        /* @__PURE__ */ t.jsx("option", { value: "returned", children: "Đã trả" }),
        /* @__PURE__ */ t.jsx("option", { value: "closed", children: "Đã đóng" })
      ] }) }),
      /* @__PURE__ */ t.jsx("div", { className: "overflow-x-auto bg-white rounded-2xl border border-slate-200 shadow-sm", children: /* @__PURE__ */ t.jsxs("table", { className: "min-w-full text-sm", children: [
        /* @__PURE__ */ t.jsx("thead", { children: /* @__PURE__ */ t.jsxs("tr", { className: "border-b border-slate-200 bg-slate-50", children: [
          /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Mã phiếu" }),
          /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Khách hàng" }),
          /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Ngày giao" }),
          /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Hẹn trả" }),
          /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Số ngày" }),
          /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Tổng giá bán" }),
          /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Tiền cọc" }),
          /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Phí thuê" }),
          /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Hoàn lại" }),
          /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Trạng thái" })
        ] }) }),
        /* @__PURE__ */ t.jsxs("tbody", { children: [
          u.map((r) => /* @__PURE__ */ t.jsxs("tr", { className: "border-b border-slate-200 hover:bg-slate-50", children: [
            /* @__PURE__ */ t.jsx("td", { className: "p-3 font-medium text-slate-900", children: r.code || `#${r.id}` }),
            /* @__PURE__ */ t.jsxs("td", { className: "p-3", children: [
              /* @__PURE__ */ t.jsx("div", { className: "font-medium text-slate-900", children: r.customer_name }),
              /* @__PURE__ */ t.jsx("div", { className: "text-xs text-slate-500", children: r.customer_phone })
            ] }),
            /* @__PURE__ */ t.jsx("td", { className: "p-3 text-slate-600", children: N(r.rental_date) }),
            /* @__PURE__ */ t.jsx("td", { className: "p-3 text-slate-600", children: N(r.due_date) }),
            /* @__PURE__ */ t.jsx("td", { className: "p-3 text-slate-600", children: r.total_days }),
            /* @__PURE__ */ t.jsxs("td", { className: "p-3", children: [
              r.sale_price_total.toLocaleString("vi-VN"),
              "đ"
            ] }),
            /* @__PURE__ */ t.jsxs("td", { className: "p-3 text-emerald-700", children: [
              r.deposit_amount.toLocaleString("vi-VN"),
              "đ"
            ] }),
            /* @__PURE__ */ t.jsxs("td", { className: "p-3 text-amber-700", children: [
              r.rental_fee_total.toLocaleString("vi-VN"),
              "đ"
            ] }),
            /* @__PURE__ */ t.jsxs("td", { className: "p-3 text-blue-700", children: [
              r.refund_amount.toLocaleString("vi-VN"),
              "đ"
            ] }),
            /* @__PURE__ */ t.jsx("td", { className: "p-3", children: /* @__PURE__ */ t.jsx("span", { className: `px-2 py-0.5 rounded text-xs font-medium ${r.status === "renting" ? "bg-amber-100 text-amber-700" : r.status === "returned" ? "bg-emerald-100 text-emerald-700" : "bg-slate-100 text-slate-700"}`, children: r.status === "renting" ? "Đang thuê" : r.status === "returned" ? "Đã trả" : r.status }) })
          ] }, r.id)),
          u.length === 0 && /* @__PURE__ */ t.jsx("tr", { children: /* @__PURE__ */ t.jsx("td", { colSpan: 10, className: "p-6 text-center text-slate-500", children: "Chưa có phiếu thuê sách" }) })
        ] })
      ] }) })
    ] }),
    x === "tiers" && /* @__PURE__ */ t.jsx("div", { className: "overflow-x-auto bg-white rounded-2xl border border-slate-200 shadow-sm", children: /* @__PURE__ */ t.jsxs("table", { className: "min-w-full text-sm", children: [
      /* @__PURE__ */ t.jsx("thead", { children: /* @__PURE__ */ t.jsxs("tr", { className: "border-b border-slate-200 bg-slate-50", children: [
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Từ ngày" }),
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Đến ngày" }),
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Phí thuê/ngày" }),
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "% cọc theo giá bán" }),
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Trạng thái" }),
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Thứ tự" })
      ] }) }),
      /* @__PURE__ */ t.jsxs("tbody", { children: [
        i.map((r) => /* @__PURE__ */ t.jsxs("tr", { className: "border-b border-slate-200 hover:bg-slate-50", children: [
          /* @__PURE__ */ t.jsxs("td", { className: "p-3", children: [
            r.min_days,
            " ngày"
          ] }),
          /* @__PURE__ */ t.jsx("td", { className: "p-3", children: r.max_days ? `${r.max_days} ngày` : "Không giới hạn" }),
          /* @__PURE__ */ t.jsxs("td", { className: "p-3", children: [
            r.daily_fee.toLocaleString("vi-VN"),
            "đ"
          ] }),
          /* @__PURE__ */ t.jsxs("td", { className: "p-3", children: [
            r.deposit_percent,
            "%"
          ] }),
          /* @__PURE__ */ t.jsx("td", { className: "p-3", children: /* @__PURE__ */ t.jsx("span", { className: `px-2 py-0.5 rounded text-xs font-medium ${r.is_active ? "bg-emerald-100 text-emerald-700" : "bg-slate-100 text-slate-700"}`, children: r.is_active ? "Kích hoạt" : "Tắt" }) }),
          /* @__PURE__ */ t.jsx("td", { className: "p-3", children: r.sort_order })
        ] }, r.id)),
        i.length === 0 && /* @__PURE__ */ t.jsx("tr", { children: /* @__PURE__ */ t.jsx("td", { colSpan: 6, className: "p-6 text-center text-slate-500", children: "Chưa có ngạch giá theo ngày" }) })
      ] })
    ] }) })
  ] });
};
export {
  be as BookRentalPage
};
//# sourceMappingURL=bookrental-screens.De3nn5wf.js.map
