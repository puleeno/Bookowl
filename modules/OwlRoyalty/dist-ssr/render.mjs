var __typeError = (msg) => {
  throw TypeError(msg);
};
var __accessCheck = (obj, member, msg) => member.has(obj) || __typeError("Cannot " + msg);
var __privateGet = (obj, member, getter) => (__accessCheck(obj, member, "read from private field"), getter ? getter.call(obj) : member.get(obj));
var __privateAdd = (obj, member, value) => member.has(obj) ? __typeError("Cannot add the same private member more than once") : member instanceof WeakSet ? member.add(obj) : member.set(obj, value);
var __privateSet = (obj, member, value, setter) => (__accessCheck(obj, member, "write to private field"), setter ? setter.call(obj, value) : member.set(obj, value), value);
var __privateMethod = (obj, member, method) => (__accessCheck(obj, member, "access private method"), method);
var __privateWrapper = (obj, member, setter, getter) => ({
  set _(value) {
    __privateSet(obj, member, value, setter);
  },
  get _() {
    return __privateGet(obj, member, getter);
  }
});
var _provider, _providerCalled, _a, _focused, _cleanup, _setup, _b, _online, _cleanup2, _setup2, _c, _gcTimeout, _d, _queryType, _initialState, _revertState, _cache, _client, _retryer, _fetchPromise, _defaultOptions, _abortSignalConsumed, _Query_instances, dispatch_fn, _e, _client2, _observers, _mutationCache, _retryer2, _Mutation_instances, dispatch_fn2, _f, _mutations, _scopes, _mutationId, _g, _queries, _h, _queryCache, _mutationCache2, _defaultOptions2, _queryDefaults, _mutationDefaults, _mountCount, _unsubscribeFocus, _unsubscribeOnline, _i;
import require$$1 from "stream";
import require$$0 from "util";
var jsxRuntime = { exports: {} };
var reactJsxRuntime_production_min = {};
var react = { exports: {} };
var react_production_min = {};
/**
 * @license React
 * react.production.min.js
 *
 * Copyright (c) Facebook, Inc. and its affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */
var l$3 = Symbol.for("react.element"), n$2 = Symbol.for("react.portal"), p$1 = Symbol.for("react.fragment"), q$3 = Symbol.for("react.strict_mode"), r$2 = Symbol.for("react.profiler"), t$2 = Symbol.for("react.provider"), u$2 = Symbol.for("react.context"), v$1 = Symbol.for("react.forward_ref"), w$2 = Symbol.for("react.suspense"), x$2 = Symbol.for("react.memo"), y$1 = Symbol.for("react.lazy"), z$2 = Symbol.iterator;
function A$2(a) {
  if (null === a || "object" !== typeof a) return null;
  a = z$2 && a[z$2] || a["@@iterator"];
  return "function" === typeof a ? a : null;
}
var B$1 = { isMounted: function() {
  return false;
}, enqueueForceUpdate: function() {
}, enqueueReplaceState: function() {
}, enqueueSetState: function() {
} }, C = Object.assign, D$1 = {};
function E$1(a, b, e) {
  this.props = a;
  this.context = b;
  this.refs = D$1;
  this.updater = e || B$1;
}
E$1.prototype.isReactComponent = {};
E$1.prototype.setState = function(a, b) {
  if ("object" !== typeof a && "function" !== typeof a && null != a) throw Error("setState(...): takes an object of state variables to update or a function which returns an object of state variables.");
  this.updater.enqueueSetState(this, a, b, "setState");
};
E$1.prototype.forceUpdate = function(a) {
  this.updater.enqueueForceUpdate(this, a, "forceUpdate");
};
function F$2() {
}
F$2.prototype = E$1.prototype;
function G$2(a, b, e) {
  this.props = a;
  this.context = b;
  this.refs = D$1;
  this.updater = e || B$1;
}
var H$2 = G$2.prototype = new F$2();
H$2.constructor = G$2;
C(H$2, E$1.prototype);
H$2.isPureReactComponent = true;
var I$2 = Array.isArray, J$2 = Object.prototype.hasOwnProperty, K$2 = { current: null }, L$2 = { key: true, ref: true, __self: true, __source: true };
function M$2(a, b, e) {
  var d, c = {}, k2 = null, h = null;
  if (null != b) for (d in void 0 !== b.ref && (h = b.ref), void 0 !== b.key && (k2 = "" + b.key), b) J$2.call(b, d) && !L$2.hasOwnProperty(d) && (c[d] = b[d]);
  var g = arguments.length - 2;
  if (1 === g) c.children = e;
  else if (1 < g) {
    for (var f2 = Array(g), m2 = 0; m2 < g; m2++) f2[m2] = arguments[m2 + 2];
    c.children = f2;
  }
  if (a && a.defaultProps) for (d in g = a.defaultProps, g) void 0 === c[d] && (c[d] = g[d]);
  return { $$typeof: l$3, type: a, key: k2, ref: h, props: c, _owner: K$2.current };
}
function N$2(a, b) {
  return { $$typeof: l$3, type: a.type, key: b, ref: a.ref, props: a.props, _owner: a._owner };
}
function O$2(a) {
  return "object" === typeof a && null !== a && a.$$typeof === l$3;
}
function escape(a) {
  var b = { "=": "=0", ":": "=2" };
  return "$" + a.replace(/[=:]/g, function(a2) {
    return b[a2];
  });
}
var P$2 = /\/+/g;
function Q$2(a, b) {
  return "object" === typeof a && null !== a && null != a.key ? escape("" + a.key) : b.toString(36);
}
function R$2(a, b, e, d, c) {
  var k2 = typeof a;
  if ("undefined" === k2 || "boolean" === k2) a = null;
  var h = false;
  if (null === a) h = true;
  else switch (k2) {
    case "string":
    case "number":
      h = true;
      break;
    case "object":
      switch (a.$$typeof) {
        case l$3:
        case n$2:
          h = true;
      }
  }
  if (h) return h = a, c = c(h), a = "" === d ? "." + Q$2(h, 0) : d, I$2(c) ? (e = "", null != a && (e = a.replace(P$2, "$&/") + "/"), R$2(c, b, e, "", function(a2) {
    return a2;
  })) : null != c && (O$2(c) && (c = N$2(c, e + (!c.key || h && h.key === c.key ? "" : ("" + c.key).replace(P$2, "$&/") + "/") + a)), b.push(c)), 1;
  h = 0;
  d = "" === d ? "." : d + ":";
  if (I$2(a)) for (var g = 0; g < a.length; g++) {
    k2 = a[g];
    var f2 = d + Q$2(k2, g);
    h += R$2(k2, b, e, f2, c);
  }
  else if (f2 = A$2(a), "function" === typeof f2) for (a = f2.call(a), g = 0; !(k2 = a.next()).done; ) k2 = k2.value, f2 = d + Q$2(k2, g++), h += R$2(k2, b, e, f2, c);
  else if ("object" === k2) throw b = String(a), Error("Objects are not valid as a React child (found: " + ("[object Object]" === b ? "object with keys {" + Object.keys(a).join(", ") + "}" : b) + "). If you meant to render a collection of children, use an array instead.");
  return h;
}
function S$2(a, b, e) {
  if (null == a) return a;
  var d = [], c = 0;
  R$2(a, d, "", "", function(a2) {
    return b.call(e, a2, c++);
  });
  return d;
}
function T$2(a) {
  if (-1 === a._status) {
    var b = a._result;
    b = b();
    b.then(function(b2) {
      if (0 === a._status || -1 === a._status) a._status = 1, a._result = b2;
    }, function(b2) {
      if (0 === a._status || -1 === a._status) a._status = 2, a._result = b2;
    });
    -1 === a._status && (a._status = 0, a._result = b);
  }
  if (1 === a._status) return a._result.default;
  throw a._result;
}
var U$2 = { current: null }, V$2 = { transition: null }, W$2 = { ReactCurrentDispatcher: U$2, ReactCurrentBatchConfig: V$2, ReactCurrentOwner: K$2 };
function X$3() {
  throw Error("act(...) is not supported in production builds of React.");
}
react_production_min.Children = { map: S$2, forEach: function(a, b, e) {
  S$2(a, function() {
    b.apply(this, arguments);
  }, e);
}, count: function(a) {
  var b = 0;
  S$2(a, function() {
    b++;
  });
  return b;
}, toArray: function(a) {
  return S$2(a, function(a2) {
    return a2;
  }) || [];
}, only: function(a) {
  if (!O$2(a)) throw Error("React.Children.only expected to receive a single React element child.");
  return a;
} };
react_production_min.Component = E$1;
react_production_min.Fragment = p$1;
react_production_min.Profiler = r$2;
react_production_min.PureComponent = G$2;
react_production_min.StrictMode = q$3;
react_production_min.Suspense = w$2;
react_production_min.__SECRET_INTERNALS_DO_NOT_USE_OR_YOU_WILL_BE_FIRED = W$2;
react_production_min.act = X$3;
react_production_min.cloneElement = function(a, b, e) {
  if (null === a || void 0 === a) throw Error("React.cloneElement(...): The argument must be a React element, but you passed " + a + ".");
  var d = C({}, a.props), c = a.key, k2 = a.ref, h = a._owner;
  if (null != b) {
    void 0 !== b.ref && (k2 = b.ref, h = K$2.current);
    void 0 !== b.key && (c = "" + b.key);
    if (a.type && a.type.defaultProps) var g = a.type.defaultProps;
    for (f2 in b) J$2.call(b, f2) && !L$2.hasOwnProperty(f2) && (d[f2] = void 0 === b[f2] && void 0 !== g ? g[f2] : b[f2]);
  }
  var f2 = arguments.length - 2;
  if (1 === f2) d.children = e;
  else if (1 < f2) {
    g = Array(f2);
    for (var m2 = 0; m2 < f2; m2++) g[m2] = arguments[m2 + 2];
    d.children = g;
  }
  return { $$typeof: l$3, type: a.type, key: c, ref: k2, props: d, _owner: h };
};
react_production_min.createContext = function(a) {
  a = { $$typeof: u$2, _currentValue: a, _currentValue2: a, _threadCount: 0, Provider: null, Consumer: null, _defaultValue: null, _globalName: null };
  a.Provider = { $$typeof: t$2, _context: a };
  return a.Consumer = a;
};
react_production_min.createElement = M$2;
react_production_min.createFactory = function(a) {
  var b = M$2.bind(null, a);
  b.type = a;
  return b;
};
react_production_min.createRef = function() {
  return { current: null };
};
react_production_min.forwardRef = function(a) {
  return { $$typeof: v$1, render: a };
};
react_production_min.isValidElement = O$2;
react_production_min.lazy = function(a) {
  return { $$typeof: y$1, _payload: { _status: -1, _result: a }, _init: T$2 };
};
react_production_min.memo = function(a, b) {
  return { $$typeof: x$2, type: a, compare: void 0 === b ? null : b };
};
react_production_min.startTransition = function(a) {
  var b = V$2.transition;
  V$2.transition = {};
  try {
    a();
  } finally {
    V$2.transition = b;
  }
};
react_production_min.unstable_act = X$3;
react_production_min.useCallback = function(a, b) {
  return U$2.current.useCallback(a, b);
};
react_production_min.useContext = function(a) {
  return U$2.current.useContext(a);
};
react_production_min.useDebugValue = function() {
};
react_production_min.useDeferredValue = function(a) {
  return U$2.current.useDeferredValue(a);
};
react_production_min.useEffect = function(a, b) {
  return U$2.current.useEffect(a, b);
};
react_production_min.useId = function() {
  return U$2.current.useId();
};
react_production_min.useImperativeHandle = function(a, b, e) {
  return U$2.current.useImperativeHandle(a, b, e);
};
react_production_min.useInsertionEffect = function(a, b) {
  return U$2.current.useInsertionEffect(a, b);
};
react_production_min.useLayoutEffect = function(a, b) {
  return U$2.current.useLayoutEffect(a, b);
};
react_production_min.useMemo = function(a, b) {
  return U$2.current.useMemo(a, b);
};
react_production_min.useReducer = function(a, b, e) {
  return U$2.current.useReducer(a, b, e);
};
react_production_min.useRef = function(a) {
  return U$2.current.useRef(a);
};
react_production_min.useState = function(a) {
  return U$2.current.useState(a);
};
react_production_min.useSyncExternalStore = function(a, b, e) {
  return U$2.current.useSyncExternalStore(a, b, e);
};
react_production_min.useTransition = function() {
  return U$2.current.useTransition();
};
react_production_min.version = "18.3.1";
{
  react.exports = react_production_min;
}
var reactExports = react.exports;
/**
 * @license React
 * react-jsx-runtime.production.min.js
 *
 * Copyright (c) Facebook, Inc. and its affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */
var f = reactExports, k$1 = Symbol.for("react.element"), l$2 = Symbol.for("react.fragment"), m = Object.prototype.hasOwnProperty, n$1 = f.__SECRET_INTERNALS_DO_NOT_USE_OR_YOU_WILL_BE_FIRED.ReactCurrentOwner, p = { key: true, ref: true, __self: true, __source: true };
function q$2(c, a, g) {
  var b, d = {}, e = null, h = null;
  void 0 !== g && (e = "" + g);
  void 0 !== a.key && (e = "" + a.key);
  void 0 !== a.ref && (h = a.ref);
  for (b in a) m.call(a, b) && !p.hasOwnProperty(b) && (d[b] = a[b]);
  if (c && c.defaultProps) for (b in a = c.defaultProps, a) void 0 === d[b] && (d[b] = a[b]);
  return { $$typeof: k$1, type: c, key: e, ref: h, props: d, _owner: n$1.current };
}
reactJsxRuntime_production_min.Fragment = l$2;
reactJsxRuntime_production_min.jsx = q$2;
reactJsxRuntime_production_min.jsxs = q$2;
{
  jsxRuntime.exports = reactJsxRuntime_production_min;
}
var jsxRuntimeExports = jsxRuntime.exports;
var reactDomServerLegacy_node_production_min = {};
/**
 * @license React
 * react-dom-server-legacy.node.production.min.js
 *
 * Copyright (c) Facebook, Inc. and its affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */
var ea$1 = reactExports, fa$1 = require$$1, n = Object.prototype.hasOwnProperty, ha$1 = /^[:A-Z_a-z\u00C0-\u00D6\u00D8-\u00F6\u00F8-\u02FF\u0370-\u037D\u037F-\u1FFF\u200C-\u200D\u2070-\u218F\u2C00-\u2FEF\u3001-\uD7FF\uF900-\uFDCF\uFDF0-\uFFFD][:A-Z_a-z\u00C0-\u00D6\u00D8-\u00F6\u00F8-\u02FF\u0370-\u037D\u037F-\u1FFF\u200C-\u200D\u2070-\u218F\u2C00-\u2FEF\u3001-\uD7FF\uF900-\uFDCF\uFDF0-\uFFFD\-.0-9\u00B7\u0300-\u036F\u203F-\u2040]*$/, ia$1 = {}, ja$1 = {};
function ka$1(a) {
  if (n.call(ja$1, a)) return true;
  if (n.call(ia$1, a)) return false;
  if (ha$1.test(a)) return ja$1[a] = true;
  ia$1[a] = true;
  return false;
}
function q$1(a, b, c, d, f2, e, g) {
  this.acceptsBooleans = 2 === b || 3 === b || 4 === b;
  this.attributeName = d;
  this.attributeNamespace = f2;
  this.mustUseProperty = c;
  this.propertyName = a;
  this.type = b;
  this.sanitizeURL = e;
  this.removeEmptyString = g;
}
var r$1 = {};
"children dangerouslySetInnerHTML defaultValue defaultChecked innerHTML suppressContentEditableWarning suppressHydrationWarning style".split(" ").forEach(function(a) {
  r$1[a] = new q$1(a, 0, false, a, null, false, false);
});
[["acceptCharset", "accept-charset"], ["className", "class"], ["htmlFor", "for"], ["httpEquiv", "http-equiv"]].forEach(function(a) {
  var b = a[0];
  r$1[b] = new q$1(b, 1, false, a[1], null, false, false);
});
["contentEditable", "draggable", "spellCheck", "value"].forEach(function(a) {
  r$1[a] = new q$1(a, 2, false, a.toLowerCase(), null, false, false);
});
["autoReverse", "externalResourcesRequired", "focusable", "preserveAlpha"].forEach(function(a) {
  r$1[a] = new q$1(a, 2, false, a, null, false, false);
});
"allowFullScreen async autoFocus autoPlay controls default defer disabled disablePictureInPicture disableRemotePlayback formNoValidate hidden loop noModule noValidate open playsInline readOnly required reversed scoped seamless itemScope".split(" ").forEach(function(a) {
  r$1[a] = new q$1(a, 3, false, a.toLowerCase(), null, false, false);
});
["checked", "multiple", "muted", "selected"].forEach(function(a) {
  r$1[a] = new q$1(a, 3, true, a, null, false, false);
});
["capture", "download"].forEach(function(a) {
  r$1[a] = new q$1(a, 4, false, a, null, false, false);
});
["cols", "rows", "size", "span"].forEach(function(a) {
  r$1[a] = new q$1(a, 6, false, a, null, false, false);
});
["rowSpan", "start"].forEach(function(a) {
  r$1[a] = new q$1(a, 5, false, a.toLowerCase(), null, false, false);
});
var la$1 = /[\-:]([a-z])/g;
function ma$1(a) {
  return a[1].toUpperCase();
}
"accent-height alignment-baseline arabic-form baseline-shift cap-height clip-path clip-rule color-interpolation color-interpolation-filters color-profile color-rendering dominant-baseline enable-background fill-opacity fill-rule flood-color flood-opacity font-family font-size font-size-adjust font-stretch font-style font-variant font-weight glyph-name glyph-orientation-horizontal glyph-orientation-vertical horiz-adv-x horiz-origin-x image-rendering letter-spacing lighting-color marker-end marker-mid marker-start overline-position overline-thickness paint-order panose-1 pointer-events rendering-intent shape-rendering stop-color stop-opacity strikethrough-position strikethrough-thickness stroke-dasharray stroke-dashoffset stroke-linecap stroke-linejoin stroke-miterlimit stroke-opacity stroke-width text-anchor text-decoration text-rendering underline-position underline-thickness unicode-bidi unicode-range units-per-em v-alphabetic v-hanging v-ideographic v-mathematical vector-effect vert-adv-y vert-origin-x vert-origin-y word-spacing writing-mode xmlns:xlink x-height".split(" ").forEach(function(a) {
  var b = a.replace(
    la$1,
    ma$1
  );
  r$1[b] = new q$1(b, 1, false, a, null, false, false);
});
"xlink:actuate xlink:arcrole xlink:role xlink:show xlink:title xlink:type".split(" ").forEach(function(a) {
  var b = a.replace(la$1, ma$1);
  r$1[b] = new q$1(b, 1, false, a, "http://www.w3.org/1999/xlink", false, false);
});
["xml:base", "xml:lang", "xml:space"].forEach(function(a) {
  var b = a.replace(la$1, ma$1);
  r$1[b] = new q$1(b, 1, false, a, "http://www.w3.org/XML/1998/namespace", false, false);
});
["tabIndex", "crossOrigin"].forEach(function(a) {
  r$1[a] = new q$1(a, 1, false, a.toLowerCase(), null, false, false);
});
r$1.xlinkHref = new q$1("xlinkHref", 1, false, "xlink:href", "http://www.w3.org/1999/xlink", true, false);
["src", "href", "action", "formAction"].forEach(function(a) {
  r$1[a] = new q$1(a, 1, false, a.toLowerCase(), null, true, true);
});
var t$1 = {
  animationIterationCount: true,
  aspectRatio: true,
  borderImageOutset: true,
  borderImageSlice: true,
  borderImageWidth: true,
  boxFlex: true,
  boxFlexGroup: true,
  boxOrdinalGroup: true,
  columnCount: true,
  columns: true,
  flex: true,
  flexGrow: true,
  flexPositive: true,
  flexShrink: true,
  flexNegative: true,
  flexOrder: true,
  gridArea: true,
  gridRow: true,
  gridRowEnd: true,
  gridRowSpan: true,
  gridRowStart: true,
  gridColumn: true,
  gridColumnEnd: true,
  gridColumnSpan: true,
  gridColumnStart: true,
  fontWeight: true,
  lineClamp: true,
  lineHeight: true,
  opacity: true,
  order: true,
  orphans: true,
  tabSize: true,
  widows: true,
  zIndex: true,
  zoom: true,
  fillOpacity: true,
  floodOpacity: true,
  stopOpacity: true,
  strokeDasharray: true,
  strokeDashoffset: true,
  strokeMiterlimit: true,
  strokeOpacity: true,
  strokeWidth: true
}, na = ["Webkit", "ms", "Moz", "O"];
Object.keys(t$1).forEach(function(a) {
  na.forEach(function(b) {
    b = b + a.charAt(0).toUpperCase() + a.substring(1);
    t$1[b] = t$1[a];
  });
});
var oa = /["'&<>]/;
function u$1(a) {
  if ("boolean" === typeof a || "number" === typeof a) return "" + a;
  a = "" + a;
  var b = oa.exec(a);
  if (b) {
    var c = "", d, f2 = 0;
    for (d = b.index; d < a.length; d++) {
      switch (a.charCodeAt(d)) {
        case 34:
          b = "&quot;";
          break;
        case 38:
          b = "&amp;";
          break;
        case 39:
          b = "&#x27;";
          break;
        case 60:
          b = "&lt;";
          break;
        case 62:
          b = "&gt;";
          break;
        default:
          continue;
      }
      f2 !== d && (c += a.substring(f2, d));
      f2 = d + 1;
      c += b;
    }
    a = f2 !== d ? c + a.substring(f2, d) : c;
  }
  return a;
}
var pa$1 = /([A-Z])/g, qa$1 = /^ms-/, ra$1 = Array.isArray;
function v(a, b) {
  return { insertionMode: a, selectedValue: b };
}
function sa$1(a, b, c) {
  switch (b) {
    case "select":
      return v(1, null != c.value ? c.value : c.defaultValue);
    case "svg":
      return v(2, null);
    case "math":
      return v(3, null);
    case "foreignObject":
      return v(1, null);
    case "table":
      return v(4, null);
    case "thead":
    case "tbody":
    case "tfoot":
      return v(5, null);
    case "colgroup":
      return v(7, null);
    case "tr":
      return v(6, null);
  }
  return 4 <= a.insertionMode || 0 === a.insertionMode ? v(1, null) : a;
}
var ta$1 = /* @__PURE__ */ new Map();
function ua$1(a, b, c) {
  if ("object" !== typeof c) throw Error("The `style` prop expects a mapping from style properties to values, not a string. For example, style={{marginRight: spacing + 'em'}} when using JSX.");
  b = true;
  for (var d in c) if (n.call(c, d)) {
    var f2 = c[d];
    if (null != f2 && "boolean" !== typeof f2 && "" !== f2) {
      if (0 === d.indexOf("--")) {
        var e = u$1(d);
        f2 = u$1(("" + f2).trim());
      } else {
        e = d;
        var g = ta$1.get(e);
        void 0 !== g ? e = g : (g = u$1(e.replace(pa$1, "-$1").toLowerCase().replace(qa$1, "-ms-")), ta$1.set(e, g), e = g);
        f2 = "number" === typeof f2 ? 0 === f2 || n.call(
          t$1,
          d
        ) ? "" + f2 : f2 + "px" : u$1(("" + f2).trim());
      }
      b ? (b = false, a.push(' style="', e, ":", f2)) : a.push(";", e, ":", f2);
    }
  }
  b || a.push('"');
}
function w$1(a, b, c, d) {
  switch (c) {
    case "style":
      ua$1(a, b, d);
      return;
    case "defaultValue":
    case "defaultChecked":
    case "innerHTML":
    case "suppressContentEditableWarning":
    case "suppressHydrationWarning":
      return;
  }
  if (!(2 < c.length) || "o" !== c[0] && "O" !== c[0] || "n" !== c[1] && "N" !== c[1]) {
    if (b = r$1.hasOwnProperty(c) ? r$1[c] : null, null !== b) {
      switch (typeof d) {
        case "function":
        case "symbol":
          return;
        case "boolean":
          if (!b.acceptsBooleans) return;
      }
      c = b.attributeName;
      switch (b.type) {
        case 3:
          d && a.push(" ", c, '=""');
          break;
        case 4:
          true === d ? a.push(" ", c, '=""') : false !== d && a.push(" ", c, '="', u$1(d), '"');
          break;
        case 5:
          isNaN(d) || a.push(" ", c, '="', u$1(d), '"');
          break;
        case 6:
          !isNaN(d) && 1 <= d && a.push(" ", c, '="', u$1(d), '"');
          break;
        default:
          b.sanitizeURL && (d = "" + d), a.push(" ", c, '="', u$1(d), '"');
      }
    } else if (ka$1(c)) {
      switch (typeof d) {
        case "function":
        case "symbol":
          return;
        case "boolean":
          if (b = c.toLowerCase().slice(0, 5), "data-" !== b && "aria-" !== b) return;
      }
      a.push(" ", c, '="', u$1(d), '"');
    }
  }
}
function x$1(a, b, c) {
  if (null != b) {
    if (null != c) throw Error("Can only set one of `children` or `props.dangerouslySetInnerHTML`.");
    if ("object" !== typeof b || !("__html" in b)) throw Error("`props.dangerouslySetInnerHTML` must be in the form `{__html: ...}`. Please visit https://reactjs.org/link/dangerously-set-inner-html for more information.");
    b = b.__html;
    null !== b && void 0 !== b && a.push("" + b);
  }
}
function va$1(a) {
  var b = "";
  ea$1.Children.forEach(a, function(a2) {
    null != a2 && (b += a2);
  });
  return b;
}
function wa$1(a, b, c, d) {
  a.push(z$1(c));
  var f2 = c = null, e;
  for (e in b) if (n.call(b, e)) {
    var g = b[e];
    if (null != g) switch (e) {
      case "children":
        c = g;
        break;
      case "dangerouslySetInnerHTML":
        f2 = g;
        break;
      default:
        w$1(a, d, e, g);
    }
  }
  a.push(">");
  x$1(a, f2, c);
  return "string" === typeof c ? (a.push(u$1(c)), null) : c;
}
var xa$1 = /^[a-zA-Z][a-zA-Z:_\.\-\d]*$/, ya$1 = /* @__PURE__ */ new Map();
function z$1(a) {
  var b = ya$1.get(a);
  if (void 0 === b) {
    if (!xa$1.test(a)) throw Error("Invalid tag: " + a);
    b = "<" + a;
    ya$1.set(a, b);
  }
  return b;
}
function za$1(a, b, c, d, f2) {
  switch (b) {
    case "select":
      a.push(z$1("select"));
      var e = null, g = null;
      for (l2 in c) if (n.call(c, l2)) {
        var h = c[l2];
        if (null != h) switch (l2) {
          case "children":
            e = h;
            break;
          case "dangerouslySetInnerHTML":
            g = h;
            break;
          case "defaultValue":
          case "value":
            break;
          default:
            w$1(a, d, l2, h);
        }
      }
      a.push(">");
      x$1(a, g, e);
      return e;
    case "option":
      g = f2.selectedValue;
      a.push(z$1("option"));
      var k2 = h = null, m2 = null;
      var l2 = null;
      for (e in c) if (n.call(c, e)) {
        var p2 = c[e];
        if (null != p2) switch (e) {
          case "children":
            h = p2;
            break;
          case "selected":
            m2 = p2;
            break;
          case "dangerouslySetInnerHTML":
            l2 = p2;
            break;
          case "value":
            k2 = p2;
          default:
            w$1(a, d, e, p2);
        }
      }
      if (null != g) if (c = null !== k2 ? "" + k2 : va$1(h), ra$1(g)) for (d = 0; d < g.length; d++) {
        if ("" + g[d] === c) {
          a.push(' selected=""');
          break;
        }
      }
      else "" + g === c && a.push(' selected=""');
      else m2 && a.push(' selected=""');
      a.push(">");
      x$1(a, l2, h);
      return h;
    case "textarea":
      a.push(z$1("textarea"));
      l2 = g = e = null;
      for (h in c) if (n.call(c, h) && (k2 = c[h], null != k2)) switch (h) {
        case "children":
          l2 = k2;
          break;
        case "value":
          e = k2;
          break;
        case "defaultValue":
          g = k2;
          break;
        case "dangerouslySetInnerHTML":
          throw Error("`dangerouslySetInnerHTML` does not make sense on <textarea>.");
        default:
          w$1(a, d, h, k2);
      }
      null === e && null !== g && (e = g);
      a.push(">");
      if (null != l2) {
        if (null != e) throw Error("If you supply `defaultValue` on a <textarea>, do not pass children.");
        if (ra$1(l2) && 1 < l2.length) throw Error("<textarea> can only have at most one child.");
        e = "" + l2;
      }
      "string" === typeof e && "\n" === e[0] && a.push("\n");
      null !== e && a.push(u$1("" + e));
      return null;
    case "input":
      a.push(z$1("input"));
      k2 = l2 = h = e = null;
      for (g in c) if (n.call(c, g) && (m2 = c[g], null != m2)) switch (g) {
        case "children":
        case "dangerouslySetInnerHTML":
          throw Error("input is a self-closing tag and must neither have `children` nor use `dangerouslySetInnerHTML`.");
        case "defaultChecked":
          k2 = m2;
          break;
        case "defaultValue":
          h = m2;
          break;
        case "checked":
          l2 = m2;
          break;
        case "value":
          e = m2;
          break;
        default:
          w$1(a, d, g, m2);
      }
      null !== l2 ? w$1(a, d, "checked", l2) : null !== k2 && w$1(a, d, "checked", k2);
      null !== e ? w$1(a, d, "value", e) : null !== h && w$1(a, d, "value", h);
      a.push("/>");
      return null;
    case "menuitem":
      a.push(z$1("menuitem"));
      for (var B2 in c) if (n.call(c, B2) && (e = c[B2], null != e)) switch (B2) {
        case "children":
        case "dangerouslySetInnerHTML":
          throw Error("menuitems cannot have `children` nor `dangerouslySetInnerHTML`.");
        default:
          w$1(
            a,
            d,
            B2,
            e
          );
      }
      a.push(">");
      return null;
    case "title":
      a.push(z$1("title"));
      e = null;
      for (p2 in c) if (n.call(c, p2) && (g = c[p2], null != g)) switch (p2) {
        case "children":
          e = g;
          break;
        case "dangerouslySetInnerHTML":
          throw Error("`dangerouslySetInnerHTML` does not make sense on <title>.");
        default:
          w$1(a, d, p2, g);
      }
      a.push(">");
      return e;
    case "listing":
    case "pre":
      a.push(z$1(b));
      g = e = null;
      for (k2 in c) if (n.call(c, k2) && (h = c[k2], null != h)) switch (k2) {
        case "children":
          e = h;
          break;
        case "dangerouslySetInnerHTML":
          g = h;
          break;
        default:
          w$1(a, d, k2, h);
      }
      a.push(">");
      if (null != g) {
        if (null != e) throw Error("Can only set one of `children` or `props.dangerouslySetInnerHTML`.");
        if ("object" !== typeof g || !("__html" in g)) throw Error("`props.dangerouslySetInnerHTML` must be in the form `{__html: ...}`. Please visit https://reactjs.org/link/dangerously-set-inner-html for more information.");
        c = g.__html;
        null !== c && void 0 !== c && ("string" === typeof c && 0 < c.length && "\n" === c[0] ? a.push("\n", c) : a.push("" + c));
      }
      "string" === typeof e && "\n" === e[0] && a.push("\n");
      return e;
    case "area":
    case "base":
    case "br":
    case "col":
    case "embed":
    case "hr":
    case "img":
    case "keygen":
    case "link":
    case "meta":
    case "param":
    case "source":
    case "track":
    case "wbr":
      a.push(z$1(b));
      for (var C2 in c) if (n.call(c, C2) && (e = c[C2], null != e)) switch (C2) {
        case "children":
        case "dangerouslySetInnerHTML":
          throw Error(b + " is a self-closing tag and must neither have `children` nor use `dangerouslySetInnerHTML`.");
        default:
          w$1(a, d, C2, e);
      }
      a.push("/>");
      return null;
    case "annotation-xml":
    case "color-profile":
    case "font-face":
    case "font-face-src":
    case "font-face-uri":
    case "font-face-format":
    case "font-face-name":
    case "missing-glyph":
      return wa$1(a, c, b, d);
    case "html":
      return 0 === f2.insertionMode && a.push("<!DOCTYPE html>"), wa$1(a, c, b, d);
    default:
      if (-1 === b.indexOf("-") && "string" !== typeof c.is) return wa$1(a, c, b, d);
      a.push(z$1(b));
      g = e = null;
      for (m2 in c) if (n.call(c, m2) && (h = c[m2], null != h)) switch (m2) {
        case "children":
          e = h;
          break;
        case "dangerouslySetInnerHTML":
          g = h;
          break;
        case "style":
          ua$1(a, d, h);
          break;
        case "suppressContentEditableWarning":
        case "suppressHydrationWarning":
          break;
        default:
          ka$1(m2) && "function" !== typeof h && "symbol" !== typeof h && a.push(" ", m2, '="', u$1(h), '"');
      }
      a.push(">");
      x$1(a, g, e);
      return e;
  }
}
function Aa$1(a, b, c) {
  a.push('<!--$?--><template id="');
  if (null === c) throw Error("An ID must have been assigned before we can complete the boundary.");
  a.push(c);
  return a.push('"></template>');
}
function Ba$1(a, b, c, d) {
  switch (c.insertionMode) {
    case 0:
    case 1:
      return a.push('<div hidden id="'), a.push(b.segmentPrefix), b = d.toString(16), a.push(b), a.push('">');
    case 2:
      return a.push('<svg aria-hidden="true" style="display:none" id="'), a.push(b.segmentPrefix), b = d.toString(16), a.push(b), a.push('">');
    case 3:
      return a.push('<math aria-hidden="true" style="display:none" id="'), a.push(b.segmentPrefix), b = d.toString(16), a.push(b), a.push('">');
    case 4:
      return a.push('<table hidden id="'), a.push(b.segmentPrefix), b = d.toString(16), a.push(b), a.push('">');
    case 5:
      return a.push('<table hidden><tbody id="'), a.push(b.segmentPrefix), b = d.toString(16), a.push(b), a.push('">');
    case 6:
      return a.push('<table hidden><tr id="'), a.push(b.segmentPrefix), b = d.toString(16), a.push(b), a.push('">');
    case 7:
      return a.push('<table hidden><colgroup id="'), a.push(b.segmentPrefix), b = d.toString(16), a.push(b), a.push('">');
    default:
      throw Error("Unknown insertion mode. This is a bug in React.");
  }
}
function Ca$1(a, b) {
  switch (b.insertionMode) {
    case 0:
    case 1:
      return a.push("</div>");
    case 2:
      return a.push("</svg>");
    case 3:
      return a.push("</math>");
    case 4:
      return a.push("</table>");
    case 5:
      return a.push("</tbody></table>");
    case 6:
      return a.push("</tr></table>");
    case 7:
      return a.push("</colgroup></table>");
    default:
      throw Error("Unknown insertion mode. This is a bug in React.");
  }
}
var Da$1 = /[<\u2028\u2029]/g;
function Ea$1(a) {
  return JSON.stringify(a).replace(Da$1, function(a2) {
    switch (a2) {
      case "<":
        return "\\u003c";
      case "\u2028":
        return "\\u2028";
      case "\u2029":
        return "\\u2029";
      default:
        throw Error("escapeJSStringsForInstructionScripts encountered a match it does not know how to replace. this means the match regex and the replacement characters are no longer in sync. This is a bug in React");
    }
  });
}
function Fa$1(a, b) {
  b = void 0 === b ? "" : b;
  return { bootstrapChunks: [], startInlineScript: "<script>", placeholderPrefix: b + "P:", segmentPrefix: b + "S:", boundaryPrefix: b + "B:", idPrefix: b, nextSuspenseID: 0, sentCompleteSegmentFunction: false, sentCompleteBoundaryFunction: false, sentClientRenderFunction: false, generateStaticMarkup: a };
}
function Ga$1() {
  return { insertionMode: 1, selectedValue: null };
}
function Ha$1(a, b, c, d) {
  if (c.generateStaticMarkup) return a.push(u$1(b)), false;
  "" === b ? a = d : (d && a.push("<!-- -->"), a.push(u$1(b)), a = true);
  return a;
}
var A$1 = Object.assign, Ia$1 = Symbol.for("react.element"), Ja$1 = Symbol.for("react.portal"), Ka$1 = Symbol.for("react.fragment"), La$1 = Symbol.for("react.strict_mode"), Ma$1 = Symbol.for("react.profiler"), Na$1 = Symbol.for("react.provider"), Oa$1 = Symbol.for("react.context"), Pa$1 = Symbol.for("react.forward_ref"), Qa$1 = Symbol.for("react.suspense"), Ra$1 = Symbol.for("react.suspense_list"), Sa$1 = Symbol.for("react.memo"), Ta$1 = Symbol.for("react.lazy"), Ua$1 = Symbol.for("react.scope"), Va$1 = Symbol.for("react.debug_trace_mode"), Wa$1 = Symbol.for("react.legacy_hidden"), Xa$1 = Symbol.for("react.default_value"), Ya$1 = Symbol.iterator;
function Za$1(a) {
  if (null == a) return null;
  if ("function" === typeof a) return a.displayName || a.name || null;
  if ("string" === typeof a) return a;
  switch (a) {
    case Ka$1:
      return "Fragment";
    case Ja$1:
      return "Portal";
    case Ma$1:
      return "Profiler";
    case La$1:
      return "StrictMode";
    case Qa$1:
      return "Suspense";
    case Ra$1:
      return "SuspenseList";
  }
  if ("object" === typeof a) switch (a.$$typeof) {
    case Oa$1:
      return (a.displayName || "Context") + ".Consumer";
    case Na$1:
      return (a._context.displayName || "Context") + ".Provider";
    case Pa$1:
      var b = a.render;
      a = a.displayName;
      a || (a = b.displayName || b.name || "", a = "" !== a ? "ForwardRef(" + a + ")" : "ForwardRef");
      return a;
    case Sa$1:
      return b = a.displayName || null, null !== b ? b : Za$1(a.type) || "Memo";
    case Ta$1:
      b = a._payload;
      a = a._init;
      try {
        return Za$1(a(b));
      } catch (c) {
      }
  }
  return null;
}
var $a$1 = {};
function ab$1(a, b) {
  a = a.contextTypes;
  if (!a) return $a$1;
  var c = {}, d;
  for (d in a) c[d] = b[d];
  return c;
}
var D = null;
function E(a, b) {
  if (a !== b) {
    a.context._currentValue2 = a.parentValue;
    a = a.parent;
    var c = b.parent;
    if (null === a) {
      if (null !== c) throw Error("The stacks must reach the root at the same time. This is a bug in React.");
    } else {
      if (null === c) throw Error("The stacks must reach the root at the same time. This is a bug in React.");
      E(a, c);
    }
    b.context._currentValue2 = b.value;
  }
}
function bb$1(a) {
  a.context._currentValue2 = a.parentValue;
  a = a.parent;
  null !== a && bb$1(a);
}
function cb$1(a) {
  var b = a.parent;
  null !== b && cb$1(b);
  a.context._currentValue2 = a.value;
}
function db$1(a, b) {
  a.context._currentValue2 = a.parentValue;
  a = a.parent;
  if (null === a) throw Error("The depth must equal at least at zero before reaching the root. This is a bug in React.");
  a.depth === b.depth ? E(a, b) : db$1(a, b);
}
function eb$1(a, b) {
  var c = b.parent;
  if (null === c) throw Error("The depth must equal at least at zero before reaching the root. This is a bug in React.");
  a.depth === c.depth ? E(a, c) : eb$1(a, c);
  b.context._currentValue2 = b.value;
}
function F$1(a) {
  var b = D;
  b !== a && (null === b ? cb$1(a) : null === a ? bb$1(b) : b.depth === a.depth ? E(b, a) : b.depth > a.depth ? db$1(b, a) : eb$1(b, a), D = a);
}
var fb$1 = { isMounted: function() {
  return false;
}, enqueueSetState: function(a, b) {
  a = a._reactInternals;
  null !== a.queue && a.queue.push(b);
}, enqueueReplaceState: function(a, b) {
  a = a._reactInternals;
  a.replace = true;
  a.queue = [b];
}, enqueueForceUpdate: function() {
} };
function gb$1(a, b, c, d) {
  var f2 = void 0 !== a.state ? a.state : null;
  a.updater = fb$1;
  a.props = c;
  a.state = f2;
  var e = { queue: [], replace: false };
  a._reactInternals = e;
  var g = b.contextType;
  a.context = "object" === typeof g && null !== g ? g._currentValue2 : d;
  g = b.getDerivedStateFromProps;
  "function" === typeof g && (g = g(c, f2), f2 = null === g || void 0 === g ? f2 : A$1({}, f2, g), a.state = f2);
  if ("function" !== typeof b.getDerivedStateFromProps && "function" !== typeof a.getSnapshotBeforeUpdate && ("function" === typeof a.UNSAFE_componentWillMount || "function" === typeof a.componentWillMount)) if (b = a.state, "function" === typeof a.componentWillMount && a.componentWillMount(), "function" === typeof a.UNSAFE_componentWillMount && a.UNSAFE_componentWillMount(), b !== a.state && fb$1.enqueueReplaceState(a, a.state, null), null !== e.queue && 0 < e.queue.length) if (b = e.queue, g = e.replace, e.queue = null, e.replace = false, g && 1 === b.length) a.state = b[0];
  else {
    e = g ? b[0] : a.state;
    f2 = true;
    for (g = g ? 1 : 0; g < b.length; g++) {
      var h = b[g];
      h = "function" === typeof h ? h.call(a, e, c, d) : h;
      null != h && (f2 ? (f2 = false, e = A$1({}, e, h)) : A$1(e, h));
    }
    a.state = e;
  }
  else e.queue = null;
}
var hb$1 = { id: 1, overflow: "" };
function ib$1(a, b, c) {
  var d = a.id;
  a = a.overflow;
  var f2 = 32 - G$1(d) - 1;
  d &= ~(1 << f2);
  c += 1;
  var e = 32 - G$1(b) + f2;
  if (30 < e) {
    var g = f2 - f2 % 5;
    e = (d & (1 << g) - 1).toString(32);
    d >>= g;
    f2 -= g;
    return { id: 1 << 32 - G$1(b) + f2 | c << f2 | d, overflow: e + a };
  }
  return { id: 1 << e | c << f2 | d, overflow: a };
}
var G$1 = Math.clz32 ? Math.clz32 : jb$1, kb$1 = Math.log, lb$1 = Math.LN2;
function jb$1(a) {
  a >>>= 0;
  return 0 === a ? 32 : 31 - (kb$1(a) / lb$1 | 0) | 0;
}
function mb$1(a, b) {
  return a === b && (0 !== a || 1 / a === 1 / b) || a !== a && b !== b;
}
var nb$1 = "function" === typeof Object.is ? Object.is : mb$1, H$1 = null, ob$1 = null, I$1 = null, J$1 = null, K$1 = false, L$1 = false, M$1 = 0, N$1 = null, O$1 = 0;
function P$1() {
  if (null === H$1) throw Error("Invalid hook call. Hooks can only be called inside of the body of a function component. This could happen for one of the following reasons:\n1. You might have mismatching versions of React and the renderer (such as React DOM)\n2. You might be breaking the Rules of Hooks\n3. You might have more than one copy of React in the same app\nSee https://reactjs.org/link/invalid-hook-call for tips about how to debug and fix this problem.");
  return H$1;
}
function rb$1() {
  if (0 < O$1) throw Error("Rendered more hooks than during the previous render");
  return { memoizedState: null, queue: null, next: null };
}
function sb$1() {
  null === J$1 ? null === I$1 ? (K$1 = false, I$1 = J$1 = rb$1()) : (K$1 = true, J$1 = I$1) : null === J$1.next ? (K$1 = false, J$1 = J$1.next = rb$1()) : (K$1 = true, J$1 = J$1.next);
  return J$1;
}
function tb$1() {
  ob$1 = H$1 = null;
  L$1 = false;
  I$1 = null;
  O$1 = 0;
  J$1 = N$1 = null;
}
function ub$1(a, b) {
  return "function" === typeof b ? b(a) : b;
}
function vb$1(a, b, c) {
  H$1 = P$1();
  J$1 = sb$1();
  if (K$1) {
    var d = J$1.queue;
    b = d.dispatch;
    if (null !== N$1 && (c = N$1.get(d), void 0 !== c)) {
      N$1.delete(d);
      d = J$1.memoizedState;
      do
        d = a(d, c.action), c = c.next;
      while (null !== c);
      J$1.memoizedState = d;
      return [d, b];
    }
    return [J$1.memoizedState, b];
  }
  a = a === ub$1 ? "function" === typeof b ? b() : b : void 0 !== c ? c(b) : b;
  J$1.memoizedState = a;
  a = J$1.queue = { last: null, dispatch: null };
  a = a.dispatch = wb$1.bind(null, H$1, a);
  return [J$1.memoizedState, a];
}
function xb$1(a, b) {
  H$1 = P$1();
  J$1 = sb$1();
  b = void 0 === b ? null : b;
  if (null !== J$1) {
    var c = J$1.memoizedState;
    if (null !== c && null !== b) {
      var d = c[1];
      a: if (null === d) d = false;
      else {
        for (var f2 = 0; f2 < d.length && f2 < b.length; f2++) if (!nb$1(b[f2], d[f2])) {
          d = false;
          break a;
        }
        d = true;
      }
      if (d) return c[0];
    }
  }
  a = a();
  J$1.memoizedState = [a, b];
  return a;
}
function wb$1(a, b, c) {
  if (25 <= O$1) throw Error("Too many re-renders. React limits the number of renders to prevent an infinite loop.");
  if (a === H$1) if (L$1 = true, a = { action: c, next: null }, null === N$1 && (N$1 = /* @__PURE__ */ new Map()), c = N$1.get(b), void 0 === c) N$1.set(b, a);
  else {
    for (b = c; null !== b.next; ) b = b.next;
    b.next = a;
  }
}
function yb$1() {
  throw Error("startTransition cannot be called during server rendering.");
}
function Q$1() {
}
var zb$1 = { readContext: function(a) {
  return a._currentValue2;
}, useContext: function(a) {
  P$1();
  return a._currentValue2;
}, useMemo: xb$1, useReducer: vb$1, useRef: function(a) {
  H$1 = P$1();
  J$1 = sb$1();
  var b = J$1.memoizedState;
  return null === b ? (a = { current: a }, J$1.memoizedState = a) : b;
}, useState: function(a) {
  return vb$1(ub$1, a);
}, useInsertionEffect: Q$1, useLayoutEffect: function() {
}, useCallback: function(a, b) {
  return xb$1(function() {
    return a;
  }, b);
}, useImperativeHandle: Q$1, useEffect: Q$1, useDebugValue: Q$1, useDeferredValue: function(a) {
  P$1();
  return a;
}, useTransition: function() {
  P$1();
  return [false, yb$1];
}, useId: function() {
  var a = ob$1.treeContext;
  var b = a.overflow;
  a = a.id;
  a = (a & ~(1 << 32 - G$1(a) - 1)).toString(32) + b;
  var c = R$1;
  if (null === c) throw Error("Invalid hook call. Hooks can only be called inside of the body of a function component.");
  b = M$1++;
  a = ":" + c.idPrefix + "R" + a;
  0 < b && (a += "H" + b.toString(32));
  return a + ":";
}, useMutableSource: function(a, b) {
  P$1();
  return b(a._source);
}, useSyncExternalStore: function(a, b, c) {
  if (void 0 === c) throw Error("Missing getServerSnapshot, which is required for server-rendered content. Will revert to client rendering.");
  return c();
} }, R$1 = null, Ab$1 = ea$1.__SECRET_INTERNALS_DO_NOT_USE_OR_YOU_WILL_BE_FIRED.ReactCurrentDispatcher;
function Bb$1(a) {
  console.error(a);
  return null;
}
function S$1() {
}
function Cb$1(a, b, c, d, f2, e, g, h, k2) {
  var m2 = [], l2 = /* @__PURE__ */ new Set();
  b = { destination: null, responseState: b, progressiveChunkSize: void 0 === d ? 12800 : d, status: 0, fatalError: null, nextSegmentId: 0, allPendingTasks: 0, pendingRootTasks: 0, completedRootSegment: null, abortableTasks: l2, pingedTasks: m2, clientRenderedBoundaries: [], completedBoundaries: [], partialBoundaries: [], onError: void 0 === f2 ? Bb$1 : f2, onAllReady: void 0 === e ? S$1 : e, onShellReady: void 0 === g ? S$1 : g, onShellError: S$1, onFatalError: S$1 };
  c = T$1(b, 0, null, c, false, false);
  c.parentFlushed = true;
  a = Db$1(b, a, null, c, l2, $a$1, null, hb$1);
  m2.push(a);
  return b;
}
function Db$1(a, b, c, d, f2, e, g, h) {
  a.allPendingTasks++;
  null === c ? a.pendingRootTasks++ : c.pendingTasks++;
  var k2 = { node: b, ping: function() {
    var b2 = a.pingedTasks;
    b2.push(k2);
    1 === b2.length && Eb(a);
  }, blockedBoundary: c, blockedSegment: d, abortSet: f2, legacyContext: e, context: g, treeContext: h };
  f2.add(k2);
  return k2;
}
function T$1(a, b, c, d, f2, e) {
  return { status: 0, id: -1, index: b, parentFlushed: false, chunks: [], children: [], formatContext: d, boundary: c, lastPushedText: f2, textEmbedded: e };
}
function U$1(a, b) {
  a = a.onError(b);
  if (null != a && "string" !== typeof a) throw Error('onError returned something with a type other than "string". onError should return a string and may return null or undefined but must not return anything else. It received something of type "' + typeof a + '" instead');
  return a;
}
function V$1(a, b) {
  var c = a.onShellError;
  c(b);
  c = a.onFatalError;
  c(b);
  null !== a.destination ? (a.status = 2, a.destination.destroy(b)) : (a.status = 1, a.fatalError = b);
}
function Fb$1(a, b, c, d, f2) {
  H$1 = {};
  ob$1 = b;
  M$1 = 0;
  for (a = c(d, f2); L$1; ) L$1 = false, M$1 = 0, O$1 += 1, J$1 = null, a = c(d, f2);
  tb$1();
  return a;
}
function Gb$1(a, b, c, d) {
  var f2 = c.render(), e = d.childContextTypes;
  if (null !== e && void 0 !== e) {
    var g = b.legacyContext;
    if ("function" !== typeof c.getChildContext) d = g;
    else {
      c = c.getChildContext();
      for (var h in c) if (!(h in e)) throw Error((Za$1(d) || "Unknown") + '.getChildContext(): key "' + h + '" is not defined in childContextTypes.');
      d = A$1({}, g, c);
    }
    b.legacyContext = d;
    W$1(a, b, f2);
    b.legacyContext = g;
  } else W$1(a, b, f2);
}
function Hb$1(a, b) {
  if (a && a.defaultProps) {
    b = A$1({}, b);
    a = a.defaultProps;
    for (var c in a) void 0 === b[c] && (b[c] = a[c]);
    return b;
  }
  return b;
}
function Ib$1(a, b, c, d, f2) {
  if ("function" === typeof c) if (c.prototype && c.prototype.isReactComponent) {
    f2 = ab$1(c, b.legacyContext);
    var e = c.contextType;
    e = new c(d, "object" === typeof e && null !== e ? e._currentValue2 : f2);
    gb$1(e, c, d, f2);
    Gb$1(a, b, e, c);
  } else {
    e = ab$1(c, b.legacyContext);
    f2 = Fb$1(a, b, c, d, e);
    var g = 0 !== M$1;
    if ("object" === typeof f2 && null !== f2 && "function" === typeof f2.render && void 0 === f2.$$typeof) gb$1(f2, c, d, e), Gb$1(a, b, f2, c);
    else if (g) {
      d = b.treeContext;
      b.treeContext = ib$1(d, 1, 0);
      try {
        W$1(a, b, f2);
      } finally {
        b.treeContext = d;
      }
    } else W$1(a, b, f2);
  }
  else if ("string" === typeof c) {
    f2 = b.blockedSegment;
    e = za$1(f2.chunks, c, d, a.responseState, f2.formatContext);
    f2.lastPushedText = false;
    g = f2.formatContext;
    f2.formatContext = sa$1(g, c, d);
    Jb$1(a, b, e);
    f2.formatContext = g;
    switch (c) {
      case "area":
      case "base":
      case "br":
      case "col":
      case "embed":
      case "hr":
      case "img":
      case "input":
      case "keygen":
      case "link":
      case "meta":
      case "param":
      case "source":
      case "track":
      case "wbr":
        break;
      default:
        f2.chunks.push("</", c, ">");
    }
    f2.lastPushedText = false;
  } else {
    switch (c) {
      case Wa$1:
      case Va$1:
      case La$1:
      case Ma$1:
      case Ka$1:
        W$1(a, b, d.children);
        return;
      case Ra$1:
        W$1(a, b, d.children);
        return;
      case Ua$1:
        throw Error("ReactDOMServer does not yet support scope components.");
      case Qa$1:
        a: {
          c = b.blockedBoundary;
          f2 = b.blockedSegment;
          e = d.fallback;
          d = d.children;
          g = /* @__PURE__ */ new Set();
          var h = { id: null, rootSegmentID: -1, parentFlushed: false, pendingTasks: 0, forceClientRender: false, completedSegments: [], byteSize: 0, fallbackAbortableTasks: g, errorDigest: null }, k2 = T$1(a, f2.chunks.length, h, f2.formatContext, false, false);
          f2.children.push(k2);
          f2.lastPushedText = false;
          var m2 = T$1(a, 0, null, f2.formatContext, false, false);
          m2.parentFlushed = true;
          b.blockedBoundary = h;
          b.blockedSegment = m2;
          try {
            if (Jb$1(a, b, d), a.responseState.generateStaticMarkup || m2.lastPushedText && m2.textEmbedded && m2.chunks.push("<!-- -->"), m2.status = 1, X$2(h, m2), 0 === h.pendingTasks) break a;
          } catch (l2) {
            m2.status = 4, h.forceClientRender = true, h.errorDigest = U$1(a, l2);
          } finally {
            b.blockedBoundary = c, b.blockedSegment = f2;
          }
          b = Db$1(a, e, c, k2, g, b.legacyContext, b.context, b.treeContext);
          a.pingedTasks.push(b);
        }
        return;
    }
    if ("object" === typeof c && null !== c) switch (c.$$typeof) {
      case Pa$1:
        d = Fb$1(a, b, c.render, d, f2);
        if (0 !== M$1) {
          c = b.treeContext;
          b.treeContext = ib$1(c, 1, 0);
          try {
            W$1(a, b, d);
          } finally {
            b.treeContext = c;
          }
        } else W$1(a, b, d);
        return;
      case Sa$1:
        c = c.type;
        d = Hb$1(c, d);
        Ib$1(a, b, c, d, f2);
        return;
      case Na$1:
        f2 = d.children;
        c = c._context;
        d = d.value;
        e = c._currentValue2;
        c._currentValue2 = d;
        g = D;
        D = d = { parent: g, depth: null === g ? 0 : g.depth + 1, context: c, parentValue: e, value: d };
        b.context = d;
        W$1(a, b, f2);
        a = D;
        if (null === a) throw Error("Tried to pop a Context at the root of the app. This is a bug in React.");
        d = a.parentValue;
        a.context._currentValue2 = d === Xa$1 ? a.context._defaultValue : d;
        a = D = a.parent;
        b.context = a;
        return;
      case Oa$1:
        d = d.children;
        d = d(c._currentValue2);
        W$1(a, b, d);
        return;
      case Ta$1:
        f2 = c._init;
        c = f2(c._payload);
        d = Hb$1(c, d);
        Ib$1(a, b, c, d, void 0);
        return;
    }
    throw Error("Element type is invalid: expected a string (for built-in components) or a class/function (for composite components) but got: " + ((null == c ? c : typeof c) + "."));
  }
}
function W$1(a, b, c) {
  b.node = c;
  if ("object" === typeof c && null !== c) {
    switch (c.$$typeof) {
      case Ia$1:
        Ib$1(a, b, c.type, c.props, c.ref);
        return;
      case Ja$1:
        throw Error("Portals are not currently supported by the server renderer. Render them conditionally so that they only appear on the client render.");
      case Ta$1:
        var d = c._init;
        c = d(c._payload);
        W$1(a, b, c);
        return;
    }
    if (ra$1(c)) {
      Kb$1(a, b, c);
      return;
    }
    null === c || "object" !== typeof c ? d = null : (d = Ya$1 && c[Ya$1] || c["@@iterator"], d = "function" === typeof d ? d : null);
    if (d && (d = d.call(c))) {
      c = d.next();
      if (!c.done) {
        var f2 = [];
        do
          f2.push(c.value), c = d.next();
        while (!c.done);
        Kb$1(a, b, f2);
      }
      return;
    }
    a = Object.prototype.toString.call(c);
    throw Error("Objects are not valid as a React child (found: " + ("[object Object]" === a ? "object with keys {" + Object.keys(c).join(", ") + "}" : a) + "). If you meant to render a collection of children, use an array instead.");
  }
  "string" === typeof c ? (d = b.blockedSegment, d.lastPushedText = Ha$1(b.blockedSegment.chunks, c, a.responseState, d.lastPushedText)) : "number" === typeof c && (d = b.blockedSegment, d.lastPushedText = Ha$1(
    b.blockedSegment.chunks,
    "" + c,
    a.responseState,
    d.lastPushedText
  ));
}
function Kb$1(a, b, c) {
  for (var d = c.length, f2 = 0; f2 < d; f2++) {
    var e = b.treeContext;
    b.treeContext = ib$1(e, d, f2);
    try {
      Jb$1(a, b, c[f2]);
    } finally {
      b.treeContext = e;
    }
  }
}
function Jb$1(a, b, c) {
  var d = b.blockedSegment.formatContext, f2 = b.legacyContext, e = b.context;
  try {
    return W$1(a, b, c);
  } catch (k2) {
    if (tb$1(), "object" === typeof k2 && null !== k2 && "function" === typeof k2.then) {
      c = k2;
      var g = b.blockedSegment, h = T$1(a, g.chunks.length, null, g.formatContext, g.lastPushedText, true);
      g.children.push(h);
      g.lastPushedText = false;
      a = Db$1(a, b.node, b.blockedBoundary, h, b.abortSet, b.legacyContext, b.context, b.treeContext).ping;
      c.then(a, a);
      b.blockedSegment.formatContext = d;
      b.legacyContext = f2;
      b.context = e;
      F$1(e);
    } else throw b.blockedSegment.formatContext = d, b.legacyContext = f2, b.context = e, F$1(e), k2;
  }
}
function Lb$1(a) {
  var b = a.blockedBoundary;
  a = a.blockedSegment;
  a.status = 3;
  Mb$1(this, b, a);
}
function Nb$1(a, b, c) {
  var d = a.blockedBoundary;
  a.blockedSegment.status = 3;
  null === d ? (b.allPendingTasks--, 2 !== b.status && (b.status = 2, null !== b.destination && b.destination.push(null))) : (d.pendingTasks--, d.forceClientRender || (d.forceClientRender = true, d.errorDigest = b.onError(void 0 === c ? Error("The render was aborted by the server without a reason.") : c), d.parentFlushed && b.clientRenderedBoundaries.push(d)), d.fallbackAbortableTasks.forEach(function(a2) {
    return Nb$1(a2, b, c);
  }), d.fallbackAbortableTasks.clear(), b.allPendingTasks--, 0 === b.allPendingTasks && (a = b.onAllReady, a()));
}
function X$2(a, b) {
  if (0 === b.chunks.length && 1 === b.children.length && null === b.children[0].boundary) {
    var c = b.children[0];
    c.id = b.id;
    c.parentFlushed = true;
    1 === c.status && X$2(a, c);
  } else a.completedSegments.push(b);
}
function Mb$1(a, b, c) {
  if (null === b) {
    if (c.parentFlushed) {
      if (null !== a.completedRootSegment) throw Error("There can only be one root segment. This is a bug in React.");
      a.completedRootSegment = c;
    }
    a.pendingRootTasks--;
    0 === a.pendingRootTasks && (a.onShellError = S$1, b = a.onShellReady, b());
  } else b.pendingTasks--, b.forceClientRender || (0 === b.pendingTasks ? (c.parentFlushed && 1 === c.status && X$2(b, c), b.parentFlushed && a.completedBoundaries.push(b), b.fallbackAbortableTasks.forEach(Lb$1, a), b.fallbackAbortableTasks.clear()) : c.parentFlushed && 1 === c.status && (X$2(b, c), 1 === b.completedSegments.length && b.parentFlushed && a.partialBoundaries.push(b)));
  a.allPendingTasks--;
  0 === a.allPendingTasks && (a = a.onAllReady, a());
}
function Eb(a) {
  if (2 !== a.status) {
    var b = D, c = Ab$1.current;
    Ab$1.current = zb$1;
    var d = R$1;
    R$1 = a.responseState;
    try {
      var f2 = a.pingedTasks, e;
      for (e = 0; e < f2.length; e++) {
        var g = f2[e];
        var h = a, k2 = g.blockedSegment;
        if (0 === k2.status) {
          F$1(g.context);
          try {
            W$1(h, g, g.node), h.responseState.generateStaticMarkup || k2.lastPushedText && k2.textEmbedded && k2.chunks.push("<!-- -->"), g.abortSet.delete(g), k2.status = 1, Mb$1(h, g.blockedBoundary, k2);
          } catch (y2) {
            if (tb$1(), "object" === typeof y2 && null !== y2 && "function" === typeof y2.then) {
              var m2 = g.ping;
              y2.then(m2, m2);
            } else {
              g.abortSet.delete(g);
              k2.status = 4;
              var l2 = g.blockedBoundary, p2 = y2, B2 = U$1(h, p2);
              null === l2 ? V$1(h, p2) : (l2.pendingTasks--, l2.forceClientRender || (l2.forceClientRender = true, l2.errorDigest = B2, l2.parentFlushed && h.clientRenderedBoundaries.push(l2)));
              h.allPendingTasks--;
              if (0 === h.allPendingTasks) {
                var C2 = h.onAllReady;
                C2();
              }
            }
          } finally {
          }
        }
      }
      f2.splice(0, e);
      null !== a.destination && Ob$1(a, a.destination);
    } catch (y2) {
      U$1(a, y2), V$1(a, y2);
    } finally {
      R$1 = d, Ab$1.current = c, c === zb$1 && F$1(b);
    }
  }
}
function Y$1(a, b, c) {
  c.parentFlushed = true;
  switch (c.status) {
    case 0:
      var d = c.id = a.nextSegmentId++;
      c.lastPushedText = false;
      c.textEmbedded = false;
      a = a.responseState;
      b.push('<template id="');
      b.push(a.placeholderPrefix);
      a = d.toString(16);
      b.push(a);
      return b.push('"></template>');
    case 1:
      c.status = 2;
      var f2 = true;
      d = c.chunks;
      var e = 0;
      c = c.children;
      for (var g = 0; g < c.length; g++) {
        for (f2 = c[g]; e < f2.index; e++) b.push(d[e]);
        f2 = Z$1(a, b, f2);
      }
      for (; e < d.length - 1; e++) b.push(d[e]);
      e < d.length && (f2 = b.push(d[e]));
      return f2;
    default:
      throw Error("Aborted, errored or already flushed boundaries should not be flushed again. This is a bug in React.");
  }
}
function Z$1(a, b, c) {
  var d = c.boundary;
  if (null === d) return Y$1(a, b, c);
  d.parentFlushed = true;
  if (d.forceClientRender) return a.responseState.generateStaticMarkup || (d = d.errorDigest, b.push("<!--$!-->"), b.push("<template"), d && (b.push(' data-dgst="'), d = u$1(d), b.push(d), b.push('"')), b.push("></template>")), Y$1(a, b, c), a = a.responseState.generateStaticMarkup ? true : b.push("<!--/$-->"), a;
  if (0 < d.pendingTasks) {
    d.rootSegmentID = a.nextSegmentId++;
    0 < d.completedSegments.length && a.partialBoundaries.push(d);
    var f2 = a.responseState;
    var e = f2.nextSuspenseID++;
    f2 = f2.boundaryPrefix + e.toString(16);
    d = d.id = f2;
    Aa$1(b, a.responseState, d);
    Y$1(a, b, c);
    return b.push("<!--/$-->");
  }
  if (d.byteSize > a.progressiveChunkSize) return d.rootSegmentID = a.nextSegmentId++, a.completedBoundaries.push(d), Aa$1(b, a.responseState, d.id), Y$1(a, b, c), b.push("<!--/$-->");
  a.responseState.generateStaticMarkup || b.push("<!--$-->");
  c = d.completedSegments;
  if (1 !== c.length) throw Error("A previously unvisited boundary must have exactly one root segment. This is a bug in React.");
  Z$1(a, b, c[0]);
  a = a.responseState.generateStaticMarkup ? true : b.push("<!--/$-->");
  return a;
}
function Pb$1(a, b, c) {
  Ba$1(b, a.responseState, c.formatContext, c.id);
  Z$1(a, b, c);
  return Ca$1(b, c.formatContext);
}
function Qb$1(a, b, c) {
  for (var d = c.completedSegments, f2 = 0; f2 < d.length; f2++) Rb$1(a, b, c, d[f2]);
  d.length = 0;
  a = a.responseState;
  d = c.id;
  c = c.rootSegmentID;
  b.push(a.startInlineScript);
  a.sentCompleteBoundaryFunction ? b.push('$RC("') : (a.sentCompleteBoundaryFunction = true, b.push('function $RC(a,b){a=document.getElementById(a);b=document.getElementById(b);b.parentNode.removeChild(b);if(a){a=a.previousSibling;var f=a.parentNode,c=a.nextSibling,e=0;do{if(c&&8===c.nodeType){var d=c.data;if("/$"===d)if(0===e)break;else e--;else"$"!==d&&"$?"!==d&&"$!"!==d||e++}d=c.nextSibling;f.removeChild(c);c=d}while(c);for(;b.firstChild;)f.insertBefore(b.firstChild,c);a.data="$";a._reactRetry&&a._reactRetry()}};$RC("'));
  if (null === d) throw Error("An ID must have been assigned before we can complete the boundary.");
  c = c.toString(16);
  b.push(d);
  b.push('","');
  b.push(a.segmentPrefix);
  b.push(c);
  return b.push('")<\/script>');
}
function Rb$1(a, b, c, d) {
  if (2 === d.status) return true;
  var f2 = d.id;
  if (-1 === f2) {
    if (-1 === (d.id = c.rootSegmentID)) throw Error("A root segment ID must have been assigned by now. This is a bug in React.");
    return Pb$1(a, b, d);
  }
  Pb$1(a, b, d);
  a = a.responseState;
  b.push(a.startInlineScript);
  a.sentCompleteSegmentFunction ? b.push('$RS("') : (a.sentCompleteSegmentFunction = true, b.push('function $RS(a,b){a=document.getElementById(a);b=document.getElementById(b);for(a.parentNode.removeChild(a);a.firstChild;)b.parentNode.insertBefore(a.firstChild,b);b.parentNode.removeChild(b)};$RS("'));
  b.push(a.segmentPrefix);
  f2 = f2.toString(16);
  b.push(f2);
  b.push('","');
  b.push(a.placeholderPrefix);
  b.push(f2);
  return b.push('")<\/script>');
}
function Ob$1(a, b) {
  try {
    var c = a.completedRootSegment;
    if (null !== c && 0 === a.pendingRootTasks) {
      Z$1(a, b, c);
      a.completedRootSegment = null;
      var d = a.responseState.bootstrapChunks;
      for (c = 0; c < d.length - 1; c++) b.push(d[c]);
      c < d.length && b.push(d[c]);
    }
    var f2 = a.clientRenderedBoundaries, e;
    for (e = 0; e < f2.length; e++) {
      var g = f2[e];
      d = b;
      var h = a.responseState, k2 = g.id, m2 = g.errorDigest, l2 = g.errorMessage, p2 = g.errorComponentStack;
      d.push(h.startInlineScript);
      h.sentClientRenderFunction ? d.push('$RX("') : (h.sentClientRenderFunction = true, d.push('function $RX(b,c,d,e){var a=document.getElementById(b);a&&(b=a.previousSibling,b.data="$!",a=a.dataset,c&&(a.dgst=c),d&&(a.msg=d),e&&(a.stck=e),b._reactRetry&&b._reactRetry())};$RX("'));
      if (null === k2) throw Error("An ID must have been assigned before we can complete the boundary.");
      d.push(k2);
      d.push('"');
      if (m2 || l2 || p2) {
        d.push(",");
        var B2 = Ea$1(m2 || "");
        d.push(B2);
      }
      if (l2 || p2) {
        d.push(",");
        var C2 = Ea$1(l2 || "");
        d.push(C2);
      }
      if (p2) {
        d.push(",");
        var y2 = Ea$1(p2);
        d.push(y2);
      }
      if (!d.push(")<\/script>")) {
        a.destination = null;
        e++;
        f2.splice(0, e);
        return;
      }
    }
    f2.splice(0, e);
    var aa2 = a.completedBoundaries;
    for (e = 0; e < aa2.length; e++) if (!Qb$1(a, b, aa2[e])) {
      a.destination = null;
      e++;
      aa2.splice(0, e);
      return;
    }
    aa2.splice(0, e);
    var ba2 = a.partialBoundaries;
    for (e = 0; e < ba2.length; e++) {
      var pb2 = ba2[e];
      a: {
        f2 = a;
        g = b;
        var ca2 = pb2.completedSegments;
        for (h = 0; h < ca2.length; h++) if (!Rb$1(f2, g, pb2, ca2[h])) {
          h++;
          ca2.splice(0, h);
          var qb2 = false;
          break a;
        }
        ca2.splice(0, h);
        qb2 = true;
      }
      if (!qb2) {
        a.destination = null;
        e++;
        ba2.splice(0, e);
        return;
      }
    }
    ba2.splice(0, e);
    var da2 = a.completedBoundaries;
    for (e = 0; e < da2.length; e++) if (!Qb$1(a, b, da2[e])) {
      a.destination = null;
      e++;
      da2.splice(0, e);
      return;
    }
    da2.splice(0, e);
  } finally {
    0 === a.allPendingTasks && 0 === a.pingedTasks.length && 0 === a.clientRenderedBoundaries.length && 0 === a.completedBoundaries.length && b.push(null);
  }
}
function Sb$1(a, b) {
  if (1 === a.status) a.status = 2, b.destroy(a.fatalError);
  else if (2 !== a.status && null === a.destination) {
    a.destination = b;
    try {
      Ob$1(a, b);
    } catch (c) {
      U$1(a, c), V$1(a, c);
    }
  }
}
function Tb$1(a, b) {
  try {
    var c = a.abortableTasks;
    c.forEach(function(c2) {
      return Nb$1(c2, a, b);
    });
    c.clear();
    null !== a.destination && Ob$1(a, a.destination);
  } catch (d) {
    U$1(a, d), V$1(a, d);
  }
}
function Ub$1() {
}
function Vb$1(a, b, c, d) {
  var f2 = false, e = null, g = "", h = false;
  a = Cb$1(a, Fa$1(c, b ? b.identifierPrefix : void 0), Ga$1(), Infinity, Ub$1, void 0, function() {
    h = true;
  });
  Eb(a);
  Tb$1(a, d);
  Sb$1(a, { push: function(a2) {
    null !== a2 && (g += a2);
    return true;
  }, destroy: function(a2) {
    f2 = true;
    e = a2;
  } });
  if (f2) throw e;
  if (!h) throw Error("A component suspended while responding to synchronous input. This will cause the UI to be replaced with a loading indicator. To fix, updates that suspend should be wrapped with startTransition.");
  return g;
}
function Wb$1(a, b) {
  a.prototype = Object.create(b.prototype);
  a.prototype.constructor = a;
  a.__proto__ = b;
}
var Xb$1 = function(a) {
  function b() {
    var b2 = a.call(this, {}) || this;
    b2.request = null;
    b2.startedFlowing = false;
    return b2;
  }
  Wb$1(b, a);
  var c = b.prototype;
  c._destroy = function(a2, b2) {
    Tb$1(this.request);
    b2(a2);
  };
  c._read = function() {
    this.startedFlowing && Sb$1(this.request, this);
  };
  return b;
}(fa$1.Readable);
function Yb$1() {
}
function Zb$1(a, b) {
  var c = new Xb$1(), d = Cb$1(a, Fa$1(false, b ? b.identifierPrefix : void 0), Ga$1(), Infinity, Yb$1, function() {
    c.startedFlowing = true;
    Sb$1(d, c);
  }, void 0);
  c.request = d;
  Eb(d);
  return c;
}
reactDomServerLegacy_node_production_min.renderToNodeStream = function(a, b) {
  return Zb$1(a, b);
};
reactDomServerLegacy_node_production_min.renderToStaticMarkup = function(a, b) {
  return Vb$1(a, b, true, 'The server used "renderToStaticMarkup" which does not support Suspense. If you intended to have the server wait for the suspended component please switch to "renderToPipeableStream" which supports Suspense on the server');
};
reactDomServerLegacy_node_production_min.renderToStaticNodeStream = function(a, b) {
  return Zb$1(a, b);
};
reactDomServerLegacy_node_production_min.renderToString = function(a, b) {
  return Vb$1(a, b, false, 'The server used "renderToString" which does not support Suspense. If you intended for this Suspense boundary to render the fallback content on the server consider throwing an Error somewhere within the Suspense boundary. If you intended to have the server wait for the suspended component please switch to "renderToPipeableStream" which supports Suspense on the server');
};
reactDomServerLegacy_node_production_min.version = "18.3.1";
var reactDomServer_node_production_min = {};
/**
 * @license React
 * react-dom-server.node.production.min.js
 *
 * Copyright (c) Facebook, Inc. and its affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */
var aa = require$$0, ba = reactExports, k = null, l$1 = 0, q = true;
function r(a, b) {
  if ("string" === typeof b) {
    if (0 !== b.length) if (2048 < 3 * b.length) 0 < l$1 && (t(a, k.subarray(0, l$1)), k = new Uint8Array(2048), l$1 = 0), t(a, u.encode(b));
    else {
      var c = k;
      0 < l$1 && (c = k.subarray(l$1));
      c = u.encodeInto(b, c);
      var d = c.read;
      l$1 += c.written;
      d < b.length && (t(a, k), k = new Uint8Array(2048), l$1 = u.encodeInto(b.slice(d), k).written);
      2048 === l$1 && (t(a, k), k = new Uint8Array(2048), l$1 = 0);
    }
  } else 0 !== b.byteLength && (2048 < b.byteLength ? (0 < l$1 && (t(a, k.subarray(0, l$1)), k = new Uint8Array(2048), l$1 = 0), t(a, b)) : (c = k.length - l$1, c < b.byteLength && (0 === c ? t(
    a,
    k
  ) : (k.set(b.subarray(0, c), l$1), l$1 += c, t(a, k), b = b.subarray(c)), k = new Uint8Array(2048), l$1 = 0), k.set(b, l$1), l$1 += b.byteLength, 2048 === l$1 && (t(a, k), k = new Uint8Array(2048), l$1 = 0)));
}
function t(a, b) {
  a = a.write(b);
  q = q && a;
}
function w(a, b) {
  r(a, b);
  return q;
}
function ca(a) {
  k && 0 < l$1 && a.write(k.subarray(0, l$1));
  k = null;
  l$1 = 0;
  q = true;
}
var u = new aa.TextEncoder();
function x(a) {
  return u.encode(a);
}
var y = Object.prototype.hasOwnProperty, da = /^[:A-Z_a-z\u00C0-\u00D6\u00D8-\u00F6\u00F8-\u02FF\u0370-\u037D\u037F-\u1FFF\u200C-\u200D\u2070-\u218F\u2C00-\u2FEF\u3001-\uD7FF\uF900-\uFDCF\uFDF0-\uFFFD][:A-Z_a-z\u00C0-\u00D6\u00D8-\u00F6\u00F8-\u02FF\u0370-\u037D\u037F-\u1FFF\u200C-\u200D\u2070-\u218F\u2C00-\u2FEF\u3001-\uD7FF\uF900-\uFDCF\uFDF0-\uFFFD\-.0-9\u00B7\u0300-\u036F\u203F-\u2040]*$/, ea = {}, fa = {};
function ha(a) {
  if (y.call(fa, a)) return true;
  if (y.call(ea, a)) return false;
  if (da.test(a)) return fa[a] = true;
  ea[a] = true;
  return false;
}
function z(a, b, c, d, f2, e, g) {
  this.acceptsBooleans = 2 === b || 3 === b || 4 === b;
  this.attributeName = d;
  this.attributeNamespace = f2;
  this.mustUseProperty = c;
  this.propertyName = a;
  this.type = b;
  this.sanitizeURL = e;
  this.removeEmptyString = g;
}
var A = {};
"children dangerouslySetInnerHTML defaultValue defaultChecked innerHTML suppressContentEditableWarning suppressHydrationWarning style".split(" ").forEach(function(a) {
  A[a] = new z(a, 0, false, a, null, false, false);
});
[["acceptCharset", "accept-charset"], ["className", "class"], ["htmlFor", "for"], ["httpEquiv", "http-equiv"]].forEach(function(a) {
  var b = a[0];
  A[b] = new z(b, 1, false, a[1], null, false, false);
});
["contentEditable", "draggable", "spellCheck", "value"].forEach(function(a) {
  A[a] = new z(a, 2, false, a.toLowerCase(), null, false, false);
});
["autoReverse", "externalResourcesRequired", "focusable", "preserveAlpha"].forEach(function(a) {
  A[a] = new z(a, 2, false, a, null, false, false);
});
"allowFullScreen async autoFocus autoPlay controls default defer disabled disablePictureInPicture disableRemotePlayback formNoValidate hidden loop noModule noValidate open playsInline readOnly required reversed scoped seamless itemScope".split(" ").forEach(function(a) {
  A[a] = new z(a, 3, false, a.toLowerCase(), null, false, false);
});
["checked", "multiple", "muted", "selected"].forEach(function(a) {
  A[a] = new z(a, 3, true, a, null, false, false);
});
["capture", "download"].forEach(function(a) {
  A[a] = new z(a, 4, false, a, null, false, false);
});
["cols", "rows", "size", "span"].forEach(function(a) {
  A[a] = new z(a, 6, false, a, null, false, false);
});
["rowSpan", "start"].forEach(function(a) {
  A[a] = new z(a, 5, false, a.toLowerCase(), null, false, false);
});
var ia = /[\-:]([a-z])/g;
function ja(a) {
  return a[1].toUpperCase();
}
"accent-height alignment-baseline arabic-form baseline-shift cap-height clip-path clip-rule color-interpolation color-interpolation-filters color-profile color-rendering dominant-baseline enable-background fill-opacity fill-rule flood-color flood-opacity font-family font-size font-size-adjust font-stretch font-style font-variant font-weight glyph-name glyph-orientation-horizontal glyph-orientation-vertical horiz-adv-x horiz-origin-x image-rendering letter-spacing lighting-color marker-end marker-mid marker-start overline-position overline-thickness paint-order panose-1 pointer-events rendering-intent shape-rendering stop-color stop-opacity strikethrough-position strikethrough-thickness stroke-dasharray stroke-dashoffset stroke-linecap stroke-linejoin stroke-miterlimit stroke-opacity stroke-width text-anchor text-decoration text-rendering underline-position underline-thickness unicode-bidi unicode-range units-per-em v-alphabetic v-hanging v-ideographic v-mathematical vector-effect vert-adv-y vert-origin-x vert-origin-y word-spacing writing-mode xmlns:xlink x-height".split(" ").forEach(function(a) {
  var b = a.replace(
    ia,
    ja
  );
  A[b] = new z(b, 1, false, a, null, false, false);
});
"xlink:actuate xlink:arcrole xlink:role xlink:show xlink:title xlink:type".split(" ").forEach(function(a) {
  var b = a.replace(ia, ja);
  A[b] = new z(b, 1, false, a, "http://www.w3.org/1999/xlink", false, false);
});
["xml:base", "xml:lang", "xml:space"].forEach(function(a) {
  var b = a.replace(ia, ja);
  A[b] = new z(b, 1, false, a, "http://www.w3.org/XML/1998/namespace", false, false);
});
["tabIndex", "crossOrigin"].forEach(function(a) {
  A[a] = new z(a, 1, false, a.toLowerCase(), null, false, false);
});
A.xlinkHref = new z("xlinkHref", 1, false, "xlink:href", "http://www.w3.org/1999/xlink", true, false);
["src", "href", "action", "formAction"].forEach(function(a) {
  A[a] = new z(a, 1, false, a.toLowerCase(), null, true, true);
});
var B = {
  animationIterationCount: true,
  aspectRatio: true,
  borderImageOutset: true,
  borderImageSlice: true,
  borderImageWidth: true,
  boxFlex: true,
  boxFlexGroup: true,
  boxOrdinalGroup: true,
  columnCount: true,
  columns: true,
  flex: true,
  flexGrow: true,
  flexPositive: true,
  flexShrink: true,
  flexNegative: true,
  flexOrder: true,
  gridArea: true,
  gridRow: true,
  gridRowEnd: true,
  gridRowSpan: true,
  gridRowStart: true,
  gridColumn: true,
  gridColumnEnd: true,
  gridColumnSpan: true,
  gridColumnStart: true,
  fontWeight: true,
  lineClamp: true,
  lineHeight: true,
  opacity: true,
  order: true,
  orphans: true,
  tabSize: true,
  widows: true,
  zIndex: true,
  zoom: true,
  fillOpacity: true,
  floodOpacity: true,
  stopOpacity: true,
  strokeDasharray: true,
  strokeDashoffset: true,
  strokeMiterlimit: true,
  strokeOpacity: true,
  strokeWidth: true
}, ka = ["Webkit", "ms", "Moz", "O"];
Object.keys(B).forEach(function(a) {
  ka.forEach(function(b) {
    b = b + a.charAt(0).toUpperCase() + a.substring(1);
    B[b] = B[a];
  });
});
var la = /["'&<>]/;
function F(a) {
  if ("boolean" === typeof a || "number" === typeof a) return "" + a;
  a = "" + a;
  var b = la.exec(a);
  if (b) {
    var c = "", d, f2 = 0;
    for (d = b.index; d < a.length; d++) {
      switch (a.charCodeAt(d)) {
        case 34:
          b = "&quot;";
          break;
        case 38:
          b = "&amp;";
          break;
        case 39:
          b = "&#x27;";
          break;
        case 60:
          b = "&lt;";
          break;
        case 62:
          b = "&gt;";
          break;
        default:
          continue;
      }
      f2 !== d && (c += a.substring(f2, d));
      f2 = d + 1;
      c += b;
    }
    a = f2 !== d ? c + a.substring(f2, d) : c;
  }
  return a;
}
var ma = /([A-Z])/g, pa = /^ms-/, qa = Array.isArray, ra = x("<script>"), sa = x("<\/script>"), ta = x('<script src="'), ua = x('<script type="module" src="'), va = x('" async=""><\/script>'), wa = /(<\/|<)(s)(cript)/gi;
function xa(a, b, c, d) {
  return "" + b + ("s" === c ? "\\u0073" : "\\u0053") + d;
}
function G(a, b) {
  return { insertionMode: a, selectedValue: b };
}
function ya(a, b, c) {
  switch (b) {
    case "select":
      return G(1, null != c.value ? c.value : c.defaultValue);
    case "svg":
      return G(2, null);
    case "math":
      return G(3, null);
    case "foreignObject":
      return G(1, null);
    case "table":
      return G(4, null);
    case "thead":
    case "tbody":
    case "tfoot":
      return G(5, null);
    case "colgroup":
      return G(7, null);
    case "tr":
      return G(6, null);
  }
  return 4 <= a.insertionMode || 0 === a.insertionMode ? G(1, null) : a;
}
var za = x("<!-- -->");
function Aa(a, b, c, d) {
  if ("" === b) return d;
  d && a.push(za);
  a.push(F(b));
  return true;
}
var Ba = /* @__PURE__ */ new Map(), Ca = x(' style="'), Da = x(":"), Ea = x(";");
function Fa(a, b, c) {
  if ("object" !== typeof c) throw Error("The `style` prop expects a mapping from style properties to values, not a string. For example, style={{marginRight: spacing + 'em'}} when using JSX.");
  b = true;
  for (var d in c) if (y.call(c, d)) {
    var f2 = c[d];
    if (null != f2 && "boolean" !== typeof f2 && "" !== f2) {
      if (0 === d.indexOf("--")) {
        var e = F(d);
        f2 = F(("" + f2).trim());
      } else {
        e = d;
        var g = Ba.get(e);
        void 0 !== g ? e = g : (g = x(F(e.replace(ma, "-$1").toLowerCase().replace(pa, "-ms-"))), Ba.set(e, g), e = g);
        f2 = "number" === typeof f2 ? 0 === f2 || y.call(
          B,
          d
        ) ? "" + f2 : f2 + "px" : F(("" + f2).trim());
      }
      b ? (b = false, a.push(Ca, e, Da, f2)) : a.push(Ea, e, Da, f2);
    }
  }
  b || a.push(H);
}
var I = x(" "), J = x('="'), H = x('"'), Ga = x('=""');
function K(a, b, c, d) {
  switch (c) {
    case "style":
      Fa(a, b, d);
      return;
    case "defaultValue":
    case "defaultChecked":
    case "innerHTML":
    case "suppressContentEditableWarning":
    case "suppressHydrationWarning":
      return;
  }
  if (!(2 < c.length) || "o" !== c[0] && "O" !== c[0] || "n" !== c[1] && "N" !== c[1]) {
    if (b = A.hasOwnProperty(c) ? A[c] : null, null !== b) {
      switch (typeof d) {
        case "function":
        case "symbol":
          return;
        case "boolean":
          if (!b.acceptsBooleans) return;
      }
      c = b.attributeName;
      switch (b.type) {
        case 3:
          d && a.push(I, c, Ga);
          break;
        case 4:
          true === d ? a.push(I, c, Ga) : false !== d && a.push(I, c, J, F(d), H);
          break;
        case 5:
          isNaN(d) || a.push(I, c, J, F(d), H);
          break;
        case 6:
          !isNaN(d) && 1 <= d && a.push(I, c, J, F(d), H);
          break;
        default:
          b.sanitizeURL && (d = "" + d), a.push(I, c, J, F(d), H);
      }
    } else if (ha(c)) {
      switch (typeof d) {
        case "function":
        case "symbol":
          return;
        case "boolean":
          if (b = c.toLowerCase().slice(0, 5), "data-" !== b && "aria-" !== b) return;
      }
      a.push(I, c, J, F(d), H);
    }
  }
}
var L = x(">"), Ha = x("/>");
function M(a, b, c) {
  if (null != b) {
    if (null != c) throw Error("Can only set one of `children` or `props.dangerouslySetInnerHTML`.");
    if ("object" !== typeof b || !("__html" in b)) throw Error("`props.dangerouslySetInnerHTML` must be in the form `{__html: ...}`. Please visit https://reactjs.org/link/dangerously-set-inner-html for more information.");
    b = b.__html;
    null !== b && void 0 !== b && a.push("" + b);
  }
}
function Ia(a) {
  var b = "";
  ba.Children.forEach(a, function(a2) {
    null != a2 && (b += a2);
  });
  return b;
}
var Ja = x(' selected=""');
function Ka(a, b, c, d) {
  a.push(N(c));
  var f2 = c = null, e;
  for (e in b) if (y.call(b, e)) {
    var g = b[e];
    if (null != g) switch (e) {
      case "children":
        c = g;
        break;
      case "dangerouslySetInnerHTML":
        f2 = g;
        break;
      default:
        K(a, d, e, g);
    }
  }
  a.push(L);
  M(a, f2, c);
  return "string" === typeof c ? (a.push(F(c)), null) : c;
}
var La = x("\n"), Ma = /^[a-zA-Z][a-zA-Z:_\.\-\d]*$/, Na = /* @__PURE__ */ new Map();
function N(a) {
  var b = Na.get(a);
  if (void 0 === b) {
    if (!Ma.test(a)) throw Error("Invalid tag: " + a);
    b = x("<" + a);
    Na.set(a, b);
  }
  return b;
}
var Oa = x("<!DOCTYPE html>");
function Pa(a, b, c, d, f2) {
  switch (b) {
    case "select":
      a.push(N("select"));
      var e = null, g = null;
      for (p2 in c) if (y.call(c, p2)) {
        var h = c[p2];
        if (null != h) switch (p2) {
          case "children":
            e = h;
            break;
          case "dangerouslySetInnerHTML":
            g = h;
            break;
          case "defaultValue":
          case "value":
            break;
          default:
            K(a, d, p2, h);
        }
      }
      a.push(L);
      M(a, g, e);
      return e;
    case "option":
      g = f2.selectedValue;
      a.push(N("option"));
      var m2 = h = null, n2 = null;
      var p2 = null;
      for (e in c) if (y.call(c, e)) {
        var v2 = c[e];
        if (null != v2) switch (e) {
          case "children":
            h = v2;
            break;
          case "selected":
            n2 = v2;
            break;
          case "dangerouslySetInnerHTML":
            p2 = v2;
            break;
          case "value":
            m2 = v2;
          default:
            K(a, d, e, v2);
        }
      }
      if (null != g) if (c = null !== m2 ? "" + m2 : Ia(h), qa(g)) for (d = 0; d < g.length; d++) {
        if ("" + g[d] === c) {
          a.push(Ja);
          break;
        }
      }
      else "" + g === c && a.push(Ja);
      else n2 && a.push(Ja);
      a.push(L);
      M(a, p2, h);
      return h;
    case "textarea":
      a.push(N("textarea"));
      p2 = g = e = null;
      for (h in c) if (y.call(c, h) && (m2 = c[h], null != m2)) switch (h) {
        case "children":
          p2 = m2;
          break;
        case "value":
          e = m2;
          break;
        case "defaultValue":
          g = m2;
          break;
        case "dangerouslySetInnerHTML":
          throw Error("`dangerouslySetInnerHTML` does not make sense on <textarea>.");
        default:
          K(a, d, h, m2);
      }
      null === e && null !== g && (e = g);
      a.push(L);
      if (null != p2) {
        if (null != e) throw Error("If you supply `defaultValue` on a <textarea>, do not pass children.");
        if (qa(p2) && 1 < p2.length) throw Error("<textarea> can only have at most one child.");
        e = "" + p2;
      }
      "string" === typeof e && "\n" === e[0] && a.push(La);
      null !== e && a.push(F("" + e));
      return null;
    case "input":
      a.push(N("input"));
      m2 = p2 = h = e = null;
      for (g in c) if (y.call(c, g) && (n2 = c[g], null != n2)) switch (g) {
        case "children":
        case "dangerouslySetInnerHTML":
          throw Error("input is a self-closing tag and must neither have `children` nor use `dangerouslySetInnerHTML`.");
        case "defaultChecked":
          m2 = n2;
          break;
        case "defaultValue":
          h = n2;
          break;
        case "checked":
          p2 = n2;
          break;
        case "value":
          e = n2;
          break;
        default:
          K(a, d, g, n2);
      }
      null !== p2 ? K(a, d, "checked", p2) : null !== m2 && K(a, d, "checked", m2);
      null !== e ? K(a, d, "value", e) : null !== h && K(a, d, "value", h);
      a.push(Ha);
      return null;
    case "menuitem":
      a.push(N("menuitem"));
      for (var C2 in c) if (y.call(c, C2) && (e = c[C2], null != e)) switch (C2) {
        case "children":
        case "dangerouslySetInnerHTML":
          throw Error("menuitems cannot have `children` nor `dangerouslySetInnerHTML`.");
        default:
          K(a, d, C2, e);
      }
      a.push(L);
      return null;
    case "title":
      a.push(N("title"));
      e = null;
      for (v2 in c) if (y.call(c, v2) && (g = c[v2], null != g)) switch (v2) {
        case "children":
          e = g;
          break;
        case "dangerouslySetInnerHTML":
          throw Error("`dangerouslySetInnerHTML` does not make sense on <title>.");
        default:
          K(a, d, v2, g);
      }
      a.push(L);
      return e;
    case "listing":
    case "pre":
      a.push(N(b));
      g = e = null;
      for (m2 in c) if (y.call(c, m2) && (h = c[m2], null != h)) switch (m2) {
        case "children":
          e = h;
          break;
        case "dangerouslySetInnerHTML":
          g = h;
          break;
        default:
          K(a, d, m2, h);
      }
      a.push(L);
      if (null != g) {
        if (null != e) throw Error("Can only set one of `children` or `props.dangerouslySetInnerHTML`.");
        if ("object" !== typeof g || !("__html" in g)) throw Error("`props.dangerouslySetInnerHTML` must be in the form `{__html: ...}`. Please visit https://reactjs.org/link/dangerously-set-inner-html for more information.");
        c = g.__html;
        null !== c && void 0 !== c && ("string" === typeof c && 0 < c.length && "\n" === c[0] ? a.push(La, c) : a.push("" + c));
      }
      "string" === typeof e && "\n" === e[0] && a.push(La);
      return e;
    case "area":
    case "base":
    case "br":
    case "col":
    case "embed":
    case "hr":
    case "img":
    case "keygen":
    case "link":
    case "meta":
    case "param":
    case "source":
    case "track":
    case "wbr":
      a.push(N(b));
      for (var D2 in c) if (y.call(c, D2) && (e = c[D2], null != e)) switch (D2) {
        case "children":
        case "dangerouslySetInnerHTML":
          throw Error(b + " is a self-closing tag and must neither have `children` nor use `dangerouslySetInnerHTML`.");
        default:
          K(a, d, D2, e);
      }
      a.push(Ha);
      return null;
    case "annotation-xml":
    case "color-profile":
    case "font-face":
    case "font-face-src":
    case "font-face-uri":
    case "font-face-format":
    case "font-face-name":
    case "missing-glyph":
      return Ka(a, c, b, d);
    case "html":
      return 0 === f2.insertionMode && a.push(Oa), Ka(
        a,
        c,
        b,
        d
      );
    default:
      if (-1 === b.indexOf("-") && "string" !== typeof c.is) return Ka(a, c, b, d);
      a.push(N(b));
      g = e = null;
      for (n2 in c) if (y.call(c, n2) && (h = c[n2], null != h)) switch (n2) {
        case "children":
          e = h;
          break;
        case "dangerouslySetInnerHTML":
          g = h;
          break;
        case "style":
          Fa(a, d, h);
          break;
        case "suppressContentEditableWarning":
        case "suppressHydrationWarning":
          break;
        default:
          ha(n2) && "function" !== typeof h && "symbol" !== typeof h && a.push(I, n2, J, F(h), H);
      }
      a.push(L);
      M(a, g, e);
      return e;
  }
}
var Qa = x("</"), Ra = x(">"), Sa = x('<template id="'), Ta = x('"></template>'), Ua = x("<!--$-->"), Va = x('<!--$?--><template id="'), Wa = x('"></template>'), Xa = x("<!--$!-->"), Ya = x("<!--/$-->"), Za = x("<template"), $a = x('"'), ab = x(' data-dgst="');
x(' data-msg="');
x(' data-stck="');
var bb = x("></template>");
function cb(a, b, c) {
  r(a, Va);
  if (null === c) throw Error("An ID must have been assigned before we can complete the boundary.");
  r(a, c);
  return w(a, Wa);
}
var db = x('<div hidden id="'), eb = x('">'), fb = x("</div>"), gb = x('<svg aria-hidden="true" style="display:none" id="'), hb = x('">'), ib = x("</svg>"), jb = x('<math aria-hidden="true" style="display:none" id="'), kb = x('">'), lb = x("</math>"), mb = x('<table hidden id="'), nb = x('">'), ob = x("</table>"), pb = x('<table hidden><tbody id="'), qb = x('">'), rb = x("</tbody></table>"), sb = x('<table hidden><tr id="'), tb = x('">'), ub = x("</tr></table>"), vb = x('<table hidden><colgroup id="'), wb = x('">'), xb = x("</colgroup></table>");
function yb(a, b, c, d) {
  switch (c.insertionMode) {
    case 0:
    case 1:
      return r(a, db), r(a, b.segmentPrefix), r(a, d.toString(16)), w(a, eb);
    case 2:
      return r(a, gb), r(a, b.segmentPrefix), r(a, d.toString(16)), w(a, hb);
    case 3:
      return r(a, jb), r(a, b.segmentPrefix), r(a, d.toString(16)), w(a, kb);
    case 4:
      return r(a, mb), r(a, b.segmentPrefix), r(a, d.toString(16)), w(a, nb);
    case 5:
      return r(a, pb), r(a, b.segmentPrefix), r(a, d.toString(16)), w(a, qb);
    case 6:
      return r(a, sb), r(a, b.segmentPrefix), r(a, d.toString(16)), w(a, tb);
    case 7:
      return r(a, vb), r(
        a,
        b.segmentPrefix
      ), r(a, d.toString(16)), w(a, wb);
    default:
      throw Error("Unknown insertion mode. This is a bug in React.");
  }
}
function zb(a, b) {
  switch (b.insertionMode) {
    case 0:
    case 1:
      return w(a, fb);
    case 2:
      return w(a, ib);
    case 3:
      return w(a, lb);
    case 4:
      return w(a, ob);
    case 5:
      return w(a, rb);
    case 6:
      return w(a, ub);
    case 7:
      return w(a, xb);
    default:
      throw Error("Unknown insertion mode. This is a bug in React.");
  }
}
var Ab = x('function $RS(a,b){a=document.getElementById(a);b=document.getElementById(b);for(a.parentNode.removeChild(a);a.firstChild;)b.parentNode.insertBefore(a.firstChild,b);b.parentNode.removeChild(b)};$RS("'), Bb = x('$RS("'), Cb = x('","'), Db = x('")<\/script>'), Fb = x('function $RC(a,b){a=document.getElementById(a);b=document.getElementById(b);b.parentNode.removeChild(b);if(a){a=a.previousSibling;var f=a.parentNode,c=a.nextSibling,e=0;do{if(c&&8===c.nodeType){var d=c.data;if("/$"===d)if(0===e)break;else e--;else"$"!==d&&"$?"!==d&&"$!"!==d||e++}d=c.nextSibling;f.removeChild(c);c=d}while(c);for(;b.firstChild;)f.insertBefore(b.firstChild,c);a.data="$";a._reactRetry&&a._reactRetry()}};$RC("'), Gb = x('$RC("'), Hb = x('","'), Ib = x('")<\/script>'), Jb = x('function $RX(b,c,d,e){var a=document.getElementById(b);a&&(b=a.previousSibling,b.data="$!",a=a.dataset,c&&(a.dgst=c),d&&(a.msg=d),e&&(a.stck=e),b._reactRetry&&b._reactRetry())};$RX("'), Kb = x('$RX("'), Lb = x('"'), Mb = x(")<\/script>"), Nb = x(","), Ob = /[<\u2028\u2029]/g;
function Pb(a) {
  return JSON.stringify(a).replace(Ob, function(a2) {
    switch (a2) {
      case "<":
        return "\\u003c";
      case "\u2028":
        return "\\u2028";
      case "\u2029":
        return "\\u2029";
      default:
        throw Error("escapeJSStringsForInstructionScripts encountered a match it does not know how to replace. this means the match regex and the replacement characters are no longer in sync. This is a bug in React");
    }
  });
}
var O = Object.assign, Qb = Symbol.for("react.element"), Rb = Symbol.for("react.portal"), Sb = Symbol.for("react.fragment"), Tb = Symbol.for("react.strict_mode"), Ub = Symbol.for("react.profiler"), Vb = Symbol.for("react.provider"), Wb = Symbol.for("react.context"), Xb = Symbol.for("react.forward_ref"), Yb = Symbol.for("react.suspense"), Zb = Symbol.for("react.suspense_list"), $b = Symbol.for("react.memo"), ac = Symbol.for("react.lazy"), bc = Symbol.for("react.scope"), cc = Symbol.for("react.debug_trace_mode"), dc = Symbol.for("react.legacy_hidden"), ec = Symbol.for("react.default_value"), fc = Symbol.iterator;
function gc(a) {
  if (null == a) return null;
  if ("function" === typeof a) return a.displayName || a.name || null;
  if ("string" === typeof a) return a;
  switch (a) {
    case Sb:
      return "Fragment";
    case Rb:
      return "Portal";
    case Ub:
      return "Profiler";
    case Tb:
      return "StrictMode";
    case Yb:
      return "Suspense";
    case Zb:
      return "SuspenseList";
  }
  if ("object" === typeof a) switch (a.$$typeof) {
    case Wb:
      return (a.displayName || "Context") + ".Consumer";
    case Vb:
      return (a._context.displayName || "Context") + ".Provider";
    case Xb:
      var b = a.render;
      a = a.displayName;
      a || (a = b.displayName || b.name || "", a = "" !== a ? "ForwardRef(" + a + ")" : "ForwardRef");
      return a;
    case $b:
      return b = a.displayName || null, null !== b ? b : gc(a.type) || "Memo";
    case ac:
      b = a._payload;
      a = a._init;
      try {
        return gc(a(b));
      } catch (c) {
      }
  }
  return null;
}
var hc = {};
function ic(a, b) {
  a = a.contextTypes;
  if (!a) return hc;
  var c = {}, d;
  for (d in a) c[d] = b[d];
  return c;
}
var P = null;
function Q(a, b) {
  if (a !== b) {
    a.context._currentValue = a.parentValue;
    a = a.parent;
    var c = b.parent;
    if (null === a) {
      if (null !== c) throw Error("The stacks must reach the root at the same time. This is a bug in React.");
    } else {
      if (null === c) throw Error("The stacks must reach the root at the same time. This is a bug in React.");
      Q(a, c);
    }
    b.context._currentValue = b.value;
  }
}
function jc(a) {
  a.context._currentValue = a.parentValue;
  a = a.parent;
  null !== a && jc(a);
}
function kc(a) {
  var b = a.parent;
  null !== b && kc(b);
  a.context._currentValue = a.value;
}
function lc(a, b) {
  a.context._currentValue = a.parentValue;
  a = a.parent;
  if (null === a) throw Error("The depth must equal at least at zero before reaching the root. This is a bug in React.");
  a.depth === b.depth ? Q(a, b) : lc(a, b);
}
function mc(a, b) {
  var c = b.parent;
  if (null === c) throw Error("The depth must equal at least at zero before reaching the root. This is a bug in React.");
  a.depth === c.depth ? Q(a, c) : mc(a, c);
  b.context._currentValue = b.value;
}
function nc(a) {
  var b = P;
  b !== a && (null === b ? kc(a) : null === a ? jc(b) : b.depth === a.depth ? Q(b, a) : b.depth > a.depth ? lc(b, a) : mc(b, a), P = a);
}
var oc = { isMounted: function() {
  return false;
}, enqueueSetState: function(a, b) {
  a = a._reactInternals;
  null !== a.queue && a.queue.push(b);
}, enqueueReplaceState: function(a, b) {
  a = a._reactInternals;
  a.replace = true;
  a.queue = [b];
}, enqueueForceUpdate: function() {
} };
function pc(a, b, c, d) {
  var f2 = void 0 !== a.state ? a.state : null;
  a.updater = oc;
  a.props = c;
  a.state = f2;
  var e = { queue: [], replace: false };
  a._reactInternals = e;
  var g = b.contextType;
  a.context = "object" === typeof g && null !== g ? g._currentValue : d;
  g = b.getDerivedStateFromProps;
  "function" === typeof g && (g = g(c, f2), f2 = null === g || void 0 === g ? f2 : O({}, f2, g), a.state = f2);
  if ("function" !== typeof b.getDerivedStateFromProps && "function" !== typeof a.getSnapshotBeforeUpdate && ("function" === typeof a.UNSAFE_componentWillMount || "function" === typeof a.componentWillMount)) if (b = a.state, "function" === typeof a.componentWillMount && a.componentWillMount(), "function" === typeof a.UNSAFE_componentWillMount && a.UNSAFE_componentWillMount(), b !== a.state && oc.enqueueReplaceState(a, a.state, null), null !== e.queue && 0 < e.queue.length) if (b = e.queue, g = e.replace, e.queue = null, e.replace = false, g && 1 === b.length) a.state = b[0];
  else {
    e = g ? b[0] : a.state;
    f2 = true;
    for (g = g ? 1 : 0; g < b.length; g++) {
      var h = b[g];
      h = "function" === typeof h ? h.call(a, e, c, d) : h;
      null != h && (f2 ? (f2 = false, e = O({}, e, h)) : O(e, h));
    }
    a.state = e;
  }
  else e.queue = null;
}
var qc = { id: 1, overflow: "" };
function rc(a, b, c) {
  var d = a.id;
  a = a.overflow;
  var f2 = 32 - sc(d) - 1;
  d &= ~(1 << f2);
  c += 1;
  var e = 32 - sc(b) + f2;
  if (30 < e) {
    var g = f2 - f2 % 5;
    e = (d & (1 << g) - 1).toString(32);
    d >>= g;
    f2 -= g;
    return { id: 1 << 32 - sc(b) + f2 | c << f2 | d, overflow: e + a };
  }
  return { id: 1 << e | c << f2 | d, overflow: a };
}
var sc = Math.clz32 ? Math.clz32 : tc, uc = Math.log, vc = Math.LN2;
function tc(a) {
  a >>>= 0;
  return 0 === a ? 32 : 31 - (uc(a) / vc | 0) | 0;
}
function wc(a, b) {
  return a === b && (0 !== a || 1 / a === 1 / b) || a !== a && b !== b;
}
var xc = "function" === typeof Object.is ? Object.is : wc, R = null, yc = null, zc = null, S = null, T = false, Ac = false, U = 0, V = null, Bc = 0;
function W() {
  if (null === R) throw Error("Invalid hook call. Hooks can only be called inside of the body of a function component. This could happen for one of the following reasons:\n1. You might have mismatching versions of React and the renderer (such as React DOM)\n2. You might be breaking the Rules of Hooks\n3. You might have more than one copy of React in the same app\nSee https://reactjs.org/link/invalid-hook-call for tips about how to debug and fix this problem.");
  return R;
}
function Cc() {
  if (0 < Bc) throw Error("Rendered more hooks than during the previous render");
  return { memoizedState: null, queue: null, next: null };
}
function Dc() {
  null === S ? null === zc ? (T = false, zc = S = Cc()) : (T = true, S = zc) : null === S.next ? (T = false, S = S.next = Cc()) : (T = true, S = S.next);
  return S;
}
function Ec() {
  yc = R = null;
  Ac = false;
  zc = null;
  Bc = 0;
  S = V = null;
}
function Fc(a, b) {
  return "function" === typeof b ? b(a) : b;
}
function Gc(a, b, c) {
  R = W();
  S = Dc();
  if (T) {
    var d = S.queue;
    b = d.dispatch;
    if (null !== V && (c = V.get(d), void 0 !== c)) {
      V.delete(d);
      d = S.memoizedState;
      do
        d = a(d, c.action), c = c.next;
      while (null !== c);
      S.memoizedState = d;
      return [d, b];
    }
    return [S.memoizedState, b];
  }
  a = a === Fc ? "function" === typeof b ? b() : b : void 0 !== c ? c(b) : b;
  S.memoizedState = a;
  a = S.queue = { last: null, dispatch: null };
  a = a.dispatch = Hc.bind(null, R, a);
  return [S.memoizedState, a];
}
function Ic(a, b) {
  R = W();
  S = Dc();
  b = void 0 === b ? null : b;
  if (null !== S) {
    var c = S.memoizedState;
    if (null !== c && null !== b) {
      var d = c[1];
      a: if (null === d) d = false;
      else {
        for (var f2 = 0; f2 < d.length && f2 < b.length; f2++) if (!xc(b[f2], d[f2])) {
          d = false;
          break a;
        }
        d = true;
      }
      if (d) return c[0];
    }
  }
  a = a();
  S.memoizedState = [a, b];
  return a;
}
function Hc(a, b, c) {
  if (25 <= Bc) throw Error("Too many re-renders. React limits the number of renders to prevent an infinite loop.");
  if (a === R) if (Ac = true, a = { action: c, next: null }, null === V && (V = /* @__PURE__ */ new Map()), c = V.get(b), void 0 === c) V.set(b, a);
  else {
    for (b = c; null !== b.next; ) b = b.next;
    b.next = a;
  }
}
function Jc() {
  throw Error("startTransition cannot be called during server rendering.");
}
function Kc() {
}
var Mc = { readContext: function(a) {
  return a._currentValue;
}, useContext: function(a) {
  W();
  return a._currentValue;
}, useMemo: Ic, useReducer: Gc, useRef: function(a) {
  R = W();
  S = Dc();
  var b = S.memoizedState;
  return null === b ? (a = { current: a }, S.memoizedState = a) : b;
}, useState: function(a) {
  return Gc(Fc, a);
}, useInsertionEffect: Kc, useLayoutEffect: function() {
}, useCallback: function(a, b) {
  return Ic(function() {
    return a;
  }, b);
}, useImperativeHandle: Kc, useEffect: Kc, useDebugValue: Kc, useDeferredValue: function(a) {
  W();
  return a;
}, useTransition: function() {
  W();
  return [false, Jc];
}, useId: function() {
  var a = yc.treeContext;
  var b = a.overflow;
  a = a.id;
  a = (a & ~(1 << 32 - sc(a) - 1)).toString(32) + b;
  var c = Lc;
  if (null === c) throw Error("Invalid hook call. Hooks can only be called inside of the body of a function component.");
  b = U++;
  a = ":" + c.idPrefix + "R" + a;
  0 < b && (a += "H" + b.toString(32));
  return a + ":";
}, useMutableSource: function(a, b) {
  W();
  return b(a._source);
}, useSyncExternalStore: function(a, b, c) {
  if (void 0 === c) throw Error("Missing getServerSnapshot, which is required for server-rendered content. Will revert to client rendering.");
  return c();
} }, Lc = null, Nc = ba.__SECRET_INTERNALS_DO_NOT_USE_OR_YOU_WILL_BE_FIRED.ReactCurrentDispatcher;
function Oc(a) {
  console.error(a);
  return null;
}
function X$1() {
}
function Pc(a, b) {
  var c = a.pingedTasks;
  c.push(b);
  1 === c.length && setImmediate(function() {
    return Qc(a);
  });
}
function Rc(a, b, c, d, f2, e, g, h) {
  a.allPendingTasks++;
  null === c ? a.pendingRootTasks++ : c.pendingTasks++;
  var m2 = { node: b, ping: function() {
    return Pc(a, m2);
  }, blockedBoundary: c, blockedSegment: d, abortSet: f2, legacyContext: e, context: g, treeContext: h };
  f2.add(m2);
  return m2;
}
function Sc(a, b, c, d, f2, e) {
  return { status: 0, id: -1, index: b, parentFlushed: false, chunks: [], children: [], formatContext: d, boundary: c, lastPushedText: f2, textEmbedded: e };
}
function Y(a, b) {
  a = a.onError(b);
  if (null != a && "string" !== typeof a) throw Error('onError returned something with a type other than "string". onError should return a string and may return null or undefined but must not return anything else. It received something of type "' + typeof a + '" instead');
  return a;
}
function Tc(a, b) {
  var c = a.onShellError;
  c(b);
  c = a.onFatalError;
  c(b);
  null !== a.destination ? (a.status = 2, a.destination.destroy(b)) : (a.status = 1, a.fatalError = b);
}
function Uc(a, b, c, d, f2) {
  R = {};
  yc = b;
  U = 0;
  for (a = c(d, f2); Ac; ) Ac = false, U = 0, Bc += 1, S = null, a = c(d, f2);
  Ec();
  return a;
}
function Vc(a, b, c, d) {
  var f2 = c.render(), e = d.childContextTypes;
  if (null !== e && void 0 !== e) {
    var g = b.legacyContext;
    if ("function" !== typeof c.getChildContext) d = g;
    else {
      c = c.getChildContext();
      for (var h in c) if (!(h in e)) throw Error((gc(d) || "Unknown") + '.getChildContext(): key "' + h + '" is not defined in childContextTypes.');
      d = O({}, g, c);
    }
    b.legacyContext = d;
    Z(a, b, f2);
    b.legacyContext = g;
  } else Z(a, b, f2);
}
function Wc(a, b) {
  if (a && a.defaultProps) {
    b = O({}, b);
    a = a.defaultProps;
    for (var c in a) void 0 === b[c] && (b[c] = a[c]);
    return b;
  }
  return b;
}
function Xc(a, b, c, d, f2) {
  if ("function" === typeof c) if (c.prototype && c.prototype.isReactComponent) {
    f2 = ic(c, b.legacyContext);
    var e = c.contextType;
    e = new c(d, "object" === typeof e && null !== e ? e._currentValue : f2);
    pc(e, c, d, f2);
    Vc(a, b, e, c);
  } else {
    e = ic(c, b.legacyContext);
    f2 = Uc(a, b, c, d, e);
    var g = 0 !== U;
    if ("object" === typeof f2 && null !== f2 && "function" === typeof f2.render && void 0 === f2.$$typeof) pc(f2, c, d, e), Vc(a, b, f2, c);
    else if (g) {
      d = b.treeContext;
      b.treeContext = rc(d, 1, 0);
      try {
        Z(a, b, f2);
      } finally {
        b.treeContext = d;
      }
    } else Z(a, b, f2);
  }
  else if ("string" === typeof c) {
    f2 = b.blockedSegment;
    e = Pa(f2.chunks, c, d, a.responseState, f2.formatContext);
    f2.lastPushedText = false;
    g = f2.formatContext;
    f2.formatContext = ya(g, c, d);
    Yc(a, b, e);
    f2.formatContext = g;
    switch (c) {
      case "area":
      case "base":
      case "br":
      case "col":
      case "embed":
      case "hr":
      case "img":
      case "input":
      case "keygen":
      case "link":
      case "meta":
      case "param":
      case "source":
      case "track":
      case "wbr":
        break;
      default:
        f2.chunks.push(Qa, c, Ra);
    }
    f2.lastPushedText = false;
  } else {
    switch (c) {
      case dc:
      case cc:
      case Tb:
      case Ub:
      case Sb:
        Z(a, b, d.children);
        return;
      case Zb:
        Z(
          a,
          b,
          d.children
        );
        return;
      case bc:
        throw Error("ReactDOMServer does not yet support scope components.");
      case Yb:
        a: {
          c = b.blockedBoundary;
          f2 = b.blockedSegment;
          e = d.fallback;
          d = d.children;
          g = /* @__PURE__ */ new Set();
          var h = { id: null, rootSegmentID: -1, parentFlushed: false, pendingTasks: 0, forceClientRender: false, completedSegments: [], byteSize: 0, fallbackAbortableTasks: g, errorDigest: null }, m2 = Sc(a, f2.chunks.length, h, f2.formatContext, false, false);
          f2.children.push(m2);
          f2.lastPushedText = false;
          var n2 = Sc(a, 0, null, f2.formatContext, false, false);
          n2.parentFlushed = true;
          b.blockedBoundary = h;
          b.blockedSegment = n2;
          try {
            if (Yc(a, b, d), n2.lastPushedText && n2.textEmbedded && n2.chunks.push(za), n2.status = 1, Zc(h, n2), 0 === h.pendingTasks) break a;
          } catch (p2) {
            n2.status = 4, h.forceClientRender = true, h.errorDigest = Y(a, p2);
          } finally {
            b.blockedBoundary = c, b.blockedSegment = f2;
          }
          b = Rc(a, e, c, m2, g, b.legacyContext, b.context, b.treeContext);
          a.pingedTasks.push(b);
        }
        return;
    }
    if ("object" === typeof c && null !== c) switch (c.$$typeof) {
      case Xb:
        d = Uc(a, b, c.render, d, f2);
        if (0 !== U) {
          c = b.treeContext;
          b.treeContext = rc(c, 1, 0);
          try {
            Z(a, b, d);
          } finally {
            b.treeContext = c;
          }
        } else Z(
          a,
          b,
          d
        );
        return;
      case $b:
        c = c.type;
        d = Wc(c, d);
        Xc(a, b, c, d, f2);
        return;
      case Vb:
        f2 = d.children;
        c = c._context;
        d = d.value;
        e = c._currentValue;
        c._currentValue = d;
        g = P;
        P = d = { parent: g, depth: null === g ? 0 : g.depth + 1, context: c, parentValue: e, value: d };
        b.context = d;
        Z(a, b, f2);
        a = P;
        if (null === a) throw Error("Tried to pop a Context at the root of the app. This is a bug in React.");
        d = a.parentValue;
        a.context._currentValue = d === ec ? a.context._defaultValue : d;
        a = P = a.parent;
        b.context = a;
        return;
      case Wb:
        d = d.children;
        d = d(c._currentValue);
        Z(a, b, d);
        return;
      case ac:
        f2 = c._init;
        c = f2(c._payload);
        d = Wc(c, d);
        Xc(a, b, c, d, void 0);
        return;
    }
    throw Error("Element type is invalid: expected a string (for built-in components) or a class/function (for composite components) but got: " + ((null == c ? c : typeof c) + "."));
  }
}
function Z(a, b, c) {
  b.node = c;
  if ("object" === typeof c && null !== c) {
    switch (c.$$typeof) {
      case Qb:
        Xc(a, b, c.type, c.props, c.ref);
        return;
      case Rb:
        throw Error("Portals are not currently supported by the server renderer. Render them conditionally so that they only appear on the client render.");
      case ac:
        var d = c._init;
        c = d(c._payload);
        Z(a, b, c);
        return;
    }
    if (qa(c)) {
      $c(a, b, c);
      return;
    }
    null === c || "object" !== typeof c ? d = null : (d = fc && c[fc] || c["@@iterator"], d = "function" === typeof d ? d : null);
    if (d && (d = d.call(c))) {
      c = d.next();
      if (!c.done) {
        var f2 = [];
        do
          f2.push(c.value), c = d.next();
        while (!c.done);
        $c(a, b, f2);
      }
      return;
    }
    a = Object.prototype.toString.call(c);
    throw Error("Objects are not valid as a React child (found: " + ("[object Object]" === a ? "object with keys {" + Object.keys(c).join(", ") + "}" : a) + "). If you meant to render a collection of children, use an array instead.");
  }
  "string" === typeof c ? (d = b.blockedSegment, d.lastPushedText = Aa(b.blockedSegment.chunks, c, a.responseState, d.lastPushedText)) : "number" === typeof c && (d = b.blockedSegment, d.lastPushedText = Aa(
    b.blockedSegment.chunks,
    "" + c,
    a.responseState,
    d.lastPushedText
  ));
}
function $c(a, b, c) {
  for (var d = c.length, f2 = 0; f2 < d; f2++) {
    var e = b.treeContext;
    b.treeContext = rc(e, d, f2);
    try {
      Yc(a, b, c[f2]);
    } finally {
      b.treeContext = e;
    }
  }
}
function Yc(a, b, c) {
  var d = b.blockedSegment.formatContext, f2 = b.legacyContext, e = b.context;
  try {
    return Z(a, b, c);
  } catch (m2) {
    if (Ec(), "object" === typeof m2 && null !== m2 && "function" === typeof m2.then) {
      c = m2;
      var g = b.blockedSegment, h = Sc(a, g.chunks.length, null, g.formatContext, g.lastPushedText, true);
      g.children.push(h);
      g.lastPushedText = false;
      a = Rc(a, b.node, b.blockedBoundary, h, b.abortSet, b.legacyContext, b.context, b.treeContext).ping;
      c.then(a, a);
      b.blockedSegment.formatContext = d;
      b.legacyContext = f2;
      b.context = e;
      nc(e);
    } else throw b.blockedSegment.formatContext = d, b.legacyContext = f2, b.context = e, nc(e), m2;
  }
}
function ad(a) {
  var b = a.blockedBoundary;
  a = a.blockedSegment;
  a.status = 3;
  bd(this, b, a);
}
function cd(a, b, c) {
  var d = a.blockedBoundary;
  a.blockedSegment.status = 3;
  null === d ? (b.allPendingTasks--, 2 !== b.status && (b.status = 2, null !== b.destination && b.destination.end())) : (d.pendingTasks--, d.forceClientRender || (d.forceClientRender = true, d.errorDigest = b.onError(void 0 === c ? Error("The render was aborted by the server without a reason.") : c), d.parentFlushed && b.clientRenderedBoundaries.push(d)), d.fallbackAbortableTasks.forEach(function(a2) {
    return cd(a2, b, c);
  }), d.fallbackAbortableTasks.clear(), b.allPendingTasks--, 0 === b.allPendingTasks && (a = b.onAllReady, a()));
}
function Zc(a, b) {
  if (0 === b.chunks.length && 1 === b.children.length && null === b.children[0].boundary) {
    var c = b.children[0];
    c.id = b.id;
    c.parentFlushed = true;
    1 === c.status && Zc(a, c);
  } else a.completedSegments.push(b);
}
function bd(a, b, c) {
  if (null === b) {
    if (c.parentFlushed) {
      if (null !== a.completedRootSegment) throw Error("There can only be one root segment. This is a bug in React.");
      a.completedRootSegment = c;
    }
    a.pendingRootTasks--;
    0 === a.pendingRootTasks && (a.onShellError = X$1, b = a.onShellReady, b());
  } else b.pendingTasks--, b.forceClientRender || (0 === b.pendingTasks ? (c.parentFlushed && 1 === c.status && Zc(b, c), b.parentFlushed && a.completedBoundaries.push(b), b.fallbackAbortableTasks.forEach(ad, a), b.fallbackAbortableTasks.clear()) : c.parentFlushed && 1 === c.status && (Zc(b, c), 1 === b.completedSegments.length && b.parentFlushed && a.partialBoundaries.push(b)));
  a.allPendingTasks--;
  0 === a.allPendingTasks && (a = a.onAllReady, a());
}
function Qc(a) {
  if (2 !== a.status) {
    var b = P, c = Nc.current;
    Nc.current = Mc;
    var d = Lc;
    Lc = a.responseState;
    try {
      var f2 = a.pingedTasks, e;
      for (e = 0; e < f2.length; e++) {
        var g = f2[e];
        var h = a, m2 = g.blockedSegment;
        if (0 === m2.status) {
          nc(g.context);
          try {
            Z(h, g, g.node), m2.lastPushedText && m2.textEmbedded && m2.chunks.push(za), g.abortSet.delete(g), m2.status = 1, bd(h, g.blockedBoundary, m2);
          } catch (E2) {
            if (Ec(), "object" === typeof E2 && null !== E2 && "function" === typeof E2.then) {
              var n2 = g.ping;
              E2.then(n2, n2);
            } else {
              g.abortSet.delete(g);
              m2.status = 4;
              var p2 = g.blockedBoundary, v2 = E2, C2 = Y(h, v2);
              null === p2 ? Tc(h, v2) : (p2.pendingTasks--, p2.forceClientRender || (p2.forceClientRender = true, p2.errorDigest = C2, p2.parentFlushed && h.clientRenderedBoundaries.push(p2)));
              h.allPendingTasks--;
              if (0 === h.allPendingTasks) {
                var D2 = h.onAllReady;
                D2();
              }
            }
          } finally {
          }
        }
      }
      f2.splice(0, e);
      null !== a.destination && dd(a, a.destination);
    } catch (E2) {
      Y(a, E2), Tc(a, E2);
    } finally {
      Lc = d, Nc.current = c, c === Mc && nc(b);
    }
  }
}
function ed(a, b, c) {
  c.parentFlushed = true;
  switch (c.status) {
    case 0:
      var d = c.id = a.nextSegmentId++;
      c.lastPushedText = false;
      c.textEmbedded = false;
      a = a.responseState;
      r(b, Sa);
      r(b, a.placeholderPrefix);
      a = d.toString(16);
      r(b, a);
      return w(b, Ta);
    case 1:
      c.status = 2;
      var f2 = true;
      d = c.chunks;
      var e = 0;
      c = c.children;
      for (var g = 0; g < c.length; g++) {
        for (f2 = c[g]; e < f2.index; e++) r(b, d[e]);
        f2 = fd(a, b, f2);
      }
      for (; e < d.length - 1; e++) r(b, d[e]);
      e < d.length && (f2 = w(b, d[e]));
      return f2;
    default:
      throw Error("Aborted, errored or already flushed boundaries should not be flushed again. This is a bug in React.");
  }
}
function fd(a, b, c) {
  var d = c.boundary;
  if (null === d) return ed(a, b, c);
  d.parentFlushed = true;
  if (d.forceClientRender) d = d.errorDigest, w(b, Xa), r(b, Za), d && (r(b, ab), r(b, F(d)), r(b, $a)), w(b, bb), ed(a, b, c);
  else if (0 < d.pendingTasks) {
    d.rootSegmentID = a.nextSegmentId++;
    0 < d.completedSegments.length && a.partialBoundaries.push(d);
    var f2 = a.responseState;
    var e = f2.nextSuspenseID++;
    f2 = x(f2.boundaryPrefix + e.toString(16));
    d = d.id = f2;
    cb(b, a.responseState, d);
    ed(a, b, c);
  } else if (d.byteSize > a.progressiveChunkSize) d.rootSegmentID = a.nextSegmentId++, a.completedBoundaries.push(d), cb(b, a.responseState, d.id), ed(a, b, c);
  else {
    w(b, Ua);
    c = d.completedSegments;
    if (1 !== c.length) throw Error("A previously unvisited boundary must have exactly one root segment. This is a bug in React.");
    fd(a, b, c[0]);
  }
  return w(b, Ya);
}
function gd(a, b, c) {
  yb(b, a.responseState, c.formatContext, c.id);
  fd(a, b, c);
  return zb(b, c.formatContext);
}
function hd(a, b, c) {
  for (var d = c.completedSegments, f2 = 0; f2 < d.length; f2++) id(a, b, c, d[f2]);
  d.length = 0;
  a = a.responseState;
  d = c.id;
  c = c.rootSegmentID;
  r(b, a.startInlineScript);
  a.sentCompleteBoundaryFunction ? r(b, Gb) : (a.sentCompleteBoundaryFunction = true, r(b, Fb));
  if (null === d) throw Error("An ID must have been assigned before we can complete the boundary.");
  c = c.toString(16);
  r(b, d);
  r(b, Hb);
  r(b, a.segmentPrefix);
  r(b, c);
  return w(b, Ib);
}
function id(a, b, c, d) {
  if (2 === d.status) return true;
  var f2 = d.id;
  if (-1 === f2) {
    if (-1 === (d.id = c.rootSegmentID)) throw Error("A root segment ID must have been assigned by now. This is a bug in React.");
    return gd(a, b, d);
  }
  gd(a, b, d);
  a = a.responseState;
  r(b, a.startInlineScript);
  a.sentCompleteSegmentFunction ? r(b, Bb) : (a.sentCompleteSegmentFunction = true, r(b, Ab));
  r(b, a.segmentPrefix);
  f2 = f2.toString(16);
  r(b, f2);
  r(b, Cb);
  r(b, a.placeholderPrefix);
  r(b, f2);
  return w(b, Db);
}
function dd(a, b) {
  k = new Uint8Array(2048);
  l$1 = 0;
  q = true;
  try {
    var c = a.completedRootSegment;
    if (null !== c && 0 === a.pendingRootTasks) {
      fd(a, b, c);
      a.completedRootSegment = null;
      var d = a.responseState.bootstrapChunks;
      for (c = 0; c < d.length - 1; c++) r(b, d[c]);
      c < d.length && w(b, d[c]);
    }
    var f2 = a.clientRenderedBoundaries, e;
    for (e = 0; e < f2.length; e++) {
      var g = f2[e];
      d = b;
      var h = a.responseState, m2 = g.id, n2 = g.errorDigest, p2 = g.errorMessage, v2 = g.errorComponentStack;
      r(d, h.startInlineScript);
      h.sentClientRenderFunction ? r(d, Kb) : (h.sentClientRenderFunction = true, r(d, Jb));
      if (null === m2) throw Error("An ID must have been assigned before we can complete the boundary.");
      r(d, m2);
      r(d, Lb);
      if (n2 || p2 || v2) r(d, Nb), r(d, Pb(n2 || ""));
      if (p2 || v2) r(d, Nb), r(d, Pb(p2 || ""));
      v2 && (r(d, Nb), r(d, Pb(v2)));
      if (!w(d, Mb)) {
        a.destination = null;
        e++;
        f2.splice(0, e);
        return;
      }
    }
    f2.splice(0, e);
    var C2 = a.completedBoundaries;
    for (e = 0; e < C2.length; e++) if (!hd(a, b, C2[e])) {
      a.destination = null;
      e++;
      C2.splice(0, e);
      return;
    }
    C2.splice(0, e);
    ca(b);
    k = new Uint8Array(2048);
    l$1 = 0;
    q = true;
    var D2 = a.partialBoundaries;
    for (e = 0; e < D2.length; e++) {
      var E2 = D2[e];
      a: {
        f2 = a;
        g = b;
        var na2 = E2.completedSegments;
        for (h = 0; h < na2.length; h++) if (!id(f2, g, E2, na2[h])) {
          h++;
          na2.splice(0, h);
          var Eb2 = false;
          break a;
        }
        na2.splice(0, h);
        Eb2 = true;
      }
      if (!Eb2) {
        a.destination = null;
        e++;
        D2.splice(0, e);
        return;
      }
    }
    D2.splice(0, e);
    var oa2 = a.completedBoundaries;
    for (e = 0; e < oa2.length; e++) if (!hd(a, b, oa2[e])) {
      a.destination = null;
      e++;
      oa2.splice(0, e);
      return;
    }
    oa2.splice(0, e);
  } finally {
    ca(b), "function" === typeof b.flush && b.flush(), 0 === a.allPendingTasks && 0 === a.pingedTasks.length && 0 === a.clientRenderedBoundaries.length && 0 === a.completedBoundaries.length && b.end();
  }
}
function jd(a) {
  setImmediate(function() {
    return Qc(a);
  });
}
function kd(a, b) {
  if (1 === a.status) a.status = 2, b.destroy(a.fatalError);
  else if (2 !== a.status && null === a.destination) {
    a.destination = b;
    try {
      dd(a, b);
    } catch (c) {
      Y(a, c), Tc(a, c);
    }
  }
}
function ld(a, b) {
  try {
    var c = a.abortableTasks;
    c.forEach(function(c2) {
      return cd(c2, a, b);
    });
    c.clear();
    null !== a.destination && dd(a, a.destination);
  } catch (d) {
    Y(a, d), Tc(a, d);
  }
}
function md(a, b) {
  return function() {
    return kd(b, a);
  };
}
function nd(a, b) {
  return function() {
    return ld(a, b);
  };
}
function od(a, b) {
  var c = b ? b.identifierPrefix : void 0, d = b ? b.nonce : void 0, f2 = b ? b.bootstrapScriptContent : void 0, e = b ? b.bootstrapScripts : void 0;
  var g = b ? b.bootstrapModules : void 0;
  c = void 0 === c ? "" : c;
  d = void 0 === d ? ra : x('<script nonce="' + F(d) + '">');
  var h = [];
  void 0 !== f2 && h.push(d, ("" + f2).replace(wa, xa), sa);
  if (void 0 !== e) for (f2 = 0; f2 < e.length; f2++) h.push(ta, F(e[f2]), va);
  if (void 0 !== g) for (e = 0; e < g.length; e++) h.push(ua, F(g[e]), va);
  g = {
    bootstrapChunks: h,
    startInlineScript: d,
    placeholderPrefix: x(c + "P:"),
    segmentPrefix: x(c + "S:"),
    boundaryPrefix: c + "B:",
    idPrefix: c,
    nextSuspenseID: 0,
    sentCompleteSegmentFunction: false,
    sentCompleteBoundaryFunction: false,
    sentClientRenderFunction: false
  };
  e = b ? b.namespaceURI : void 0;
  e = G("http://www.w3.org/2000/svg" === e ? 2 : "http://www.w3.org/1998/Math/MathML" === e ? 3 : 0, null);
  f2 = b ? b.progressiveChunkSize : void 0;
  d = b ? b.onError : void 0;
  h = b ? b.onAllReady : void 0;
  var m2 = b ? b.onShellReady : void 0, n2 = b ? b.onShellError : void 0;
  b = [];
  c = /* @__PURE__ */ new Set();
  g = {
    destination: null,
    responseState: g,
    progressiveChunkSize: void 0 === f2 ? 12800 : f2,
    status: 0,
    fatalError: null,
    nextSegmentId: 0,
    allPendingTasks: 0,
    pendingRootTasks: 0,
    completedRootSegment: null,
    abortableTasks: c,
    pingedTasks: b,
    clientRenderedBoundaries: [],
    completedBoundaries: [],
    partialBoundaries: [],
    onError: void 0 === d ? Oc : d,
    onAllReady: void 0 === h ? X$1 : h,
    onShellReady: void 0 === m2 ? X$1 : m2,
    onShellError: void 0 === n2 ? X$1 : n2,
    onFatalError: X$1
  };
  e = Sc(g, 0, null, e, false, false);
  e.parentFlushed = true;
  a = Rc(g, a, null, e, c, hc, null, qc);
  b.push(a);
  return g;
}
reactDomServer_node_production_min.renderToPipeableStream = function(a, b) {
  var c = od(a, b), d = false;
  jd(c);
  return { pipe: function(a2) {
    if (d) throw Error("React currently only supports piping to one writable stream.");
    d = true;
    kd(c, a2);
    a2.on("drain", md(a2, c));
    a2.on("error", nd(c, Error("The destination stream errored while writing data.")));
    a2.on("close", nd(c, Error("The destination stream closed early.")));
    return a2;
  }, abort: function(a2) {
    ld(c, a2);
  } };
};
reactDomServer_node_production_min.version = "18.3.1";
var l, s;
{
  l = reactDomServerLegacy_node_production_min;
  s = reactDomServer_node_production_min;
}
l.version;
var renderToString = l.renderToString;
l.renderToStaticMarkup;
l.renderToNodeStream;
l.renderToStaticNodeStream;
s.renderToPipeableStream;
/**
 * @remix-run/router v1.23.4
 *
 * Copyright (c) Remix Software Inc.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE.md file in the root directory of this source tree.
 *
 * @license MIT
 */
function _extends$1() {
  return _extends$1 = Object.assign ? Object.assign.bind() : function(n2) {
    for (var e = 1; e < arguments.length; e++) {
      var t2 = arguments[e];
      for (var r2 in t2) ({}).hasOwnProperty.call(t2, r2) && (n2[r2] = t2[r2]);
    }
    return n2;
  }, _extends$1.apply(null, arguments);
}
var Action;
(function(Action2) {
  Action2["Pop"] = "POP";
  Action2["Push"] = "PUSH";
  Action2["Replace"] = "REPLACE";
})(Action || (Action = {}));
function invariant(value, message) {
  if (value === false || value === null || typeof value === "undefined") {
    throw new Error(message);
  }
}
function warning(cond, message) {
  if (!cond) {
    if (typeof console !== "undefined") console.warn(message);
    try {
      throw new Error(message);
    } catch (e) {
    }
  }
}
function createPath(_ref) {
  let {
    pathname = "/",
    search = "",
    hash = ""
  } = _ref;
  if (search && search !== "?") pathname += search.charAt(0) === "?" ? search : "?" + search;
  if (hash && hash !== "#") pathname += hash.charAt(0) === "#" ? hash : "#" + hash;
  return pathname;
}
function parsePath(path) {
  let parsedPath = {};
  if (path) {
    let hashIndex = path.indexOf("#");
    if (hashIndex >= 0) {
      parsedPath.hash = path.substr(hashIndex);
      path = path.substr(0, hashIndex);
    }
    let searchIndex = path.indexOf("?");
    if (searchIndex >= 0) {
      parsedPath.search = path.substr(searchIndex);
      path = path.substr(0, searchIndex);
    }
    if (path) {
      parsedPath.pathname = path;
    }
  }
  return parsedPath;
}
var ResultType;
(function(ResultType2) {
  ResultType2["data"] = "data";
  ResultType2["deferred"] = "deferred";
  ResultType2["redirect"] = "redirect";
  ResultType2["error"] = "error";
})(ResultType || (ResultType = {}));
function matchRoutes(routes, locationArg, basename) {
  if (basename === void 0) {
    basename = "/";
  }
  return matchRoutesImpl(routes, locationArg, basename);
}
function matchRoutesImpl(routes, locationArg, basename, allowPartial) {
  let location = typeof locationArg === "string" ? parsePath(locationArg) : locationArg;
  let pathname = stripBasename(location.pathname || "/", basename);
  if (pathname == null) {
    return null;
  }
  let branches = flattenRoutes(routes);
  rankRouteBranches(branches);
  let matches = null;
  let decoded = decodePath(pathname);
  for (let i = 0; matches == null && i < branches.length; ++i) {
    matches = matchRouteBranch(branches[i], decoded);
  }
  return matches;
}
function flattenRoutes(routes, branches, parentsMeta, parentPath) {
  if (branches === void 0) {
    branches = [];
  }
  if (parentsMeta === void 0) {
    parentsMeta = [];
  }
  if (parentPath === void 0) {
    parentPath = "";
  }
  let flattenRoute = (route, index, relativePath) => {
    let meta = {
      relativePath: relativePath === void 0 ? route.path || "" : relativePath,
      caseSensitive: route.caseSensitive === true,
      childrenIndex: index,
      route
    };
    if (meta.relativePath.startsWith("/")) {
      invariant(meta.relativePath.startsWith(parentPath), 'Absolute route path "' + meta.relativePath + '" nested under path ' + ('"' + parentPath + '" is not valid. An absolute child route path ') + "must start with the combined path of all its parent routes.");
      meta.relativePath = meta.relativePath.slice(parentPath.length);
    }
    let path = joinPaths([parentPath, meta.relativePath]);
    let routesMeta = parentsMeta.concat(meta);
    if (route.children && route.children.length > 0) {
      invariant(
        // Our types know better, but runtime JS may not!
        // @ts-expect-error
        route.index !== true,
        "Index routes must not have child routes. Please remove " + ('all child routes from route path "' + path + '".')
      );
      flattenRoutes(route.children, branches, routesMeta, path);
    }
    if (route.path == null && !route.index) {
      return;
    }
    branches.push({
      path,
      score: computeScore(path, route.index),
      routesMeta
    });
  };
  routes.forEach((route, index) => {
    var _route$path;
    if (route.path === "" || !((_route$path = route.path) != null && _route$path.includes("?"))) {
      flattenRoute(route, index);
    } else {
      for (let exploded of explodeOptionalSegments(route.path)) {
        flattenRoute(route, index, exploded);
      }
    }
  });
  return branches;
}
function explodeOptionalSegments(path) {
  let segments = path.split("/");
  if (segments.length === 0) return [];
  let [first, ...rest] = segments;
  let isOptional = first.endsWith("?");
  let required = first.replace(/\?$/, "");
  if (rest.length === 0) {
    return isOptional ? [required, ""] : [required];
  }
  let restExploded = explodeOptionalSegments(rest.join("/"));
  let result = [];
  result.push(...restExploded.map((subpath) => subpath === "" ? required : [required, subpath].join("/")));
  if (isOptional) {
    result.push(...restExploded);
  }
  return result.map((exploded) => path.startsWith("/") && exploded === "" ? "/" : exploded);
}
function rankRouteBranches(branches) {
  branches.sort((a, b) => a.score !== b.score ? b.score - a.score : compareIndexes(a.routesMeta.map((meta) => meta.childrenIndex), b.routesMeta.map((meta) => meta.childrenIndex)));
}
const paramRe = /^:[\w-]+$/;
const dynamicSegmentValue = 3;
const indexRouteValue = 2;
const emptySegmentValue = 1;
const staticSegmentValue = 10;
const splatPenalty = -2;
const isSplat = (s2) => s2 === "*";
function computeScore(path, index) {
  let segments = path.split("/");
  let initialScore = segments.length;
  if (segments.some(isSplat)) {
    initialScore += splatPenalty;
  }
  if (index) {
    initialScore += indexRouteValue;
  }
  return segments.filter((s2) => !isSplat(s2)).reduce((score, segment) => score + (paramRe.test(segment) ? dynamicSegmentValue : segment === "" ? emptySegmentValue : staticSegmentValue), initialScore);
}
function compareIndexes(a, b) {
  let siblings = a.length === b.length && a.slice(0, -1).every((n2, i) => n2 === b[i]);
  return siblings ? (
    // If two routes are siblings, we should try to match the earlier sibling
    // first. This allows people to have fine-grained control over the matching
    // behavior by simply putting routes with identical paths in the order they
    // want them tried.
    a[a.length - 1] - b[b.length - 1]
  ) : (
    // Otherwise, it doesn't really make sense to rank non-siblings by index,
    // so they sort equally.
    0
  );
}
function matchRouteBranch(branch, pathname, allowPartial) {
  let {
    routesMeta
  } = branch;
  let matchedParams = {};
  let matchedPathname = "/";
  let matches = [];
  for (let i = 0; i < routesMeta.length; ++i) {
    let meta = routesMeta[i];
    let end = i === routesMeta.length - 1;
    let remainingPathname = matchedPathname === "/" ? pathname : pathname.slice(matchedPathname.length) || "/";
    let match = matchPath({
      path: meta.relativePath,
      caseSensitive: meta.caseSensitive,
      end
    }, remainingPathname);
    let route = meta.route;
    if (!match) {
      return null;
    }
    Object.assign(matchedParams, match.params);
    matches.push({
      // TODO: Can this as be avoided?
      params: matchedParams,
      pathname: joinPaths([matchedPathname, match.pathname]),
      pathnameBase: normalizePathname(joinPaths([matchedPathname, match.pathnameBase])),
      route
    });
    if (match.pathnameBase !== "/") {
      matchedPathname = joinPaths([matchedPathname, match.pathnameBase]);
    }
  }
  return matches;
}
function matchPath(pattern, pathname) {
  if (typeof pattern === "string") {
    pattern = {
      path: pattern,
      caseSensitive: false,
      end: true
    };
  }
  let [matcher, compiledParams] = compilePath(pattern.path, pattern.caseSensitive, pattern.end);
  let match = pathname.match(matcher);
  if (!match) return null;
  let matchedPathname = match[0];
  let pathnameBase = matchedPathname.replace(/(.)\/+$/, "$1");
  let captureGroups = match.slice(1);
  let params = compiledParams.reduce((memo, _ref, index) => {
    let {
      paramName,
      isOptional
    } = _ref;
    if (paramName === "*") {
      let splatValue = captureGroups[index] || "";
      pathnameBase = matchedPathname.slice(0, matchedPathname.length - splatValue.length).replace(/(.)\/+$/, "$1");
    }
    const value = captureGroups[index];
    if (isOptional && !value) {
      memo[paramName] = void 0;
    } else {
      memo[paramName] = (value || "").replace(/%2F/g, "/");
    }
    return memo;
  }, {});
  return {
    params,
    pathname: matchedPathname,
    pathnameBase,
    pattern
  };
}
function compilePath(path, caseSensitive, end) {
  if (caseSensitive === void 0) {
    caseSensitive = false;
  }
  if (end === void 0) {
    end = true;
  }
  warning(path === "*" || !path.endsWith("*") || path.endsWith("/*"), 'Route path "' + path + '" will be treated as if it were ' + ('"' + path.replace(/\*$/, "/*") + '" because the `*` character must ') + "always follow a `/` in the pattern. To get rid of this warning, " + ('please change the route path to "' + path.replace(/\*$/, "/*") + '".'));
  let params = [];
  let regexpSource = "^" + path.replace(/\/*\*?$/, "").replace(/^\/*/, "/").replace(/[\\.*+^${}|()[\]]/g, "\\$&").replace(/\/:([\w-]+)(\?)?/g, (_, paramName, isOptional) => {
    params.push({
      paramName,
      isOptional: isOptional != null
    });
    return isOptional ? "/?([^\\/]+)?" : "/([^\\/]+)";
  });
  if (path.endsWith("*")) {
    params.push({
      paramName: "*"
    });
    regexpSource += path === "*" || path === "/*" ? "(.*)$" : "(?:\\/(.+)|\\/*)$";
  } else if (end) {
    regexpSource += "\\/*$";
  } else if (path !== "" && path !== "/") {
    regexpSource += "(?:(?=\\/|$))";
  } else ;
  let matcher = new RegExp(regexpSource, caseSensitive ? void 0 : "i");
  return [matcher, params];
}
function decodePath(value) {
  try {
    return value.split("/").map((v2) => decodeURIComponent(v2).replace(/\//g, "%2F")).join("/");
  } catch (error) {
    warning(false, 'The URL path "' + value + '" could not be decoded because it is is a malformed URL segment. This is probably due to a bad percent ' + ("encoding (" + error + ")."));
    return value;
  }
}
function stripBasename(pathname, basename) {
  if (basename === "/") return pathname;
  if (!pathname.toLowerCase().startsWith(basename.toLowerCase())) {
    return null;
  }
  let startIndex = basename.endsWith("/") ? basename.length - 1 : basename.length;
  let nextChar = pathname.charAt(startIndex);
  if (nextChar && nextChar !== "/") {
    return null;
  }
  return pathname.slice(startIndex) || "/";
}
function resolvePath(to, fromPathname) {
  if (fromPathname === void 0) {
    fromPathname = "/";
  }
  let {
    pathname: toPathname,
    search = "",
    hash = ""
  } = typeof to === "string" ? parsePath(to) : to;
  let pathname;
  if (toPathname) {
    toPathname = removeDoubleSlashes(toPathname);
    if (toPathname.startsWith("/")) {
      pathname = resolvePathname(toPathname.substring(1), "/");
    } else {
      pathname = resolvePathname(toPathname, fromPathname);
    }
  } else {
    pathname = fromPathname;
  }
  return {
    pathname,
    search: normalizeSearch(search),
    hash: normalizeHash(hash)
  };
}
function resolvePathname(relativePath, fromPathname) {
  let segments = fromPathname.replace(/\/+$/, "").split("/");
  let relativeSegments = relativePath.split("/");
  relativeSegments.forEach((segment) => {
    if (segment === "..") {
      if (segments.length > 1) segments.pop();
    } else if (segment !== ".") {
      segments.push(segment);
    }
  });
  return segments.length > 1 ? segments.join("/") : "/";
}
function getInvalidPathError(char, field, dest, path) {
  return "Cannot include a '" + char + "' character in a manually specified " + ("`to." + field + "` field [" + JSON.stringify(path) + "].  Please separate it out to the ") + ("`to." + dest + "` field. Alternatively you may provide the full path as ") + 'a string in <Link to="..."> and the router will parse it for you.';
}
function getPathContributingMatches(matches) {
  return matches.filter((match, index) => index === 0 || match.route.path && match.route.path.length > 0);
}
function getResolveToMatches(matches, v7_relativeSplatPath) {
  let pathMatches = getPathContributingMatches(matches);
  if (v7_relativeSplatPath) {
    return pathMatches.map((match, idx) => idx === pathMatches.length - 1 ? match.pathname : match.pathnameBase);
  }
  return pathMatches.map((match) => match.pathnameBase);
}
function resolveTo(toArg, routePathnames, locationPathname, isPathRelative) {
  if (isPathRelative === void 0) {
    isPathRelative = false;
  }
  let to;
  if (typeof toArg === "string") {
    to = parsePath(toArg);
  } else {
    to = _extends$1({}, toArg);
    invariant(!to.pathname || !to.pathname.includes("?"), getInvalidPathError("?", "pathname", "search", to));
    invariant(!to.pathname || !to.pathname.includes("#"), getInvalidPathError("#", "pathname", "hash", to));
    invariant(!to.search || !to.search.includes("#"), getInvalidPathError("#", "search", "hash", to));
  }
  let isEmptyPath = toArg === "" || to.pathname === "";
  let toPathname = isEmptyPath ? "/" : to.pathname;
  let from;
  if (toPathname == null) {
    from = locationPathname;
  } else {
    let routePathnameIndex = routePathnames.length - 1;
    if (!isPathRelative && toPathname.startsWith("..")) {
      let toSegments = toPathname.split("/");
      while (toSegments[0] === "..") {
        toSegments.shift();
        routePathnameIndex -= 1;
      }
      to.pathname = toSegments.join("/");
    }
    from = routePathnameIndex >= 0 ? routePathnames[routePathnameIndex] : "/";
  }
  let path = resolvePath(to, from);
  let hasExplicitTrailingSlash = toPathname && toPathname !== "/" && toPathname.endsWith("/");
  let hasCurrentTrailingSlash = (isEmptyPath || toPathname === ".") && locationPathname.endsWith("/");
  if (!path.pathname.endsWith("/") && (hasExplicitTrailingSlash || hasCurrentTrailingSlash)) {
    path.pathname += "/";
  }
  return path;
}
const removeDoubleSlashes = (path) => path.replace(/\/\/+/g, "/");
const joinPaths = (paths) => removeDoubleSlashes(paths.join("/"));
const normalizePathname = (pathname) => pathname.replace(/\/+$/, "").replace(/^\/*/, "/");
const normalizeSearch = (search) => !search || search === "?" ? "" : search.startsWith("?") ? search : "?" + search;
const normalizeHash = (hash) => !hash || hash === "#" ? "" : hash.startsWith("#") ? hash : "#" + hash;
function isRouteErrorResponse(error) {
  return error != null && typeof error.status === "number" && typeof error.statusText === "string" && typeof error.internal === "boolean" && "data" in error;
}
const validMutationMethodsArr = ["post", "put", "patch", "delete"];
new Set(validMutationMethodsArr);
const validRequestMethodsArr = ["get", ...validMutationMethodsArr];
new Set(validRequestMethodsArr);
/**
 * React Router v6.30.6
 *
 * Copyright (c) Remix Software Inc.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE.md file in the root directory of this source tree.
 *
 * @license MIT
 */
function _extends() {
  return _extends = Object.assign ? Object.assign.bind() : function(n2) {
    for (var e = 1; e < arguments.length; e++) {
      var t2 = arguments[e];
      for (var r2 in t2) ({}).hasOwnProperty.call(t2, r2) && (n2[r2] = t2[r2]);
    }
    return n2;
  }, _extends.apply(null, arguments);
}
const DataRouterContext = /* @__PURE__ */ reactExports.createContext(null);
const DataRouterStateContext = /* @__PURE__ */ reactExports.createContext(null);
const NavigationContext = /* @__PURE__ */ reactExports.createContext(null);
const LocationContext = /* @__PURE__ */ reactExports.createContext(null);
const RouteContext = /* @__PURE__ */ reactExports.createContext({
  outlet: null,
  matches: [],
  isDataRoute: false
});
const RouteErrorContext = /* @__PURE__ */ reactExports.createContext(null);
function useInRouterContext() {
  return reactExports.useContext(LocationContext) != null;
}
function useLocation() {
  !useInRouterContext() ? invariant(false) : void 0;
  return reactExports.useContext(LocationContext).location;
}
function useIsomorphicLayoutEffect(cb2) {
  let isStatic = reactExports.useContext(NavigationContext).static;
  if (!isStatic) {
    reactExports.useLayoutEffect(cb2);
  }
}
function useNavigate() {
  let {
    isDataRoute
  } = reactExports.useContext(RouteContext);
  return isDataRoute ? useNavigateStable() : useNavigateUnstable();
}
function useNavigateUnstable() {
  !useInRouterContext() ? invariant(false) : void 0;
  let dataRouterContext = reactExports.useContext(DataRouterContext);
  let {
    basename,
    future,
    navigator
  } = reactExports.useContext(NavigationContext);
  let {
    matches
  } = reactExports.useContext(RouteContext);
  let {
    pathname: locationPathname
  } = useLocation();
  let routePathnamesJson = JSON.stringify(getResolveToMatches(matches, future.v7_relativeSplatPath));
  let activeRef = reactExports.useRef(false);
  useIsomorphicLayoutEffect(() => {
    activeRef.current = true;
  });
  let navigate = reactExports.useCallback(function(to, options) {
    if (options === void 0) {
      options = {};
    }
    if (!activeRef.current) return;
    if (typeof to === "number") {
      navigator.go(to);
      return;
    }
    let path = resolveTo(to, JSON.parse(routePathnamesJson), locationPathname, options.relative === "path");
    if (dataRouterContext == null && basename !== "/") {
      path.pathname = path.pathname === "/" ? basename : joinPaths([basename, path.pathname]);
    }
    (!!options.replace ? navigator.replace : navigator.push)(path, options.state, options);
  }, [basename, navigator, routePathnamesJson, locationPathname, dataRouterContext]);
  return navigate;
}
const OutletContext = /* @__PURE__ */ reactExports.createContext(null);
function useOutlet(context) {
  let outlet = reactExports.useContext(RouteContext).outlet;
  if (outlet) {
    return /* @__PURE__ */ reactExports.createElement(OutletContext.Provider, {
      value: context
    }, outlet);
  }
  return outlet;
}
function useRoutes(routes, locationArg) {
  return useRoutesImpl(routes, locationArg);
}
function useRoutesImpl(routes, locationArg, dataRouterState, future) {
  !useInRouterContext() ? invariant(false) : void 0;
  let {
    navigator
  } = reactExports.useContext(NavigationContext);
  let {
    matches: parentMatches
  } = reactExports.useContext(RouteContext);
  let routeMatch = parentMatches[parentMatches.length - 1];
  let parentParams = routeMatch ? routeMatch.params : {};
  routeMatch ? routeMatch.pathname : "/";
  let parentPathnameBase = routeMatch ? routeMatch.pathnameBase : "/";
  routeMatch && routeMatch.route;
  let locationFromContext = useLocation();
  let location;
  if (locationArg) {
    var _parsedLocationArg$pa;
    let parsedLocationArg = typeof locationArg === "string" ? parsePath(locationArg) : locationArg;
    !(parentPathnameBase === "/" || ((_parsedLocationArg$pa = parsedLocationArg.pathname) == null ? void 0 : _parsedLocationArg$pa.startsWith(parentPathnameBase))) ? invariant(false) : void 0;
    location = parsedLocationArg;
  } else {
    location = locationFromContext;
  }
  let pathname = location.pathname || "/";
  let remainingPathname = pathname;
  if (parentPathnameBase !== "/") {
    let parentSegments = parentPathnameBase.replace(/^\//, "").split("/");
    let segments = pathname.replace(/^\//, "").split("/");
    remainingPathname = "/" + segments.slice(parentSegments.length).join("/");
  }
  let matches = matchRoutes(routes, {
    pathname: remainingPathname
  });
  let renderedMatches = _renderMatches(matches && matches.map((match) => Object.assign({}, match, {
    params: Object.assign({}, parentParams, match.params),
    pathname: joinPaths([
      parentPathnameBase,
      // Re-encode pathnames that were decoded inside matchRoutes
      navigator.encodeLocation ? navigator.encodeLocation(match.pathname).pathname : match.pathname
    ]),
    pathnameBase: match.pathnameBase === "/" ? parentPathnameBase : joinPaths([
      parentPathnameBase,
      // Re-encode pathnames that were decoded inside matchRoutes
      navigator.encodeLocation ? navigator.encodeLocation(match.pathnameBase).pathname : match.pathnameBase
    ])
  })), parentMatches, dataRouterState, future);
  if (locationArg && renderedMatches) {
    return /* @__PURE__ */ reactExports.createElement(LocationContext.Provider, {
      value: {
        location: _extends({
          pathname: "/",
          search: "",
          hash: "",
          state: null,
          key: "default"
        }, location),
        navigationType: Action.Pop
      }
    }, renderedMatches);
  }
  return renderedMatches;
}
function DefaultErrorComponent() {
  let error = useRouteError();
  let message = isRouteErrorResponse(error) ? error.status + " " + error.statusText : error instanceof Error ? error.message : JSON.stringify(error);
  let stack = error instanceof Error ? error.stack : null;
  let lightgrey = "rgba(200,200,200, 0.5)";
  let preStyles = {
    padding: "0.5rem",
    backgroundColor: lightgrey
  };
  let devInfo = null;
  return /* @__PURE__ */ reactExports.createElement(reactExports.Fragment, null, /* @__PURE__ */ reactExports.createElement("h2", null, "Unexpected Application Error!"), /* @__PURE__ */ reactExports.createElement("h3", {
    style: {
      fontStyle: "italic"
    }
  }, message), stack ? /* @__PURE__ */ reactExports.createElement("pre", {
    style: preStyles
  }, stack) : null, devInfo);
}
const defaultErrorElement = /* @__PURE__ */ reactExports.createElement(DefaultErrorComponent, null);
class RenderErrorBoundary extends reactExports.Component {
  constructor(props) {
    super(props);
    this.state = {
      location: props.location,
      revalidation: props.revalidation,
      error: props.error
    };
  }
  static getDerivedStateFromError(error) {
    return {
      error
    };
  }
  static getDerivedStateFromProps(props, state) {
    if (state.location !== props.location || state.revalidation !== "idle" && props.revalidation === "idle") {
      return {
        error: props.error,
        location: props.location,
        revalidation: props.revalidation
      };
    }
    return {
      error: props.error !== void 0 ? props.error : state.error,
      location: state.location,
      revalidation: props.revalidation || state.revalidation
    };
  }
  componentDidCatch(error, errorInfo) {
    console.error("React Router caught the following error during render", error, errorInfo);
  }
  render() {
    return this.state.error !== void 0 ? /* @__PURE__ */ reactExports.createElement(RouteContext.Provider, {
      value: this.props.routeContext
    }, /* @__PURE__ */ reactExports.createElement(RouteErrorContext.Provider, {
      value: this.state.error,
      children: this.props.component
    })) : this.props.children;
  }
}
function RenderedRoute(_ref) {
  let {
    routeContext,
    match,
    children
  } = _ref;
  let dataRouterContext = reactExports.useContext(DataRouterContext);
  if (dataRouterContext && dataRouterContext.static && dataRouterContext.staticContext && (match.route.errorElement || match.route.ErrorBoundary)) {
    dataRouterContext.staticContext._deepestRenderedBoundaryId = match.route.id;
  }
  return /* @__PURE__ */ reactExports.createElement(RouteContext.Provider, {
    value: routeContext
  }, children);
}
function _renderMatches(matches, parentMatches, dataRouterState, future) {
  var _dataRouterState;
  if (parentMatches === void 0) {
    parentMatches = [];
  }
  if (dataRouterState === void 0) {
    dataRouterState = null;
  }
  if (future === void 0) {
    future = null;
  }
  if (matches == null) {
    var _future;
    if (!dataRouterState) {
      return null;
    }
    if (dataRouterState.errors) {
      matches = dataRouterState.matches;
    } else if ((_future = future) != null && _future.v7_partialHydration && parentMatches.length === 0 && !dataRouterState.initialized && dataRouterState.matches.length > 0) {
      matches = dataRouterState.matches;
    } else {
      return null;
    }
  }
  let renderedMatches = matches;
  let errors = (_dataRouterState = dataRouterState) == null ? void 0 : _dataRouterState.errors;
  if (errors != null) {
    let errorIndex = renderedMatches.findIndex((m2) => m2.route.id && (errors == null ? void 0 : errors[m2.route.id]) !== void 0);
    !(errorIndex >= 0) ? invariant(false) : void 0;
    renderedMatches = renderedMatches.slice(0, Math.min(renderedMatches.length, errorIndex + 1));
  }
  let renderFallback = false;
  let fallbackIndex = -1;
  if (dataRouterState && future && future.v7_partialHydration) {
    for (let i = 0; i < renderedMatches.length; i++) {
      let match = renderedMatches[i];
      if (match.route.HydrateFallback || match.route.hydrateFallbackElement) {
        fallbackIndex = i;
      }
      if (match.route.id) {
        let {
          loaderData,
          errors: errors2
        } = dataRouterState;
        let needsToRunLoader = match.route.loader && loaderData[match.route.id] === void 0 && (!errors2 || errors2[match.route.id] === void 0);
        if (match.route.lazy || needsToRunLoader) {
          renderFallback = true;
          if (fallbackIndex >= 0) {
            renderedMatches = renderedMatches.slice(0, fallbackIndex + 1);
          } else {
            renderedMatches = [renderedMatches[0]];
          }
          break;
        }
      }
    }
  }
  return renderedMatches.reduceRight((outlet, match, index) => {
    let error;
    let shouldRenderHydrateFallback = false;
    let errorElement = null;
    let hydrateFallbackElement = null;
    if (dataRouterState) {
      error = errors && match.route.id ? errors[match.route.id] : void 0;
      errorElement = match.route.errorElement || defaultErrorElement;
      if (renderFallback) {
        if (fallbackIndex < 0 && index === 0) {
          warningOnce("route-fallback");
          shouldRenderHydrateFallback = true;
          hydrateFallbackElement = null;
        } else if (fallbackIndex === index) {
          shouldRenderHydrateFallback = true;
          hydrateFallbackElement = match.route.hydrateFallbackElement || null;
        }
      }
    }
    let matches2 = parentMatches.concat(renderedMatches.slice(0, index + 1));
    let getChildren = () => {
      let children;
      if (error) {
        children = errorElement;
      } else if (shouldRenderHydrateFallback) {
        children = hydrateFallbackElement;
      } else if (match.route.Component) {
        children = /* @__PURE__ */ reactExports.createElement(match.route.Component, null);
      } else if (match.route.element) {
        children = match.route.element;
      } else {
        children = outlet;
      }
      return /* @__PURE__ */ reactExports.createElement(RenderedRoute, {
        match,
        routeContext: {
          outlet,
          matches: matches2,
          isDataRoute: dataRouterState != null
        },
        children
      });
    };
    return dataRouterState && (match.route.ErrorBoundary || match.route.errorElement || index === 0) ? /* @__PURE__ */ reactExports.createElement(RenderErrorBoundary, {
      location: dataRouterState.location,
      revalidation: dataRouterState.revalidation,
      component: errorElement,
      error,
      children: getChildren(),
      routeContext: {
        outlet: null,
        matches: matches2,
        isDataRoute: true
      }
    }) : getChildren();
  }, null);
}
var DataRouterHook = /* @__PURE__ */ function(DataRouterHook2) {
  DataRouterHook2["UseBlocker"] = "useBlocker";
  DataRouterHook2["UseRevalidator"] = "useRevalidator";
  DataRouterHook2["UseNavigateStable"] = "useNavigate";
  return DataRouterHook2;
}(DataRouterHook || {});
var DataRouterStateHook = /* @__PURE__ */ function(DataRouterStateHook2) {
  DataRouterStateHook2["UseBlocker"] = "useBlocker";
  DataRouterStateHook2["UseLoaderData"] = "useLoaderData";
  DataRouterStateHook2["UseActionData"] = "useActionData";
  DataRouterStateHook2["UseRouteError"] = "useRouteError";
  DataRouterStateHook2["UseNavigation"] = "useNavigation";
  DataRouterStateHook2["UseRouteLoaderData"] = "useRouteLoaderData";
  DataRouterStateHook2["UseMatches"] = "useMatches";
  DataRouterStateHook2["UseRevalidator"] = "useRevalidator";
  DataRouterStateHook2["UseNavigateStable"] = "useNavigate";
  DataRouterStateHook2["UseRouteId"] = "useRouteId";
  return DataRouterStateHook2;
}(DataRouterStateHook || {});
function useDataRouterContext(hookName) {
  let ctx = reactExports.useContext(DataRouterContext);
  !ctx ? invariant(false) : void 0;
  return ctx;
}
function useDataRouterState(hookName) {
  let state = reactExports.useContext(DataRouterStateContext);
  !state ? invariant(false) : void 0;
  return state;
}
function useRouteContext(hookName) {
  let route = reactExports.useContext(RouteContext);
  !route ? invariant(false) : void 0;
  return route;
}
function useCurrentRouteId(hookName) {
  let route = useRouteContext();
  let thisRoute = route.matches[route.matches.length - 1];
  !thisRoute.route.id ? invariant(false) : void 0;
  return thisRoute.route.id;
}
function useRouteError() {
  var _state$errors;
  let error = reactExports.useContext(RouteErrorContext);
  let state = useDataRouterState();
  let routeId = useCurrentRouteId();
  if (error !== void 0) {
    return error;
  }
  return (_state$errors = state.errors) == null ? void 0 : _state$errors[routeId];
}
function useNavigateStable() {
  let {
    router
  } = useDataRouterContext(DataRouterHook.UseNavigateStable);
  let id2 = useCurrentRouteId(DataRouterStateHook.UseNavigateStable);
  let activeRef = reactExports.useRef(false);
  useIsomorphicLayoutEffect(() => {
    activeRef.current = true;
  });
  let navigate = reactExports.useCallback(function(to, options) {
    if (options === void 0) {
      options = {};
    }
    if (!activeRef.current) return;
    if (typeof to === "number") {
      router.navigate(to);
    } else {
      router.navigate(to, _extends({
        fromRouteId: id2
      }, options));
    }
  }, [router, id2]);
  return navigate;
}
const alreadyWarned$1 = {};
function warningOnce(key, cond, message) {
  if (!alreadyWarned$1[key]) {
    alreadyWarned$1[key] = true;
  }
}
function Navigate(_ref4) {
  let {
    to,
    replace: replace2,
    state,
    relative
  } = _ref4;
  !useInRouterContext() ? invariant(false) : void 0;
  let {
    future,
    static: isStatic
  } = reactExports.useContext(NavigationContext);
  let {
    matches
  } = reactExports.useContext(RouteContext);
  let {
    pathname: locationPathname
  } = useLocation();
  let navigate = useNavigate();
  let path = resolveTo(to, getResolveToMatches(matches, future.v7_relativeSplatPath), locationPathname, relative === "path");
  let jsonPath = JSON.stringify(path);
  reactExports.useEffect(() => navigate(JSON.parse(jsonPath), {
    replace: replace2,
    state,
    relative
  }), [navigate, jsonPath, relative, replace2, state]);
  return null;
}
function Outlet(props) {
  return useOutlet(props.context);
}
function Route(_props) {
  invariant(false);
}
function Router(_ref5) {
  let {
    basename: basenameProp = "/",
    children = null,
    location: locationProp,
    navigationType = Action.Pop,
    navigator,
    static: staticProp = false,
    future
  } = _ref5;
  !!useInRouterContext() ? invariant(false) : void 0;
  let basename = basenameProp.replace(/^\/*/, "/");
  let navigationContext = reactExports.useMemo(() => ({
    basename,
    navigator,
    static: staticProp,
    future: _extends({
      v7_relativeSplatPath: false
    }, future)
  }), [basename, future, navigator, staticProp]);
  if (typeof locationProp === "string") {
    locationProp = parsePath(locationProp);
  }
  let {
    pathname = "/",
    search = "",
    hash = "",
    state = null,
    key = "default"
  } = locationProp;
  let locationContext = reactExports.useMemo(() => {
    let trailingPathname = stripBasename(pathname, basename);
    if (trailingPathname == null) {
      return null;
    }
    return {
      location: {
        pathname: trailingPathname,
        search,
        hash,
        state,
        key
      },
      navigationType
    };
  }, [basename, pathname, search, hash, state, key, navigationType]);
  if (locationContext == null) {
    return null;
  }
  return /* @__PURE__ */ reactExports.createElement(NavigationContext.Provider, {
    value: navigationContext
  }, /* @__PURE__ */ reactExports.createElement(LocationContext.Provider, {
    children,
    value: locationContext
  }));
}
function Routes(_ref6) {
  let {
    children,
    location
  } = _ref6;
  return useRoutes(createRoutesFromChildren(children), location);
}
new Promise(() => {
});
function createRoutesFromChildren(children, parentPath) {
  if (parentPath === void 0) {
    parentPath = [];
  }
  let routes = [];
  reactExports.Children.forEach(children, (element, index) => {
    if (!/* @__PURE__ */ reactExports.isValidElement(element)) {
      return;
    }
    let treePath = [...parentPath, index];
    if (element.type === reactExports.Fragment) {
      routes.push.apply(routes, createRoutesFromChildren(element.props.children, treePath));
      return;
    }
    !(element.type === Route) ? invariant(false) : void 0;
    !(!element.props.index || !element.props.children) ? invariant(false) : void 0;
    let route = {
      id: element.props.id || treePath.join("-"),
      caseSensitive: element.props.caseSensitive,
      element: element.props.element,
      Component: element.props.Component,
      index: element.props.index,
      path: element.props.path,
      loader: element.props.loader,
      action: element.props.action,
      errorElement: element.props.errorElement,
      ErrorBoundary: element.props.ErrorBoundary,
      hasErrorBoundary: element.props.ErrorBoundary != null || element.props.errorElement != null,
      shouldRevalidate: element.props.shouldRevalidate,
      handle: element.props.handle,
      lazy: element.props.lazy
    };
    if (element.props.children) {
      route.children = createRoutesFromChildren(element.props.children, treePath);
    }
    routes.push(route);
  });
  return routes;
}
function StaticRouter({
  basename,
  children,
  location: locationProp = "/",
  future
}) {
  if (typeof locationProp === "string") {
    locationProp = parsePath(locationProp);
  }
  let action = Action.Pop;
  let location = {
    pathname: locationProp.pathname || "/",
    search: locationProp.search || "",
    hash: locationProp.hash || "",
    state: locationProp.state != null ? locationProp.state : null,
    key: locationProp.key || "default"
  };
  let staticNavigator = getStatelessNavigator();
  return /* @__PURE__ */ reactExports.createElement(Router, {
    basename,
    children,
    location,
    navigationType: action,
    navigator: staticNavigator,
    future,
    static: true
  });
}
function getStatelessNavigator() {
  return {
    createHref,
    encodeLocation,
    push(to) {
      throw new Error(`You cannot use navigator.push() on the server because it is a stateless environment. This error was probably triggered when you did a \`navigate(${JSON.stringify(to)})\` somewhere in your app.`);
    },
    replace(to) {
      throw new Error(`You cannot use navigator.replace() on the server because it is a stateless environment. This error was probably triggered when you did a \`navigate(${JSON.stringify(to)}, { replace: true })\` somewhere in your app.`);
    },
    go(delta) {
      throw new Error(`You cannot use navigator.go() on the server because it is a stateless environment. This error was probably triggered when you did a \`navigate(${delta})\` somewhere in your app.`);
    },
    back() {
      throw new Error(`You cannot use navigator.back() on the server because it is a stateless environment.`);
    },
    forward() {
      throw new Error(`You cannot use navigator.forward() on the server because it is a stateless environment.`);
    }
  };
}
function createHref(to) {
  return typeof to === "string" ? to : createPath(to);
}
function encodeLocation(to) {
  let href = typeof to === "string" ? to : createPath(to);
  href = href.replace(/ $/, "%20");
  let encoded = ABSOLUTE_URL_REGEX.test(href) ? new URL(href) : new URL(href, "http://localhost");
  return {
    pathname: encoded.pathname,
    search: encoded.search,
    hash: encoded.hash
  };
}
const ABSOLUTE_URL_REGEX = /^(?:[a-z][a-z0-9+.-]*:|\/\/)/i;
const QueryClientContext = reactExports.createContext(void 0);
const QueryClientProvider = ({ client, children }) => {
  reactExports.useEffect(() => {
    client.mount();
    return () => {
      client.unmount();
    };
  }, [client]);
  return /* @__PURE__ */ jsxRuntimeExports.jsx(QueryClientContext.Provider, {
    value: client,
    children
  });
};
const defaultTimeoutProvider = {
  setTimeout: (callback, delay) => setTimeout(callback, delay),
  clearTimeout: (timeoutId) => clearTimeout(timeoutId),
  setInterval: (callback, delay) => setInterval(callback, delay),
  clearInterval: (intervalId) => clearInterval(intervalId)
};
var TimeoutManager = (_a = class {
  constructor() {
    __privateAdd(this, _provider, defaultTimeoutProvider);
    __privateAdd(this, _providerCalled, false);
  }
  /**
  * `setTimeoutProvider` can be used to set a custom implementation of the
  * `setTimeout`, `clearTimeout`, `setInterval`, `clearInterval` functions,
  * called a `TimeoutProvider`.
  *
  * This may be useful if you notice event loop performance issues with
  * thousands of queries. A custom TimeoutProvider could also support timer
  * delays longer than the global `setTimeout` maximum delay value of about
  * 24 days.
  *
  * It is important to call `setTimeoutProvider` before creating a
  * QueryClient or queries, so that the same provider is used consistently
  * for all timers in the application, since different TimeoutProviders
  * cannot cancel each others' timers.
  * @param provider - The `TimeoutProvider` to use for all timers from now on.
  * @example
  * ```ts
  * import { timeoutManager, QueryClient } from '@tanstack/query-core'
  * import { CustomTimeoutProvider } from './CustomTimeoutProvider'
  *
  * timeoutManager.setTimeoutProvider(new CustomTimeoutProvider())
  *
  * export const queryClient = new QueryClient()
  * ```
  */
  setTimeoutProvider(provider) {
    __privateSet(this, _provider, provider);
  }
  /**
  * `setTimeout` schedules a callback to run after approximately `delay`
  * milliseconds, like the global `setTimeout` function. The callback can be
  * canceled with `clearTimeout`.
  *
  * It returns a timer ID, which may be a number or an object that can be
  * coerced to a number via `Symbol.toPrimitive`.
  * @param callback - The function to call when the timeout elapses.
  * @param delay - The time to wait before calling `callback`, in milliseconds.
  * @returns The timer ID, to pass to {@link TimeoutManager#clearTimeout}.
  * @example
  * ```ts
  * import { timeoutManager } from '@tanstack/query-core'
  *
  * const timeoutId = timeoutManager.setTimeout(
  *   () => console.log('ran at:', new Date()),
  *   1000,
  * )
  *
  * const timeoutIdNumber: number = Number(timeoutId)
  * ```
  */
  setTimeout(callback, delay) {
    return __privateGet(this, _provider).setTimeout(callback, delay);
  }
  /**
  * `clearTimeout` cancels a timeout callback scheduled with `setTimeout`,
  * like the global `clearTimeout` function. It should be called with a
  * timer ID returned by `setTimeout`.
  * @param timeoutId - The timer ID returned by `setTimeout`, or `undefined`.
  * @example
  * ```ts
  * import { timeoutManager } from '@tanstack/query-core'
  *
  * const timeoutId = timeoutManager.setTimeout(
  *   () => console.log('ran at:', new Date()),
  *   1000,
  * )
  *
  * timeoutManager.clearTimeout(timeoutId)
  * ```
  */
  clearTimeout(timeoutId) {
    __privateGet(this, _provider).clearTimeout(timeoutId);
  }
  /**
  * `setInterval` schedules a callback to be called approximately every
  * `delay` milliseconds, like the global `setInterval` function.
  *
  * Like `setTimeout`, it returns a timer ID, which may be a number or an
  * object that can be coerced to a number via `Symbol.toPrimitive`.
  * @param callback - The function to call on every interval.
  * @param delay - The time between calls, in milliseconds.
  * @returns The timer ID, to pass to {@link TimeoutManager#clearInterval}.
  * @example
  * ```ts
  * import { timeoutManager } from '@tanstack/query-core'
  *
  * const intervalId = timeoutManager.setInterval(
  *   () => console.log('ran at:', new Date()),
  *   1000,
  * )
  * ```
  */
  setInterval(callback, delay) {
    return __privateGet(this, _provider).setInterval(callback, delay);
  }
  /**
  * `clearInterval` can be used to cancel an interval, like the global
  * `clearInterval` function. It should be called with an interval ID
  * returned by `setInterval`.
  * @param intervalId - The timer ID returned by `setInterval`, or `undefined`.
  * @example
  * ```ts
  * import { timeoutManager } from '@tanstack/query-core'
  *
  * const intervalId = timeoutManager.setInterval(
  *   () => console.log('ran at:', new Date()),
  *   1000,
  * )
  *
  * timeoutManager.clearInterval(intervalId)
  * ```
  */
  clearInterval(intervalId) {
    __privateGet(this, _provider).clearInterval(intervalId);
  }
}, _provider = new WeakMap(), _providerCalled = new WeakMap(), _a);
const timeoutManager = new TimeoutManager();
function systemSetTimeoutZero(callback) {
  setTimeout(callback, 0);
}
const isServer$1 = typeof window === "undefined" || "Deno" in globalThis;
function noop() {
}
function functionalUpdate(updater, input) {
  return typeof updater === "function" ? updater(input) : updater;
}
function isValidTimeout(value) {
  return typeof value === "number" && value >= 0 && value !== Infinity;
}
function timeUntilStale(updatedAt, staleTime) {
  return Math.max(updatedAt + (staleTime || 0) - Date.now(), 0);
}
function resolveQueryValue(value, query) {
  return typeof value === "function" ? value(query) : value;
}
function matchQuery(filters, query) {
  const { type = "all", exact, fetchStatus, predicate, queryKey, stale } = filters;
  if (queryKey) {
    if (exact) {
      if (query.queryHash !== hashQueryKeyByOptions(queryKey, query.options)) return false;
    } else if (!partialMatchKey(query.queryKey, queryKey)) return false;
  }
  if (type !== "all") {
    const isActive = query.isActive();
    if (type === "active" && !isActive) return false;
    if (type === "inactive" && isActive) return false;
  }
  if (typeof stale === "boolean" && query.isStale() !== stale) return false;
  if (fetchStatus && fetchStatus !== query.state.fetchStatus) return false;
  if (predicate && !predicate(query)) return false;
  return true;
}
function matchMutation(filters, mutation) {
  const { exact, status, predicate, mutationKey } = filters;
  if (mutationKey) {
    if (!mutation.options.mutationKey) return false;
    if (exact) {
      if (hashKey(mutation.options.mutationKey) !== hashKey(mutationKey)) return false;
    } else if (!partialMatchKey(mutation.options.mutationKey, mutationKey)) return false;
  }
  if (status && mutation.state.status !== status) return false;
  if (predicate && !predicate(mutation)) return false;
  return true;
}
function hashQueryKeyByOptions(queryKey, options) {
  return ((options == null ? void 0 : options.queryKeyHashFn) || hashKey)(queryKey);
}
function hashKey(queryKey) {
  return JSON.stringify(queryKey, (_, val) => isPlainObject(val) ? Object.keys(val).sort().reduce((result, key) => {
    result[key] = val[key];
    return result;
  }, {}) : val);
}
function partialMatchKey(a, b) {
  if (a === b) return true;
  if (typeof a !== typeof b) return false;
  if (a && b && typeof a === "object" && typeof b === "object") {
    if (Array.isArray(a) && Array.isArray(b)) {
      if (b.length > a.length) return false;
      for (let i = 0; i < b.length; i++) if (!partialMatchKey(a[i], b[i])) return false;
      return true;
    }
    const bKeys = Object.keys(b);
    for (const key of bKeys) if (!partialMatchKey(a[key], b[key])) return false;
    return true;
  }
  return false;
}
const hasOwn = Object.prototype.hasOwnProperty;
function replaceEqualDeep(a, b, depth = 0) {
  if (a === b) return a;
  if (depth > 500) return b;
  const array = isPlainArray(a) && isPlainArray(b);
  if (!array && !(isPlainObject(a) && isPlainObject(b))) return b;
  const aSize = (array ? a : Object.keys(a)).length;
  const bItems = array ? b : Object.keys(b);
  const bSize = bItems.length;
  const copy = array ? new Array(bSize) : {};
  let equalItems = 0;
  for (let i = 0; i < bSize; i++) {
    const key = array ? i : bItems[i];
    const aItem = a[key];
    const bItem = b[key];
    if (aItem === bItem) {
      copy[key] = aItem;
      if (array ? i < aSize : hasOwn.call(a, key)) equalItems++;
      continue;
    }
    if (aItem === null || bItem === null || typeof aItem !== "object" || typeof bItem !== "object") {
      copy[key] = bItem;
      continue;
    }
    const v2 = replaceEqualDeep(aItem, bItem, depth + 1);
    copy[key] = v2;
    if (v2 === aItem) equalItems++;
  }
  return aSize === bSize && equalItems === aSize ? a : copy;
}
function isPlainArray(value) {
  return Array.isArray(value) && value.length === Object.keys(value).length;
}
function isPlainObject(o) {
  if (!hasObjectPrototype(o)) return false;
  const objectPrototype = Object.getPrototypeOf(o);
  const ctor = objectPrototype == null ? void 0 : objectPrototype.constructor;
  if (ctor === void 0) return true;
  if (typeof ctor !== "function") return false;
  const prot = ctor.prototype;
  if (!hasObjectPrototype(prot)) return false;
  if (!prot.hasOwnProperty("isPrototypeOf")) return false;
  if (objectPrototype !== Object.prototype) return false;
  return true;
}
function hasObjectPrototype(o) {
  return Object.prototype.toString.call(o) === "[object Object]";
}
function sleep(timeout) {
  return new Promise((resolve) => {
    timeoutManager.setTimeout(resolve, timeout);
  });
}
function replaceData(prevData, data, options) {
  if (typeof options.structuralSharing === "function") return options.structuralSharing(prevData, data);
  else if (options.structuralSharing !== false) {
    return replaceEqualDeep(prevData, data);
  }
  return data;
}
function addToEnd(items, item, max = 0) {
  const newItems = [...items, item];
  return max && newItems.length > max ? newItems.slice(-max) : newItems;
}
function addToStart(items, item, max = 0) {
  const newItems = [item, ...items];
  return max && newItems.length > max ? newItems.slice(0, max) : newItems;
}
const skipToken = Symbol();
function ensureQueryFn(options, fetchOptions) {
  if (!options.queryFn && (fetchOptions == null ? void 0 : fetchOptions.initialPromise)) return () => fetchOptions.initialPromise;
  if (!options.queryFn || options.queryFn === skipToken) return () => Promise.reject(/* @__PURE__ */ new Error(`Missing queryFn: '${options.queryHash}'`));
  return options.queryFn;
}
const fetchSignal = Symbol();
function addConsumeAwareSignal(object, getSignal, onCancelled, internalSignal) {
  let consumed = false;
  let signal;
  Object.defineProperties(object, {
    [fetchSignal]: { value: internalSignal },
    signal: {
      enumerable: true,
      get: () => {
        signal ?? (signal = getSignal());
        if (consumed) return signal;
        consumed = true;
        if (signal.aborted) onCancelled();
        else signal.addEventListener("abort", onCancelled, { once: true });
        return signal;
      }
    }
  });
  return object;
}
let isServerFn = () => isServer$1;
const isServer = () => isServerFn();
var Subscribable = class {
  constructor() {
    this.listeners = /* @__PURE__ */ new Set();
    this.subscribe = this.subscribe.bind(this);
  }
  /**
  * Registers a listener to be called on every update this object notifies about. Returns a function
  * that removes the listener again — call it to stop listening. The base class never drops a listener
  * on its own, though some subclasses clear all of theirs in `destroy()`.
  * @param listener - Called on each update, with whatever the subclass passes to its subscribers.
  * @returns A function that removes the listener.
  * @example
  * ```ts
  * const unsubscribe = subscribable.subscribe(() => {
  *   // react to the update
  * })
  *
  * unsubscribe()
  * ```
  */
  subscribe(listener) {
    this.listeners.add(listener);
    this.onSubscribe();
    return () => {
      this.listeners.delete(listener);
      this.onUnsubscribe();
    };
  }
  /**
  * Returns `true` while at least one listener is registered, `false` once they have all unsubscribed.
  * @returns `true` if at least one listener is registered.
  */
  hasListeners() {
    return this.listeners.size > 0;
  }
  /**
  * Called after a listener is added. Does nothing here; subclasses override it, e.g. to start
  * tracking what they observe once the first listener subscribes.
  */
  onSubscribe() {
  }
  /**
  * Called after a listener is removed. Does nothing here; subclasses override it, e.g. to clean up
  * once the last listener unsubscribes.
  */
  onUnsubscribe() {
  }
};
var FocusManager = (_b = class extends Subscribable {
  constructor() {
    super();
    __privateAdd(this, _focused);
    __privateAdd(this, _cleanup);
    __privateAdd(this, _setup);
    __privateSet(this, _setup, (onFocus) => {
      if (typeof window !== "undefined" && window.addEventListener) {
        const listener = () => onFocus();
        window.addEventListener("visibilitychange", listener, false);
        return () => {
          window.removeEventListener("visibilitychange", listener);
        };
      }
    });
  }
  onSubscribe() {
    if (!__privateGet(this, _cleanup)) this.setEventListener(__privateGet(this, _setup));
  }
  onUnsubscribe() {
    var _a2;
    if (!this.hasListeners()) {
      (_a2 = __privateGet(this, _cleanup)) == null ? void 0 : _a2.call(this);
      __privateSet(this, _cleanup, void 0);
    }
  }
  /**
  * `setEventListener` can be used to set a custom event listener that will
  * be used to determine the focus state. The provided `setup` function
  * receives a `setFocused` callback: call it with a `boolean` to manually
  * set the focus state, or with no arguments to re-evaluate the current
  * focus state and notify subscribers.
  * @param setup - Receives the `setFocused` callback, registers the event listener, and may return
  * a cleanup function that is called when the listener is replaced or no longer needed.
  * @example
  * ```ts
  * import { focusManager } from '@tanstack/query-core'
  *
  * focusManager.setEventListener((handleFocus) => {
  *   const listener = () => handleFocus()
  *   // Listen to visibilitychange
  *   if (typeof window !== 'undefined' && window.addEventListener) {
  *     window.addEventListener('visibilitychange', listener, false)
  *   }
  *
  *   return () => {
  *     // Be sure to unsubscribe if a new handler is set
  *     window.removeEventListener('visibilitychange', listener)
  *   }
  * })
  * ```
  */
  setEventListener(setup) {
    var _a2;
    __privateSet(this, _setup, setup);
    (_a2 = __privateGet(this, _cleanup)) == null ? void 0 : _a2.call(this);
    __privateSet(this, _cleanup, setup((focused) => {
      if (typeof focused === "boolean") this.setFocused(focused);
      else this.onFocus();
    }));
  }
  /**
  * `setFocused` can be used to manually set the focus state. Set `undefined`
  * to fall back to the default focus check.
  * @param focused - The focus state, or `undefined` to use the default focus check.
  * @example
  * ```ts
  * import { focusManager } from '@tanstack/query-core'
  *
  * // Set focused
  * focusManager.setFocused(true)
  *
  * // Set unfocused
  * focusManager.setFocused(false)
  *
  * // Fallback to the default focus check
  * focusManager.setFocused(undefined)
  * ```
  */
  setFocused(focused) {
    if (__privateGet(this, _focused) !== focused) {
      __privateSet(this, _focused, focused);
      this.onFocus();
    }
  }
  /**
  * `onFocus` notifies all subscribed listeners with the current focus state.
  */
  onFocus() {
    const isFocused = this.isFocused();
    this.listeners.forEach((listener) => {
      listener(isFocused);
    });
  }
  /**
  * `isFocused` can be used to get the current focus state.
  * @returns The focus state set with `setFocused`, or otherwise whether the document is visible.
  */
  isFocused() {
    var _a2;
    if (typeof __privateGet(this, _focused) === "boolean") return __privateGet(this, _focused);
    return ((_a2 = globalThis.document) == null ? void 0 : _a2.visibilityState) !== "hidden";
  }
}, _focused = new WeakMap(), _cleanup = new WeakMap(), _setup = new WeakMap(), _b);
const focusManager = new FocusManager();
const defaultScheduler = systemSetTimeoutZero;
function createNotifyManager() {
  let queue = [];
  let transactions = 0;
  let notifyFn = (callback) => {
    callback();
  };
  let batchNotifyFn = (callback) => {
    callback();
  };
  let scheduleFn = defaultScheduler;
  const schedule = (callback) => {
    if (transactions) queue.push(callback);
    else scheduleFn(() => {
      notifyFn(callback);
    });
  };
  const flush = () => {
    const originalQueue = queue;
    queue = [];
    if (originalQueue.length) scheduleFn(() => {
      batchNotifyFn(() => {
        originalQueue.forEach((callback) => {
          notifyFn(callback);
        });
      });
    });
  };
  return {
    /**
    * Batches all updates scheduled inside the passed callback.
    * This is mainly used internally to optimize query client updating.
    * Batches can be nested; the queue is only flushed once the outermost `batch` call finishes.
    * The return value of `callback` is passed through.
    * @param callback - The function to run in the batch.
    * @returns The return value of `callback`.
    */
    batch: (callback) => {
      let result;
      transactions++;
      try {
        result = callback();
      } finally {
        transactions--;
        if (!transactions) flush();
      }
      return result;
    },
    /**
    * All calls to the wrapped function will be batched.
    * @param callback - The function to wrap.
    * @returns A function that schedules a call to `callback` with the given arguments.
    */
    batchCalls: (callback) => {
      return (...args) => {
        schedule(() => {
          callback(...args);
        });
      };
    },
    /**
    * Schedules a function to be run on the next batch.
    * By default, the batch is run with a `setTimeout`, but this can be configured via `setScheduler`.
    */
    schedule,
    /**
    * Use this method to set a custom notify function.
    * This can be used to for example wrap notifications with `React.act` while running tests.
    * @param fn - Receives each notification callback and must call it.
    */
    setNotifyFunction: (fn) => {
      notifyFn = fn;
    },
    /**
    * Use this method to set a custom function to batch notifications together into a single tick.
    * Framework adapters use this to plug in their own batching primitive, so that a single query
    * update only triggers one re-render instead of one per subscriber.
    * @param fn - Receives a function that runs a batch of notifications and must call it.
    * @example
    * ```ts
    * import { notifyManager } from '@tanstack/query-core'
    * import { batch } from 'solid-js'
    *
    * notifyManager.setBatchNotifyFunction(batch)
    * ```
    */
    setBatchNotifyFunction: (fn) => {
      batchNotifyFn = fn;
    },
    /**
    * Configures a custom callback that schedules when the next batch runs.
    * The default behavior is `setTimeout(callback, 0)`.
    * @param fn - Receives a callback that runs the next batch, and schedules it.
    * @example
    * ```ts
    * import { notifyManager } from '@tanstack/query-core'
    *
    * // Schedule batches in the next microtask
    * notifyManager.setScheduler(queueMicrotask)
    *
    * // Schedule batches before the next frame is rendered
    * notifyManager.setScheduler(requestAnimationFrame)
    *
    * // Schedule batches some time in the future
    * notifyManager.setScheduler((cb) => setTimeout(cb, 10))
    * ```
    */
    setScheduler: (fn) => {
      scheduleFn = fn;
    }
  };
}
const notifyManager = createNotifyManager();
var OnlineManager = (_c = class extends Subscribable {
  constructor() {
    super();
    __privateAdd(this, _online, true);
    __privateAdd(this, _cleanup2);
    __privateAdd(this, _setup2);
    __privateSet(this, _setup2, (onOnline) => {
      if (typeof window !== "undefined" && window.addEventListener) {
        const onlineListener = () => onOnline(true);
        const offlineListener = () => onOnline(false);
        window.addEventListener("online", onlineListener, false);
        window.addEventListener("offline", offlineListener, false);
        return () => {
          window.removeEventListener("online", onlineListener);
          window.removeEventListener("offline", offlineListener);
        };
      }
    });
  }
  onSubscribe() {
    if (!__privateGet(this, _cleanup2)) this.setEventListener(__privateGet(this, _setup2));
  }
  onUnsubscribe() {
    var _a2;
    if (!this.hasListeners()) {
      (_a2 = __privateGet(this, _cleanup2)) == null ? void 0 : _a2.call(this);
      __privateSet(this, _cleanup2, void 0);
    }
  }
  /**
  * `setEventListener` can be used to set a custom event listener that will
  * be used to determine the online state. The provided `setup` function
  * receives a `setOnline` callback that should be called with a `boolean`
  * whenever the online state changes.
  * @param setup - Receives the `setOnline` callback, registers the event listener, and may return
  * a cleanup function that is called when the listener is replaced or no longer needed.
  * @example
  * ```ts
  * import NetInfo from '@react-native-community/netinfo'
  * import { onlineManager } from '@tanstack/query-core'
  *
  * onlineManager.setEventListener((setOnline) => {
  *   return NetInfo.addEventListener((state) => {
  *     setOnline(!!state.isConnected)
  *   })
  * })
  * ```
  */
  setEventListener(setup) {
    var _a2;
    __privateSet(this, _setup2, setup);
    (_a2 = __privateGet(this, _cleanup2)) == null ? void 0 : _a2.call(this);
    __privateSet(this, _cleanup2, setup(this.setOnline.bind(this)));
  }
  /**
  * `setOnline` can be used to manually set the online state.
  * @param online - The online state.
  * @example
  * ```ts
  * import { onlineManager } from '@tanstack/query-core'
  *
  * // Set to online
  * onlineManager.setOnline(true)
  *
  * // Set to offline
  * onlineManager.setOnline(false)
  * ```
  */
  setOnline(online) {
    if (__privateGet(this, _online) !== online) {
      __privateSet(this, _online, online);
      this.listeners.forEach((listener) => {
        listener(online);
      });
    }
  }
  /**
  * `isOnline` can be used to get the current online state.
  * @returns `true` if online.
  */
  isOnline() {
    return __privateGet(this, _online);
  }
}, _online = new WeakMap(), _cleanup2 = new WeakMap(), _setup2 = new WeakMap(), _c);
const onlineManager = new OnlineManager();
function defaultRetryDelay(failureCount) {
  return Math.min(1e3 * 2 ** failureCount, 3e4);
}
function canFetch(networkMode) {
  return (networkMode ?? "online") === "online" ? onlineManager.isOnline() : true;
}
var CancelledError = class extends Error {
  constructor(options) {
    super("CancelledError");
    this.revert = options == null ? void 0 : options.revert;
    this.silent = options == null ? void 0 : options.silent;
  }
};
function createRetryer(config) {
  let isRetryCancelled = false;
  let failureCount = 0;
  let continueFn;
  let status = "pending";
  let promiseResolve;
  let promiseReject;
  const promise = new Promise((resolve2, reject2) => {
    promiseResolve = resolve2;
    promiseReject = reject2;
  });
  promise.catch(noop);
  const isResolved = () => status !== "pending";
  const cancel = (cancelOptions) => {
    var _a2;
    if (!isResolved()) {
      const error = new CancelledError(cancelOptions);
      reject(error);
      (_a2 = config.onCancel) == null ? void 0 : _a2.call(config, error);
    }
  };
  const cancelRetry = () => {
    isRetryCancelled = true;
  };
  const continueRetry = () => {
    isRetryCancelled = false;
  };
  const canContinue = () => focusManager.isFocused() && (config.networkMode === "always" || onlineManager.isOnline()) && config.canRun();
  const canStart = () => canFetch(config.networkMode) && config.canRun();
  const resolve = (value) => {
    if (!isResolved()) {
      continueFn == null ? void 0 : continueFn();
      status = "resolved";
      promiseResolve(value);
    }
  };
  const reject = (value) => {
    if (!isResolved()) {
      continueFn == null ? void 0 : continueFn();
      status = "rejected";
      promiseReject(value);
    }
  };
  const pause = (canResume) => {
    return new Promise((continueResolve) => {
      var _a2;
      continueFn = (value) => {
        if (isResolved() || canResume()) continueResolve(value);
      };
      (_a2 = config.onPause) == null ? void 0 : _a2.call(config);
    }).then(() => {
      var _a2;
      continueFn = void 0;
      if (!isResolved()) (_a2 = config.onContinue) == null ? void 0 : _a2.call(config);
    });
  };
  const run = () => {
    if (isResolved()) return;
    let promiseOrValue;
    const initialPromise = failureCount === 0 ? config.initialPromise : void 0;
    try {
      promiseOrValue = initialPromise ?? config.fn();
    } catch (error) {
      promiseOrValue = Promise.reject(error);
    }
    Promise.resolve(promiseOrValue).then(resolve).catch((error) => {
      var _a2;
      if (isResolved()) return;
      const retry = config.retry ?? (isServer() ? 0 : 3);
      const retryDelay = config.retryDelay ?? defaultRetryDelay;
      const delay = typeof retryDelay === "function" ? retryDelay(failureCount, error) : retryDelay;
      const shouldRetry = retry === true || typeof retry === "number" && failureCount < retry || typeof retry === "function" && retry(failureCount, error);
      if (isRetryCancelled || !shouldRetry) {
        reject(error);
        return;
      }
      failureCount++;
      (_a2 = config.onFail) == null ? void 0 : _a2.call(config, failureCount, error);
      sleep(delay).then(() => {
        return isResolved() || canContinue() ? void 0 : pause(canContinue);
      }).then(() => {
        if (isRetryCancelled) reject(error);
        else run();
      });
    });
  };
  return {
    promise,
    status: () => status,
    cancel,
    continue: () => {
      continueFn == null ? void 0 : continueFn();
      return promise;
    },
    cancelRetry,
    continueRetry,
    canStart,
    start: () => {
      if (canStart()) run();
      else pause(canStart).then(run);
      return promise;
    }
  };
}
var Removable = (_d = class {
  constructor() {
    __privateAdd(this, _gcTimeout);
  }
  /**
  * Clears the pending garbage collection timeout, so the entry is no longer scheduled for removal.
  * A subclass may override this to release what it holds on to as well — `Query` also cancels any
  * in-flight fetch.
  */
  destroy() {
    this.clearGcTimeout();
  }
  /**
  * Schedules the entry to be removed from its cache after `gcTime`, replacing any timeout scheduled
  * before. Nothing is scheduled if `gcTime` is `Infinity`.
  */
  scheduleGc() {
    this.clearGcTimeout();
    if (isValidTimeout(this.gcTime)) __privateSet(this, _gcTimeout, timeoutManager.setTimeout(() => {
      this.optionalRemove();
    }, this.gcTime));
  }
  /**
  * Updates `gcTime`, keeping the longest one seen so far. Without a value, it defaults to 5 minutes
  * on the client and `Infinity` on the server.
  * @param newGcTime - The `gcTime` from the latest options, if any.
  */
  updateGcTime(newGcTime) {
    this.gcTime = Math.max(this.gcTime || 0, newGcTime ?? (isServer() ? Infinity : 3e5));
  }
  /**
  * Cancels the scheduled removal, if there is one.
  */
  clearGcTimeout() {
    if (__privateGet(this, _gcTimeout) !== void 0) {
      timeoutManager.clearTimeout(__privateGet(this, _gcTimeout));
      __privateSet(this, _gcTimeout, void 0);
    }
  }
}, _gcTimeout = new WeakMap(), _d);
function infiniteQueryBehavior(pages) {
  return { onFetch: (context, query) => {
    var _a2, _b2, _c2, _d2, _e2;
    const options = context.options;
    const direction = (_c2 = (_b2 = (_a2 = context.fetchOptions) == null ? void 0 : _a2.meta) == null ? void 0 : _b2.fetchMore) == null ? void 0 : _c2.direction;
    const oldPages = ((_d2 = context.state.data) == null ? void 0 : _d2.pages) || [];
    const oldPageParams = ((_e2 = context.state.data) == null ? void 0 : _e2.pageParams) || [];
    let result = {
      pages: [],
      pageParams: []
    };
    let currentPage = 0;
    const fetchFn = async () => {
      let cancelled = false;
      const signalContext = context;
      const addSignalProperty = (object) => {
        addConsumeAwareSignal(object, () => context.signal, () => cancelled = true, signalContext[fetchSignal]);
      };
      const queryFn = ensureQueryFn(context.options, context.fetchOptions);
      const fetchPage = async (data, param, previous) => {
        if (cancelled) return Promise.reject(context.signal.reason);
        if (param == null && data.pages.length) return Promise.resolve(data);
        const createQueryFnContext = () => {
          const queryFnContext2 = {
            client: context.client,
            queryKey: context.queryKey,
            pageParam: param,
            direction: previous ? "backward" : "forward",
            meta: context.options.meta
          };
          addSignalProperty(queryFnContext2);
          return queryFnContext2;
        };
        const queryFnContext = createQueryFnContext();
        const page = await queryFn(queryFnContext);
        const { maxPages } = context.options;
        const addTo = previous ? addToStart : addToEnd;
        return {
          pages: addTo(data.pages, page, maxPages),
          pageParams: addTo(data.pageParams, param, maxPages)
        };
      };
      if (direction && oldPages.length) {
        const previous = direction === "backward";
        const pageParamFn = previous ? getPreviousPageParam : getNextPageParam;
        const oldData = {
          pages: oldPages,
          pageParams: oldPageParams
        };
        result = await fetchPage(oldData, pageParamFn(options, oldData), previous);
      } else {
        const remainingPages = pages ?? oldPages.length;
        do {
          const param = currentPage === 0 ? oldPageParams[0] === void 0 ? options.initialPageParam : oldPageParams[0] : getNextPageParam(options, result);
          if (currentPage > 0 && param == null) break;
          result = await fetchPage(result, param);
          currentPage++;
        } while (currentPage < remainingPages);
      }
      return result;
    };
    if (context.options.persister) context.fetchFn = () => {
      var _a3, _b3;
      return (_b3 = (_a3 = context.options).persister) == null ? void 0 : _b3.call(_a3, fetchFn, {
        client: context.client,
        queryKey: context.queryKey,
        meta: context.options.meta,
        signal: context.signal
      }, query);
    };
    else context.fetchFn = fetchFn;
  } };
}
function getNextPageParam(options, { pages, pageParams }) {
  const lastIndex = pages.length - 1;
  return pages.length > 0 ? options.getNextPageParam(pages[lastIndex], pages, pageParams[lastIndex], pageParams) : void 0;
}
function getPreviousPageParam(options, { pages, pageParams }) {
  var _a2;
  return pages.length > 0 ? (_a2 = options.getPreviousPageParam) == null ? void 0 : _a2.call(options, pages[0], pages, pageParams[0], pageParams) : void 0;
}
var Query = (_e = class extends Removable {
  constructor(config) {
    super();
    __privateAdd(this, _Query_instances);
    __privateAdd(this, _queryType);
    __privateAdd(this, _initialState);
    __privateAdd(this, _revertState);
    __privateAdd(this, _cache);
    __privateAdd(this, _client);
    __privateAdd(this, _retryer);
    __privateAdd(this, _fetchPromise);
    __privateAdd(this, _defaultOptions);
    __privateAdd(this, _abortSignalConsumed);
    __privateSet(this, _abortSignalConsumed, false);
    __privateSet(this, _defaultOptions, config.defaultOptions);
    this.setOptions(config.options);
    this.observers = [];
    __privateSet(this, _client, config.client);
    __privateSet(this, _cache, __privateGet(this, _client).getQueryCache());
    this.queryKey = config.queryKey;
    this.queryHash = config.queryHash;
    __privateSet(this, _initialState, getDefaultState$1(this.options));
    this.state = config.state ?? __privateGet(this, _initialState);
    this.scheduleGc();
  }
  /**
  * The `meta` object passed in the query's options, if any.
  * @returns The query's `meta`, or `undefined` if none was set.
  */
  get meta() {
    return this.options.meta;
  }
  /**
  * `'infinite'` for an infinite query, otherwise `undefined`.
  * @internal
  * @returns The type of the query, set from the `_type` option (e.g. `'infinite'`).
  */
  get queryType() {
    return __privateGet(this, _queryType);
  }
  /**
  * The promise for the currently in-flight fetch, if the query is fetching.
  * `undefined` when the query is not fetching.
  * @returns The promise of the in-flight fetch, or `undefined`.
  */
  get promise() {
    var _a2;
    return (_a2 = __privateGet(this, _retryer)) == null ? void 0 : _a2.promise;
  }
  /**
  * Replaces the query's options and applies their `gcTime`. If the query has no data yet, it gets
  * the `initialData` from the new options, if any.
  * @internal
  * @param options - The new query options, merged on top of the query's default options.
  */
  setOptions(options) {
    this.options = {
      ...__privateGet(this, _defaultOptions),
      ...options
    };
    if (options == null ? void 0 : options._type) __privateSet(this, _queryType, options._type);
    this.updateGcTime(this.options.gcTime);
    if (this.state && this.state.data === void 0) {
      const defaultState = getDefaultState$1(this.options);
      if (defaultState.data !== void 0) {
        this.setState(successState(defaultState.data, defaultState.dataUpdatedAt));
        __privateSet(this, _initialState, defaultState);
      }
    }
  }
  optionalRemove() {
    if (!this.observers.length && this.state.fetchStatus === "idle") __privateGet(this, _cache).remove(this);
  }
  /**
  * Writes new data to the query and marks it as successfully fetched.
  * @internal
  * @param newData - The data to write. Structural sharing with the current data is applied.
  * @param options - Set `updatedAt` to override the timestamp, and `manual` to mark the write as
  * manual (e.g. from `queryClient.setQueryData`).
  * @returns The data that was written.
  */
  setData(newData, options) {
    const data = replaceData(this.state.data, newData, this.options);
    __privateMethod(this, _Query_instances, dispatch_fn).call(this, {
      data,
      type: "success",
      dataUpdatedAt: options == null ? void 0 : options.updatedAt,
      manual: options == null ? void 0 : options.manual
    });
    return data;
  }
  /**
  * Merges the given partial state directly into this query's state, notifying observers. Used
  * by persistence and broadcast plugins to restore a state snapshot, and by devtools to let a
  * user manually trigger a loading/error state or edit the cached data.
  * @param state - The partial state to merge into the query's state.
  */
  setState(state) {
    __privateMethod(this, _Query_instances, dispatch_fn).call(this, {
      type: "setState",
      state
    });
  }
  /**
  * Cancels the query's currently in-flight fetch, if any.
  * - Returns a promise that resolves once the cancellation has settled.
  * - If no fetch is in progress, resolves immediately.
  * @param options - Set `revert` to restore the state from before the fetch started, and `silent`
  * to suppress the cancellation error when a new fetch replaces the cancelled one.
  * @returns A promise that resolves once the cancellation has settled.
  * @example
  * ```ts
  * await query.cancel()
  * ```
  */
  cancel(options) {
    var _a2, _b2;
    const promise = (_a2 = __privateGet(this, _retryer)) == null ? void 0 : _a2.promise;
    (_b2 = __privateGet(this, _retryer)) == null ? void 0 : _b2.cancel(options);
    return promise ? promise.then(noop).catch(noop) : Promise.resolve();
  }
  /**
  * Clears the query's garbage collection timeout and silently cancels any
  * in-flight fetch. Called by `QueryCache` when the query is removed from
  * the cache.
  * @see {@link Query#cancel}
  */
  destroy() {
    super.destroy();
    this.cancel({ silent: true });
  }
  /**
  * The state the query was created with.
  * @internal
  * @returns The state the query had when it was first created, used by {@link Query#reset}.
  */
  get resetState() {
    return __privateGet(this, _initialState);
  }
  /**
  * Resets the query back to its initial state (the state it had when it was
  * first created, e.g. any `initialData`), destroying it first to cancel any
  * in-flight fetch.
  */
  reset() {
    this.destroy();
    this.setState(this.resetState);
  }
  /**
  * Returns `true` if the query has at least one observer for which `enabled`
  * does not resolve to `false`.
  * @returns `true` if the query has an enabled observer.
  */
  isActive() {
    return this.observers.some((observer) => resolveQueryValue(observer.options.enabled, this) !== false);
  }
  /**
  * Returns `true` if the query is disabled, meaning it will not fetch
  * automatically.
  * - If the query has observers, it is disabled when none of them are active
  *   (see `isActive`).
  * - If the query has no observers, it is disabled when its `queryFn` is
  *   `skipToken` or it has never been fetched.
  * @returns `true` if the query is disabled.
  */
  isDisabled() {
    if (this.getObserversCount() > 0) return !this.isActive();
    return this.options.queryFn === skipToken || !this.isFetched();
  }
  /**
  * Returns `true` if the query has been fetched, i.e. it has resolved with
  * either data or an error at least once.
  * @returns `true` if the query has been fetched.
  */
  isFetched() {
    return this.state.dataUpdateCount + this.state.errorUpdateCount > 0;
  }
  /**
  * Returns `true` if the query has data and at least one observer configured with
  * `staleTime: 'static'`, meaning it is treated as never stale.
  * @returns `true` if the query is static.
  */
  isStatic() {
    if (this.state.data === void 0) return false;
    if (this.getObserversCount() > 0) return this.observers.some((observer) => resolveQueryValue(observer.options.staleTime, this) === "static");
    return false;
  }
  /**
  * Returns `true` if the query is stale.
  * - If the query has observers, defers to whether any observer's current
  *   result reports `isStale` (which accounts for each observer's own
  *   `staleTime` and `enabled` state).
  * - If the query has no observers, it is considered stale when it has no
  *   data or has been invalidated.
  * @returns `true` if the query is stale.
  * @see {@link Query#isStaleByTime}
  * @example
  * ```ts
  * if (query.isStale()) {
  *   // refetch or otherwise treat the cached data as outdated
  * }
  * ```
  */
  isStale() {
    if (this.getObserversCount() > 0) return this.observers.some((observer) => observer.getCurrentResult().isStale);
    return this.state.data === void 0 || this.state.isInvalidated;
  }
  /**
  * Returns `true` if the query's data is stale relative to the given
  * `staleTime` (defaults to `0`).
  * - A query with no data is always stale.
  * - `staleTime: 'static'` is never stale.
  * - An invalidated query is always stale.
  * - Otherwise, staleness is based on elapsed time since `dataUpdatedAt`.
  * @param staleTime - The time, in milliseconds, after which data is considered stale, or
  * `'static'` to never treat existing data as stale. A query without data is stale either way.
  * @returns `true` if the query's data is stale.
  * @see {@link Query#isStale}
  * @example
  * ```ts
  * const isStale = query.isStaleByTime(60 * 1000)
  * ```
  */
  isStaleByTime(staleTime = 0) {
    if (this.state.data === void 0) return true;
    if (staleTime === "static") return false;
    if (this.state.isInvalidated) return true;
    return !timeUntilStale(this.state.dataUpdatedAt, staleTime);
  }
  /**
  * Refetches the query when the window regains focus, if an observer wants that, and continues a
  * paused fetch.
  * @internal
  */
  onFocus() {
    var _a2, _b2;
    (_a2 = this.observers.find((x2) => x2.shouldFetchOnWindowFocus())) == null ? void 0 : _a2.refetch({ cancelRefetch: false });
    (_b2 = __privateGet(this, _retryer)) == null ? void 0 : _b2.continue();
  }
  /**
  * Refetches the query when the app reconnects, if an observer wants that, and continues a paused
  * fetch.
  * @internal
  */
  onOnline() {
    var _a2, _b2;
    (_a2 = this.observers.find((x2) => x2.shouldFetchOnReconnect())) == null ? void 0 : _a2.refetch({ cancelRefetch: false });
    (_b2 = __privateGet(this, _retryer)) == null ? void 0 : _b2.continue();
  }
  /**
  * Subscribes an observer to the query and stops its garbage collection.
  * @internal
  * @param observer - The observer to add. Adding an observer that is already subscribed does
  * nothing.
  */
  addObserver(observer) {
    if (!this.observers.includes(observer)) {
      this.observers.push(observer);
      this.clearGcTimeout();
      __privateGet(this, _cache).notify({
        type: "observerAdded",
        query: this,
        observer
      });
    }
  }
  /**
  * Unsubscribes an observer from the query.
  * @internal
  * @param observer - The observer to remove. When the last observer is removed, the in-flight
  * fetch is cancelled if its abort signal was consumed (otherwise only its retries are stopped),
  * and garbage collection is scheduled.
  */
  removeObserver(observer) {
    const index = this.observers.indexOf(observer);
    if (index !== -1) {
      this.observers.splice(index, 1);
      if (!this.observers.length) {
        if (__privateGet(this, _retryer)) {
          if (__privateGet(this, _abortSignalConsumed) || this.state.fetchStatus === "paused" && this.state.status === "pending") __privateGet(this, _retryer).cancel({ revert: true });
          else __privateGet(this, _retryer).cancelRetry();
        }
        this.scheduleGc();
      }
      __privateGet(this, _cache).notify({
        type: "observerRemoved",
        query: this,
        observer
      });
    }
  }
  /**
  * Returns the number of observers currently subscribed to this query.
  * @returns The number of observers.
  * @example
  * ```ts
  * if (query.getObserversCount() === 0) {
  *   // no component is currently watching this query
  * }
  * ```
  */
  getObserversCount() {
    return this.observers.length;
  }
  /**
  * Marks the query as invalidated, unless it is already invalidated. This
  * updates `state.isInvalidated` and notifies observers, but does not by
  * itself trigger a refetch.
  * @example
  * ```ts
  * query.invalidate()
  * ```
  */
  invalidate() {
    if (!this.state.isInvalidated) __privateMethod(this, _Query_instances, dispatch_fn).call(this, { type: "invalidate" });
  }
  /**
  * Fetches the query, i.e. runs its `queryFn` (through any configured
  * retryer/behavior) and updates the query's state with the result.
  * - If a fetch is already in flight, returns its promise instead of
  *   starting a new one, unless `fetchOptions.cancelRefetch` is set and the
  *   query already has data, in which case the current fetch is silently
  *   cancelled first.
  * - If `options` is passed, it replaces the query's current options
  *   before fetching.
  * @param options - Query options that replace the query's current options before fetching. They
  * are not applied when an in-flight fetch is reused.
  * @param fetchOptions - Set `cancelRefetch` to cancel an in-flight fetch first (only if the query
  * already has data), and `meta` to pass extra information to the query's behavior.
  * @returns A promise that resolves with the fetched data, or rejects with the fetch error. If the
  * fetch is cancelled with `revert` while the query has data, it resolves with the restored data
  * instead.
  */
  async fetch(options, fetchOptions) {
    var _a2, _b2, _c2, _d2;
    if (this.state.fetchStatus !== "idle" && ((_a2 = __privateGet(this, _retryer)) == null ? void 0 : _a2.status()) !== "rejected") {
      if (this.state.data !== void 0 && (fetchOptions == null ? void 0 : fetchOptions.cancelRefetch)) this.cancel({ silent: true });
      else if (__privateGet(this, _retryer) && __privateGet(this, _fetchPromise)) {
        __privateGet(this, _retryer).continueRetry();
        return __privateGet(this, _fetchPromise);
      }
    }
    if (options) this.setOptions(options);
    if (!this.options.queryFn) {
      const observer = this.observers.find((x2) => x2.options.queryFn);
      if (observer) this.setOptions(observer.options);
    }
    const abortController = new AbortController();
    const addSignalProperty = (object) => {
      Object.defineProperties(object, {
        [fetchSignal]: {
          value: abortController.signal,
          enumerable: true
        },
        signal: {
          enumerable: true,
          get: () => {
            __privateSet(this, _abortSignalConsumed, true);
            return abortController.signal;
          }
        }
      });
    };
    const fetchFn = () => {
      const queryFn = ensureQueryFn(this.options, fetchOptions);
      const createQueryFnContext = () => {
        const queryFnContext2 = {
          client: __privateGet(this, _client),
          queryKey: this.queryKey,
          meta: this.meta
        };
        addSignalProperty(queryFnContext2);
        return queryFnContext2;
      };
      const queryFnContext = createQueryFnContext();
      __privateSet(this, _abortSignalConsumed, false);
      if (this.options.persister) return this.options.persister(queryFn, queryFnContext, this);
      return queryFn(queryFnContext);
    };
    const createFetchContext = () => {
      const context2 = {
        fetchOptions,
        options: this.options,
        queryKey: this.queryKey,
        client: __privateGet(this, _client),
        state: this.state,
        fetchFn
      };
      addSignalProperty(context2);
      return context2;
    };
    const context = createFetchContext();
    (_b2 = __privateGet(this, _queryType) === "infinite" ? infiniteQueryBehavior(this.options.pages) : this.options.behavior) == null ? void 0 : _b2.onFetch(context, this);
    __privateSet(this, _revertState, this.state);
    if (this.state.fetchStatus === "idle" || this.state.fetchMeta !== ((_c2 = context.fetchOptions) == null ? void 0 : _c2.meta)) __privateMethod(this, _Query_instances, dispatch_fn).call(this, {
      type: "fetch",
      meta: (_d2 = context.fetchOptions) == null ? void 0 : _d2.meta
    });
    const retryer = __privateSet(this, _retryer, createRetryer({
      initialPromise: fetchOptions == null ? void 0 : fetchOptions.initialPromise,
      fn: context.fetchFn,
      onCancel: (error) => {
        if (error instanceof CancelledError && error.revert) this.setState({
          ...__privateGet(this, _revertState),
          fetchStatus: "idle"
        });
        abortController.abort();
      },
      onFail: (failureCount, error) => {
        __privateMethod(this, _Query_instances, dispatch_fn).call(this, {
          type: "failed",
          failureCount,
          error
        });
      },
      onPause: () => {
        __privateMethod(this, _Query_instances, dispatch_fn).call(this, { type: "pause" });
      },
      onContinue: () => {
        __privateMethod(this, _Query_instances, dispatch_fn).call(this, { type: "continue" });
      },
      retry: context.options.retry,
      retryDelay: context.options.retryDelay,
      networkMode: context.options.networkMode,
      canRun: () => true
    }));
    const fetchPromise = (async () => {
      var _a3, _b3, _c3, _d3, _e2, _f2, _g2, _h2;
      try {
        const data = await retryer.promise;
        if (data === void 0) {
          if (false) ;
          throw new Error(`${this.queryHash} data is undefined`);
        }
        this.setData(data);
        (_b3 = (_a3 = __privateGet(this, _cache).config).onSuccess) == null ? void 0 : _b3.call(_a3, data, this);
        (_d3 = (_c3 = __privateGet(this, _cache).config).onSettled) == null ? void 0 : _d3.call(_c3, data, this.state.error, this);
        return data;
      } catch (error) {
        if (error instanceof CancelledError) {
          if (error.silent) {
            if (__privateGet(this, _retryer) !== retryer && __privateGet(this, _fetchPromise)) return __privateGet(this, _fetchPromise);
            throw error;
          } else if (error.revert) {
            if (this.state.data === void 0) throw error;
            return this.state.data;
          }
        }
        __privateMethod(this, _Query_instances, dispatch_fn).call(this, {
          type: "error",
          error
        });
        (_f2 = (_e2 = __privateGet(this, _cache).config).onError) == null ? void 0 : _f2.call(_e2, error, this);
        (_h2 = (_g2 = __privateGet(this, _cache).config).onSettled) == null ? void 0 : _h2.call(_g2, this.state.data, error, this);
        throw error;
      } finally {
        if (__privateGet(this, _retryer) === retryer) {
          __privateSet(this, _retryer, void 0);
          __privateSet(this, _fetchPromise, void 0);
        }
        this.scheduleGc();
      }
    })();
    __privateSet(this, _fetchPromise, fetchPromise);
    retryer.start();
    return fetchPromise;
  }
}, _queryType = new WeakMap(), _initialState = new WeakMap(), _revertState = new WeakMap(), _cache = new WeakMap(), _client = new WeakMap(), _retryer = new WeakMap(), _fetchPromise = new WeakMap(), _defaultOptions = new WeakMap(), _abortSignalConsumed = new WeakMap(), _Query_instances = new WeakSet(), dispatch_fn = function(action) {
  const reducer = (state) => {
    switch (action.type) {
      case "failed":
        return {
          ...state,
          fetchFailureCount: action.failureCount,
          fetchFailureReason: action.error
        };
      case "pause":
        return {
          ...state,
          fetchStatus: "paused"
        };
      case "continue":
        return {
          ...state,
          fetchStatus: "fetching"
        };
      case "fetch":
        return {
          ...state,
          ...fetchState(state.data, this.options),
          fetchMeta: action.meta ?? null
        };
      case "success":
        const newState = {
          ...state,
          ...successState(action.data, action.dataUpdatedAt),
          dataUpdateCount: state.dataUpdateCount + 1,
          ...!action.manual && {
            fetchStatus: "idle",
            fetchFailureCount: 0,
            fetchFailureReason: null
          }
        };
        __privateSet(this, _revertState, action.manual ? newState : void 0);
        return newState;
      case "error":
        const error = action.error;
        return {
          ...state,
          error,
          errorUpdateCount: state.errorUpdateCount + 1,
          errorUpdatedAt: Date.now(),
          fetchFailureCount: state.fetchFailureCount + 1,
          fetchFailureReason: error,
          fetchStatus: "idle",
          status: "error",
          isInvalidated: true
        };
      case "invalidate":
        return {
          ...state,
          isInvalidated: true
        };
      case "setState":
        return {
          ...state,
          ...action.state
        };
    }
  };
  this.state = reducer(this.state);
  notifyManager.batch(() => {
    this.observers.slice().forEach((observer) => {
      observer.onQueryUpdate();
    });
    __privateGet(this, _cache).notify({
      query: this,
      type: "updated",
      action
    });
  });
}, _e);
function fetchState(data, options) {
  return {
    fetchFailureCount: 0,
    fetchFailureReason: null,
    fetchStatus: canFetch(options.networkMode) ? "fetching" : "paused",
    ...data === void 0 && {
      error: null,
      status: "pending"
    }
  };
}
function successState(data, dataUpdatedAt) {
  return {
    data,
    dataUpdatedAt: dataUpdatedAt ?? Date.now(),
    error: null,
    isInvalidated: false,
    status: "success"
  };
}
function getDefaultState$1(options) {
  const data = typeof options.initialData === "function" ? options.initialData() : options.initialData;
  const hasData = data !== void 0;
  const initialDataUpdatedAt = hasData ? typeof options.initialDataUpdatedAt === "function" ? options.initialDataUpdatedAt() : options.initialDataUpdatedAt : 0;
  return {
    data,
    dataUpdateCount: 0,
    dataUpdatedAt: hasData ? initialDataUpdatedAt ?? Date.now() : 0,
    error: null,
    errorUpdateCount: 0,
    errorUpdatedAt: 0,
    fetchFailureCount: 0,
    fetchFailureReason: null,
    fetchMeta: null,
    isInvalidated: false,
    status: hasData ? "success" : "pending",
    fetchStatus: "idle"
  };
}
var Mutation = (_f = class extends Removable {
  constructor(config) {
    super();
    __privateAdd(this, _Mutation_instances);
    __privateAdd(this, _client2);
    __privateAdd(this, _observers);
    __privateAdd(this, _mutationCache);
    __privateAdd(this, _retryer2);
    __privateSet(this, _client2, config.client);
    this.mutationId = config.mutationId;
    __privateSet(this, _mutationCache, config.mutationCache);
    __privateSet(this, _observers, []);
    this.state = config.state || getDefaultState();
    this.setOptions(config.options);
    this.scheduleGc();
  }
  /**
  * Replaces the mutation's options and applies their `gcTime`.
  * @internal
  * @param options - The new mutation options.
  */
  setOptions(options) {
    this.options = options;
    this.updateGcTime(this.options.gcTime);
  }
  /**
  * The `meta` object passed in the mutation's options, if any.
  * @returns The mutation's `meta`, or `undefined` if none was set.
  */
  get meta() {
    return this.options.meta;
  }
  /**
  * Subscribes an observer to the mutation and stops its garbage collection.
  * @internal
  * @param observer - The observer to add. Adding an observer that is already subscribed does
  * nothing.
  */
  addObserver(observer) {
    if (!__privateGet(this, _observers).includes(observer)) {
      __privateGet(this, _observers).push(observer);
      this.clearGcTimeout();
      __privateGet(this, _mutationCache).notify({
        type: "observerAdded",
        mutation: this,
        observer
      });
    }
  }
  /**
  * Unsubscribes an observer from the mutation.
  * @internal
  * @param observer - The observer to remove. Garbage collection is scheduled afterwards.
  */
  removeObserver(observer) {
    __privateSet(this, _observers, __privateGet(this, _observers).filter((x2) => x2 !== observer));
    this.scheduleGc();
    __privateGet(this, _mutationCache).notify({
      type: "observerRemoved",
      mutation: this,
      observer
    });
  }
  optionalRemove() {
    if (!__privateGet(this, _observers).length) {
      if (this.state.status === "pending") this.scheduleGc();
      else __privateGet(this, _mutationCache).remove(this);
    }
  }
  /**
  * Resumes a mutation that is currently paused or was restored from a
  * dehydrated, still-`pending` state.
  *
  * - If this mutation has an active retryer (it paused mid-attempt, e.g. due
  *   to the network mode or scope-based queuing), its retryer is resumed.
  * - Otherwise, if the mutation's status is still `pending` (e.g. it was
  *   dehydrated while an attempt was in flight and never got a retryer in
  *   this instance), `execute` is called again with the last known variables.
  * - Otherwise the mutation has already settled and this resolves immediately
  *   without running anything again.
  * @returns A promise that settles with the resumed mutation: it rejects if the mutation fails.
  * It resolves immediately if the mutation has already settled.
  * @see {@link Mutation#execute}
  * @example
  * ```ts
  * // typically driven by reconnect handling, e.g. queryClient.resumePausedMutations()
  * const mutation = mutationCache.find({ mutationKey: ['addPost'] })
  * await mutation?.continue()
  * ```
  */
  continue() {
    var _a2;
    return ((_a2 = __privateGet(this, _retryer2)) == null ? void 0 : _a2.continue()) ?? (this.state.status === "pending" ? this.execute(this.state.variables) : Promise.resolve());
  }
  /**
  * Runs the mutation function for the given variables through a retryer, and
  * drives the mutation's state and lifecycle callbacks through to settlement.
  *
  * If this mutation's state is already `pending` when `execute` is called
  * (i.e. it was restored, still in-flight, from a dehydrated state), the
  * `onMutate` step is skipped and a `continue` action is dispatched to
  * unpause it; otherwise a `pending` action is dispatched first, then the
  * mutation cache's `onMutate` and the mutation's own `onMutate` option are
  * awaited in that order, and the resulting context is stored.
  *
  * The mutation function is then run (subject to `retry`/`retryDelay`/
  * `networkMode`, and to the mutation cache's scope-based serialization).
  * On success, the cache's `onSuccess`/`onSettled` callbacks run before the
  * mutation's own `onSuccess`/`onSettled` options, a `success` action is
  * dispatched, and the resolved data is returned. On failure, the same
  * cache-then-option ordering is used for `onError`/`onSettled`, but each of
  * those four callbacks is individually caught so that a throwing callback
  * cannot mask the original error; an `error` action is then dispatched and
  * the original error is re-thrown.
  * @param variables - The variables passed to the `mutationFn`.
  * @returns A promise that resolves with the mutation's data, or rejects with its error.
  * @see {@link Mutation#continue}
  * @example
  * ```ts
  * // Called internally by `MutationObserver.mutate` and `Mutation.continue` —
  * // applications normally trigger mutations through those, not this method.
  * const data = await mutation.execute(variables)
  * ```
  */
  async execute(variables) {
    var _a2, _b2, _c2, _d2, _e2, _f2, _g2, _h2, _i2, _j, _k, _l, _m, _n, _o, _p, _q, _r;
    const onContinue = () => {
      __privateMethod(this, _Mutation_instances, dispatch_fn2).call(this, { type: "continue" });
    };
    const mutationFnContext = {
      client: __privateGet(this, _client2),
      meta: this.options.meta,
      mutationKey: this.options.mutationKey
    };
    const retryer = __privateSet(this, _retryer2, createRetryer({
      fn: () => {
        if (!this.options.mutationFn) return Promise.reject(/* @__PURE__ */ new Error("No mutationFn found"));
        return this.options.mutationFn(variables, mutationFnContext);
      },
      onFail: (failureCount, error) => {
        __privateMethod(this, _Mutation_instances, dispatch_fn2).call(this, {
          type: "failed",
          failureCount,
          error
        });
      },
      onPause: () => {
        __privateMethod(this, _Mutation_instances, dispatch_fn2).call(this, { type: "pause" });
      },
      onContinue,
      retry: this.options.retry ?? 0,
      retryDelay: this.options.retryDelay,
      networkMode: this.options.networkMode,
      canRun: () => __privateGet(this, _mutationCache).canRun(this)
    }));
    const restored = this.state.status === "pending";
    const isPaused = !retryer.canStart();
    try {
      if (restored) onContinue();
      else {
        __privateMethod(this, _Mutation_instances, dispatch_fn2).call(this, {
          type: "pending",
          variables,
          isPaused
        });
        if (__privateGet(this, _mutationCache).config.onMutate) await __privateGet(this, _mutationCache).config.onMutate(variables, this, mutationFnContext);
        const context = await ((_b2 = (_a2 = this.options).onMutate) == null ? void 0 : _b2.call(_a2, variables, mutationFnContext));
        if (context !== this.state.context) __privateMethod(this, _Mutation_instances, dispatch_fn2).call(this, {
          type: "pending",
          context,
          variables,
          isPaused
        });
      }
      if (this.state.isPaused && retryer.canStart()) onContinue();
      const data = await retryer.start();
      await ((_d2 = (_c2 = __privateGet(this, _mutationCache).config).onSuccess) == null ? void 0 : _d2.call(_c2, data, variables, this.state.context, this, mutationFnContext));
      await ((_f2 = (_e2 = this.options).onSuccess) == null ? void 0 : _f2.call(_e2, data, variables, this.state.context, mutationFnContext));
      await ((_h2 = (_g2 = __privateGet(this, _mutationCache).config).onSettled) == null ? void 0 : _h2.call(_g2, data, null, this.state.variables, this.state.context, this, mutationFnContext));
      await ((_j = (_i2 = this.options).onSettled) == null ? void 0 : _j.call(_i2, data, null, variables, this.state.context, mutationFnContext));
      __privateMethod(this, _Mutation_instances, dispatch_fn2).call(this, {
        type: "success",
        data
      });
      return data;
    } catch (error) {
      try {
        await ((_l = (_k = __privateGet(this, _mutationCache).config).onError) == null ? void 0 : _l.call(_k, error, variables, this.state.context, this, mutationFnContext));
      } catch (e) {
        Promise.reject(e);
      }
      try {
        await ((_n = (_m = this.options).onError) == null ? void 0 : _n.call(_m, error, variables, this.state.context, mutationFnContext));
      } catch (e) {
        Promise.reject(e);
      }
      try {
        await ((_p = (_o = __privateGet(this, _mutationCache).config).onSettled) == null ? void 0 : _p.call(_o, void 0, error, this.state.variables, this.state.context, this, mutationFnContext));
      } catch (e) {
        Promise.reject(e);
      }
      try {
        await ((_r = (_q = this.options).onSettled) == null ? void 0 : _r.call(_q, void 0, error, variables, this.state.context, mutationFnContext));
      } catch (e) {
        Promise.reject(e);
      }
      __privateMethod(this, _Mutation_instances, dispatch_fn2).call(this, {
        type: "error",
        error
      });
      throw error;
    } finally {
      if (__privateGet(this, _retryer2) === retryer) __privateSet(this, _retryer2, void 0);
      __privateGet(this, _mutationCache).runNext(this);
    }
  }
}, _client2 = new WeakMap(), _observers = new WeakMap(), _mutationCache = new WeakMap(), _retryer2 = new WeakMap(), _Mutation_instances = new WeakSet(), dispatch_fn2 = function(action) {
  const reducer = (state) => {
    switch (action.type) {
      case "failed":
        return {
          ...state,
          failureCount: action.failureCount,
          failureReason: action.error
        };
      case "pause":
        return {
          ...state,
          isPaused: true
        };
      case "continue":
        return {
          ...state,
          isPaused: false
        };
      case "pending":
        return {
          ...state,
          context: action.context,
          data: void 0,
          failureCount: 0,
          failureReason: null,
          error: null,
          isPaused: action.isPaused,
          status: "pending",
          variables: action.variables,
          submittedAt: Date.now()
        };
      case "success":
        return {
          ...state,
          data: action.data,
          failureCount: 0,
          failureReason: null,
          error: null,
          status: "success",
          isPaused: false
        };
      case "error":
        return {
          ...state,
          data: void 0,
          error: action.error,
          failureCount: state.failureCount + 1,
          failureReason: action.error,
          isPaused: false,
          status: "error"
        };
    }
  };
  this.state = reducer(this.state);
  notifyManager.batch(() => {
    __privateGet(this, _observers).forEach((observer) => {
      observer.onMutationUpdate(action);
    });
    __privateGet(this, _mutationCache).notify({
      mutation: this,
      type: "updated",
      action
    });
  });
}, _f);
function getDefaultState() {
  return {
    context: void 0,
    data: void 0,
    error: null,
    failureCount: 0,
    failureReason: null,
    isPaused: false,
    status: "idle",
    variables: void 0,
    submittedAt: 0
  };
}
var MutationCache = (_g = class extends Subscribable {
  constructor(config = {}) {
    super();
    __privateAdd(this, _mutations);
    __privateAdd(this, _scopes);
    __privateAdd(this, _mutationId);
    this.config = config;
    __privateSet(this, _mutations, /* @__PURE__ */ new Set());
    __privateSet(this, _scopes, /* @__PURE__ */ new Map());
    __privateSet(this, _mutationId, 0);
  }
  /**
  * Creates a mutation and adds it to the cache.
  * @internal
  * @param client - The client the mutation belongs to, used to default its options.
  * @param options - The mutation options. They are defaulted with {@link
  * QueryClient#defaultMutationOptions}.
  * @param state - The initial state of the mutation, e.g. when restoring a dehydrated mutation.
  * @returns The new mutation, already added to the cache.
  */
  build(client, options, state) {
    const mutation = new Mutation({
      client,
      mutationCache: this,
      mutationId: ++__privateWrapper(this, _mutationId)._,
      options: client.defaultMutationOptions(options),
      state
    });
    this.add(mutation);
    return mutation;
  }
  /**
  * Adds a mutation to the cache.
  * @internal
  * @param mutation - The mutation to add. If it has a `scope`, it is queued in that scope.
  */
  add(mutation) {
    __privateGet(this, _mutations).add(mutation);
    const scope = scopeFor(mutation);
    if (typeof scope === "string") {
      const scopedMutations = __privateGet(this, _scopes).get(scope);
      if (scopedMutations) scopedMutations.push(mutation);
      else __privateGet(this, _scopes).set(scope, [mutation]);
    }
    this.notify({
      type: "added",
      mutation
    });
  }
  /**
  * Removes a mutation from the cache.
  * @internal
  * @param mutation - The mutation to remove, also from its scope's queue.
  */
  remove(mutation) {
    if (__privateGet(this, _mutations).delete(mutation)) {
      const scope = scopeFor(mutation);
      if (typeof scope === "string") {
        const scopedMutations = __privateGet(this, _scopes).get(scope);
        if (scopedMutations) {
          if (scopedMutations.length > 1) {
            const index = scopedMutations.indexOf(mutation);
            if (index !== -1) scopedMutations.splice(index, 1);
          } else if (scopedMutations[0] === mutation) __privateGet(this, _scopes).delete(scope);
        }
      }
    }
    this.notify({
      type: "removed",
      mutation
    });
  }
  /**
  * Checks whether a mutation can run now, given the other mutations in its `scope`.
  * @internal
  * @param mutation - The mutation to check.
  * @returns `true` if the mutation has no `scope`, or no other mutation in its scope is pending
  * ahead of it.
  */
  canRun(mutation) {
    var _a2;
    const scope = scopeFor(mutation);
    if (typeof scope === "string") {
      const firstPendingMutation = (_a2 = __privateGet(this, _scopes).get(scope)) == null ? void 0 : _a2.find((m2) => m2.state.status === "pending");
      return !firstPendingMutation || firstPendingMutation === mutation;
    } else return true;
  }
  /**
  * Continues the next paused mutation in the same `scope` after a mutation finishes.
  * @internal
  * @param mutation - The mutation that finished.
  * @returns A promise that resolves once the next paused mutation in the same scope has continued,
  * or immediately if there is none.
  */
  runNext(mutation) {
    var _a2, _b2;
    const scope = scopeFor(mutation);
    if (typeof scope === "string") return ((_b2 = (_a2 = __privateGet(this, _scopes).get(scope)) == null ? void 0 : _a2.find((m2) => m2 !== mutation && m2.state.isPaused)) == null ? void 0 : _b2.continue()) ?? Promise.resolve();
    else return Promise.resolve();
  }
  /**
  * Removes all mutations from the cache.
  * @example
  * ```ts
  * const mutationCache = queryClient.getMutationCache()
  *
  * mutationCache.clear()
  * ```
  */
  clear() {
    notifyManager.batch(() => {
      const mutations = this.getAll();
      __privateGet(this, _mutations).clear();
      __privateGet(this, _scopes).clear();
      mutations.forEach((mutation) => {
        this.notify({
          type: "removed",
          mutation
        });
      });
    });
  }
  /**
  * Returns all mutations within the cache.
  *
  * This is not typically needed for most applications, but can come in handy when needing more
  * information about a mutation in rare scenarios.
  * @returns Every mutation in the cache.
  * @example
  * ```ts
  * const mutationCache = queryClient.getMutationCache()
  *
  * const mutations = mutationCache.getAll()
  * ```
  */
  getAll() {
    return Array.from(__privateGet(this, _mutations));
  }
  /**
  * A slightly more advanced method that can be used to get an existing mutation instance from
  * the cache. If the mutation does not exist, `undefined` is returned.
  *
  * This is not typically needed for most applications, but can come in handy when needing more
  * information about a mutation in rare scenarios.
  * @param filters - The filters to match. `exact` defaults to `true`.
  * @returns The first matching mutation, or `undefined`.
  * @see {@link MutationCache#findAll}
  * @example
  * ```ts
  * const mutationCache = queryClient.getMutationCache()
  *
  * const mutation = mutationCache.find({ mutationKey: ['addPost'] })
  * ```
  */
  find(filters) {
    const defaultedFilters = {
      exact: true,
      ...filters
    };
    return this.getAll().find((mutation) => matchMutation(defaultedFilters, mutation));
  }
  /**
  * An even more advanced method that can be used to get existing mutation instances from the
  * cache that match the given filters. If no mutations match, an empty array is returned.
  *
  * This is not typically needed for most applications, but can come in handy when needing more
  * information about mutations in rare scenarios.
  * @param filters - The filters to match. Without filters, every mutation is returned.
  * @returns The matching mutations.
  * @see {@link MutationCache#find}
  * @example
  * ```ts
  * const mutationCache = queryClient.getMutationCache()
  *
  * const mutations = mutationCache.findAll({ mutationKey: ['addPost'] })
  * ```
  */
  findAll(filters = {}) {
    return this.getAll().filter((mutation) => matchMutation(filters, mutation));
  }
  /**
  * Notifies every cache listener of an event, in one batch.
  * @internal
  * @param event - The event passed to every listener.
  */
  notify(event) {
    notifyManager.batch(() => {
      this.listeners.forEach((listener) => {
        listener(event);
      });
    });
  }
  /**
  * Continues every paused mutation, e.g. when the app comes back online.
  * @internal
  * @returns A promise that resolves once every paused mutation has continued and settled.
  */
  resumePausedMutations() {
    const pausedMutations = this.getAll().filter((x2) => x2.state.isPaused);
    return notifyManager.batch(() => Promise.all(pausedMutations.map((mutation) => mutation.continue().catch(noop))));
  }
}, _mutations = new WeakMap(), _scopes = new WeakMap(), _mutationId = new WeakMap(), _g);
function scopeFor(mutation) {
  var _a2;
  return (_a2 = mutation.options.scope) == null ? void 0 : _a2.id;
}
var QueryCache = (_h = class extends Subscribable {
  constructor(config = {}) {
    super();
    __privateAdd(this, _queries);
    this.config = config;
    __privateSet(this, _queries, /* @__PURE__ */ new Map());
  }
  /**
  * Returns the existing `Query` instance for the given options' `queryKey`/`queryHash`, or
  * builds and adds a new one to the cache if none exists yet. Used by framework adapters and
  * plugins (e.g. broadcast/persistence) that need to get-or-create a `Query` directly, bypassing
  * the reactive `QueryObserver` machinery.
  * @param client - The client the query belongs to, used to default its options.
  * @param options - The query options, including the `queryKey`. A new query is created with the
  * options defaulted by {@link QueryClient#defaultQueryOptions}.
  * @param state - The initial state of a newly created query, e.g. when hydrating. Ignored if the
  * query already exists.
  * @returns The existing or newly created query.
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  *
  * const query = queryCache.build(queryClient, {
  *   queryKey: ['posts'],
  *   queryFn: fetchPosts,
  * })
  * ```
  */
  build(client, options, state) {
    const queryKey = options.queryKey;
    const queryHash = options.queryHash ?? hashQueryKeyByOptions(queryKey, options);
    let query = this.get(queryHash);
    if (!query) {
      query = new Query({
        client,
        queryKey,
        queryHash,
        options: client.defaultQueryOptions(options),
        state,
        defaultOptions: client.getQueryDefaults(queryKey)
      });
      this.add(query);
    }
    return query;
  }
  /**
  * Adds a query to the cache.
  * @internal
  * @param query - The query to add. If a query with the same hash is already cached, nothing
  * happens.
  */
  add(query) {
    if (!__privateGet(this, _queries).has(query.queryHash)) {
      __privateGet(this, _queries).set(query.queryHash, query);
      this.notify({
        type: "added",
        query
      });
    }
  }
  /**
  * Destroys the given `Query` and removes it from the cache, notifying subscribers with a
  * `'removed'` event. A no-op if the query is no longer the one currently stored under its hash
  * (e.g. it was already replaced). Used by plugins (e.g. the broadcast client) that mirror
  * removals across `QueryCache` instances.
  * @param query - The query to remove.
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  * const query = queryCache.find({ queryKey: ['posts'] })
  *
  * if (query) {
  *   queryCache.remove(query)
  * }
  * ```
  */
  remove(query) {
    if (__privateGet(this, _queries).get(query.queryHash) === query) {
      query.destroy();
      __privateGet(this, _queries).delete(query.queryHash);
      this.notify({
        type: "removed",
        query
      });
    }
  }
  /**
  * Removes all queries from the cache.
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  *
  * queryCache.clear()
  * ```
  */
  clear() {
    notifyManager.batch(() => {
      this.getAll().forEach((query) => {
        this.remove(query);
      });
    });
  }
  /**
  * Returns the `Query` instance stored under the given `queryHash`, or `undefined` if none
  * exists. Unlike {@link QueryCache#find}, this looks up by the already-computed hash rather
  * than by `QueryFilters`. Used by plugins (e.g. broadcast/hydration) that already have a hash
  * to look up directly.
  * @param queryHash - The hash of the query to look up.
  * @returns The query stored under the hash, or `undefined`.
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  * const queryHash = hashKey(['posts'])
  *
  * const query = queryCache.get(queryHash)
  * ```
  */
  get(queryHash) {
    return __privateGet(this, _queries).get(queryHash);
  }
  /**
  * Returns all queries within the cache.
  * @returns Every query in the cache.
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  *
  * const queries = queryCache.getAll()
  * ```
  */
  getAll() {
    return [...__privateGet(this, _queries).values()];
  }
  /**
  * A slightly more advanced method that can be used to get an existing query instance from the
  * cache. This instance not only contains all the state for the query, but all of the instances,
  * and underlying guts of the query as well. If the query does not exist, `undefined` is
  * returned.
  *
  * This is not typically needed for most applications, but can come in handy when needing more
  * information about a query in rare scenarios (e.g. looking at `query.state.dataUpdatedAt` to
  * decide whether a query is fresh enough to be used as an initial value).
  * @param filters - The filters to match, including the required `queryKey`. `exact` defaults to
  * `true`.
  * @returns The first matching query, or `undefined`.
  * @see {@link QueryCache#findAll}
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  *
  * const query = queryCache.find({ queryKey: ['posts'] })
  * ```
  */
  find(filters) {
    const defaultedFilters = {
      exact: true,
      ...filters
    };
    return this.getAll().find((query) => matchQuery(defaultedFilters, query));
  }
  /**
  * An even more advanced method that can be used to get existing query instances from the cache
  * that partially match a query key. If no queries match, an empty array is returned.
  *
  * This is not typically needed for most applications, but can come in handy when needing more
  * information about queries in rare scenarios.
  * @param filters - The filters to match. Without filters, every query is returned.
  * @returns The matching queries.
  * @see {@link QueryCache#find}
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  *
  * const queries = queryCache.findAll({ queryKey: ['posts'] })
  * ```
  */
  findAll(filters = {}) {
    const queries = this.getAll();
    return Object.keys(filters).length > 0 ? queries.filter((query) => matchQuery(filters, query)) : queries;
  }
  /**
  * Notifies every cache listener of an event, in one batch.
  * @internal
  * @param event - The event passed to every listener.
  */
  notify(event) {
    notifyManager.batch(() => {
      this.listeners.forEach((listener) => {
        listener(event);
      });
    });
  }
  /**
  * Calls {@link Query#onFocus} on every cached query, in one batch.
  * @internal
  */
  onFocus() {
    notifyManager.batch(() => {
      this.getAll().forEach((query) => {
        query.onFocus();
      });
    });
  }
  /**
  * Calls {@link Query#onOnline} on every cached query, in one batch.
  * @internal
  */
  onOnline() {
    notifyManager.batch(() => {
      this.getAll().forEach((query) => {
        query.onOnline();
      });
    });
  }
}, _queries = new WeakMap(), _h);
var QueryClient = (_i = class {
  constructor(config = {}) {
    __privateAdd(this, _queryCache);
    __privateAdd(this, _mutationCache2);
    __privateAdd(this, _defaultOptions2);
    __privateAdd(this, _queryDefaults);
    __privateAdd(this, _mutationDefaults);
    __privateAdd(this, _mountCount);
    __privateAdd(this, _unsubscribeFocus);
    __privateAdd(this, _unsubscribeOnline);
    __privateSet(this, _queryCache, config.queryCache || new QueryCache());
    __privateSet(this, _mutationCache2, config.mutationCache || new MutationCache());
    __privateSet(this, _defaultOptions2, config.defaultOptions || {});
    __privateSet(this, _queryDefaults, /* @__PURE__ */ new Map());
    __privateSet(this, _mutationDefaults, /* @__PURE__ */ new Map());
    __privateSet(this, _mountCount, 0);
  }
  /**
  * Called by a framework adapter's `QueryClientProvider`-equivalent when it mounts, to start
  * listening for focus/online events and resume paused mutations. Ref-counted via an internal
  * mount count, so nested or multiple providers sharing the same `QueryClient` don't tear down
  * the shared listeners until the last one unmounts.
  */
  mount() {
    __privateWrapper(this, _mountCount)._++;
    if (__privateGet(this, _mountCount) !== 1) return;
    __privateSet(this, _unsubscribeFocus, focusManager.subscribe(async (focused) => {
      if (focused) {
        await this.resumePausedMutations();
        __privateGet(this, _queryCache).onFocus();
      }
    }));
    __privateSet(this, _unsubscribeOnline, onlineManager.subscribe(async (online) => {
      if (online) {
        await this.resumePausedMutations();
        __privateGet(this, _queryCache).onOnline();
      }
    }));
  }
  /**
  * The inverse of {@link QueryClient#mount} — called by a framework adapter's
  * `QueryClientProvider`-equivalent when it unmounts. Only tears down the focus/online
  * listeners once the mount count returns to `0`.
  */
  unmount() {
    var _a2, _b2;
    __privateWrapper(this, _mountCount)._--;
    if (__privateGet(this, _mountCount) !== 0) return;
    (_a2 = __privateGet(this, _unsubscribeFocus)) == null ? void 0 : _a2.call(this);
    __privateSet(this, _unsubscribeFocus, void 0);
    (_b2 = __privateGet(this, _unsubscribeOnline)) == null ? void 0 : _b2.call(this);
    __privateSet(this, _unsubscribeOnline, void 0);
  }
  /**
  * Returns the number of queries in the cache that are currently fetching, optionally
  * matching a set of filters. This includes background-fetching, loading new pages, and
  * loading more infinite query results.
  * @param filters - Narrows down which fetching queries are counted. Without filters, every
  * fetching query is counted.
  * @returns The number of matching queries whose `fetchStatus` is `'fetching'`.
  * @example
  * ```ts
  * if (queryClient.isFetching()) {
  *   console.log('At least one query is fetching!')
  * }
  * ```
  */
  isFetching(filters) {
    return __privateGet(this, _queryCache).findAll({
      ...filters,
      fetchStatus: "fetching"
    }).length;
  }
  /**
  * Returns the number of mutations in the cache that are currently pending, optionally
  * matching a set of filters.
  * @param filters - Narrows down which pending mutations are counted. Without filters, every
  * pending mutation is counted.
  * @returns The number of matching mutations whose `status` is `'pending'`.
  * @example
  * ```ts
  * if (queryClient.isMutating()) {
  *   console.log('At least one mutation is pending!')
  * }
  * ```
  */
  isMutating(filters) {
    return __privateGet(this, _mutationCache2).findAll({
      ...filters,
      status: "pending"
    }).length;
  }
  /**
  * Imperative (non-reactive) way to retrieve data for a QueryKey.
  * Should only be used in callbacks or functions where reading the latest data is necessary, e.g. for optimistic updates.
  *
  * Hint: Do not use this function inside a component, because it won't receive updates.
  * Use `useQuery` to create a `QueryObserver` that subscribes to changes.
  * @param queryKey - The query key of the query to read.
  * @returns The cached data for the query, or `undefined` if no query with this key has been observed yet.
  * @see {@link QueryClient#getQueriesData}
  */
  getQueryData(queryKey) {
    var _a2;
    const options = this.defaultQueryOptions({ queryKey });
    return (_a2 = __privateGet(this, _queryCache).get(options.queryHash)) == null ? void 0 : _a2.state.data;
  }
  /**
  * Returns the cached data of a query, or fetches it if there is none. With `revalidateIfStale`,
  * stale cached data is also refetched in the background.
  * @param options - The query options. If the query has no cached data yet, it is fetched with
  * these options.
  * @returns A promise that resolves to the cached data, or to the fetched data if nothing was
  * cached yet.
  * @deprecated Use queryClient.query({ ...options, staleTime: 'static' }) instead. This method will be removed in the next major version.
  */
  ensureQueryData(options) {
    const defaultedOptions = this.defaultQueryOptions(options);
    const query = __privateGet(this, _queryCache).build(this, defaultedOptions);
    const cachedData = query.state.data;
    if (cachedData === void 0) return this.fetchQuery(options);
    if (options.revalidateIfStale && query.isStaleByTime(resolveQueryValue(defaultedOptions.staleTime, query))) this.prefetchQuery(defaultedOptions);
    return Promise.resolve(cachedData);
  }
  /**
  * Imperative (non-reactive) way to retrieve the cached data of multiple queries at once.
  * Only queries matching the given filters are returned; if none match, an empty array is
  * returned.
  *
  * Because the matched queries can hold data of different shapes (e.g. a broad filter can match
  * queries with unrelated data types), the `TQueryFnData` generic defaults to `unknown` rather
  * than being inferred. Passing a more specific type is a convenience for call sites that know
  * every matched query holds the same shape — it is not checked against the actual cache
  * contents.
  * @param filters - The filters that select which queries to read.
  * @returns An array of query key and data pairs. The data is `undefined` for a query with no cached data.
  * @see {@link QueryClient#getQueryData}
  * @example
  * ```ts
  * const data = queryClient.getQueriesData({ queryKey: ['posts'] })
  * ```
  */
  getQueriesData(filters) {
    return __privateGet(this, _queryCache).findAll(filters).map(({ queryKey, state }) => {
      return [queryKey, state.data];
    });
  }
  /**
  * Synchronous way to immediately update a query's cached data. If the updater (or the value
  * passed) resolves to `undefined`, the cache is left untouched and no query is created;
  * otherwise, if the query does not exist yet, it will be created. To update multiple queries
  * at once by partially matching query keys, use {@link QueryClient#setQueriesData} instead.
  *
  * Updates must be performed immutably: do not mutate `oldData`, or data previously retrieved
  * via {@link QueryClient#getQueryData}, in place.
  * @param queryKey - The query key to set data for.
  * @param updater - Either the new data, or a function that receives the current data (which
  * may be `undefined`) and returns the new data.
  * @param options - Set `updatedAt` to override the timestamp the written data is recorded with.
  * @returns The data that was written, or `undefined` if the updater returned `undefined` — in that case
  * the write is skipped and the cache is left unchanged.
  * @example
  * ```ts
  * queryClient.setQueryData(['posts'], newPosts)
  *
  * // Or, using an updater function that receives the current data:
  * queryClient.setQueryData(['posts'], (oldPosts) => [...oldPosts, newPost])
  * ```
  */
  setQueryData(queryKey, updater, options) {
    var _a2;
    const defaultedOptions = this.defaultQueryOptions({ queryKey });
    const prevData = (_a2 = __privateGet(this, _queryCache).get(defaultedOptions.queryHash)) == null ? void 0 : _a2.state.data;
    const data = functionalUpdate(updater, prevData);
    if (data === void 0) return;
    return __privateGet(this, _queryCache).build(this, defaultedOptions).setData(data, {
      ...options,
      manual: true
    });
  }
  /**
  * Synchronous way to immediately update the cached data of multiple queries at once, using
  * filters or partial query key matching. Only queries that already exist and match the given
  * filters are updated; no new cache entries are created. Internally this calls
  * {@link QueryClient#setQueryData} for each matching query.
  * @param filters - The filters that select which existing queries to update.
  * @param updater - Either the new data, or a function that receives each matched query's current
  * data (which may be `undefined`) and returns the new data.
  * @param options - Set `updatedAt` to override the timestamp the written data is recorded with.
  * @returns One `[queryKey, data]` tuple per matched query, in the same shape and with the same
  * `undefined` case as {@link QueryClient#setQueryData}.
  * @example
  * ```ts
  * queryClient.setQueriesData({ queryKey: ['posts'] }, (oldPosts) =>
  *   oldPosts ? oldPosts.filter((post) => post.id !== deletedId) : oldPosts,
  * )
  * ```
  */
  setQueriesData(filters, updater, options) {
    return notifyManager.batch(() => __privateGet(this, _queryCache).findAll(filters).map(({ queryKey }) => [queryKey, this.setQueryData(queryKey, updater, options)]));
  }
  /**
  * Imperative (non-reactive) way to retrieve an existing query's state. If the query does not
  * exist, `undefined` is returned.
  * @param queryKey - The query key of the query to read.
  * @returns The query's state, or `undefined` if no query with this key exists.
  * @example
  * ```ts
  * const state = queryClient.getQueryState(['posts'])
  * console.log(state?.dataUpdatedAt)
  * ```
  */
  getQueryState(queryKey) {
    var _a2;
    const options = this.defaultQueryOptions({ queryKey });
    return (_a2 = __privateGet(this, _queryCache).get(options.queryHash)) == null ? void 0 : _a2.state;
  }
  /**
  * Removes queries from the cache that match the given filters. Unlike
  * {@link QueryClient#invalidateQueries} or {@link QueryClient#refetchQueries}, this removes
  * matching queries from the cache instead of refetching them. Without filters, every query in
  * the cache is removed.
  * @param filters - The filters that select which queries to remove. Without filters, every query
  * is removed.
  * @example
  * ```ts
  * queryClient.removeQueries({ queryKey: ['posts'], exact: true })
  * ```
  */
  removeQueries(filters) {
    const queryCache = __privateGet(this, _queryCache);
    notifyManager.batch(() => {
      queryCache.findAll(filters).forEach((query) => {
        queryCache.remove(query);
      });
    });
  }
  /**
  * Resets queries matching the given filters back to their initial state (e.g. any
  * `initialData`), notifying subscribers rather than removing them. Active queries among the
  * matched set are then refetched, and the returned promise resolves once that refetch settles.
  * @param filters - The filters that select which queries to reset. Without filters, every query
  * is reset.
  * @param options - Passed to the refetch of the active matched queries, e.g. `cancelRefetch` and
  * `throwOnError`.
  * @returns A promise that resolves once the refetch of the active matched queries settles.
  * @example
  * ```ts
  * await queryClient.resetQueries({ queryKey: ['posts'], exact: true })
  * ```
  */
  resetQueries(filters, options) {
    const queryCache = __privateGet(this, _queryCache);
    return notifyManager.batch(() => {
      const matched = queryCache.findAll(filters);
      const queriesToRefetch = new Set(matched);
      matched.forEach((query) => {
        query.reset();
      });
      return this.refetchQueries({
        type: "active",
        predicate: (query) => queriesToRefetch.has(query)
      }, options);
    });
  }
  /**
  * Cancels outgoing fetches for queries matching the given filters. Most useful when performing
  * optimistic updates, since any outgoing refetch that resolves afterwards would otherwise
  * overwrite the optimistic update. By default (`revert: true`), a cancelled query's data is
  * reverted to its state before the outgoing fetch started.
  *
  * The returned promise never rejects, even if individual cancellations fail.
  * @param filters - The filters that select which queries to cancel. Without filters, every query
  * is cancelled.
  * @param cancelOptions - Passed to each matched query's cancellation. `revert` defaults to
  * `true`.
  * @returns A promise that resolves once every cancellation has settled.
  * @example
  * ```ts
  * await queryClient.cancelQueries({ queryKey: ['posts'], exact: true })
  * ```
  */
  cancelQueries(filters, cancelOptions = {}) {
    const defaultedCancelOptions = {
      revert: true,
      ...cancelOptions
    };
    const promises = notifyManager.batch(() => __privateGet(this, _queryCache).findAll(filters).map((query) => query.cancel(defaultedCancelOptions)));
    return Promise.all(promises).then(noop).catch(noop);
  }
  /**
  * Marks queries matching the given filters as invalidated. Unlike
  * {@link QueryClient#removeQueries}, invalidated queries stay in the cache.
  *
  * Unless `filters.refetchType` is `'none'`, matching queries are then refetched via
  * {@link QueryClient#refetchQueries}, using `filters.refetchType` if set, otherwise
  * `filters.type`, otherwise `'active'`.
  * @param filters - The filters that select which queries to invalidate, plus `refetchType` to
  * control which of them to refetch afterwards. Without filters, every query is invalidated.
  * @param options - Passed to {@link QueryClient#refetchQueries}, e.g. `cancelRefetch` and
  * `throwOnError`.
  * @returns A promise that resolves once the refetch settles, or immediately if `refetchType` is
  * `'none'`.
  * @example
  * ```ts
  * await queryClient.invalidateQueries({ queryKey: ['posts'], refetchType: 'active' })
  * ```
  */
  invalidateQueries(filters, options = {}) {
    return notifyManager.batch(() => {
      __privateGet(this, _queryCache).findAll(filters).forEach((query) => {
        query.invalidate();
      });
      if ((filters == null ? void 0 : filters.refetchType) === "none") return Promise.resolve();
      return this.refetchQueries({
        ...filters,
        type: (filters == null ? void 0 : filters.refetchType) ?? (filters == null ? void 0 : filters.type) ?? "active"
      }, options);
    });
  }
  /**
  * Refetches queries matching the given filters, regardless of whether they are stale. Without
  * filters, every query in the cache is refetched. Queries that are disabled, or static (only
  * have observers with a static `staleTime`), are never refetched.
  *
  * By default (`cancelRefetch: true`), a currently running fetch is cancelled before the new
  * one starts. The returned promise does not reject on individual query failures unless
  * `throwOnError` is `true`.
  *
  * Initially paused fetches do not delay the returned promise. Their later errors are handled
  * even when `throwOnError` is `true`.
  * @param filters - The filters that select which queries to refetch. Without filters, every query
  * in the cache is included.
  * @param options - Set `cancelRefetch` to `false` to keep a running fetch instead of cancelling
  * it, and `throwOnError` to `true` to reject when a refetch that was not initially paused fails.
  * @returns A promise that resolves once all matching refetches that were not initially paused
  * have settled.
  * @example
  * ```ts
  * // refetch all active queries partially matching a query key:
  * await queryClient.refetchQueries({ queryKey: ['posts'], type: 'active' })
  * ```
  */
  refetchQueries(filters, options = {}) {
    const fetchOptions = {
      ...options,
      cancelRefetch: options.cancelRefetch ?? true
    };
    const promises = notifyManager.batch(() => __privateGet(this, _queryCache).findAll(filters).filter((query) => !query.isDisabled() && !query.isStatic()).map((query) => {
      let promise = query.fetch(void 0, fetchOptions);
      const isPaused = query.state.fetchStatus === "paused";
      if (!fetchOptions.throwOnError || isPaused) promise = promise.catch(noop);
      return isPaused ? Promise.resolve() : promise;
    }));
    return Promise.all(promises).then(noop);
  }
  /**
  * Asynchronous method to fetch and cache a query, resolving with the data or throwing with
  * the error.
  *
  * If the query already exists in the cache and its data is not stale (per the given
  * `staleTime`), the cached data is returned without fetching. Otherwise, the query is fetched
  * and the promise resolves once the fetch settles. If a `select` function is provided, it is
  * applied to the data in both cases (cached or freshly fetched) before it is returned.
  *
  * Unlike a reactive observer, retries are disabled by default here (`retry: false`) unless
  * explicitly configured, since there is no component to catch a thrown error and retry through
  * re-render.
  *
  * The accepted options are `QueryObserverOptions` minus the fields that only make sense for a
  * reactive observer — `enabled`, `refetchInterval`, `refetchIntervalInBackground`,
  * `refetchOnWindowFocus`, `refetchOnReconnect`, `refetchOnMount`, `retryOnMount`,
  * `notifyOnChangeProps`, `throwOnError`, `suspense`, and `placeholderData` are not part of this
  * method's options.
  *
  * This method replaces the deprecated `fetchQuery`, and — combined with
  * `{ staleTime: 'static' }` — the deprecated `ensureQueryData`.
  * @param options - The query options, including the `queryKey` and the `queryFn` used if the
  * query needs to fetch.
  * @returns A promise that resolves to the data, or to the result of `select` if provided. It
  * rejects with the error from the fetch or from `select`.
  * @example
  * ```ts
  * try {
  *   const data = await queryClient.query({ queryKey, queryFn, staleTime: 10000 })
  * } catch (error) {
  *   console.log(error)
  * }
  * ```
  */
  async query(options) {
    const defaultedOptions = this.defaultQueryOptions(options);
    if (defaultedOptions.retry === void 0) defaultedOptions.retry = false;
    const query = __privateGet(this, _queryCache).build(this, defaultedOptions);
    const queryData = query.isStaleByTime(resolveQueryValue(defaultedOptions.staleTime, query)) ? await query.fetch(defaultedOptions) : query.state.data;
    const select = defaultedOptions.select;
    if (select) return select(queryData);
    return queryData;
  }
  /**
  * Fetches and caches a query, or returns its cached data if it isn't stale. Unlike in observers,
  * the fetch isn't retried unless `retry` is set.
  * @param options - The query options, including the `queryKey` and the `queryFn` used if the
  * query needs to fetch.
  * @returns A promise that resolves to the cached or fetched data, or rejects with the fetch
  * error.
  * @deprecated Use queryClient.query(options) instead. This method will be removed in the next major version.
  */
  fetchQuery(options) {
    const defaultedOptions = this.defaultQueryOptions(options);
    if (defaultedOptions.retry === void 0) defaultedOptions.retry = false;
    const query = __privateGet(this, _queryCache).build(this, defaultedOptions);
    return query.isStaleByTime(resolveQueryValue(defaultedOptions.staleTime, query)) ? query.fetch(defaultedOptions) : Promise.resolve(query.state.data);
  }
  /**
  * Fetches and caches a query like {@link QueryClient#fetchQuery}, but ignores the result and any
  * error.
  * @param options - The query options, including the `queryKey` and the `queryFn` used if the
  * query needs to fetch.
  * @returns A promise that resolves once the fetch settles. It never rejects.
  * @deprecated Use queryClient.query(options) instead. You can swallow errors with `.catch(noop)`. This method will be removed in the next major version.
  */
  prefetchQuery(options) {
    return this.fetchQuery(options).then(noop).catch(noop);
  }
  /**
  * Asynchronous method to fetch and cache an infinite query, resolving with an
  * {@link InfiniteData} object or throwing with the error.
  *
  * Behaves like {@link QueryClient#query}, accepting the same options (minus
  * `initialPageParam`), plus the required `initialPageParam`, and an optional `pages` /
  * `getNextPageParam` pair used to refetch a fixed number of pages from the start.
  *
  * This method replaces the deprecated `fetchInfiniteQuery`, and — combined with
  * `{ staleTime: 'static' }` — the deprecated `ensureInfiniteQueryData`.
  * @param options - The infinite query options, including the `queryKey`, the `queryFn`, and the
  * `initialPageParam`.
  * @returns A promise that resolves to the {@link InfiniteData}, or to the result of `select` if
  * provided. It rejects with the error from the fetch or from `select`.
  * @example
  * ```ts
  * try {
  *   const data = await queryClient.infiniteQuery({ queryKey, queryFn, initialPageParam: 0 })
  *   console.log(data.pages)
  * } catch (error) {
  *   console.log(error)
  * }
  * ```
  */
  infiniteQuery(options) {
    options._type = "infinite";
    return this.query(options);
  }
  /**
  * Fetches and caches an infinite query, or returns its cached data if it isn't stale.
  * @param options - The infinite query options, including the `queryKey`, the `queryFn`, and the
  * `initialPageParam`.
  * @returns A promise that resolves to the cached or fetched {@link InfiniteData}, or rejects with
  * the fetch error.
  * @deprecated Use queryClient.infiniteQuery(options) instead. This method will be removed in the next major version.
  */
  fetchInfiniteQuery(options) {
    options._type = "infinite";
    return this.fetchQuery(options);
  }
  /**
  * Fetches and caches an infinite query like {@link QueryClient#fetchInfiniteQuery}, but ignores
  * the result and any error.
  * @param options - The infinite query options, including the `queryKey`, the `queryFn`, and the
  * `initialPageParam`.
  * @returns A promise that resolves once the fetch settles. It never rejects.
  * @deprecated Use queryClient.infiniteQuery(options) instead. You can swallow errors with `.catch(noop)`. This method will be removed in the next major version.
  */
  prefetchInfiniteQuery(options) {
    return this.fetchInfiniteQuery(options).then(noop).catch(noop);
  }
  /**
  * Returns the cached data of an infinite query, or fetches it if there is none. With
  * `revalidateIfStale`, stale cached data is also refetched in the background.
  * @param options - The infinite query options. If the query has no cached data yet, it is fetched
  * with these options.
  * @returns A promise that resolves to the cached {@link InfiniteData}, or to the fetched data if
  * nothing was cached yet.
  * @deprecated Use queryClient.infiniteQuery({ ...options, staleTime: 'static' }) instead. This method will be removed in the next major version.
  */
  ensureInfiniteQueryData(options) {
    options._type = "infinite";
    return this.ensureQueryData(options);
  }
  /**
  * Resumes mutations that were paused because there was no network connection. Does nothing
  * (resolving immediately) if the client is currently offline.
  * @returns A promise that resolves once the resumed mutations have settled.
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * await queryClient.resumePausedMutations()
  * ```
  */
  resumePausedMutations() {
    if (onlineManager.isOnline()) return __privateGet(this, _mutationCache2).resumePausedMutations();
    return Promise.resolve();
  }
  /**
  * Returns the query cache this client is connected to.
  * @returns The {@link QueryCache} instance.
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * const queryCache = queryClient.getQueryCache()
  * const queries = queryCache.findAll({ queryKey: ['posts'] })
  * ```
  */
  getQueryCache() {
    return __privateGet(this, _queryCache);
  }
  /**
  * Returns the mutation cache this client is connected to.
  * @returns The {@link MutationCache} instance.
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * const mutationCache = queryClient.getMutationCache()
  * const mutations = mutationCache.findAll({ status: 'pending' })
  * ```
  */
  getMutationCache() {
    return __privateGet(this, _mutationCache2);
  }
  /**
  * Returns the default options that were set when creating the client, or via
  * {@link QueryClient#setDefaultOptions}.
  * @returns The client's current default options.
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * const defaultOptions = queryClient.getDefaultOptions()
  * ```
  */
  getDefaultOptions() {
    return __privateGet(this, _defaultOptions2);
  }
  /**
  * Dynamically sets the default options for this client, overwriting any previously defined
  * default options.
  * @param options - The new default options for queries and mutations.
  * @see {@link QueryClient#getDefaultOptions}
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * queryClient.setDefaultOptions({
  *   queries: {
  *     staleTime: Infinity,
  *   },
  * })
  * ```
  */
  setDefaultOptions(options) {
    __privateSet(this, _defaultOptions2, options);
  }
  /**
  * Sets default options for queries whose query key partially matches the given `queryKey`.
  *
  * If several registered query defaults match a given query key, they are merged together in
  * registration order by {@link QueryClient#getQueryDefaults}, so register defaults from the
  * most generic key to the least generic one — more specific defaults should be registered
  * after more generic ones so they take precedence.
  * @param queryKey - The query key that query keys are partially matched against.
  * @param options - The default options applied to matching queries.
  * @example
  * ```ts
  * queryClient.setQueryDefaults(['posts'], { queryFn: fetchPosts })
  *
  * await queryClient.query({ queryKey: ['posts'] })
  * ```
  */
  setQueryDefaults(queryKey, options) {
    __privateGet(this, _queryDefaults).set(hashKey(queryKey), {
      queryKey,
      defaultOptions: options
    });
  }
  /**
  * Returns the default options registered for queries whose query key partially matches the
  * given `queryKey`, via {@link QueryClient#setQueryDefaults}. If multiple registered defaults
  * match, they are merged together in registration order.
  * @param queryKey - The query key to look up registered defaults for.
  * @returns The merged default options of every registration that matches, or an empty object if
  * none match.
  * @example
  * ```ts
  * const defaultOptions = queryClient.getQueryDefaults(['posts'])
  * ```
  */
  getQueryDefaults(queryKey) {
    const defaults = [...__privateGet(this, _queryDefaults).values()];
    const result = {};
    defaults.forEach((queryDefault) => {
      if (partialMatchKey(queryKey, queryDefault.queryKey)) Object.assign(result, queryDefault.defaultOptions);
    });
    return result;
  }
  /**
  * Sets default options for mutations whose mutation key partially matches the given
  * `mutationKey`. As with {@link QueryClient#setQueryDefaults}, the order of registration
  * matters when several registered defaults match the same mutation key.
  * @param mutationKey - The mutation key that mutation keys are partially matched against.
  * @param options - The default options applied to matching mutations.
  * @see {@link QueryClient#getMutationDefaults}
  * @example
  * ```ts
  * queryClient.setMutationDefaults(['addPost'], { mutationFn: addPost })
  * ```
  */
  setMutationDefaults(mutationKey, options) {
    __privateGet(this, _mutationDefaults).set(hashKey(mutationKey), {
      mutationKey,
      defaultOptions: options
    });
  }
  /**
  * Returns the default options registered for mutations whose mutation key partially matches
  * the given `mutationKey`, via {@link QueryClient#setMutationDefaults}. If multiple registered
  * defaults match, they are merged together in registration order.
  * @param mutationKey - The mutation key to look up registered defaults for.
  * @returns The merged default options of every registration that matches, or an empty object if
  * none match.
  * @example
  * ```ts
  * const defaultOptions = queryClient.getMutationDefaults(['addPost'])
  * ```
  */
  getMutationDefaults(mutationKey) {
    const defaults = [...__privateGet(this, _mutationDefaults).values()];
    const result = {};
    defaults.forEach((queryDefault) => {
      if (partialMatchKey(mutationKey, queryDefault.mutationKey)) Object.assign(result, queryDefault.defaultOptions);
    });
    return result;
  }
  /**
  * Called by framework adapters (e.g. inside `useQuery`) to resolve the options passed by the
  * caller into their final, defaulted form: merging the client's own `defaultOptions.queries`,
  * then `queryClient.setQueryDefaults` for the given `queryKey`, then the caller's options on
  * top. A no-op if the options are already defaulted (`_defaulted: true`).
  * @param options - The query options passed by the caller.
  * @returns The defaulted options, with `queryHash` and dependent defaults (e.g.
  * `refetchOnReconnect`) filled in.
  */
  defaultQueryOptions(options) {
    if (options._defaulted) return options;
    const defaultedOptions = {
      ...__privateGet(this, _defaultOptions2).queries,
      ...this.getQueryDefaults(options.queryKey),
      ...options,
      _defaulted: true
    };
    if (!defaultedOptions.queryHash) defaultedOptions.queryHash = hashQueryKeyByOptions(defaultedOptions.queryKey, defaultedOptions);
    if (defaultedOptions.refetchOnReconnect === void 0) defaultedOptions.refetchOnReconnect = defaultedOptions.networkMode !== "always";
    if (defaultedOptions.throwOnError === void 0) defaultedOptions.throwOnError = !!defaultedOptions.suspense;
    if (!defaultedOptions.networkMode && defaultedOptions.persister) defaultedOptions.networkMode = "offlineFirst";
    if (defaultedOptions.queryFn === skipToken) defaultedOptions.enabled = false;
    return defaultedOptions;
  }
  /**
  * The mutation counterpart of {@link QueryClient#defaultQueryOptions}. Called by framework
  * adapters (e.g. inside `useMutation`) to merge the client's `defaultOptions.mutations`, then
  * `queryClient.setMutationDefaults` for the given `mutationKey`, then the caller's options on
  * top. A no-op if the options are already defaulted (`_defaulted: true`).
  * @param options - The mutation options passed by the caller.
  * @returns The defaulted options.
  */
  defaultMutationOptions(options) {
    if (options == null ? void 0 : options._defaulted) return options;
    return {
      ...__privateGet(this, _defaultOptions2).mutations,
      ...(options == null ? void 0 : options.mutationKey) && this.getMutationDefaults(options.mutationKey),
      ...options,
      _defaulted: true
    };
  }
  /**
  * Clears both the query cache and the mutation cache this client is connected to.
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * queryClient.clear()
  * ```
  */
  clear() {
    __privateGet(this, _queryCache).clear();
    __privateGet(this, _mutationCache2).clear();
  }
}, _queryCache = new WeakMap(), _mutationCache2 = new WeakMap(), _defaultOptions2 = new WeakMap(), _queryDefaults = new WeakMap(), _mutationDefaults = new WeakMap(), _mountCount = new WeakMap(), _unsubscribeFocus = new WeakMap(), _unsubscribeOnline = new WeakMap(), _i);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
var defaultAttributes = {
  xmlns: "http://www.w3.org/2000/svg",
  width: 24,
  height: 24,
  viewBox: "0 0 24 24",
  fill: "none",
  stroke: "currentColor",
  strokeWidth: 2,
  strokeLinecap: "round",
  strokeLinejoin: "round"
};
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const toKebabCase = (string) => string.replace(/([a-z0-9])([A-Z])/g, "$1-$2").toLowerCase().trim();
const createLucideIcon = (iconName, iconNode) => {
  const Component = reactExports.forwardRef(
    ({ color = "currentColor", size = 24, strokeWidth = 2, absoluteStrokeWidth, className = "", children, ...rest }, ref) => reactExports.createElement(
      "svg",
      {
        ref,
        ...defaultAttributes,
        width: size,
        height: size,
        stroke: color,
        strokeWidth: absoluteStrokeWidth ? Number(strokeWidth) * 24 / Number(size) : strokeWidth,
        className: ["lucide", `lucide-${toKebabCase(iconName)}`, className].join(" "),
        ...rest
      },
      [
        ...iconNode.map(([tag, attrs]) => reactExports.createElement(tag, attrs)),
        ...Array.isArray(children) ? children : [children]
      ]
    )
  );
  Component.displayName = `${iconName}`;
  return Component;
};
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Activity = createLucideIcon("Activity", [
  ["path", { d: "M22 12h-4l-3 9L9 3l-3 9H2", key: "d5dnw9" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Boxes = createLucideIcon("Boxes", [
  [
    "path",
    {
      d: "M2.97 12.92A2 2 0 0 0 2 14.63v3.24a2 2 0 0 0 .97 1.71l3 1.8a2 2 0 0 0 2.06 0L12 19v-5.5l-5-3-4.03 2.42Z",
      key: "lc1i9w"
    }
  ],
  ["path", { d: "m7 16.5-4.74-2.85", key: "1o9zyk" }],
  ["path", { d: "m7 16.5 5-3", key: "va8pkn" }],
  ["path", { d: "M7 16.5v5.17", key: "jnp8gn" }],
  [
    "path",
    {
      d: "M12 13.5V19l3.97 2.38a2 2 0 0 0 2.06 0l3-1.8a2 2 0 0 0 .97-1.71v-3.24a2 2 0 0 0-.97-1.71L17 10.5l-5 3Z",
      key: "8zsnat"
    }
  ],
  ["path", { d: "m17 16.5-5-3", key: "8arw3v" }],
  ["path", { d: "m17 16.5 4.74-2.85", key: "8rfmw" }],
  ["path", { d: "M17 16.5v5.17", key: "k6z78m" }],
  [
    "path",
    {
      d: "M7.97 4.42A2 2 0 0 0 7 6.13v4.37l5 3 5-3V6.13a2 2 0 0 0-.97-1.71l-3-1.8a2 2 0 0 0-2.06 0l-3 1.8Z",
      key: "1xygjf"
    }
  ],
  ["path", { d: "M12 8 7.26 5.15", key: "1vbdud" }],
  ["path", { d: "m12 8 4.74-2.85", key: "3rx089" }],
  ["path", { d: "M12 13.5V8", key: "1io7kd" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const CheckCircle2 = createLucideIcon("CheckCircle2", [
  ["circle", { cx: "12", cy: "12", r: "10", key: "1mglay" }],
  ["path", { d: "m9 12 2 2 4-4", key: "dzmm74" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const CheckCircle = createLucideIcon("CheckCircle", [
  ["path", { d: "M22 11.08V12a10 10 0 1 1-5.93-9.14", key: "g774vq" }],
  ["path", { d: "m9 11 3 3L22 4", key: "1pflzl" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const ChevronDown = createLucideIcon("ChevronDown", [
  ["path", { d: "m6 9 6 6 6-6", key: "qrunsl" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const ChevronRight = createLucideIcon("ChevronRight", [
  ["path", { d: "m9 18 6-6-6-6", key: "mthhwq" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Clock = createLucideIcon("Clock", [
  ["circle", { cx: "12", cy: "12", r: "10", key: "1mglay" }],
  ["polyline", { points: "12 6 12 12 16 14", key: "68esgv" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const ExternalLink = createLucideIcon("ExternalLink", [
  ["path", { d: "M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6", key: "a6xqqp" }],
  ["polyline", { points: "15 3 21 3 21 9", key: "mznyad" }],
  ["line", { x1: "10", x2: "21", y1: "14", y2: "3", key: "18c3s4" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Gift = createLucideIcon("Gift", [
  ["rect", { x: "3", y: "8", width: "18", height: "4", rx: "1", key: "bkv52" }],
  ["path", { d: "M12 8v13", key: "1c76mn" }],
  ["path", { d: "M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7", key: "6wjy6b" }],
  [
    "path",
    {
      d: "M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5",
      key: "1ihvrl"
    }
  ]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Home = createLucideIcon("Home", [
  ["path", { d: "m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z", key: "y5dka4" }],
  ["polyline", { points: "9 22 9 12 15 12 15 22", key: "e2us08" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const LayoutDashboard = createLucideIcon("LayoutDashboard", [
  ["rect", { width: "7", height: "9", x: "3", y: "3", rx: "1", key: "10lvy0" }],
  ["rect", { width: "7", height: "5", x: "14", y: "3", rx: "1", key: "16une8" }],
  ["rect", { width: "7", height: "9", x: "14", y: "12", rx: "1", key: "1hutg5" }],
  ["rect", { width: "7", height: "5", x: "3", y: "16", rx: "1", key: "ldoo1y" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const LogIn = createLucideIcon("LogIn", [
  ["path", { d: "M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4", key: "u53s6r" }],
  ["polyline", { points: "10 17 15 12 10 7", key: "1ail0h" }],
  ["line", { x1: "15", x2: "3", y1: "12", y2: "12", key: "v6grx8" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const LogOut = createLucideIcon("LogOut", [
  ["path", { d: "M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4", key: "1uf3rs" }],
  ["polyline", { points: "16 17 21 12 16 7", key: "1gabdz" }],
  ["line", { x1: "21", x2: "9", y1: "12", y2: "12", key: "1uyos4" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Menu = createLucideIcon("Menu", [
  ["line", { x1: "4", x2: "20", y1: "12", y2: "12", key: "1e0a9i" }],
  ["line", { x1: "4", x2: "20", y1: "6", y2: "6", key: "1owob3" }],
  ["line", { x1: "4", x2: "20", y1: "18", y2: "18", key: "yk5zj1" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Minus = createLucideIcon("Minus", [["path", { d: "M5 12h14", key: "1ays0h" }]]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Package = createLucideIcon("Package", [
  ["path", { d: "m7.5 4.27 9 5.15", key: "1c824w" }],
  [
    "path",
    {
      d: "M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z",
      key: "hh9hay"
    }
  ],
  ["path", { d: "m3.3 7 8.7 5 8.7-5", key: "g66t2b" }],
  ["path", { d: "M12 22V12", key: "d0xqtd" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Plus = createLucideIcon("Plus", [
  ["path", { d: "M5 12h14", key: "1ays0h" }],
  ["path", { d: "M12 5v14", key: "s699le" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const RefreshCw = createLucideIcon("RefreshCw", [
  ["path", { d: "M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8", key: "v9h5vc" }],
  ["path", { d: "M21 3v5h-5", key: "1q7to0" }],
  ["path", { d: "M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16", key: "3uifl3" }],
  ["path", { d: "M8 16H3v5", key: "1cv678" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const RotateCcw = createLucideIcon("RotateCcw", [
  ["path", { d: "M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8", key: "1357e3" }],
  ["path", { d: "M3 3v5h5", key: "1xhq8a" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Search = createLucideIcon("Search", [
  ["circle", { cx: "11", cy: "11", r: "8", key: "4ej97u" }],
  ["path", { d: "m21 21-4.3-4.3", key: "1qie3q" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const ShoppingBag = createLucideIcon("ShoppingBag", [
  ["path", { d: "M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z", key: "hou9p0" }],
  ["path", { d: "M3 6h18", key: "d0wm0j" }],
  ["path", { d: "M16 10a4 4 0 0 1-8 0", key: "1ltviw" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Store = createLucideIcon("Store", [
  ["path", { d: "m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7", key: "ztvudi" }],
  ["path", { d: "M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8", key: "1b2hhj" }],
  ["path", { d: "M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4", key: "2ebpfo" }],
  ["path", { d: "M2 7h20", key: "1fcdvo" }],
  [
    "path",
    {
      d: "M22 7v3a2 2 0 0 1-2 2v0a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12v0a2 2 0 0 1-2-2V7",
      key: "jon5kx"
    }
  ]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Tag = createLucideIcon("Tag", [
  [
    "path",
    {
      d: "M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z",
      key: "14b2ls"
    }
  ],
  ["path", { d: "M7 7h.01", key: "7u93v4" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Target = createLucideIcon("Target", [
  ["circle", { cx: "12", cy: "12", r: "10", key: "1mglay" }],
  ["circle", { cx: "12", cy: "12", r: "6", key: "1vlfrh" }],
  ["circle", { cx: "12", cy: "12", r: "2", key: "1c9p78" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const TrendingDown = createLucideIcon("TrendingDown", [
  ["polyline", { points: "22 17 13.5 8.5 8.5 13.5 2 7", key: "1r2t7k" }],
  ["polyline", { points: "16 17 22 17 22 11", key: "11uiuu" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const TrendingUp = createLucideIcon("TrendingUp", [
  ["polyline", { points: "22 7 13.5 15.5 8.5 10.5 2 17", key: "126l90" }],
  ["polyline", { points: "16 7 22 7 22 13", key: "kwv8wd" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const Truck = createLucideIcon("Truck", [
  ["path", { d: "M5 18H3c-.6 0-1-.4-1-1V7c0-.6.4-1 1-1h10c.6 0 1 .4 1 1v11", key: "hs4xqm" }],
  ["path", { d: "M14 9h4l4 4v4c0 .6-.4 1-1 1h-2", key: "11fp61" }],
  ["circle", { cx: "7", cy: "18", r: "2", key: "19iecd" }],
  ["path", { d: "M15 18H9", key: "1lyqi6" }],
  ["circle", { cx: "17", cy: "18", r: "2", key: "332jqn" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const User = createLucideIcon("User", [
  ["path", { d: "M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2", key: "975kel" }],
  ["circle", { cx: "12", cy: "7", r: "4", key: "17ys0d" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const XCircle = createLucideIcon("XCircle", [
  ["circle", { cx: "12", cy: "12", r: "10", key: "1mglay" }],
  ["path", { d: "m15 9-6 6", key: "1uzhvr" }],
  ["path", { d: "m9 9 6 6", key: "z0biqf" }]
]);
/**
 * @license lucide-react v0.294.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const X = createLucideIcon("X", [
  ["path", { d: "M18 6 6 18", key: "1bl5f8" }],
  ["path", { d: "m6 6 12 12", key: "d8bk6v" }]
]);
function runtime() {
  return typeof window !== "undefined" ? window : globalThis;
}
function getPublicState() {
  const state = runtime().__OWLROYALTY_PUBLIC__;
  return state && state.slug ? state : null;
}
function currentPathname() {
  var _a2;
  if (typeof window !== "undefined") {
    return window.location.pathname + window.location.search;
  }
  return ((_a2 = getPublicState()) == null ? void 0 : _a2.pathname) || "/";
}
function publicNow() {
  var _a2;
  const now = (_a2 = getPublicState()) == null ? void 0 : _a2.now;
  return typeof now === "number" ? now : Date.now();
}
function getInitialData() {
  var _a2;
  return ((_a2 = getPublicState()) == null ? void 0 : _a2.initialData) ?? null;
}
function loginUrl() {
  return "/login?redirect=" + encodeURIComponent(currentPathname());
}
function logoutUrl() {
  return "/logout";
}
function formatNumber$1(num) {
  if (num === null || num === void 0) return "0";
  if (num >= 1e6) return (num / 1e6).toFixed(1) + "M";
  if (num >= 1e3) return (num / 1e3).toFixed(1) + "K";
  return num.toLocaleString("vi-VN");
}
function formatDate(timestamp) {
  if (!timestamp) return "-";
  const date = new Date(timestamp);
  return date.toLocaleDateString("vi-VN", {
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit"
  });
}
function formatDateOnly(timestamp) {
  if (!timestamp) return "-";
  const date = new Date(timestamp);
  return date.toLocaleDateString("vi-VN", {
    day: "2-digit",
    month: "2-digit",
    year: "numeric"
  });
}
function formatRelativeTime(timestamp) {
  if (!timestamp) return "-";
  const now = publicNow();
  const diff = now - timestamp;
  const seconds = Math.floor(diff / 1e3);
  const minutes = Math.floor(seconds / 60);
  const hours = Math.floor(minutes / 60);
  const days = Math.floor(hours / 24);
  if (seconds < 60) return "Vừa xong";
  if (minutes < 60) return `${minutes} phút trước`;
  if (hours < 24) return `${hours} giờ trước`;
  if (days < 7) return `${days} ngày trước`;
  return formatDateOnly(timestamp);
}
const PAGE_SIZE = 12;
function OwlRoyaltyPublicProducts({ apiBase }) {
  const state = getPublicState();
  const slug = (state == null ? void 0 : state.slug) || "";
  const fallbackRoyalty = (state == null ? void 0 : state.royalty) || null;
  const [products, setProducts] = reactExports.useState([]);
  const [total, setTotal] = reactExports.useState(0);
  const [sites, setSites] = reactExports.useState(0);
  const [royalty, setRoyalty] = reactExports.useState(fallbackRoyalty);
  const [offset, setOffset] = reactExports.useState(0);
  const [keyword, setKeyword] = reactExports.useState("");
  const [query, setQuery] = reactExports.useState("");
  const [loading, setLoading] = reactExports.useState(true);
  const [error, setError] = reactExports.useState(null);
  const load = reactExports.useCallback(() => {
    if (!slug) return;
    setLoading(true);
    setError(null);
    const params = new URLSearchParams({
      royalty_external_id: slug,
      offset: String(offset),
      limit: String(PAGE_SIZE)
    });
    if (query) params.set("q", query);
    fetch(`${apiBase}/customer/products?${params.toString()}`).then(async (r2) => r2.ok ? { ok: true, d: await r2.json() } : { ok: false, d: null }).then(({ ok, d }) => {
      if (ok && d && Array.isArray(d.products)) {
        setProducts(d.products);
        setTotal(Number(d.total) || 0);
        setSites(Number(d.sites) || 0);
        if (d.royalty) setRoyalty(d.royalty);
      } else {
        setError("Không thể tải danh sách sản phẩm.");
      }
      setLoading(false);
    }).catch(() => {
      setError("Không thể kết nối máy chủ.");
      setLoading(false);
    });
  }, [slug, apiBase, offset, query]);
  reactExports.useEffect(() => {
    load();
  }, [load]);
  const submitSearch = (e) => {
    e.preventDefault();
    setOffset(0);
    setQuery(keyword.trim());
  };
  const currencySymbol = (royalty == null ? void 0 : royalty.currency_symbol) || "🪙";
  const currencyLabel = (royalty == null ? void 0 : royalty.currency_label) || "xu";
  const page = Math.floor(offset / PAGE_SIZE) + 1;
  const pageCount = Math.max(1, Math.ceil(total / PAGE_SIZE));
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b border-line pb-6", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs font-medium tracking-wide text-forest uppercase", children: "BookPress liên kết · Mua để tích điểm" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-3xl sm:text-4xl font-semibold text-ink mt-1", children: "Sản phẩm tích điểm" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted mt-2", children: total > 0 ? `${formatNumber$1(total)} sản phẩm từ ${sites} cửa hàng BookPress liên kết` : "Mua sắm tại các cửa hàng liên kết để tích điểm đổi quà" })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("form", { onSubmit: submitSearch, className: "flex items-center gap-2 shrink-0", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "relative", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Search, { className: "w-4 h-4 text-muted absolute left-3 top-1/2 -translate-y-1/2" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(
            "input",
            {
              type: "text",
              value: keyword,
              onChange: (e) => setKeyword(e.target.value),
              placeholder: "Tìm sản phẩm…",
              className: "pl-9 pr-3 py-2.5 w-56 bg-white border border-line rounded-lg text-sm text-ink placeholder:text-muted focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest"
            }
          )
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("button", { type: "submit", className: "btn-primary text-sm cursor-pointer", children: "Tìm" })
      ] })
    ] }),
    loading ? /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex items-center justify-center min-h-[400px]", children: /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-12 h-12 border-4 border-forest/20 border-t-forest rounded-full animate-spin" }) }) : error ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-16 bg-white rounded-2xl border border-line", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Package, { className: "w-16 h-16 text-line mx-auto mb-4" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-semibold text-ink mb-2", children: error }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted mb-6", children: "Vui lòng thử lại sau ít phút." }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("button", { className: "btn-primary", onClick: load, children: "Thử lại" })
    ] }) : products.length === 0 ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-16 bg-white rounded-2xl border border-line", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Package, { className: "w-16 h-16 text-line mx-auto mb-4" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "text-lg font-medium text-ink mb-1", children: query ? "Không tìm thấy sản phẩm nào" : "Chưa có sản phẩm nào" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted", children: query ? "Thử từ khóa khác hoặc xem toàn bộ danh sách." : "Các cửa hàng BookPress liên kết sẽ hiển thị sản phẩm tại đây." }),
      query && /* @__PURE__ */ jsxRuntimeExports.jsx(
        "button",
        {
          className: "btn-secondary mt-4 cursor-pointer",
          onClick: () => {
            setKeyword("");
            setQuery("");
            setOffset(0);
          },
          children: "Xóa bộ lọc"
        }
      )
    ] }) : /* @__PURE__ */ jsxRuntimeExports.jsxs(jsxRuntimeExports.Fragment, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4", children: products.map((product) => /* @__PURE__ */ jsxRuntimeExports.jsx(
        ProductCard,
        {
          product,
          currencySymbol,
          currencyLabel
        },
        product.external_id || product.url
      )) }),
      pageCount > 1 && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-center gap-3 pt-4", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          "button",
          {
            className: "btn-secondary text-sm disabled:opacity-40",
            disabled: offset === 0,
            onClick: () => setOffset(Math.max(0, offset - PAGE_SIZE)),
            children: "Trang trước"
          }
        ),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-sm text-muted tabular-nums", children: [
          page,
          " / ",
          pageCount
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          "button",
          {
            className: "btn-secondary text-sm disabled:opacity-40",
            disabled: offset + PAGE_SIZE >= total,
            onClick: () => setOffset(offset + PAGE_SIZE),
            children: "Trang sau"
          }
        )
      ] })
    ] })
  ] });
}
function ProductCard({
  product,
  currencySymbol,
  currencyLabel
}) {
  const price = Number(product.sale_price ?? product.price) || 0;
  const hasSale = product.sale_price != null && Number(product.sale_price) < Number(product.price);
  const originalPrice = Number(product.price) || 0;
  return /* @__PURE__ */ jsxRuntimeExports.jsxs(
    "a",
    {
      href: product.url,
      target: "_blank",
      rel: "noopener noreferrer",
      className: "card group hover:shadow-md transition-shadow h-full flex flex-col",
      children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "relative h-44 overflow-hidden bg-sand", children: [
          product.image ? /* @__PURE__ */ jsxRuntimeExports.jsx(
            "img",
            {
              src: product.image,
              alt: product.name,
              loading: "lazy",
              className: "w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
            }
          ) : /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-full h-full flex items-center justify-center", children: /* @__PURE__ */ jsxRuntimeExports.jsx(Package, { className: "w-12 h-12 text-line" }) }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "absolute top-3 right-3 p-1.5 bg-white/90 rounded-full text-muted", children: /* @__PURE__ */ jsxRuntimeExports.jsx(ExternalLink, { className: "w-3.5 h-3.5" }) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-4 flex-1 flex flex-col", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-xs text-muted inline-flex items-center gap-1 mb-1.5 truncate", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(Store, { className: "w-3 h-3 shrink-0" }),
            product.site_title
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "font-semibold text-ink line-clamp-2 mb-2", children: product.name }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mt-auto pt-3 border-t border-line flex items-baseline gap-2", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-xl font-bold text-forest tabular-nums", children: [
              formatNumber$1(price),
              " ",
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-sm font-medium", children: product.currency || "₫" })
            ] }),
            hasSale && /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-xs text-muted line-through tabular-nums", children: formatNumber$1(originalPrice) })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-[11px] text-muted mt-1.5", children: [
            "Mua tại đây · Tích ",
            currencySymbol,
            " ",
            currencyLabel
          ] })
        ] })
      ]
    }
  );
}
const HOME_GIFTS_LIMIT = 12;
function OwlRoyaltyPublicPage({ apiBase }) {
  const state = getPublicState();
  const slug = (state == null ? void 0 : state.slug) || "";
  const royalty = (state == null ? void 0 : state.royalty) || null;
  const customer = (state == null ? void 0 : state.customerPoints) || null;
  const initial = getInitialData();
  const [featuredGifts, setFeaturedGifts] = reactExports.useState((initial == null ? void 0 : initial.gifts) ?? []);
  const [giftsLoaded, setGiftsLoaded] = reactExports.useState(Array.isArray(initial == null ? void 0 : initial.gifts));
  const [featuredProducts, setFeaturedProducts] = reactExports.useState((initial == null ? void 0 : initial.products) ?? []);
  const productsInjected = Array.isArray(initial == null ? void 0 : initial.products);
  const giftsPartial = Boolean(initial == null ? void 0 : initial.gifts_partial);
  reactExports.useEffect(() => {
    if (!slug) return;
    if (!productsInjected) {
      fetch(`${apiBase}/customer/products?royalty_external_id=${encodeURIComponent(slug)}&limit=8`).then((r2) => r2.ok ? r2.json() : null).then((d) => {
        if (d && Array.isArray(d.products)) setFeaturedProducts(d.products);
      }).catch(() => {
      });
    }
    if (initial !== null && !giftsPartial) return;
    fetch(`${apiBase}/customer/gifts?royalty_external_id=${encodeURIComponent(slug)}`).then((r2) => r2.ok ? r2.json() : null).then((d) => {
      if (d && Array.isArray(d.gifts)) setFeaturedGifts(d.gifts.slice(0, HOME_GIFTS_LIMIT));
      setGiftsLoaded(true);
    }).catch(() => setGiftsLoaded(true));
  }, [slug, apiBase]);
  const [posts, setPosts] = reactExports.useState([]);
  const [postsLoaded, setPostsLoaded] = reactExports.useState(false);
  reactExports.useEffect(() => {
    if (!slug) return;
    fetch(`${apiBase}/customer/posts?royalty_external_id=${encodeURIComponent(slug)}`).then((r2) => r2.ok ? r2.json() : null).then((d) => {
      if (d && Array.isArray(d.posts)) setPosts(d.posts);
      setPostsLoaded(true);
    }).catch(() => setPostsLoaded(true));
  }, [slug, apiBase]);
  if (!royalty) {
    return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-20", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-semibold text-ink mb-2", children: "Không tìm thấy hệ thống tích điểm" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted", children: "Hệ thống này có thể đã bị xóa hoặc không tồn tại" })
    ] });
  }
  const currencySymbol = royalty.currency_symbol || "🪙";
  const currencyLabel = royalty.currency_label || "xu";
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-10", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "relative overflow-hidden rounded-3xl bg-gradient-to-br from-forest via-[#1D5C40] to-[#0D2F20] text-white p-8 sm:p-12 shadow-lg", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        "div",
        {
          className: "absolute inset-0 opacity-[0.07]",
          style: {
            backgroundImage: 'url("data:image/svg+xml,%3Csvg width=%2260%22 height=%2260%22 viewBox=%220 0 60 60%22 xmlns=%22http://www.w3.org/2000/svg%22%3E%3Cg fill=%22none%22 fill-rule=%22evenodd%22%3E%3Cg fill=%22%23ffffff%22%3E%3Cpath d=%22M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z%22/%3E%3C/g%3E%3C/g%3E%3C/svg%3E")'
          }
        }
      ),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "relative max-w-3xl", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "inline-flex items-center gap-2 px-3.5 py-1.5 bg-white/15 border border-white/20 rounded-full text-sm font-medium backdrop-blur-sm", children: [
          currencySymbol,
          " Hệ thống tích điểm & đổi quà"
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-3xl sm:text-5xl font-semibold mt-5 mb-4 leading-tight", children: royalty.title }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-lg text-white/85 mb-8 max-w-2xl leading-relaxed", children: royalty.description || "Tích điểm mỗi khi mua sắm, đổi lấy những quà tặng hấp dẫn từ hệ thống BookPress liên kết." }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap gap-4", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs(
            "a",
            {
              href: `/owlroyalty/${slug}/gifts`,
              className: "inline-flex items-center justify-center px-6 py-3 bg-white text-forest font-semibold rounded-lg hover:bg-cream transition-colors",
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(Package, { className: "w-5 h-5 mr-2" }),
                "Xem quà tặng & đổi ngay"
              ]
            }
          ),
          customer ? /* @__PURE__ */ jsxRuntimeExports.jsxs(
            "a",
            {
              href: `/owlroyalty/${slug}/points`,
              className: "inline-flex items-center justify-center px-6 py-3 border border-white/60 text-white font-medium rounded-lg hover:bg-white/10 transition-colors",
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(TrendingUp, { className: "w-5 h-5 mr-2" }),
                "Xem điểm của tôi"
              ]
            }
          ) : /* @__PURE__ */ jsxRuntimeExports.jsxs(
            "a",
            {
              href: loginUrl(),
              className: "inline-flex items-center justify-center px-6 py-3 border border-white/60 text-white font-medium rounded-lg hover:bg-white/10 transition-colors",
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(LogIn, { className: "w-5 h-5 mr-2" }),
                "Đăng nhập để xem điểm"
              ]
            }
          )
        ] })
      ] })
    ] }),
    customer && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "bg-white rounded-2xl border border-line p-6 shadow-sm", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between mb-6", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("h2", { className: "text-xl font-semibold text-ink", children: "Điểm của bạn" }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(
          "a",
          {
            href: `/owlroyalty/${slug}/points`,
            className: "text-forest hover:text-forest-hover text-sm font-medium flex items-center gap-1",
            children: [
              "Xem chi tiết ",
              /* @__PURE__ */ jsxRuntimeExports.jsx(ChevronRight, { className: "w-4 h-4" })
            ]
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-5 bg-forest-soft rounded-xl", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted", children: "Điểm hiện tại" }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-3xl font-bold text-forest mt-1 tabular-nums", children: [
            formatNumber$1(customer.current_points),
            " ",
            /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-base font-medium", children: [
              currencySymbol,
              " ",
              currencyLabel
            ] })
          ] })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-5 bg-green-50 rounded-xl", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted", children: "Tổng tích lũy" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-3xl font-bold text-green-700 mt-1 tabular-nums", children: formatNumber$1(customer.lifetime_earned) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-5 bg-amber-50 rounded-xl", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted", children: "Đã đổi quà" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-3xl font-bold text-amber-700 mt-1 tabular-nums", children: formatNumber$1(customer.lifetime_redeemed) })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-5 bg-sand rounded-xl", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted", children: "Cấp độ" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-3xl font-bold text-ink mt-1", children: customer.tier_label || "Đồng" })
        ] })
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "bg-white rounded-2xl border border-line p-6 shadow-sm", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("h2", { className: "text-xl font-semibold text-ink mb-6", children: "Cách thức hoạt động" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-1 md:grid-cols-3 gap-6", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Step,
          {
            number: 1,
            icon: ShoppingBag,
            title: "Mua sắm tại BookPress",
            desc: "Mua hàng tại bất kỳ BookPress nào trong hệ thống liên kết"
          }
        ),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Step,
          {
            number: 2,
            icon: TrendingUp,
            title: "Tự động tích điểm",
            desc: "Điểm được tính theo giá trần (giá gốc chủ shop) — công bằng, minh bạch"
          }
        ),
        /* @__PURE__ */ jsxRuntimeExports.jsx(
          Step,
          {
            number: 3,
            icon: Package,
            title: "Đổi quà hấp dẫn",
            desc: "Sử dụng điểm để đổi quà vật lý, voucher, trải nghiệm…"
          }
        )
      ] })
    ] }),
    giftsLoaded && featuredGifts.length > 0 && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between mb-6", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("h2", { className: "text-xl font-semibold text-ink", children: "Quà tặng nổi bật" }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(
          "a",
          {
            href: `/owlroyalty/${slug}/gifts`,
            className: "text-forest hover:text-forest-hover text-sm font-medium flex items-center gap-1",
            children: [
              "Xem tất cả ",
              /* @__PURE__ */ jsxRuntimeExports.jsx(ChevronRight, { className: "w-4 h-4" })
            ]
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4", children: featuredGifts.map((gift) => /* @__PURE__ */ jsxRuntimeExports.jsx(
        GiftCard,
        {
          gift,
          currencySymbol,
          currencyLabel,
          customerPoints: (customer == null ? void 0 : customer.current_points) || 0,
          isLoggedIn: !!customer,
          slug
        },
        gift.external_id
      )) })
    ] }),
    featuredProducts.length > 0 && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between mb-6", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("h2", { className: "text-xl font-semibold text-ink", children: "Sản phẩm tích điểm" }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(
          "a",
          {
            href: `/owlroyalty/${slug}/products`,
            className: "text-forest hover:text-forest-hover text-sm font-medium flex items-center gap-1",
            children: [
              "Xem tất cả ",
              /* @__PURE__ */ jsxRuntimeExports.jsx(ChevronRight, { className: "w-4 h-4" })
            ]
          }
        )
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4", children: featuredProducts.map((product) => /* @__PURE__ */ jsxRuntimeExports.jsx(
        ProductCard,
        {
          product,
          currencySymbol,
          currencyLabel
        },
        product.external_id || product.url
      )) })
    ] }),
    postsLoaded && posts.length > 0 && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex items-center justify-between mb-6", children: /* @__PURE__ */ jsxRuntimeExports.jsx("h2", { className: "text-xl font-semibold text-ink", children: "Bài viết" }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4", children: posts.map((post) => /* @__PURE__ */ jsxRuntimeExports.jsx(
        "a",
        {
          href: post.url,
          className: "card group hover:shadow-md transition-shadow h-full flex flex-col",
          children: /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-4 flex-1 flex flex-col", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "font-semibold text-ink line-clamp-2 mb-2 group-hover:text-forest transition-colors", children: post.title }),
            post.excerpt && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted line-clamp-3 mb-3 flex-1", children: post.excerpt }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "pt-3 border-t border-line text-xs text-muted tabular-nums", children: post.published_at ? formatRelativeTime(post.published_at * 1e3) : "" })
          ] })
        },
        post.id
      )) })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-6 border-t border-line", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-muted mb-2", children: [
        "Đã có tài khoản?",
        " ",
        /* @__PURE__ */ jsxRuntimeExports.jsx("a", { href: `/owlroyalty/${slug}/points`, className: "text-forest hover:underline font-medium", children: "Đăng nhập để xem điểm" })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted", children: "Chưa tham gia? Mua hàng tại bất kỳ BookPress nào trong hệ thống để bắt đầu tích điểm ngay hôm nay!" })
    ] })
  ] });
}
function Step({ number, icon: Icon, title, desc }) {
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "relative pl-12", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "absolute left-0 top-0 w-8 h-8 rounded-full bg-forest text-white flex items-center justify-center font-bold text-lg", children: number }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-4", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-12 h-12 rounded-xl bg-forest-soft flex items-center justify-center shrink-0", children: /* @__PURE__ */ jsxRuntimeExports.jsx(Icon, { className: "w-6 h-6 text-forest" }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "font-semibold text-ink", children: title }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted mt-1", children: desc })
      ] })
    ] })
  ] });
}
function GiftCard({ gift, currencySymbol, currencyLabel, customerPoints, isLoggedIn, slug }) {
  const canRedeem = customerPoints >= gift.points_cost;
  const shortfall = Math.max(0, gift.points_cost - customerPoints);
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: `/owlroyalty/${slug}/gifts`, className: "card group hover:shadow-md transition-shadow h-full flex flex-col", children: [
    gift.image && /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "relative h-40 overflow-hidden", children: /* @__PURE__ */ jsxRuntimeExports.jsx(
      "img",
      {
        src: gift.image,
        alt: gift.title,
        className: "w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
      }
    ) }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-4 flex-1 flex flex-col", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "font-semibold text-ink line-clamp-2 mb-2", children: gift.title }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted line-clamp-2 mb-3 flex-1", children: gift.description }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between pt-3 border-t border-line", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-xl font-bold text-forest tabular-nums", children: [
          currencySymbol,
          " ",
          formatNumber$1(gift.points_cost)
        ] }),
        gift.stock > 0 && /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-xs text-muted", children: [
          "Còn ",
          gift.stock
        ] })
      ] }),
      !isLoggedIn ? /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "mt-3 w-full btn-secondary text-sm justify-center", children: "Đăng nhập để đổi" }) : !canRedeem ? /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "mt-3 w-full btn-secondary text-sm justify-center", children: [
        "Cần thêm ",
        formatNumber$1(shortfall),
        " ",
        currencyLabel
      ] }) : /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "mt-3 w-full btn-primary text-sm justify-center", children: "Đổi ngay" })
    ] })
  ] });
}
const TIER_NEXT_POINTS = {
  bronze: 1e4,
  silver: 1e5,
  gold: 5e5,
  platinum: 1e6,
  diamond: 0
};
function OwlRoyaltyPublicDashboard({ apiBase }) {
  var _a2;
  const state = getPublicState();
  const slug = (state == null ? void 0 : state.slug) || "";
  const [view, setView] = reactExports.useState("loading");
  const [data, setData] = reactExports.useState(null);
  const load = reactExports.useCallback(() => {
    if (!slug) return;
    setView("loading");
    fetch(`${apiBase}/customer/dashboard?royalty_external_id=${encodeURIComponent(slug)}`).then(async (res) => {
      if (res.status === 401) {
        setView("guest");
        return;
      }
      if (res.status === 404) {
        setView("no-points");
        return;
      }
      const body = await res.json().catch(() => null);
      if (res.ok && (body == null ? void 0 : body.customer)) {
        setData(body);
        setView("ready");
      } else {
        setView("error");
      }
    }).catch(() => setView("error"));
  }, [slug, apiBase]);
  reactExports.useEffect(() => {
    load();
  }, [load]);
  if (view === "loading") {
    return /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex items-center justify-center min-h-[400px]", children: /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-12 h-12 border-4 border-forest/20 border-t-forest rounded-full animate-spin" }) });
  }
  if (view === "guest") {
    return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-20", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(User, { className: "w-16 h-16 text-line mx-auto mb-4" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-semibold text-ink mb-2", children: "Cần đăng nhập" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted mb-6", children: "Vui lòng đăng nhập để xem bảng điểm của bạn" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: loginUrl(), className: "btn-primary", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(LogIn, { className: "w-4 h-4 mr-2" }),
        " Đăng nhập"
      ] })
    ] });
  }
  if (view === "no-points") {
    return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-20", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Target, { className: "w-16 h-16 text-line mx-auto mb-4" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-semibold text-ink mb-2", children: "Chưa có điểm tích lũy" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted mb-6 max-w-md mx-auto", children: "Bạn chưa có điểm trong hệ thống này. Mua hàng tại các BookPress liên kết để bắt đầu tích điểm, rồi đổi lấy quà tặng bạn yêu thích." }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap gap-3 justify-center", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: `/owlroyalty/${slug}/gifts`, className: "btn-primary", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Package, { className: "w-4 h-4 mr-2" }),
          " Xem quà tặng"
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("a", { href: `/owlroyalty/${slug}`, className: "btn-secondary", children: "Về trang chủ" })
      ] })
    ] });
  }
  if (view === "error" || !(data == null ? void 0 : data.customer)) {
    return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-20", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-semibold text-ink mb-2", children: "Không thể tải bảng điểm" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted mb-6", children: "Đã có lỗi xảy ra. Vui lòng thử lại." }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("button", { className: "btn-primary", onClick: load, children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(RefreshCw, { className: "w-4 h-4 mr-2" }),
        " Thử lại"
      ] })
    ] });
  }
  const { royalty, customer, available_gifts, recent_transactions } = data;
  const currencySymbol = (royalty == null ? void 0 : royalty.currency_symbol) || "🪙";
  const currencyLabel = (royalty == null ? void 0 : royalty.currency_label) || "xu";
  const tier = customer.tier || "bronze";
  const tierLabel = customer.tier_label || "Đồng";
  const tierIcon = customer.tier_icon || "🥉";
  const ORDER = ["bronze", "silver", "gold", "platinum", "diamond"];
  const nextTier = ORDER[ORDER.indexOf(tier) + 1];
  const nextThreshold = nextTier ? ((_a2 = data == null ? void 0 : data.tier_thresholds) == null ? void 0 : _a2[nextTier]) ?? TIER_NEXT_POINTS[tier] ?? 0 : 0;
  const isMaxTier = tier === "diamond" || nextThreshold === 0;
  const toNextTier = isMaxTier ? 0 : Math.max(0, nextThreshold - customer.current_points);
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-8", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b border-line pb-6", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs font-medium tracking-wide text-forest uppercase", children: "Bảng điểm thành viên" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-3xl sm:text-4xl font-semibold text-ink mt-1", children: "Điểm của bạn" }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-muted mt-2", children: [
          "Hệ thống: ",
          royalty == null ? void 0 : royalty.title
        ] })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "px-5 py-3 bg-forest-soft rounded-xl shrink-0", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-forest font-medium", children: "Số dư hiện tại" }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-2xl font-bold text-forest tabular-nums", children: [
          currencySymbol,
          " ",
          formatNumber$1(customer.current_points),
          " ",
          /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-sm font-medium", children: currencyLabel })
        ] })
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-1 lg:grid-cols-3 gap-6", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "lg:col-span-2 bg-white rounded-2xl border border-line p-6 shadow-sm", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-4 mb-6", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-16 h-16 rounded-2xl bg-forest-soft flex items-center justify-center text-3xl", children: tierIcon }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("h2", { className: "text-xl font-semibold text-ink", children: [
              "Cấp độ ",
              tierLabel
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-muted", children: [
              "Điểm hiện hiện tại:",
              " ",
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "font-bold text-forest tabular-nums", children: formatNumber$1(customer.current_points) }),
              " ",
              currencySymbol,
              " ",
              currencyLabel
            ] })
          ] })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid grid-cols-3 gap-4", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(StatCard, { label: "Tổng tích lũy", value: formatNumber$1(customer.lifetime_earned), icon: TrendingUp, color: "green" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(StatCard, { label: "Đã đổi quà", value: formatNumber$1(customer.lifetime_redeemed), icon: TrendingDown, color: "amber" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(
            StatCard,
            {
              label: isMaxTier ? "Cấp cao nhất" : "Cần để cấp tiếp",
              value: isMaxTier ? "—" : formatNumber$1(toNextTier),
              icon: Target,
              color: "forest"
            }
          )
        ] })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "bg-white rounded-2xl border border-line p-6 shadow-sm", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "font-semibold text-ink mb-4", children: "Thông tin tài khoản" }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-3", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(InfoRow, { label: "Tên", value: customer.customer_name || "Chưa cập nhật" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(InfoRow, { label: "Số điện thoại", value: customer.customer_mobile || "Chưa cập nhật" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(InfoRow, { label: "Email", value: customer.customer_email || "Chưa cập nhật" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(InfoRow, { label: "ID khách hàng", value: customer.customer_external_id || "—" })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: `/owlroyalty/${slug}/gifts`, className: "mt-5 w-full btn-primary justify-center", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Package, { className: "w-4 h-4 mr-2" }),
          " Xem quà tặng & đổi điểm"
        ] })
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "bg-white rounded-2xl border border-line p-6 shadow-sm", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between mb-6", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("h2", { className: "text-xl font-semibold text-ink", children: "Quà tặng có thể đổi" }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(
          "a",
          {
            href: `/owlroyalty/${slug}/gifts`,
            className: "text-forest hover:text-forest-hover text-sm font-medium flex items-center gap-1",
            children: [
              "Xem tất cả ",
              /* @__PURE__ */ jsxRuntimeExports.jsx(ChevronRight, { className: "w-4 h-4" })
            ]
          }
        )
      ] }),
      !available_gifts || available_gifts.length === 0 ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-8", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Package, { className: "w-12 h-12 text-line mx-auto mb-3" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted", children: "Chưa có quà tặng nào phù hợp với điểm của bạn" })
      ] }) : /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4", children: available_gifts.slice(0, 8).map((gift) => /* @__PURE__ */ jsxRuntimeExports.jsx(
        PublicGiftCard,
        {
          gift,
          currencySymbol,
          currencyLabel,
          customerPoints: customer.current_points,
          slug
        },
        gift.external_id
      )) })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "bg-white rounded-2xl border border-line p-6 shadow-sm", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between mb-4", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("h2", { className: "text-xl font-semibold text-ink", children: "Giao dịch gần đây" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("a", { href: `/owlroyalty/${slug}/history`, className: "text-forest hover:text-forest-hover text-sm font-medium", children: "Xem tất cả" })
      ] }),
      !recent_transactions || recent_transactions.length === 0 ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-8", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(TrendingUp, { className: "w-12 h-12 text-line mx-auto mb-3" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted", children: "Chưa có giao dịch nào" })
      ] }) : /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "overflow-x-auto", children: /* @__PURE__ */ jsxRuntimeExports.jsxs("table", { className: "w-full", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("thead", { children: /* @__PURE__ */ jsxRuntimeExports.jsxs("tr", { className: "border-b border-line", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-xs font-medium text-muted uppercase tracking-wider", children: "Loại" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-xs font-medium text-muted uppercase tracking-wider", children: "Mô tả" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-right text-xs font-medium text-muted uppercase tracking-wider", children: "Điểm" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-xs font-medium text-muted uppercase tracking-wider", children: "Thời gian" })
        ] }) }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("tbody", { className: "divide-y divide-gray-100", children: recent_transactions.slice(0, 10).map((txn, i) => {
          const positive = txn.points > 0;
          return /* @__PURE__ */ jsxRuntimeExports.jsxs("tr", { className: "hover:bg-cream", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "px-4 py-3", children: /* @__PURE__ */ jsxRuntimeExports.jsxs(
              "span",
              {
                className: `inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium ${positive ? "bg-green-50 text-green-700" : "bg-amber-50 text-amber-700"}`,
                children: [
                  positive ? /* @__PURE__ */ jsxRuntimeExports.jsx(TrendingUp, { className: "w-3 h-3" }) : /* @__PURE__ */ jsxRuntimeExports.jsx(TrendingDown, { className: "w-3 h-3" }),
                  txn.type === "purchase" ? "Mua hàng" : txn.type === "redeem" ? "Đổi quà" : txn.type_label || "Tích điểm"
                ]
              }
            ) }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "px-4 py-3 text-sm text-gray-700", children: txn.description }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs(
              "td",
              {
                className: `px-4 py-3 text-right font-mono tabular-nums ${positive ? "text-green-600" : "text-amber-600"}`,
                children: [
                  positive ? "+" : "",
                  formatNumber$1(txn.points)
                ]
              }
            ),
            /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "px-4 py-3 text-sm text-muted", children: txn.created_at ? formatRelativeTime(txn.created_at * 1e3) : "—" })
          ] }, i);
        }) })
      ] }) })
    ] })
  ] });
}
function StatCard({
  label,
  value,
  icon: Icon,
  color
}) {
  const colors = {
    green: "bg-green-50 text-green-600",
    amber: "bg-amber-50 text-amber-600",
    forest: "bg-forest-soft text-forest"
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-4 rounded-xl bg-cream", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: `p-2 rounded-lg w-fit ${colors[color]}`, children: /* @__PURE__ */ jsxRuntimeExports.jsx(Icon, { className: "w-5 h-5" }) }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-3 text-2xl font-bold text-ink tabular-nums", children: value }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted", children: label })
  ] });
}
function InfoRow({ label, value }) {
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex justify-between gap-3", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-muted shrink-0", children: label }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "font-medium text-ink text-right truncate", children: value })
  ] });
}
function PublicGiftCard({ gift, currencySymbol, currencyLabel, customerPoints, slug }) {
  const canRedeem = customerPoints >= gift.points_cost;
  const shortfall = Math.max(0, gift.points_cost - customerPoints);
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: `/owlroyalty/${slug}/gifts`, className: "card h-full flex flex-col hover:shadow-md transition-shadow", children: [
    gift.image && /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "h-32 overflow-hidden", children: /* @__PURE__ */ jsxRuntimeExports.jsx("img", { src: gift.image, alt: gift.title, className: "w-full h-full object-cover" }) }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-3 flex-1 flex flex-col", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "font-medium text-ink line-clamp-1 mb-1 text-sm", children: gift.title }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between mb-2", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-lg font-bold text-forest tabular-nums", children: [
          currencySymbol,
          " ",
          formatNumber$1(gift.points_cost)
        ] }),
        gift.stock > 0 && /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-xs text-muted", children: [
          "Còn ",
          gift.stock
        ] })
      ] }),
      !canRedeem ? /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-xs text-muted", children: [
        "Cần thêm ",
        formatNumber$1(shortfall),
        " ",
        currencyLabel
      ] }) : /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-xs text-forest font-medium", children: "Đủ điểm để đổi" })
    ] })
  ] });
}
const ToastContext = reactExports.createContext(null);
function ToastProvider({ children }) {
  const [toasts, setToasts] = reactExports.useState([]);
  const toast = reactExports.useCallback((options) => {
    const id2 = Date.now();
    setToasts((prev) => [...prev, { id: id2, ...options }]);
    setTimeout(() => {
      setToasts((prev) => prev.filter((t2) => t2.id !== id2));
    }, 4e3);
  }, []);
  return /* @__PURE__ */ jsxRuntimeExports.jsxs(ToastContext.Provider, { value: { toast }, children: [
    children,
    /* @__PURE__ */ jsxRuntimeExports.jsx(ToastContainer, { toasts })
  ] });
}
function useToast() {
  const context = reactExports.useContext(ToastContext);
  if (!context) throw new Error("useToast must be used within ToastProvider");
  return context;
}
function ToastContainer({ toasts }) {
  const icons = {
    success: /* @__PURE__ */ jsxRuntimeExports.jsx("svg", { className: "w-5 h-5", fill: "none", stroke: "currentColor", viewBox: "0 0 24 24", children: /* @__PURE__ */ jsxRuntimeExports.jsx("path", { strokeLinecap: "round", strokeLinejoin: "round", strokeWidth: 2, d: "M5 13l4 4L19 7" }) }),
    error: /* @__PURE__ */ jsxRuntimeExports.jsx("svg", { className: "w-5 h-5", fill: "none", stroke: "currentColor", viewBox: "0 0 24 24", children: /* @__PURE__ */ jsxRuntimeExports.jsx("path", { strokeLinecap: "round", strokeLinejoin: "round", strokeWidth: 2, d: "M6 18L18 6M6 6l12 12" }) }),
    warning: /* @__PURE__ */ jsxRuntimeExports.jsx("svg", { className: "w-5 h-5", fill: "none", stroke: "currentColor", viewBox: "0 0 24 24", children: /* @__PURE__ */ jsxRuntimeExports.jsx("path", { strokeLinecap: "round", strokeLinejoin: "round", strokeWidth: 2, d: "M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" }) }),
    info: /* @__PURE__ */ jsxRuntimeExports.jsx("svg", { className: "w-5 h-5", fill: "none", stroke: "currentColor", viewBox: "0 0 24 24", children: /* @__PURE__ */ jsxRuntimeExports.jsx("path", { strokeLinecap: "round", strokeLinejoin: "round", strokeWidth: 2, d: "M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" }) })
  };
  const colors = {
    success: "bg-green-50 border-green-200 text-green-800",
    error: "bg-red-50 border-red-200 text-red-800",
    warning: "bg-amber-50 border-amber-200 text-amber-800",
    info: "bg-blue-50 border-blue-200 text-blue-800"
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "fixed top-4 right-4 z-50 flex flex-col gap-2 max-w-sm w-full", children: toasts.map((t2) => /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: `flex items-center gap-3 p-4 rounded-xl border shadow-lg animate-slide-in ${colors[t2.type]}`, children: [
    /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex-shrink-0", children: icons[t2.type] }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium flex-1", children: t2.message })
  ] }, t2.id)) });
}
function RedeemModal({
  gift,
  slug,
  apiBase,
  currencySymbol,
  currencyLabel,
  balance,
  onClose,
  onSuccess
}) {
  const { toast } = useToast();
  const [quantity, setQuantity] = reactExports.useState(1);
  const [name, setName] = reactExports.useState("");
  const [mobile, setMobile] = reactExports.useState("");
  const [address, setAddress] = reactExports.useState("");
  const [note, setNote] = reactExports.useState("");
  const [submitting, setSubmitting] = reactExports.useState(false);
  const [error, setError] = reactExports.useState(null);
  const [needsLogin, setNeedsLogin] = reactExports.useState(false);
  const [receipt, setReceipt] = reactExports.useState(null);
  if (!gift) return null;
  const totalCost = (Number(gift.points_cost) || 0) * quantity;
  const maxPerCustomer = Number(gift.max_per_customer) || 1;
  const remaining = balance - totalCost;
  async function handleSubmit(e) {
    e.preventDefault();
    setError(null);
    setNeedsLogin(false);
    setSubmitting(true);
    try {
      const res = await fetch(`${apiBase}/customer/redeem`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          royalty_external_id: slug,
          gift_external_id: gift.external_id,
          quantity,
          shipping_info: { name, mobile, address, note }
        })
      });
      const body = await res.json().catch(() => null);
      if (res.status === 401) {
        setNeedsLogin(true);
        setError("Vui lòng đăng nhập để đổi quà.");
        return;
      }
      if (!res.ok) {
        setError((body == null ? void 0 : body.error) || "Không thể đổi quà lúc này. Vui lòng thử lại.");
        return;
      }
      setReceipt(body);
      toast({ type: "success", message: `Đã đổi "${gift.title}" thành công!` });
    } catch {
      setError("Không thể kết nối máy chủ. Vui lòng thử lại.");
    } finally {
      setSubmitting(false);
    }
  }
  function handleDone() {
    onSuccess();
    onClose();
  }
  return /* @__PURE__ */ jsxRuntimeExports.jsx(
    "div",
    {
      className: "fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4",
      role: "dialog",
      "aria-modal": "true",
      "aria-labelledby": "redeem-modal-title",
      onClick: (e) => {
        if (e.target === e.currentTarget && !submitting) onClose();
      },
      children: /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "bg-white border border-line rounded-xl max-w-lg w-full overflow-hidden shadow-xl max-h-[90vh] overflow-y-auto", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between px-6 py-4 border-b border-line sticky top-0 bg-white", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { id: "redeem-modal-title", className: "font-serif text-xl font-semibold text-ink", children: receipt ? "Đổi quà thành công" : "Xác nhận đổi quà" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(
            "button",
            {
              type: "button",
              onClick: onClose,
              "aria-label": "Đóng cửa sổ",
              className: "p-2 rounded-lg text-muted hover:bg-cream cursor-pointer",
              children: /* @__PURE__ */ jsxRuntimeExports.jsx(X, { className: "w-5 h-5" })
            }
          )
        ] }),
        receipt ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-6 space-y-5", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-start gap-3 p-4 rounded-lg bg-forest-soft border border-forest/20", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(CheckCircle2, { className: "w-5 h-5 text-forest shrink-0 mt-0.5" }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-sm text-ink", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "font-semibold", children: [
                "Đã khấu trừ ",
                formatNumber$1(receipt.points_spent || totalCost),
                " ",
                currencyLabel,
                " của bạn"
              ] }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-muted mt-1", children: [
                "Đơn đổi quà ",
                /* @__PURE__ */ jsxRuntimeExports.jsx("strong", { children: gift.title }),
                " × ",
                receipt.quantity || quantity,
                " đang chờ xử lý."
              ] })
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "border border-line rounded-lg p-4 space-y-2.5 text-sm", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex justify-between gap-4", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-muted", children: "Mã đơn" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "font-mono font-semibold text-forest", children: receipt.id })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex justify-between gap-4", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-muted", children: "Quà tặng" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "font-medium text-right", children: [
                gift.title,
                " × ",
                receipt.quantity || quantity
              ] })
            ] }),
            receipt.shipping_name && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex justify-between gap-4", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-muted", children: "Nhận quà" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-right max-w-[260px]", children: [
                receipt.shipping_name,
                receipt.shipping_mobile ? ` · ${receipt.shipping_mobile}` : ""
              ] })
            ] }),
            receipt.shipping_address && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex justify-between gap-4", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-muted", children: "Địa chỉ" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-right max-w-[260px]", children: receipt.shipping_address })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex justify-between gap-4 pt-2 border-t border-line", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-muted", children: "Số dư còn lại" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "font-mono font-semibold tabular-nums", children: [
                formatNumber$1(Math.max(0, remaining)),
                " ",
                currencyLabel
              ] })
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(
            "button",
            {
              type: "button",
              onClick: handleDone,
              className: "w-full py-2.5 px-4 bg-forest hover:bg-forest-hover text-white text-sm font-medium rounded-lg transition-colors cursor-pointer",
              children: "Hoàn tất"
            }
          )
        ] }) : /* @__PURE__ */ jsxRuntimeExports.jsxs("form", { onSubmit: handleSubmit, className: "p-6 space-y-4", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-4 p-3 bg-cream rounded-lg border border-line", children: [
            gift.image ? /* @__PURE__ */ jsxRuntimeExports.jsx("img", { src: gift.image, alt: "", className: "w-16 h-16 rounded-md object-cover shrink-0" }) : /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-16 h-16 rounded-md bg-forest-soft flex items-center justify-center shrink-0 text-2xl", children: "🎁" }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "min-w-0", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "font-semibold text-ink line-clamp-1", children: gift.title }),
              /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted line-clamp-2", children: gift.description }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-sm font-bold text-forest mt-1 tabular-nums", children: [
                currencySymbol,
                " ",
                formatNumber$1(gift.points_cost),
                " / phần"
              ] })
            ] })
          ] }),
          maxPerCustomer > 1 && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-sm font-medium text-gray-700", children: "Số lượng" }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-3", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                "button",
                {
                  type: "button",
                  onClick: () => setQuantity((q2) => Math.max(1, q2 - 1)),
                  className: "w-8 h-8 rounded-lg border border-line flex items-center justify-center hover:bg-cream disabled:opacity-40",
                  disabled: quantity <= 1,
                  "aria-label": "Giảm",
                  children: /* @__PURE__ */ jsxRuntimeExports.jsx(Minus, { className: "w-4 h-4" })
                }
              ),
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "w-8 text-center font-semibold tabular-nums", children: quantity }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                "button",
                {
                  type: "button",
                  onClick: () => setQuantity((q2) => Math.min(maxPerCustomer, q2 + 1)),
                  className: "w-8 h-8 rounded-lg border border-line flex items-center justify-center hover:bg-cream disabled:opacity-40",
                  disabled: quantity >= maxPerCustomer,
                  "aria-label": "Tăng",
                  children: /* @__PURE__ */ jsxRuntimeExports.jsx(Plus, { className: "w-4 h-4" })
                }
              )
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-3", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("label", { className: "label", htmlFor: "redeem-name", children: "Tên người nhận *" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                "input",
                {
                  id: "redeem-name",
                  className: "input",
                  value: name,
                  onChange: (e) => setName(e.target.value),
                  required: true,
                  placeholder: "Nguyễn Văn A"
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("label", { className: "label", htmlFor: "redeem-mobile", children: "Số điện thoại *" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                "input",
                {
                  id: "redeem-mobile",
                  className: "input",
                  value: mobile,
                  onChange: (e) => setMobile(e.target.value),
                  required: true,
                  inputMode: "tel",
                  placeholder: "0901 234 567"
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("label", { className: "label", htmlFor: "redeem-address", children: "Địa chỉ nhận quà *" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                "input",
                {
                  id: "redeem-address",
                  className: "input",
                  value: address,
                  onChange: (e) => setAddress(e.target.value),
                  required: true,
                  placeholder: "Số nhà, đường, quận/huyện, tỉnh/thành"
                }
              )
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("label", { className: "label", htmlFor: "redeem-note", children: "Ghi chú" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(
                "textarea",
                {
                  id: "redeem-note",
                  className: "input",
                  rows: 2,
                  value: note,
                  onChange: (e) => setNote(e.target.value),
                  placeholder: "Lời nhắn (không bắt buộc)"
                }
              )
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "border-t border-line pt-3 space-y-1.5 text-sm", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex justify-between", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-muted", children: "Tổng cần trả" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "font-semibold text-forest tabular-nums", children: [
                formatNumber$1(totalCost),
                " ",
                currencyLabel
              ] })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex justify-between", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-muted", children: "Số dư của bạn" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: `tabular-nums ${remaining < 0 ? "text-red-600 font-semibold" : "text-ink"}`, children: [
                formatNumber$1(balance),
                " ",
                currencyLabel,
                remaining >= 0 && /* @__PURE__ */ jsxRuntimeExports.jsxs(jsxRuntimeExports.Fragment, { children: [
                  " (còn lại ",
                  formatNumber$1(remaining),
                  ")"
                ] })
              ] })
            ] })
          ] }),
          error && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700", children: [
            error,
            needsLogin && /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: loginUrl(), className: "ml-2 font-semibold underline inline-flex items-center gap-1", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(LogIn, { className: "w-3.5 h-3.5" }),
              " Đăng nhập"
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-3", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              "button",
              {
                type: "button",
                onClick: onClose,
                className: "flex-1 btn-secondary justify-center",
                disabled: submitting,
                children: "Quay lại"
              }
            ),
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              "button",
              {
                type: "submit",
                className: "flex-1 btn-primary justify-center",
                disabled: submitting || remaining < 0,
                children: submitting ? "Đang xử lý…" : `Đổi ${formatNumber$1(totalCost)} ${currencyLabel}`
              }
            )
          ] })
        ] })
      ] })
    }
  );
}
function OwlRoyaltyPublicGifts({ apiBase }) {
  const state = getPublicState();
  const slug = (state == null ? void 0 : state.slug) || "";
  const fallbackRoyalty = (state == null ? void 0 : state.royalty) || null;
  const [data, setData] = reactExports.useState(null);
  const [loading, setLoading] = reactExports.useState(true);
  const [error, setError] = reactExports.useState(null);
  const [filterType, setFilterType] = reactExports.useState("all");
  const [redeemGift, setRedeemGift] = reactExports.useState(null);
  const load = reactExports.useCallback(() => {
    if (!slug) return;
    setLoading(true);
    setError(null);
    fetch(`${apiBase}/customer/gifts?royalty_external_id=${encodeURIComponent(slug)}`).then(async (r2) => r2.ok ? { ok: true, d: await r2.json() } : { ok: false, d: null }).then(({ ok, d }) => {
      if (ok && d && Array.isArray(d.gifts)) {
        setData(d);
      } else {
        setError("Không thể tải danh sách quà tặng.");
      }
      setLoading(false);
    }).catch(() => {
      setError("Không thể kết nối máy chủ.");
      setLoading(false);
    });
  }, [slug, apiBase]);
  reactExports.useEffect(() => {
    load();
  }, [load]);
  if (loading) {
    return /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex items-center justify-center min-h-[400px]", children: /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-12 h-12 border-4 border-forest/20 border-t-forest rounded-full animate-spin" }) });
  }
  if (error || !(data == null ? void 0 : data.gifts)) {
    return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-16", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Gift, { className: "w-16 h-16 text-line mx-auto mb-4" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-semibold text-ink mb-2", children: error || "Không thể tải quà tặng" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted mb-6", children: "Vui lòng thử lại sau ít phút." }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("button", { className: "btn-primary", onClick: load, children: "Thử lại" })
    ] });
  }
  const royalty = data.royalty || fallbackRoyalty;
  const customerPoints = data.customer_points || null;
  const gifts = data.gifts;
  const currencySymbol = (royalty == null ? void 0 : royalty.currency_symbol) || "🪙";
  const currencyLabel = (royalty == null ? void 0 : royalty.currency_label) || "xu";
  const balance = Number(customerPoints == null ? void 0 : customerPoints.current_points) || 0;
  const typeFilters = ["all", "physical", "digital", "voucher", "experience"];
  const typeLabels = {
    all: "Tất cả",
    physical: "Vật lý",
    digital: "Số",
    voucher: "Voucher",
    experience: "Trải nghiệm"
  };
  const filteredGifts = filterType === "all" ? gifts : gifts.filter((g) => g.type === filterType);
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b border-line pb-6", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs font-medium tracking-wide text-forest uppercase", children: "Cửa hàng quà tặng · Thanh toán bằng điểm" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-3xl sm:text-4xl font-semibold text-ink mt-1", children: "Danh sách quà tặng" }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-muted mt-2", children: [
          royalty == null ? void 0 : royalty.title,
          customerPoints ? /* @__PURE__ */ jsxRuntimeExports.jsxs(jsxRuntimeExports.Fragment, { children: [
            " ",
            "· Số dư của bạn:",
            " ",
            /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "font-semibold text-forest tabular-nums", children: [
              currencySymbol,
              " ",
              formatNumber$1(balance),
              " ",
              currencyLabel
            ] })
          ] }) : /* @__PURE__ */ jsxRuntimeExports.jsx(jsxRuntimeExports.Fragment, { children: " · Đăng nhập để tích điểm và đổi quà" })
        ] })
      ] }),
      customerPoints && /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "px-4 py-2.5 bg-forest-soft rounded-xl shrink-0", children: /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-sm font-semibold text-forest tabular-nums", children: [
        currencySymbol,
        " ",
        formatNumber$1(balance),
        " ",
        currencyLabel
      ] }) })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex flex-wrap items-center gap-1.5 p-1 bg-sand rounded-lg w-fit", children: typeFilters.map((type) => /* @__PURE__ */ jsxRuntimeExports.jsx(
      "button",
      {
        onClick: () => setFilterType(type),
        className: `px-4 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap cursor-pointer ${filterType === type ? "bg-white text-ink shadow-xs" : "text-muted hover:text-ink"}`,
        children: typeLabels[type]
      },
      type
    )) }),
    !customerPoints && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap items-center justify-between gap-3 p-4 bg-white border border-line rounded-xl", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted", children: "Đăng nhập để tích điểm từ các đơn hàng BookPress và đổi quà ngay." }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: loginUrl(), className: "btn-primary text-sm", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(LogIn, { className: "w-4 h-4 mr-2" }),
        " Đăng nhập"
      ] })
    ] }),
    filteredGifts.length === 0 ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-16 bg-white rounded-2xl border border-line", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Package, { className: "w-16 h-16 text-line mx-auto mb-4" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "text-lg font-medium text-ink mb-1", children: "Không có quà tặng nào" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted", children: "Hiện tại không có quà tặng phù hợp với bộ lọc của bạn" })
    ] }) : /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4", children: filteredGifts.map((gift) => /* @__PURE__ */ jsxRuntimeExports.jsx(
      GiftCardDetail,
      {
        gift,
        currencySymbol,
        currencyLabel,
        balance,
        loggedIn: !!customerPoints,
        onRedeem: () => setRedeemGift(gift)
      },
      gift.external_id
    )) }),
    redeemGift && /* @__PURE__ */ jsxRuntimeExports.jsx(
      RedeemModal,
      {
        gift: redeemGift,
        slug,
        apiBase,
        currencySymbol,
        currencyLabel,
        balance,
        onClose: () => setRedeemGift(null),
        onSuccess: load
      }
    )
  ] });
}
function GiftCardDetail({
  gift,
  currencySymbol,
  currencyLabel,
  balance,
  loggedIn,
  onRedeem
}) {
  const cost = Number(gift.points_cost) || 0;
  const canRedeem = loggedIn && balance >= cost && gift.is_active;
  const shortfall = Math.max(0, cost - balance);
  const stock = Number(gift.stock);
  const hasStock = Number.isFinite(stock) && stock >= 0;
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "card group hover:shadow-md transition-shadow h-full flex flex-col", children: [
    gift.image && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "relative h-48 overflow-hidden", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(
        "img",
        {
          src: gift.image,
          alt: gift.title,
          className: "w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
        }
      ),
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "absolute top-3 right-3", children: /* @__PURE__ */ jsxRuntimeExports.jsx(
        "span",
        {
          className: `px-2.5 py-1 rounded-full text-xs font-medium ${gift.is_active ? "bg-forest/90 text-white" : "bg-gray-900/80 text-gray-100"}`,
          children: gift.is_active ? "Có sẵn" : "Tạm ẩn"
        }
      ) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "absolute top-3 left-3", children: /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "px-2.5 py-1 bg-white/90 rounded-full text-xs font-medium text-muted inline-flex items-center gap-1", children: [
        gift.type === "physical" ? /* @__PURE__ */ jsxRuntimeExports.jsx(Package, { className: "w-3 h-3" }) : gift.type === "digital" || gift.type === "voucher" ? /* @__PURE__ */ jsxRuntimeExports.jsx(Tag, { className: "w-3 h-3" }) : /* @__PURE__ */ jsxRuntimeExports.jsx(Clock, { className: "w-3 h-3" }),
        gift.type
      ] }) })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "p-4 flex-1 flex flex-col", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "font-semibold text-ink line-clamp-2 mb-1", children: gift.title }),
      gift.description && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted line-clamp-2 mb-3 flex-1", children: gift.description }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between mb-3", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "text-2xl font-bold text-forest tabular-nums", children: [
          currencySymbol,
          " ",
          formatNumber$1(cost)
        ] }),
        hasStock && /* @__PURE__ */ jsxRuntimeExports.jsxs(
          "span",
          {
            className: `text-xs font-medium px-2 py-1 rounded ${stock <= 5 ? "bg-red-50 text-red-700" : "bg-cream text-muted"}`,
            children: [
              "Còn ",
              stock
            ]
          }
        )
      ] }),
      gift.max_per_customer > 1 && /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-xs text-muted mb-2", children: [
        "Giới hạn ",
        gift.max_per_customer,
        " lần/khách"
      ] }),
      !loggedIn ? /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: loginUrl(), className: "btn-secondary w-full text-sm justify-center", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(LogIn, { className: "w-4 h-4 mr-2" }),
        " Đăng nhập để đổi"
      ] }) : !gift.is_active ? /* @__PURE__ */ jsxRuntimeExports.jsx("button", { className: "btn-secondary w-full text-sm", disabled: true, children: "Tạm không khả dụng" }) : !canRedeem ? /* @__PURE__ */ jsxRuntimeExports.jsxs("button", { className: "btn-secondary w-full text-sm", disabled: true, children: [
        "Cần thêm ",
        formatNumber$1(shortfall),
        " ",
        currencyLabel
      ] }) : /* @__PURE__ */ jsxRuntimeExports.jsx("button", { className: "btn-primary w-full text-sm cursor-pointer", onClick: onRedeem, children: "Đổi ngay" })
    ] })
  ] });
}
function OwlRoyaltyPublicRedemptions({ apiBase }) {
  const state = getPublicState();
  const slug = (state == null ? void 0 : state.slug) || "";
  const fallbackRoyalty = (state == null ? void 0 : state.royalty) || null;
  const [data, setData] = reactExports.useState(null);
  const [loading, setLoading] = reactExports.useState(true);
  const [needsLogin, setNeedsLogin] = reactExports.useState(false);
  const [filterStatus, setFilterStatus] = reactExports.useState("all");
  const load = reactExports.useCallback(() => {
    if (!slug) return;
    setLoading(true);
    fetch(`${apiBase}/customer/redemptions?royalty_external_id=${encodeURIComponent(slug)}`).then((r2) => {
      if (r2.status === 401) {
        setNeedsLogin(true);
        setLoading(false);
        return null;
      }
      return r2.ok ? r2.json() : null;
    }).then((d) => {
      if (d) setData(d);
      setLoading(false);
    }).catch(() => setLoading(false));
  }, [slug, apiBase]);
  reactExports.useEffect(() => {
    load();
  }, [load]);
  if (loading) {
    return /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex items-center justify-center min-h-[400px]", children: /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-12 h-12 border-4 border-forest/20 border-t-forest rounded-full animate-spin" }) });
  }
  if (needsLogin || !(data == null ? void 0 : data.redemptions) && !data) {
    return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-16 bg-white rounded-2xl border border-line", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(ShoppingBag, { className: "w-16 h-16 text-line mx-auto mb-4" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-semibold text-ink mb-2", children: "Cần đăng nhập" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted mb-6", children: "Đăng nhập để xem lịch sử đổi quà của bạn." }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: loginUrl(), className: "btn-primary inline-flex", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(LogIn, { className: "w-4 h-4 mr-2" }),
        " Đăng nhập"
      ] })
    ] });
  }
  const { royalty, redemptions } = data;
  const currencySymbol = (royalty == null ? void 0 : royalty.currency_symbol) || "🪙";
  const statusFilters = [
    { value: "all", label: "Tất cả" },
    { value: "pending", label: "Chờ xử lý" },
    { value: "confirmed", label: "Đã xác nhận" },
    { value: "shipped", label: "Đang giao" },
    { value: "delivered", label: "Đã nhận" },
    { value: "cancelled", label: "Đã hủy" },
    { value: "rejected", label: "Từ chối" }
  ];
  const filtered = filterStatus === "all" ? redemptions : redemptions.filter((r2) => r2.status === filterStatus);
  const statusConfig = {
    pending: { label: "Chờ xử lý", color: "bg-amber-100 text-amber-800", icon: Clock },
    confirmed: { label: "Đã xác nhận", color: "bg-blue-100 text-blue-800", icon: CheckCircle },
    shipped: { label: "Đang giao", color: "bg-forest-soft text-forest", icon: Truck },
    delivered: { label: "Đã nhận", color: "bg-green-100 text-green-800", icon: CheckCircle },
    cancelled: { label: "Đã hủy", color: "bg-red-100 text-red-800", icon: XCircle },
    rejected: { label: "Từ chối", color: "bg-gray-100 text-gray-800", icon: XCircle }
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "border-b border-line pb-6", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs font-medium tracking-wide text-forest uppercase", children: "Đổi quà · Theo dõi đơn hàng" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-3xl sm:text-4xl font-semibold text-ink mt-1", children: "Lịch sử đổi quà" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-muted mt-2", children: [
        "Hệ thống: ",
        (royalty == null ? void 0 : royalty.title) || (fallbackRoyalty == null ? void 0 : fallbackRoyalty.title)
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex flex-wrap items-center gap-1.5 p-1 bg-sand rounded-lg w-fit", children: statusFilters.map((f2) => /* @__PURE__ */ jsxRuntimeExports.jsx(
      "button",
      {
        onClick: () => setFilterStatus(f2.value),
        className: `px-4 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap cursor-pointer ${filterStatus === f2.value ? "bg-white text-ink shadow-xs" : "text-muted hover:text-ink"}`,
        children: f2.label
      },
      f2.value
    )) }),
    filtered.length === 0 ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-16 bg-white rounded-2xl border border-line", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(ShoppingBag, { className: "w-16 h-16 text-line mx-auto mb-4" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "text-lg font-medium text-ink mb-1", children: "Chưa có đơn đổi quà nào" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted mb-4", children: "Bạn chưa đổi quà nào trong hệ thống này" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: `/owlroyalty/${slug}/gifts`, className: "btn-primary inline-flex", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Package, { className: "w-4 h-4 mr-2" }),
        " Xem quà tặng"
      ] })
    ] }) : /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "bg-white rounded-2xl border border-line overflow-hidden shadow-sm", children: /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "overflow-x-auto", children: /* @__PURE__ */ jsxRuntimeExports.jsxs("table", { className: "w-full", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("thead", { children: /* @__PURE__ */ jsxRuntimeExports.jsxs("tr", { className: "bg-sand border-b border-line", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-sm font-medium text-muted", children: "Quà tặng" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-sm font-medium text-muted", children: "Điểm" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-sm font-medium text-muted", children: "Trạng thái" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-sm font-medium text-muted", children: "Ngày đặt" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-sm font-medium text-muted", children: "Giao hàng" })
      ] }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("tbody", { className: "divide-y divide-line", children: filtered.map((r2) => {
        const cfg = statusConfig[r2.status] || {
          label: r2.status,
          color: "bg-gray-100 text-gray-800",
          icon: Package
        };
        const Icon = cfg.icon;
        return /* @__PURE__ */ jsxRuntimeExports.jsxs("tr", { className: "hover:bg-cream/60", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs("td", { className: "px-4 py-4", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "font-medium text-ink", children: r2.gift_title }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-sm text-muted", children: [
              "x",
              r2.quantity,
              " • Mã: #",
              r2.id
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("td", { className: "px-4 py-4 text-right font-medium text-forest tabular-nums", children: [
            currencySymbol,
            " ",
            formatNumber$1(r2.points_spent)
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "px-4 py-4", children: /* @__PURE__ */ jsxRuntimeExports.jsxs(
            "span",
            {
              className: `inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium ${cfg.color}`,
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(Icon, { className: "w-3 h-3" }),
                cfg.label
              ]
            }
          ) }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "px-4 py-4 text-sm text-muted", children: formatDate(r2.created_at * 1e3) }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("td", { className: "px-4 py-4 text-sm text-muted", children: [
            r2.shipping_name && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { children: r2.shipping_name }),
            r2.shipping_mobile && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { children: r2.shipping_mobile }),
            r2.tracking_code && /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-forest font-medium", children: [
              "Mã VĐ: ",
              r2.tracking_code
            ] })
          ] })
        ] }, r2.id);
      }) })
    ] }) }) })
  ] });
}
function OwlRoyaltyPublicHistory({ apiBase }) {
  const state = getPublicState();
  const slug = (state == null ? void 0 : state.slug) || "";
  const fallbackRoyalty = (state == null ? void 0 : state.royalty) || null;
  const [data, setData] = reactExports.useState(null);
  const [loading, setLoading] = reactExports.useState(true);
  const [needsLogin, setNeedsLogin] = reactExports.useState(false);
  const [filterType, setFilterType] = reactExports.useState("all");
  const load = reactExports.useCallback(() => {
    if (!slug) return;
    setLoading(true);
    fetch(`${apiBase}/customer/history?royalty_external_id=${encodeURIComponent(slug)}`).then((r2) => {
      if (r2.status === 401) {
        setNeedsLogin(true);
        setLoading(false);
        return null;
      }
      return r2.ok ? r2.json() : null;
    }).then((d) => {
      if (d) setData(d);
      setLoading(false);
    }).catch(() => setLoading(false));
  }, [slug, apiBase]);
  reactExports.useEffect(() => {
    load();
  }, [load]);
  if (loading) {
    return /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex items-center justify-center min-h-[400px]", children: /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "w-12 h-12 border-4 border-forest/20 border-t-forest rounded-full animate-spin" }) });
  }
  if (needsLogin || !(data == null ? void 0 : data.transactions)) {
    return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-16 bg-white rounded-2xl border border-line", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Activity, { className: "w-16 h-16 text-line mx-auto mb-4" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-semibold text-ink mb-2", children: "Cần đăng nhập" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted mb-6", children: "Đăng nhập để xem lịch sử giao dịch điểm của bạn." }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: loginUrl(), className: "btn-primary inline-flex", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(LogIn, { className: "w-4 h-4 mr-2" }),
        " Đăng nhập"
      ] })
    ] });
  }
  const { royalty, transactions } = data;
  const typeFilters = [
    { value: "all", label: "Tất cả" },
    { value: "purchase", label: "Mua hàng" },
    { value: "earn", label: "Tích điểm" },
    { value: "redeem", label: "Đổi quà" },
    { value: "expire", label: "Hết hạn" },
    { value: "adjust", label: "Điều chỉnh" }
  ];
  const filtered = filterType === "all" ? transactions : transactions.filter((t2) => t2.type === filterType);
  const typeConfig = {
    purchase: { label: "Mua hàng", color: "text-blue-600", icon: TrendingUp },
    earn: { label: "Tích điểm", color: "text-green-700", icon: TrendingUp },
    redeem: { label: "Đổi quà", color: "text-amber-600", icon: TrendingDown },
    expire: { label: "Hết hạn", color: "text-red-600", icon: Minus },
    adjust: { label: "Điều chỉnh", color: "text-forest", icon: RotateCcw }
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "border-b border-line pb-6", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs font-medium tracking-wide text-forest uppercase", children: "Điểm thưởng · Giao dịch" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-3xl sm:text-4xl font-semibold text-ink mt-1", children: "Lịch sử giao dịch điểm" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-muted mt-2", children: [
        "Hệ thống: ",
        (royalty == null ? void 0 : royalty.title) || (fallbackRoyalty == null ? void 0 : fallbackRoyalty.title)
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex flex-wrap items-center gap-1.5 p-1 bg-sand rounded-lg w-fit", children: typeFilters.map((f2) => /* @__PURE__ */ jsxRuntimeExports.jsx(
      "button",
      {
        onClick: () => setFilterType(f2.value),
        className: `px-4 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap cursor-pointer ${filterType === f2.value ? "bg-white text-ink shadow-xs" : "text-muted hover:text-ink"}`,
        children: f2.label
      },
      f2.value
    )) }),
    filtered.length === 0 ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "text-center py-16 bg-white rounded-2xl border border-line", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Activity, { className: "w-16 h-16 text-line mx-auto mb-4" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h3", { className: "text-lg font-medium text-ink mb-1", children: "Không có giao dịch nào" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-muted", children: "Không tìm thấy giao dịch phù hợp với bộ lọc" })
    ] }) : /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "bg-white rounded-2xl border border-line overflow-hidden shadow-sm", children: /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "overflow-x-auto", children: /* @__PURE__ */ jsxRuntimeExports.jsxs("table", { className: "w-full", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("thead", { children: /* @__PURE__ */ jsxRuntimeExports.jsxs("tr", { className: "bg-sand border-b border-line", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-sm font-medium text-muted", children: "Loại" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-sm font-medium text-muted", children: "Mô tả" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-right text-sm font-medium text-muted", children: "Điểm" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-right text-sm font-medium text-muted", children: "Số dư" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "px-4 py-3 text-left text-sm font-medium text-muted", children: "Thời gian" })
      ] }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("tbody", { className: "divide-y divide-line", children: filtered.map((txn, i) => {
        const cfg = typeConfig[txn.type] || {
          label: txn.type,
          color: "text-muted",
          icon: Activity
        };
        const Icon = cfg.icon;
        const isPositive = txn.points > 0;
        return /* @__PURE__ */ jsxRuntimeExports.jsxs("tr", { className: "hover:bg-cream/60", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "px-4 py-4", children: /* @__PURE__ */ jsxRuntimeExports.jsxs(
            "span",
            {
              className: `inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium ${isPositive ? "bg-forest-soft" : "bg-amber-50"} ${cfg.color}`,
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(Icon, { className: "w-3 h-3" }),
                cfg.label
              ]
            }
          ) }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "px-4 py-4 text-sm text-ink", children: txn.description }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs(
            "td",
            {
              className: `px-4 py-4 text-right font-medium tabular-nums ${isPositive ? "text-green-700" : "text-amber-600"}`,
              children: [
                isPositive ? "+" : "",
                formatNumber$1(txn.points)
              ]
            }
          ),
          /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "px-4 py-4 text-right text-sm text-muted tabular-nums", children: formatNumber$1(txn.balance_after) }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "px-4 py-4 text-sm text-muted", children: formatDate(txn.created_at * 1e3) })
        ] }, txn.id ?? i);
      }) })
    ] }) }) })
  ] });
}
function formatNumber(num) {
  if (num >= 1e6) return (num / 1e6).toFixed(1) + "M";
  if (num >= 1e3) return (num / 1e3).toFixed(1) + "K";
  return num.toLocaleString("vi-VN");
}
function PublicLayout({ children }) {
  const location = useLocation();
  const [mobileMenuOpen, setMobileMenuOpen] = reactExports.useState(false);
  const [userMenuOpen, setUserMenuOpen] = reactExports.useState(false);
  const state = getPublicState();
  const pathParts = location.pathname.split("/").filter(Boolean);
  const slug = (state == null ? void 0 : state.slug) || pathParts[1] || "";
  const royalty = (state == null ? void 0 : state.royalty) || null;
  const user = (state == null ? void 0 : state.user) || null;
  const customerPoints = (state == null ? void 0 : state.customerPoints) || null;
  const navItems = [
    { path: `/owlroyalty/${slug}`, label: "Trang chủ", icon: Home },
    { path: `/owlroyalty/${slug}/products`, label: "Sản phẩm", icon: Boxes },
    { path: `/owlroyalty/${slug}/points`, label: "Bảng điểm", icon: User, auth: true },
    { path: `/owlroyalty/${slug}/gifts`, label: "Quà tặng", icon: Package },
    { path: `/owlroyalty/${slug}/redemptions`, label: "Lịch sử đổi", icon: ShoppingBag, auth: true },
    { path: `/owlroyalty/${slug}/history`, label: "Lịch sử giao dịch", icon: Clock, auth: true }
  ];
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "min-h-screen bg-cream", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("header", { className: "bg-white border-b border-line sticky top-0 z-40", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "max-w-7xl mx-auto px-4 sm:px-6 lg:px-8", children: /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center justify-between h-16 gap-4", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex items-center gap-3 min-w-0", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(
            "button",
            {
              onClick: () => setMobileMenuOpen(!mobileMenuOpen),
              className: "lg:hidden p-2 text-muted hover:text-ink",
              "aria-label": "Mở menu",
              children: mobileMenuOpen ? /* @__PURE__ */ jsxRuntimeExports.jsx(X, { className: "w-6 h-6" }) : /* @__PURE__ */ jsxRuntimeExports.jsx(Menu, { className: "w-6 h-6" })
            }
          ),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: `/owlroyalty/${slug}`, className: "flex items-center gap-2.5 min-w-0", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "w-9 h-9 rounded-full bg-forest text-white flex items-center justify-center shrink-0", children: /* @__PURE__ */ jsxRuntimeExports.jsx(Gift, { className: "w-5 h-5" }) }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "font-serif text-lg font-semibold text-ink truncate", children: (royalty == null ? void 0 : royalty.title) || "Royalty" })
          ] })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("nav", { className: "hidden lg:flex items-center gap-1", children: navItems.map((item) => {
          const isActive = location.pathname === item.path || item.path !== `/owlroyalty/${slug}` && location.pathname.startsWith(item.path + "/");
          return /* @__PURE__ */ jsxRuntimeExports.jsx(
            "a",
            {
              href: item.path,
              className: `px-4 py-2 rounded-lg text-sm font-medium transition-colors ${isActive ? "bg-forest-soft text-forest" : "text-muted hover:bg-sand hover:text-ink"}`,
              children: /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "flex items-center gap-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(item.icon, { className: "w-4 h-4" }),
                item.label
              ] })
            },
            item.path
          );
        }) }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "flex items-center gap-3 shrink-0", children: /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "relative", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs(
            "button",
            {
              onClick: () => setUserMenuOpen(!userMenuOpen),
              className: "flex items-center gap-2 p-1.5 pr-2.5 rounded-lg hover:bg-sand transition-colors",
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "w-8 h-8 rounded-full bg-forest-soft text-forest flex items-center justify-center", children: /* @__PURE__ */ jsxRuntimeExports.jsx(User, { className: "w-4 h-4" }) }),
                /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "hidden lg:block text-sm font-medium text-ink max-w-[120px] truncate", children: user ? user.name || "Tài khoản" : "Tài khoản" }),
                /* @__PURE__ */ jsxRuntimeExports.jsx(ChevronDown, { className: "w-4 h-4 text-muted" })
              ]
            }
          ),
          userMenuOpen && /* @__PURE__ */ jsxRuntimeExports.jsxs(jsxRuntimeExports.Fragment, { children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "fixed inset-0 z-40", onClick: () => setUserMenuOpen(false) }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-line py-1 z-50 animate-fade-in", children: user ? /* @__PURE__ */ jsxRuntimeExports.jsxs(jsxRuntimeExports.Fragment, { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "px-4 py-3 border-b border-line", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-semibold text-ink truncate", children: user.name || "Khách hàng" }),
                /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-xs text-muted truncate", children: user.id }),
                customerPoints && /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-xs font-semibold text-forest mt-1 tabular-nums", children: [
                  royalty == null ? void 0 : royalty.currency_symbol,
                  " ",
                  formatNumber(customerPoints.current_points),
                  " ",
                  royalty == null ? void 0 : royalty.currency_label
                ] })
              ] }),
              (state == null ? void 0 : state.canManage) && /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: `/owlroyalty/${slug}/dashboard`, className: "dropdown-item flex items-center gap-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(LayoutDashboard, { className: "w-4 h-4" }),
                " Dashboard"
              ] }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: `/owlroyalty/${slug}/points`, className: "dropdown-item flex items-center gap-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(User, { className: "w-4 h-4" }),
                " Bảng điểm"
              ] }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: `/owlroyalty/${slug}/redemptions`, className: "dropdown-item flex items-center gap-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(ShoppingBag, { className: "w-4 h-4" }),
                " Lịch sử đổi"
              ] }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("a", { href: `/owlroyalty/${slug}/history`, className: "dropdown-item flex items-center gap-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(Clock, { className: "w-4 h-4" }),
                " Lịch sử giao dịch"
              ] }),
              /* @__PURE__ */ jsxRuntimeExports.jsx("hr", { className: "my-1 border-line" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs(
                "a",
                {
                  href: logoutUrl(),
                  className: "dropdown-item dropdown-item-danger flex items-center gap-2",
                  children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx(LogOut, { className: "w-4 h-4" }),
                    " Đăng xuất"
                  ]
                }
              )
            ] }) : /* @__PURE__ */ jsxRuntimeExports.jsxs(jsxRuntimeExports.Fragment, { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "px-4 py-3 border-b border-line text-center text-sm text-muted", children: "Đăng nhập để tích điểm & đổi quà" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "p-2", children: /* @__PURE__ */ jsxRuntimeExports.jsx(
                "a",
                {
                  href: loginUrl(),
                  className: "btn-primary w-full justify-center text-sm",
                  children: "Đăng nhập"
                }
              ) })
            ] }) })
          ] })
        ] }) })
      ] }) }),
      mobileMenuOpen && /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "lg:hidden border-t border-line py-3 animate-slide-in bg-white", children: /* @__PURE__ */ jsxRuntimeExports.jsx("nav", { className: "flex flex-col gap-1 px-3", children: navItems.map((item) => /* @__PURE__ */ jsxRuntimeExports.jsx(
        "a",
        {
          href: item.path,
          onClick: () => setMobileMenuOpen(false),
          className: `px-4 py-3 rounded-lg text-sm font-medium transition-colors ${location.pathname === item.path ? "bg-forest-soft text-forest" : "text-muted hover:bg-sand"}`,
          children: /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "flex items-center gap-3", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(item.icon, { className: "w-5 h-5" }),
            item.label
          ] })
        },
        item.path
      )) }) })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsx("main", { className: "max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8", children: children ?? /* @__PURE__ */ jsxRuntimeExports.jsx(Outlet, {}) })
  ] });
}
function RedirectToHome() {
  const state = getPublicState();
  const slug = (state == null ? void 0 : state.slug) || "";
  return /* @__PURE__ */ jsxRuntimeExports.jsx(Navigate, { to: slug ? `/owlroyalty/${slug}` : "/", replace: true });
}
function PublicRoutes({ apiBase }) {
  return /* @__PURE__ */ jsxRuntimeExports.jsxs(Routes, { children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs(Route, { element: /* @__PURE__ */ jsxRuntimeExports.jsx(PublicLayout, {}), children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Route, { path: "/owlroyalty/:slug", element: /* @__PURE__ */ jsxRuntimeExports.jsx(OwlRoyaltyPublicPage, { apiBase }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Route, { path: "/owlroyalty/:slug/products", element: /* @__PURE__ */ jsxRuntimeExports.jsx(OwlRoyaltyPublicProducts, { apiBase }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Route, { path: "/owlroyalty/:slug/points", element: /* @__PURE__ */ jsxRuntimeExports.jsx(OwlRoyaltyPublicDashboard, { apiBase }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Route, { path: "/owlroyalty/:slug/gifts", element: /* @__PURE__ */ jsxRuntimeExports.jsx(OwlRoyaltyPublicGifts, { apiBase }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Route, { path: "/owlroyalty/:slug/redemptions", element: /* @__PURE__ */ jsxRuntimeExports.jsx(OwlRoyaltyPublicRedemptions, { apiBase }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Route, { path: "/owlroyalty/:slug/history", element: /* @__PURE__ */ jsxRuntimeExports.jsx(OwlRoyaltyPublicHistory, { apiBase }) })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsx(Route, { path: "*", element: /* @__PURE__ */ jsxRuntimeExports.jsx(RedirectToHome, {}) })
  ] });
}
function render(location, state) {
  globalThis.__OWLROYALTY_PUBLIC__ = state;
  const apiBase = (state == null ? void 0 : state.apiUrl) || "/owlroyalty/api";
  const queryClient = new QueryClient({
    defaultOptions: {
      queries: {
        staleTime: 3e4,
        refetchOnWindowFocus: false,
        retry: 1
      }
    }
  });
  return renderToString(
    /* @__PURE__ */ jsxRuntimeExports.jsx(QueryClientProvider, { client: queryClient, children: /* @__PURE__ */ jsxRuntimeExports.jsx(ToastProvider, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(StaticRouter, { location, children: /* @__PURE__ */ jsxRuntimeExports.jsx(PublicRoutes, { apiBase }) }) }) })
  );
}
export {
  render
};
