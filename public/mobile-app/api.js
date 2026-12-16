(function () {
  const BOOT = window.AF_BOOT || {};
  const USER_KEY = 'af_ios_customer_v1';
  const LOC_KEY = 'af_ios_location_v1';

  const State = {
    user: null,
    tab: 'home',
    route: { name: 'home', params: {} },
    history: [],
    homeData: null,
    exploreProducts: [],
    selectedMainCatId: 0,
    feedCompactMode: false,
    cart: null,
    cartMap: {},
    wishlist: [],
    wishlistPidMap: {},
    addresses: [],
    selectedAddressId: 0,
    unreadNotifs: 0,
    helpWhatsapp: '',
  };

  function loadSession() {
    try {
      const raw = localStorage.getItem(USER_KEY);
      if (raw) State.user = JSON.parse(raw);
    } catch (_) {
      State.user = null;
    }
  }

  function saveUser(u) {
    State.user = u || null;
    try {
      if (u) localStorage.setItem(USER_KEY, JSON.stringify(u));
      else localStorage.removeItem(USER_KEY);
    } catch (_) {}
  }

  function getSavedLocation() {
    try {
      return localStorage.getItem(LOC_KEY) || '';
    } catch (_) {
      return '';
    }
  }

  function saveLocation(loc) {
    try {
      localStorage.setItem(LOC_KEY, loc || '');
    } catch (_) {}
  }

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function buildImg(raw) {
    const clean = String(raw || '').trim();
    if (!clean) return '';
    const lower = clean.toLowerCase();
    if (
      lower === 'default.png' ||
      lower === 'default.jpg' ||
      lower.endsWith('/default.png') ||
      lower.endsWith('/default.jpg') ||
      lower.includes('apni-factory-3.png')
    ) {
      return '';
    }
    let resolved = clean;
    if (!/^https?:\/\//i.test(resolved)) {
      resolved = BOOT.storageBase.replace(/\/$/, '') + '/' + resolved.replace(/^\/+/, '');
    }
    return encodeURI(resolved);
  }

  function imgTag(raw, alt, cls, iconSize) {
    const url = buildImg(raw);
    if (!url) {
      return `<div class="af-fallback-icon"><svg width="${iconSize || 28}" height="${iconSize || 28}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m3 16 5-5 4 4 3-3 6 6"/></svg></div>`;
    }
    return `<img src="${esc(url)}" alt="${esc(alt || '')}" class="${esc(cls || '')}" loading="lazy" onerror="this.outerHTML='<div class=\\'af-fallback-icon\\'><svg width=\\'26\\' height=\\'26\\' viewBox=\\'0 0 24 24\\' fill=\\'none\\' stroke=\\'currentColor\\' stroke-width=\\'1.8\\'><rect x=\\'3\\' y=\\'3\\' width=\\'18\\' height=\\'18\\' rx=\\'3\\'/><path d=\\'m3 16 5-5 4 4 3-3 6 6\\'/></svg></div>'">`;
  }

  function stripColorSuffix(name, color) {
    const n = String(name || '').trim();
    if (!n) return '';
    const c = String(color || '').trim();
    if (c) {
      const suf1 = ` (${c})`;
      const suf2 = `(${c})`;
      if (n.toLowerCase().endsWith(suf1.toLowerCase())) return n.slice(0, -suf1.length).trimEnd();
      if (n.toLowerCase().endsWith(suf2.toLowerCase())) return n.slice(0, -suf2.length).trimEnd();
    }
    return n;
  }

  function formatPackPcs(packSize, packPcs) {
    const s = String(packSize || '').trim();
    const p = parseInt(packPcs || 0, 10) || 0;
    if (!s) return p > 0 ? `${p} ${p === 1 ? 'Pc' : 'Pcs'}` : '';
    if (p <= 0) return s;
    if (/\b\d+\s*pc/i.test(s)) return s;
    return `${s} • ${p} ${p === 1 ? 'Pc' : 'Pcs'}`;
  }

  function money(v) {
    const num = parseFloat(v || 0) || 0;
    return '₹' + num.toFixed(2);
  }

  function cleanTenPhone(raw) {
    const d = String(raw || '').replace(/\D+/g, '');
    return d.length >= 10 ? d.slice(-10) : '';
  }

  let toastTimer = null;
  function toast(msg, ms) {
    const el = document.getElementById('af-toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.remove('hidden');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.add('hidden'), ms || 2600);
  }

  function openSheet(html) {
    const bd = document.getElementById('af-sheet-backdrop');
    const sh = document.getElementById('af-sheet');
    if (!bd || !sh) return;
    sh.innerHTML = html;
    bd.classList.remove('hidden');
  }

  function closeSheet() {
    const bd = document.getElementById('af-sheet-backdrop');
    if (bd) bd.classList.add('hidden');
  }

  function openModal(html) {
    const bd = document.getElementById('af-modal-backdrop');
    const m = document.getElementById('af-modal');
    if (!bd || !m) return;
    m.innerHTML = html;
    bd.classList.remove('hidden');
  }

  function closeModal() {
    const bd = document.getElementById('af-modal-backdrop');
    if (bd) bd.classList.add('hidden');
  }

  async function req(method, endpoint, body) {
    const url = endpoint.startsWith('http')
      ? endpoint
      : BOOT.apiBase.replace(/\/$/, '') + '/' + endpoint.replace(/^\/+/, '');
    const opts = {
      method: method.toUpperCase(),
      headers: { Accept: 'application/json' },
    };
    if (body !== undefined && body !== null) {
      if (body instanceof FormData) {
        opts.body = body;
      } else {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);
      }
    }
    const res = await fetch(url, opts);
    const txt = await res.text();
    try {
      return JSON.parse(txt);
    } catch (_) {
      return { status: false, msg: 'Unexpected response from server (' + res.status + ')' };
    }
  }

  async function refreshCart(silent) {
    if (!State.user || !State.user.id) {
      State.cart = null;
      State.cartMap = {};
      return;
    }
    try {
      const res = await req('POST', 'usercart', { userid: State.user.id });
      State.cart = res || null;
      const map = {};
      const items = (res && res.data) || [];
      items.forEach((p) => {
        (p.attribute || []).forEach((a) => {
          const aid = parseInt(a.product_attributes_id || a.attributeid || 0, 10);
          if (aid > 0) {
            map[aid] = {
              cartAttrId: parseInt(a.id || 0, 10),
              qty: parseInt(a.qty || 1, 10),
            };
          }
        });
      });
      State.cartMap = map;
      if (window.AFApp && typeof window.AFApp.updateBadges === 'function') {
        window.AFApp.updateBadges();
      }
    } catch (_) {
      if (!silent) toast('Unable to sync cart right now.');
    }
  }

  async function refreshWishlist() {
    if (!State.user || !State.user.id) {
      State.wishlist = [];
      State.wishlistPidMap = {};
      return;
    }
    try {
      const res = await req('POST', 'userwishlist', { userid: State.user.id });
      const list = (res && res.data) || [];
      State.wishlist = Array.isArray(list) ? list : [];
      const wmap = {};
      State.wishlist.forEach((w) => {
        const pid = parseInt(w.productid || w.product_id || 0, 10);
        if (pid > 0) wmap[pid] = parseInt(w.id || 0, 10);
      });
      State.wishlistPidMap = wmap;
    } catch (_) {}
  }

  async function toggleWishlist(productId) {
    if (!State.user || !State.user.id) {
      toast('Please sign in first.');
      window.AFApp.go('login');
      return false;
    }
    const existingWid = State.wishlistPidMap[productId];
    if (existingWid) {
      const res = await req('POST', 'deletewishlist', {
        userid: State.user.id,
        wishlistid: existingWid,
      });
      if (res && res.status) {
        delete State.wishlistPidMap[productId];
        State.wishlist = State.wishlist.filter((w) => parseInt(w.productid || 0, 10) !== productId);
        toast('Removed from Wishlist');
        return false;
      }
    } else {
      const res = await req('POST', 'addtowishlist', {
        userid: State.user.id,
        productid: productId,
      });
      if (res && res.status) {
        await refreshWishlist();
        toast(res.msg || 'Saved to Wishlist');
        return true;
      }
    }
    return !!existingWid;
  }

  function submitPayuForm(orderResp, overridePhone) {
    const form = document.getElementById('af-payu-form');
    if (!form) return;
    const hp = (orderResp && orderResp.hashparameter) || {};
    const fields = {
      key: hp.key || '',
      txnid: hp.txnid || '',
      amount: hp.amount || '',
      productinfo: hp.productinfo || '',
      firstname: hp.firstname || 'Buyer',
      email: hp.email || 'buyer@apnifactory.com',
      phone: overridePhone || hp.phone || '',
      udf1: hp.udf1 || '',
      udf2: hp.udf2 || '',
      udf3: hp.udf3 || '',
      udf4: hp.udf4 || '',
      udf5: hp.udf5 || '',
      surl: BOOT.payuSuccessUrl,
      furl: BOOT.payuFailureUrl,
      hash: orderResp.hash || '',
    };
    form.action = orderResp.checkout_url || 'https://secure.payu.in/_payment';
    form.innerHTML = Object.keys(fields)
      .map((k) => `<input type="hidden" name="${esc(k)}" value="${esc(fields[k])}">`)
      .join('');
    form.submit();
  }

  const ICONS = {
    back: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>',
    search: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>',
    pin: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
    bell: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>',
    heart: (filled) => `<svg width="15" height="15" viewBox="0 0 24 24" fill="${filled ? '#DC2626' : 'none'}" stroke="${filled ? '#DC2626' : 'currentColor'}" stroke-width="2.1"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>`,
    home: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
    cart: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',
    user: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
    eye: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>',
    close: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
  };

  window.AFApi = {
    BOOT,
    State,
    loadSession,
    saveUser,
    getSavedLocation,
    saveLocation,
    esc,
    buildImg,
    imgTag,
    stripColorSuffix,
    formatPackPcs,
    money,
    cleanTenPhone,
    toast,
    openSheet,
    closeSheet,
    openModal,
    closeModal,
    req,
    refreshCart,
    refreshWishlist,
    toggleWishlist,
    submitPayuForm,
    ICONS,
  };
})();
