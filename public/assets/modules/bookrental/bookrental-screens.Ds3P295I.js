import se from "react";
import { BookOpen as ae, DollarSign as ne, Calendar as le } from "lucide-react";
var T = { exports: {} }, v = {};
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
function oe() {
  if (V) return v;
  V = 1;
  var i = Symbol.for("react.transitional.element"), x = Symbol.for("react.fragment");
  function c(f, o, d) {
    var u = null;
    if (d !== void 0 && (u = "" + d), o.key !== void 0 && (u = "" + o.key), "key" in o) {
      d = {};
      for (var b in o)
        b !== "key" && (d[b] = o[b]);
    } else d = o;
    return o = d.ref, {
      $$typeof: i,
      type: f,
      key: u,
      ref: o !== void 0 ? o : null,
      props: d
    };
  }
  return v.Fragment = x, v.jsx = c, v.jsxs = c, v;
}
var _ = {};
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
function ce() {
  return M || (M = 1, process.env.NODE_ENV !== "production" && (function() {
    function i(e) {
      if (e == null) return null;
      if (typeof e == "function")
        return e.$$typeof === ee ? null : e.displayName || e.name || null;
      if (typeof e == "string") return e;
      switch (e) {
        case y:
          return "Fragment";
        case J:
          return "Profiler";
        case q:
          return "StrictMode";
        case B:
          return "Suspense";
        case H:
          return "SuspenseList";
        case K:
          return "Activity";
        case Q:
          return "ViewTransition";
      }
      if (typeof e == "object")
        switch (typeof e.tag == "number" && console.error(
          "Received an unexpected object in getComponentNameFromType(). This is likely a bug in React. Please file an issue."
        ), e.$$typeof) {
          case U:
            return "Portal";
          case G:
            return e.displayName || "Context";
          case z:
            return (e._context.displayName || "Context") + ".Consumer";
          case X:
            var s = e.render;
            return e = e.displayName, e || (e = s.displayName || s.name || "", e = e !== "" ? "ForwardRef(" + e + ")" : "ForwardRef"), e;
          case Z:
            return s = e.displayName || null, s !== null ? s : i(e.type) || "Memo";
          case k:
            s = e._payload, e = e._init;
            try {
              return i(e(s));
            } catch {
            }
        }
      return null;
    }
    function x(e) {
      return "" + e;
    }
    function c(e) {
      try {
        x(e);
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
        ), x(e);
      }
    }
    function f(e) {
      if (e === y) return "<>";
      if (typeof e == "object" && e !== null && e.$$typeof === k)
        return "<...>";
      try {
        var s = i(e);
        return s ? "<" + s + ">" : "<...>";
      } catch {
        return "<...>";
      }
    }
    function o() {
      var e = S.A;
      return e === null ? null : e.getOwner();
    }
    function d() {
      return Error("react-stack-top-frame");
    }
    function u(e) {
      if (L.call(e, "key")) {
        var s = Object.getOwnPropertyDescriptor(e, "key").get;
        if (s && s.isReactWarning) return !1;
      }
      return e.key !== void 0;
    }
    function b(e, s) {
      function a() {
        $ || ($ = !0, console.error(
          "%s: `key` is not a prop. Trying to access it will result in `undefined` being returned. If you need to access the same value within the child component, you should pass it as a different prop. (https://react.dev/link/special-props)",
          s
        ));
      }
      a.isReactWarning = !0, Object.defineProperty(e, "key", {
        get: a,
        configurable: !0
      });
    }
    function j() {
      var e = i(this.type);
      return Y[e] || (Y[e] = !0, console.error(
        "Accessing element.ref was removed in React 19. ref is now a regular prop. It will be removed from the JSX Element type in a future release."
      )), e = this.props.ref, e !== void 0 ? e : null;
    }
    function w(e, s, a, n, p, m) {
      var l = a.ref;
      return e = {
        $$typeof: C,
        type: e,
        key: s,
        props: a,
        _owner: n
      }, (l !== void 0 ? l : null) !== null ? Object.defineProperty(e, "ref", {
        enumerable: !1,
        get: j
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
        value: p
      }), Object.defineProperty(e, "_debugTask", {
        configurable: !1,
        enumerable: !1,
        writable: !0,
        value: m
      }), Object.freeze && (Object.freeze(e.props), Object.freeze(e)), e;
    }
    function E(e, s, a, n, p, m) {
      var l = s.children;
      if (l !== void 0)
        if (n)
          if (te(l)) {
            for (n = 0; n < l.length; n++)
              g(l[n]);
            Object.freeze && Object.freeze(l);
          } else
            console.error(
              "React.jsx: Static children should always be an array. You are likely explicitly calling React.jsxs or React.jsxDEV. Use the Babel transform instead."
            );
        else g(l);
      if (L.call(s, "key")) {
        l = i(e);
        var N = Object.keys(s).filter(function(re) {
          return re !== "key";
        });
        n = 0 < N.length ? "{key: someKey, " + N.join(": ..., ") + ": ...}" : "{key: someKey}", D[l + n] || (N = 0 < N.length ? "{" + N.join(": ..., ") + ": ...}" : "{}", console.error(
          `A props object containing a "key" prop is being spread into JSX:
  let props = %s;
  <%s {...props} />
React keys must be passed directly to JSX without using spread:
  let props = %s;
  <%s key={someKey} {...props} />`,
          n,
          l,
          N,
          l
        ), D[l + n] = !0);
      }
      if (l = null, a !== void 0 && (c(a), l = "" + a), u(s) && (c(s.key), l = "" + s.key), "key" in s) {
        a = {};
        for (var P in s)
          P !== "key" && (a[P] = s[P]);
      } else a = s;
      return l && b(
        a,
        typeof e == "function" ? e.displayName || e.name || "Unknown" : e
      ), w(
        e,
        l,
        a,
        o(),
        p,
        m
      );
    }
    function g(e) {
      r(e) ? e._store && (e._store.validated = 1) : typeof e == "object" && e !== null && e.$$typeof === k && (e._payload.status === "fulfilled" ? r(e._payload.value) && e._payload.value._store && (e._payload.value._store.validated = 1) : e._store && (e._store.validated = 1));
    }
    function r(e) {
      return typeof e == "object" && e !== null && e.$$typeof === C;
    }
    var h = se, C = Symbol.for("react.transitional.element"), U = Symbol.for("react.portal"), y = Symbol.for("react.fragment"), q = Symbol.for("react.strict_mode"), J = Symbol.for("react.profiler"), z = Symbol.for("react.consumer"), G = Symbol.for("react.context"), X = Symbol.for("react.forward_ref"), B = Symbol.for("react.suspense"), H = Symbol.for("react.suspense_list"), Z = Symbol.for("react.memo"), k = Symbol.for("react.lazy"), K = Symbol.for("react.activity"), Q = Symbol.for("react.view_transition"), ee = Symbol.for("react.client.reference"), S = h.__CLIENT_INTERNALS_DO_NOT_USE_OR_WARN_USERS_THEY_CANNOT_UPGRADE, L = Object.prototype.hasOwnProperty, te = Array.isArray, O = console.createTask ? console.createTask : function() {
      return null;
    };
    h = {
      react_stack_bottom_frame: function(e) {
        return e();
      }
    };
    var $, Y = {}, F = h.react_stack_bottom_frame.bind(
      h,
      d
    )(), I = O(f(d)), D = {};
    _.Fragment = y, _.jsx = function(e, s, a) {
      var n = 1e4 > S.recentlyCreatedOwnerStacks++;
      if (n) {
        var p = Error.stackTraceLimit;
        Error.stackTraceLimit = 10;
        var m = Error("react-stack-top-frame");
        Error.stackTraceLimit = p;
      } else m = F;
      return E(
        e,
        s,
        a,
        !1,
        m,
        n ? O(f(e)) : I
      );
    }, _.jsxs = function(e, s, a) {
      var n = 1e4 > S.recentlyCreatedOwnerStacks++;
      if (n) {
        var p = Error.stackTraceLimit;
        Error.stackTraceLimit = 10;
        var m = Error("react-stack-top-frame");
        Error.stackTraceLimit = p;
      } else m = F;
      return E(
        e,
        s,
        a,
        !0,
        m,
        n ? O(f(e)) : I
      );
    };
  })()), _;
}
var W;
function ie() {
  return W || (W = 1, process.env.NODE_ENV === "production" ? T.exports = oe() : T.exports = ce()), T.exports;
}
var t = ie();
const A = window.React, de = A.useEffect, ue = A.useMemo, R = A.useState, xe = async () => {
  var c;
  return ((c = (await (await fetch("/api/rental")).json()).data) == null ? void 0 : c.items) || [];
}, me = async () => {
  var c;
  return ((c = (await (await fetch("/api/rental/tiers")).json()).data) == null ? void 0 : c.items) || [];
}, pe = () => {
  const [i, x] = R([]), [c, f] = R([]), [o, d] = R("rentals"), [u, b] = R("all");
  de(() => {
    xe().then(x).catch(() => x([])), me().then(f).catch(() => f([]));
  }, []);
  const j = ue(() => u === "all" ? i : i.filter((r) => r.status === u), [i, u]), w = j.reduce((r, h) => r + (h.deposit_amount || 0), 0), E = j.reduce((r, h) => r + (h.rental_fee_total || 0), 0), g = (r) => r ? new Date(r * 1e3).toLocaleDateString("vi-VN") : "-";
  return /* @__PURE__ */ t.jsxs("div", { className: "space-y-4 animate-in fade-in duration-200 max-w-7xl mx-auto", children: [
    /* @__PURE__ */ t.jsxs("div", { className: "flex items-center justify-between", children: [
      /* @__PURE__ */ t.jsxs("div", { children: [
        /* @__PURE__ */ t.jsx("h1", { className: "text-xl sm:text-2xl font-bold text-slate-900", children: "Cho thuê sách" }),
        /* @__PURE__ */ t.jsx("p", { className: "text-sm text-slate-500 mt-1", children: "Cọc tiền, giao sách, thu về và trừ phí thuê theo ngạch giá ngày" })
      ] }),
      /* @__PURE__ */ t.jsxs("div", { className: "flex items-center gap-2", children: [
        /* @__PURE__ */ t.jsx("button", { onClick: () => d("rentals"), className: `px-3 py-1.5 rounded-lg text-sm ${o === "rentals" ? "bg-blue-600 text-white" : "bg-slate-100 text-slate-700"}`, children: "Phiếu thuê" }),
        /* @__PURE__ */ t.jsx("button", { onClick: () => d("tiers"), className: `px-3 py-1.5 rounded-lg text-sm ${o === "tiers" ? "bg-blue-600 text-white" : "bg-slate-100 text-slate-700"}`, children: "Ngạch giá theo ngày" })
      ] })
    ] }),
    o === "rentals" && /* @__PURE__ */ t.jsxs(t.Fragment, { children: [
      /* @__PURE__ */ t.jsxs("div", { className: "grid grid-cols-1 gap-3 sm:grid-cols-3 mb-4", children: [
        /* @__PURE__ */ t.jsx("div", { className: "bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-sm", children: /* @__PURE__ */ t.jsxs("div", { className: "flex items-center justify-between", children: [
          /* @__PURE__ */ t.jsxs("div", { children: [
            /* @__PURE__ */ t.jsx("p", { className: "text-xs font-medium text-slate-500", children: "Tổng phiếu thuê" }),
            /* @__PURE__ */ t.jsx("p", { className: "text-2xl font-bold text-slate-900", children: j.length })
          ] }),
          /* @__PURE__ */ t.jsx(ae, { className: "w-6 h-6 text-blue-600" })
        ] }) }),
        /* @__PURE__ */ t.jsx("div", { className: "bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-sm", children: /* @__PURE__ */ t.jsxs("div", { className: "flex items-center justify-between", children: [
          /* @__PURE__ */ t.jsxs("div", { children: [
            /* @__PURE__ */ t.jsx("p", { className: "text-xs font-medium text-slate-500", children: "Tổng tiền cọc" }),
            /* @__PURE__ */ t.jsxs("p", { className: "text-2xl font-bold text-emerald-700", children: [
              w.toLocaleString("vi-VN"),
              "đ"
            ] })
          ] }),
          /* @__PURE__ */ t.jsx(ne, { className: "w-6 h-6 text-emerald-600" })
        ] }) }),
        /* @__PURE__ */ t.jsx("div", { className: "bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-sm", children: /* @__PURE__ */ t.jsxs("div", { className: "flex items-center justify-between", children: [
          /* @__PURE__ */ t.jsxs("div", { children: [
            /* @__PURE__ */ t.jsx("p", { className: "text-xs font-medium text-slate-500", children: "Tổng phí thuê" }),
            /* @__PURE__ */ t.jsxs("p", { className: "text-2xl font-bold text-amber-700", children: [
              E.toLocaleString("vi-VN"),
              "đ"
            ] })
          ] }),
          /* @__PURE__ */ t.jsx(le, { className: "w-6 h-6 text-amber-600" })
        ] }) })
      ] }),
      /* @__PURE__ */ t.jsx("div", { className: "flex items-center gap-2 mb-2", children: /* @__PURE__ */ t.jsxs("select", { value: u, onChange: (r) => b(r.target.value), className: "px-3 py-2 border border-slate-200 rounded-lg text-sm", children: [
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
          j.map((r) => /* @__PURE__ */ t.jsxs("tr", { className: "border-b border-slate-200 hover:bg-slate-50", children: [
            /* @__PURE__ */ t.jsx("td", { className: "p-3 font-medium text-slate-900", children: r.code || `#${r.id}` }),
            /* @__PURE__ */ t.jsxs("td", { className: "p-3", children: [
              /* @__PURE__ */ t.jsx("div", { className: "font-medium text-slate-900", children: r.customer_name }),
              /* @__PURE__ */ t.jsx("div", { className: "text-xs text-slate-500", children: r.customer_phone })
            ] }),
            /* @__PURE__ */ t.jsx("td", { className: "p-3 text-slate-600", children: g(r.rental_date) }),
            /* @__PURE__ */ t.jsx("td", { className: "p-3 text-slate-600", children: g(r.due_date) }),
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
          j.length === 0 && /* @__PURE__ */ t.jsx("tr", { children: /* @__PURE__ */ t.jsx("td", { colSpan: 10, className: "p-6 text-center text-slate-500", children: "Chưa có phiếu thuê sách" }) })
        ] })
      ] }) })
    ] }),
    o === "tiers" && /* @__PURE__ */ t.jsx("div", { className: "overflow-x-auto bg-white rounded-2xl border border-slate-200 shadow-sm", children: /* @__PURE__ */ t.jsxs("table", { className: "min-w-full text-sm", children: [
      /* @__PURE__ */ t.jsx("thead", { children: /* @__PURE__ */ t.jsxs("tr", { className: "border-b border-slate-200 bg-slate-50", children: [
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Từ ngày" }),
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Đến ngày" }),
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Phí thuê/ngày" }),
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "% cọc theo giá bán" }),
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Trạng thái" }),
        /* @__PURE__ */ t.jsx("th", { className: "p-3 text-left text-xs font-medium text-slate-600", children: "Thứ tự" })
      ] }) }),
      /* @__PURE__ */ t.jsxs("tbody", { children: [
        c.map((r) => /* @__PURE__ */ t.jsxs("tr", { className: "border-b border-slate-200 hover:bg-slate-50", children: [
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
        c.length === 0 && /* @__PURE__ */ t.jsx("tr", { children: /* @__PURE__ */ t.jsx("td", { colSpan: 6, className: "p-6 text-center text-slate-500", children: "Chưa có ngạch giá theo ngày" }) })
      ] })
    ] }) })
  ] });
};
export {
  pe as BookRentalPage
};
//# sourceMappingURL=bookrental-screens.Ds3P295I.js.map
