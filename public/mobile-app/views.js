(function () {
  const {
    BOOT, State, loadSession, saveUser, getSavedLocation, saveLocation,
    esc, buildImg, imgTag, stripColorSuffix, formatPackPcs, money, cleanTenPhone,
    toast, openSheet, closeSheet, openModal, closeModal,
    req, refreshCart, refreshWishlist, toggleWishlist, ICONS,
  } = window.AFApi;

  const AFApp = {
    async init() {
      loadSession();
      this.bindGlobalModalClosers();
      this.checkIosInstallBanner();

      // Handle PayU Hosted Checkout callback parameters (?pay_status=success|failed&orderno=...)
      const params = new URLSearchParams(window.location.search);
      const payStatus = params.get('pay_status');
      const orderNo = params.get('orderno') || '';
      const payMsg = params.get('msg') || '';
      if (payStatus) {
        window.history.replaceState({}, '', window.location.pathname);
        if (State.user) {
          await refreshCart(true);
          await refreshWishlist();
        }
        this.renderTabBar();
        if (payStatus === 'success') {
          this.go('payment-result', { success: true, orderNo });
        } else {
          this.go('payment-result', { success: false, orderNo, msg: payMsg });
        }
        return;
      }

      if (!State.user || !State.user.id) {
        this.go('login');
        return;
      }

      this.renderTabBar();
      await Promise.all([refreshCart(true), refreshWishlist(), this.loadMetaCounts()]);
      this.go('home', {}, false);
    },

    bindGlobalModalClosers() {
      const sb = document.getElementById('af-sheet-backdrop');
      if (sb) {
        sb.addEventListener('click', (e) => {
          if (e.target === sb) closeSheet();
        });
      }
      const mb = document.getElementById('af-modal-backdrop');
      if (mb) {
        mb.addEventListener('click', (e) => {
          if (e.target === mb) closeModal();
        });
      }
    },

    checkIosInstallBanner() {
      const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
      const isStandalone = window.navigator.standalone === true || window.matchMedia('(display-mode: standalone)').matches;
      const dismissed = sessionStorage.getItem('af_ios_banner_closed') === '1';
      const el = document.getElementById('af-ios-install');
      if (!el) return;
      if (isIos && !isStandalone && !dismissed) {
        el.innerHTML = `
          <div style="display:flex;align-items:center;gap:10px;min-width:0;">
            <img src="${esc(BOOT.iconUrl)}" alt="Apni Factory">
            <div style="line-height:1.3;">
              <strong>Install Apni Factory on iPhone</strong><br>
              Tap <strong>Share</strong> &rarr; <strong>Add to Home Screen</strong>
            </div>
          </div>
          <button class="af-install-close" onclick="sessionStorage.setItem('af_ios_banner_closed','1');document.getElementById('af-ios-install').classList.add('hidden')">&times;</button>
        `;
        el.classList.remove('hidden');
      }
    },

    async loadMetaCounts() {
      if (!State.user || !State.user.id) return;
      try {
        const [nRes, hRes] = await Promise.all([
          req('POST', 'notification', { userid: State.user.id }),
          req('GET', 'helpnoforapp'),
        ]);
        const list = (nRes && nRes.data) || [];
        State.unreadNotifs = Array.isArray(list) ? list.filter((n) => String(n.msgread) === '0' || n.msgread === 0).length : 0;
        State.helpWhatsapp = (hRes && hRes.data && hRes.data.value) || '';
      } catch (_) {}
    },

    go(name, params = {}, pushHistory = true) {
      if (pushHistory && State.route && State.route.name && State.route.name !== name) {
        State.history.push(State.route);
      }
      State.route = { name, params };
      if (['home', 'wishlist', 'cart', 'profile'].includes(name)) {
        State.tab = name;
        State.history = [];
      }
      this.render();
      window.scrollTo(0, 0);
    },

    back() {
      const prev = State.history.pop();
      if (prev) {
        State.route = prev;
        if (['home', 'wishlist', 'cart', 'profile'].includes(prev.name)) State.tab = prev.name;
        this.render();
      } else {
        this.go(State.user ? 'home' : 'login', {}, false);
      }
    },

    renderTabBar() {
      const bar = document.getElementById('af-tabbar');
      const main = document.getElementById('af-main');
      const showTabs = ['home', 'wishlist', 'cart', 'profile'].includes(State.route.name);
      if (!showTabs || !State.user) {
        bar.classList.add('hidden');
        main.classList.add('no-tabbar');
        return;
      }
      bar.classList.remove('hidden');
      main.classList.remove('no-tabbar');
      const cartCount = parseInt((State.cart && State.cart.counter) || 0, 10) || Object.keys(State.cartMap).length;
      const tabs = [
        { id: 'home', label: 'Home', icon: ICONS.home },
        { id: 'wishlist', label: 'Wishlist', icon: ICONS.heart(State.tab === 'wishlist') },
        { id: 'cart', label: 'Cart', icon: ICONS.cart, badge: cartCount },
        { id: 'profile', label: 'Account', icon: ICONS.user },
      ];
      bar.innerHTML = tabs
        .map(
          (t) => `
          <button class="af-tab-btn ${State.tab === t.id ? 'active' : ''}" onclick="AFApp.go('${t.id}', {}, false)">
            ${t.icon}
            <span>${t.label}</span>
            ${t.badge > 0 ? `<span class="af-tab-badge">${t.badge}</span>` : ''}
          </button>`
        )
        .join('');
    },

    updateBadges() {
      if (['home', 'wishlist', 'cart', 'profile'].includes(State.route.name)) {
        this.renderTabBar();
      }
    },

    render() {
      this.renderTabBar();
      const { name, params } = State.route;
      if (name === 'login') return this.renderLogin();
      if (name === 'signup') return this.renderSignUp();
      if (name === 'forgot') return this.renderForgot();
      if (name === 'home') return this.renderHome();
      if (name === 'search') return this.renderSearch(params);
      if (name === 'company') return this.renderCompany(params);
      if (name === 'category') return this.renderCategory(params);
      if (name === 'product') return this.renderProductDetail(params);
      if (window.AFAppAccount && typeof window.AFAppAccount.renderRoute === 'function') {
        if (window.AFAppAccount.renderRoute(name, params)) return;
      }
      this.renderHome();
    },

    // =========================================================
    // 1. AUTH SCREENS (Password + WhatsApp OTP + B2B Register + GST)
    // =========================================================
    renderLogin(mode = 'password') {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-auth-wrap">
          <div style="text-align:center;margin-bottom:18px;">
            <div style="display:inline-block;background:#FFF;padding:12px 20px;border-radius:14px;border:1px solid #E5E7EB;box-shadow:0 4px 12px rgba(0,0,0,0.04);">
              <img src="${esc(BOOT.logoUrl)}" alt="Apni Factory" style="height:36px;width:auto;">
            </div>
            <div style="font-size:12.5px;color:#64748B;font-weight:600;margin-top:8px;">India's B2B Hardware &amp; Paint Hub</div>
          </div>

          <div class="af-card">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
              <h2 style="margin:0;font-size:20px;font-weight:800;">Sign In</h2>
              <span style="font-size:10px;font-weight:700;color:#C81E1E;background:#FEF2F2;border:1px solid #FECACA;padding:3px 8px;border-radius:6px;">B2B ONLY</span>
            </div>
            <p style="margin:0 0 14px;font-size:12px;color:#64748B;">Access direct factory prices &amp; bulk orders</p>

            <div class="af-seg">
              <button class="${mode === 'password' ? 'active' : ''}" onclick="AFApp.renderLogin('password')">Password</button>
              <button class="${mode === 'otp' ? 'active' : ''}" onclick="AFApp.renderLogin('otp')">WhatsApp OTP</button>
            </div>

            <div id="auth-err" class="hidden" style="background:#FEF2F2;border:1px solid #FECACA;color:#B91C1C;padding:9px 11px;border-radius:10px;font-size:12px;font-weight:600;margin-bottom:12px;"></div>

            ${
              mode === 'password'
                ? `
              <form id="af-login-pw-form">
                <div class="af-field">
                  <label>Email Address / Mobile</label>
                  <input class="af-input" id="login-id" type="text" placeholder="name@company.com or 10-digit mobile" required>
                </div>
                <div class="af-field">
                  <label>Password</label>
                  <div style="position:relative;">
                    <input class="af-input" id="login-pw" type="password" placeholder="Enter your password" style="padding-right:44px;" required>
                    <button type="button" onclick="AFApp.togglePwField('login-pw')" style="position:absolute;right:6px;top:5px;width:34px;height:34px;border:0;background:transparent;color:#64748B;cursor:pointer;">${ICONS.eye}</button>
                  </div>
                </div>
                <div style="text-align:right;margin-bottom:14px;">
                  <a href="javascript:void(0)" onclick="AFApp.go('forgot')" style="font-size:12px;font-weight:700;color:#C81E1E;text-decoration:none;">Forgot password?</a>
                </div>
                <button class="af-btn af-btn-red" type="submit" id="login-submit-btn">Sign In to Account &rarr;</button>
              </form>`
                : `
              <form id="af-login-otp-form">
                <div class="af-field">
                  <label>Registered WhatsApp Number</label>
                  <div style="display:flex;gap:8px;">
                    <input class="af-input" id="login-wa-mob" type="tel" maxlength="10" placeholder="10-digit mobile">
                    <button type="button" id="send-wa-login-otp" class="af-btn af-btn-dark" style="width:auto;padding:0 14px;font-size:12px;">Send OTP</button>
                  </div>
                </div>
                <div id="wa-otp-stage" class="hidden">
                  <div class="af-field">
                    <label>4-Digit WhatsApp OTP</label>
                    <input class="af-input" id="login-wa-otp" type="tel" maxlength="6" placeholder="Enter OTP">
                  </div>
                  <button class="af-btn af-btn-red" type="submit" id="verify-wa-login-btn">Verify &amp; Sign In &rarr;</button>
                </div>
              </form>`
            }
          </div>

          <div style="text-align:center;font-size:12.5px;color:#64748B;margin-top:6px;">
            Don't have an account?
            <a href="javascript:void(0)" onclick="AFApp.go('signup')" style="color:#C81E1E;font-weight:700;text-decoration:none;margin-left:4px;">Create Account</a>
          </div>
        </div>
      `;

      const errEl = document.getElementById('auth-err');
      const showErr = (m) => {
        errEl.textContent = m;
        errEl.classList.remove('hidden');
      };

      const pwForm = document.getElementById('af-login-pw-form');
      if (pwForm) {
        pwForm.addEventListener('submit', async (e) => {
          e.preventDefault();
          const btn = document.getElementById('login-submit-btn');
          btn.disabled = true;
          btn.textContent = 'Signing in...';
          const res = await req('POST', 'login', {
            email: document.getElementById('login-id').value.trim(),
            password: document.getElementById('login-pw').value,
            deviceid: 'ios_pwa_web',
          });
          btn.disabled = false;
          btn.textContent = 'Sign In to Account →';
          if (res && res.status && res.data && res.data.id) {
            saveUser(res.data);
            await Promise.all([refreshCart(true), refreshWishlist(), AFApp.loadMetaCounts()]);
            AFApp.go('home', {}, false);
          } else {
            showErr((res && res.msg) || 'Login failed. Please check credentials.');
          }
        });
      }

      const sendWaBtn = document.getElementById('send-wa-login-otp');
      if (sendWaBtn) {
        sendWaBtn.addEventListener('click', async () => {
          const mob = cleanTenPhone(document.getElementById('login-wa-mob').value);
          if (mob.length !== 10) return showErr('Enter a valid 10-digit WhatsApp mobile number.');
          sendWaBtn.disabled = true;
          sendWaBtn.textContent = 'Sending...';
          const res = await req('POST', 'sendotp', { emailmobile: mob, sendon: 'mobile', purpose: 'login' });
          sendWaBtn.disabled = false;
          sendWaBtn.textContent = 'Resend';
          if (res && res.status) {
            errEl.classList.add('hidden');
            document.getElementById('wa-otp-stage').classList.remove('hidden');
            toast(res.whatsapp_sent ? 'OTP sent via WhatsApp!' : (res.msg || 'OTP sent'));
          } else {
            showErr((res && res.msg) || 'Unable to send WhatsApp OTP.');
          }
        });

        document.getElementById('af-login-otp-form').addEventListener('submit', async (e) => {
          e.preventDefault();
          const mob = cleanTenPhone(document.getElementById('login-wa-mob').value);
          const otp = document.getElementById('login-wa-otp').value.trim();
          const btn = document.getElementById('verify-wa-login-btn');
          btn.disabled = true;
          btn.textContent = 'Verifying...';
          const res = await req('POST', 'login-with-otp', { emailmobile: mob, otp, deviceid: 'ios_pwa_web' });
          btn.disabled = false;
          btn.textContent = 'Verify & Sign In →';
          if (res && res.status && res.data && res.data.id) {
            saveUser(res.data);
            await Promise.all([refreshCart(true), refreshWishlist(), AFApp.loadMetaCounts()]);
            AFApp.go('home', {}, false);
          } else {
            showErr((res && res.msg) || 'Invalid OTP.');
          }
        });
      }
    },

    renderSignUp() {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-subbar">
          <button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button>
          <div>
            <div style="font-size:15px;font-weight:700;">Create Buyer Account</div>
            <div style="font-size:11px;color:#64748B;">Verify GST &amp; join Apni Factory B2B</div>
          </div>
        </div>
        <div style="padding:14px;">
          <div class="af-card">
            <div id="reg-err" class="hidden" style="background:#FEF2F2;border:1px solid #FECACA;color:#B91C1C;padding:9px 11px;border-radius:10px;font-size:12px;font-weight:600;margin-bottom:12px;"></div>
            <form id="af-reg-form">
              <div class="af-field">
                <label>GSTIN (Optional — Auto-fills Business Name)</label>
                <div style="display:flex;gap:8px;">
                  <input class="af-input" id="reg-gst" maxlength="15" style="text-transform:uppercase;" placeholder="15-Digit GST Number">
                  <button type="button" id="reg-gst-btn" class="af-btn af-btn-dark" style="width:auto;padding:0 14px;font-size:12px;">Verify</button>
                </div>
                <small id="reg-gst-msg" style="font-size:11px;display:block;margin-top:4px;"></small>
              </div>
              <div class="af-field"><label>Full Name / Firm Name *</label><input class="af-input" id="reg-name" placeholder="Your Name or Shop Name" required></div>
              <div class="af-field"><label>Email Address *</label><input class="af-input" id="reg-email" type="email" placeholder="buyer@shop.com" required></div>
              <div class="af-field"><label>10-Digit Mobile Number *</label><input class="af-input" id="reg-mob" type="tel" maxlength="10" placeholder="98XXXXXXXX" required></div>
              <div class="af-field"><label>WhatsApp Number (Same if blank)</label><input class="af-input" id="reg-wa" type="tel" maxlength="10" placeholder="WhatsApp Number for Orders &amp; OTP"></div>
              <div class="af-field">
                <label>Password *</label>
                <div style="position:relative;">
                  <input class="af-input" id="reg-pw" type="password" placeholder="Min 6 characters" style="padding-right:44px;" required>
                  <button type="button" onclick="AFApp.togglePwField('reg-pw')" style="position:absolute;right:6px;top:5px;width:34px;height:34px;border:0;background:transparent;color:#64748B;cursor:pointer;">${ICONS.eye}</button>
                </div>
              </div>
              <button class="af-btn af-btn-red" type="submit" id="reg-submit">Create Buyer Account</button>
            </form>
          </div>
        </div>
      `;

      document.getElementById('reg-gst-btn').addEventListener('click', async () => {
        const gst = document.getElementById('reg-gst').value.trim().toUpperCase();
        const msgEl = document.getElementById('reg-gst-msg');
        if (gst.length !== 15) {
          msgEl.style.color = '#DC2626';
          msgEl.textContent = 'Enter a valid 15-character GSTIN.';
          return;
        }
        msgEl.style.color = '#64748B';
        msgEl.textContent = 'Verifying GSTIN...';
        const res = await req('POST', 'gstverification', { gst });
        if (res && res.status && res.data && res.data.data) {
          const info = res.data.data;
          const bname = info.business_name || info.legal_name || '';
          msgEl.style.color = '#16A34A';
          msgEl.textContent = 'Verified: ' + (bname || gst);
          if (bname && !document.getElementById('reg-name').value.trim()) {
            document.getElementById('reg-name').value = bname;
          }
        } else {
          msgEl.style.color = '#DC2626';
          msgEl.textContent = (res && res.msg) || 'Unable to verify GST.';
        }
      });

      document.getElementById('af-reg-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const err = document.getElementById('reg-err');
        const btn = document.getElementById('reg-submit');
        btn.disabled = true;
        btn.textContent = 'Creating account...';
        const mob = cleanTenPhone(document.getElementById('reg-mob').value);
        const wa = cleanTenPhone(document.getElementById('reg-wa').value) || mob;
        const res = await req('POST', 'register', {
          name: document.getElementById('reg-name').value.trim(),
          email: document.getElementById('reg-email').value.trim(),
          mobile: mob,
          whatsappno: wa,
          password: document.getElementById('reg-pw').value,
          regby: 'ios_web',
        });
        btn.disabled = false;
        btn.textContent = 'Create Buyer Account';
        if (res && res.status && res.data && res.data.id) {
          const gst = document.getElementById('reg-gst').value.trim().toUpperCase();
          if (gst.length === 15) {
            await req('POST', 'updateprofile/' + res.data.id, {
              name: res.data.name,
              mobile: res.data.mobile,
              email: res.data.email,
              whatsappno: wa,
              location: '',
              gstorpan: gst,
            });
            res.data.gstorpan = gst;
          }
          saveUser(res.data);
          toast('Account created! Welcome to Apni Factory.');
          await Promise.all([refreshCart(true), refreshWishlist()]);
          AFApp.go('home', {}, false);
        } else {
          err.textContent = (res && res.msg) || 'Registration failed.';
          err.classList.remove('hidden');
        }
      });
    },

    renderForgot() {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-subbar">
          <button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button>
          <div style="font-size:15px;font-weight:700;">Reset Password</div>
        </div>
        <div style="padding:14px;">
          <div class="af-card">
            <div class="af-field">
              <label>Registered Email or 10-Digit WhatsApp Mobile</label>
              <div style="display:flex;gap:8px;">
                <input class="af-input" id="fp-target" placeholder="Email or Mobile">
                <button type="button" id="fp-send-btn" class="af-btn af-btn-dark" style="width:auto;padding:0 14px;font-size:12px;">Send OTP</button>
              </div>
            </div>
            <div id="fp-step2" class="hidden">
              <div class="af-field"><label>OTP</label><input class="af-input" id="fp-otp" placeholder="Enter OTP"></div>
              <div class="af-field"><label>New Password</label><input class="af-input" id="fp-pw" type="password" placeholder="New password"></div>
              <button class="af-btn af-btn-red" id="fp-reset-btn">Reset Password</button>
            </div>
          </div>
        </div>
      `;
      document.getElementById('fp-send-btn').addEventListener('click', async () => {
        const target = document.getElementById('fp-target').value.trim();
        const sendon = target.includes('@') ? 'email' : 'mobile';
        const res = await req('POST', 'sendotp', { emailmobile: target, sendon });
        if (res && res.status) {
          document.getElementById('fp-step2').classList.remove('hidden');
          toast(res.msg || 'OTP sent');
        } else toast((res && res.msg) || 'Failed to send OTP');
      });
      document.getElementById('fp-reset-btn').addEventListener('click', async () => {
        const target = document.getElementById('fp-target').value.trim();
        const otp = document.getElementById('fp-otp').value.trim();
        const password = document.getElementById('fp-pw').value;
        const vr = await req('POST', 'verifyotp', { emailmobile: target, otp });
        if (!vr || !vr.status) return toast((vr && vr.msg) || 'Invalid OTP');
        const rr = await req('POST', 'resetpassword', { email: target, password });
        if (rr && rr.status) {
          toast('Password updated! Please sign in.');
          AFApp.go('login');
        } else toast((rr && rr.msg) || 'Could not reset password.');
      });
    },

    togglePwField(id) {
      const el = document.getElementById(id);
      if (!el) return;
      el.type = el.type === 'password' ? 'text' : 'password';
    },

    // =========================================================
    // 2. HOME SCREEN
    // =========================================================
    async renderHome() {
      const main = document.getElementById('af-main');
      const locLabel = getSavedLocation() || (State.user && State.user.location) || 'Tap to set delivery location';
      main.innerHTML = `
        <div class="af-topbar">
          <div class="af-loc-row">
            <button class="af-loc-btn" onclick="AFApp.openLocationPrompt()">
              <span class="af-loc-pin">${ICONS.pin}</span>
              <span style="min-width:0;">
                <span style="display:block;font-size:12px;font-weight:700;color:#111827;">Delivering to Site / Shop</span>
                <span style="display:block;font-size:11px;color:#6B7280;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(locLabel)}</span>
              </span>
            </button>
            <button class="af-icon-btn" onclick="AFApp.go('notifications')">
              ${ICONS.bell}
              ${State.unreadNotifs > 0 ? `<span class="af-tab-badge" style="top:-3px;right:-3px;">${State.unreadNotifs}</span>` : ''}
            </button>
          </div>
          <div class="af-search-bar" onclick="AFApp.go('search')">
            ${ICONS.search}
            <input type="text" placeholder="Search 'PU Clear Coat', Distemper, Shades..." readonly>
          </div>
        </div>
        <div id="af-home-body"><div class="af-spinner"></div></div>
      `;

      if (!State.homeData) {
        const [hRes, rRes] = await Promise.all([
          req('GET', `homescreen?userid=${State.user ? State.user.id : 0}`),
          req('GET', 'randomproducts'),
        ]);
        State.homeData = (hRes && hRes.data) || {};
        State.exploreProducts = (rRes && rRes.data) || [];
      }
      this.paintHomeBody();
    },

    paintHomeBody() {
      const wrap = document.getElementById('af-home-body');
      if (!wrap) return;
      const d = State.homeData || {};
      const selCat = State.selectedMainCatId || 0;

      const sliders = d.slider || [];
      const mainCats = d.maincategory || [];
      const allCompanies = d.companies || [];
      const brands = d.brand || [];
      const randoms = State.exploreProducts || [];

      const filterByCat = (arr) => {
        if (!selCat) return arr;
        return arr.filter((it) => {
          const mc = parseInt(it.maincategory_id || it.mid || it.cid || 0, 10);
          return mc === selCat || !mc;
        });
      };

      const companies = filterByCat(allCompanies);
      const exploreFeed = [];
      (d.homecategory || []).forEach((hc) => {
        (hc.products || []).forEach((p) => exploreFeed.push(p));
      });
      const topProducts = (exploreFeed.length ? exploreFeed : randoms).slice(0, 8);
      const shelves = (d.homecategory || []).filter((hc) => Array.isArray(hc.products) && hc.products.length > 0);
      const filteredRandoms = selCat
        ? randoms.filter((p) => parseInt(p.maincategory_id || p.mid || 0, 10) === selCat)
        : randoms;

      wrap.innerHTML = `
        ${
          sliders.length
            ? `<div class="af-banner-track">
                ${sliders
                  .map(
                    (s) => `
                  <div class="af-banner-item" onclick="${s.company_id ? `AFApp.go('company',{id:${parseInt(s.company_id, 10)}})` : ''}">
                    ${imgTag(s.image || s.photo, 'Offer Banner')}
                  </div>`
                  )
                  .join('')}
              </div>`
            : ''
        }

        <div class="af-sec">
          <div class="af-sec-hdr">
            <h3 class="af-sec-title"><span class="af-sec-accent"></span>What's on your mind?</h3>
            <span class="af-pill-badge">Direct Factory Rates</span>
          </div>
        </div>
        <div class="af-hscroll">
          <button class="af-cat-circle ${selCat === 0 ? 'active' : ''}" onclick="AFApp.selectMainCat(0)">
            <div class="af-cat-ring" style="background:#F59E0B;border-color:#B91C1C;color:#FFF;font-weight:800;font-size:18px;">&#8862;</div>
            <span class="af-cat-label">All Items</span>
          </button>
          ${mainCats
            .map(
              (c) => `
            <button class="af-cat-circle ${selCat === parseInt(c.id, 10) ? 'active' : ''}" onclick="AFApp.selectMainCat(${parseInt(c.id, 10)})">
              <div class="af-cat-ring">${imgTag(c.image, c.name)}</div>
              <span class="af-cat-label">${esc(c.name)}</span>
            </button>`
            )
            .join('')}
        </div>

        <div class="af-sec">
          <div class="af-sec-hdr">
            <h3 class="af-sec-title">Top Offers</h3>
            <span style="font-size:11.5px;font-weight:700;color:#EA580C;">${companies.length} Verified Factories</span>
          </div>
        </div>
        <div class="af-hscroll">
          ${companies
            .map(
              (c) => `
            <div class="af-factory-card" onclick="AFApp.go('company', { id: ${parseInt(c.id, 10)} })">
              <div class="af-factory-thumb">
                ${imgTag(c.photo, c.name)}
                <div class="af-factory-overlay">
                  <span class="af-factory-badge">FACTORY</span>
                  <div style="color:#FFF;">
                    <div style="font-size:11.5px;font-weight:800;line-height:1.1;">FACTORY DIRECT</div>
                    <div style="font-size:10px;opacity:.92;">MOV ₹${esc(c.minordervalue || 0)}</div>
                  </div>
                </div>
              </div>
              <div style="padding:8px;">
                <div style="font-size:11.5px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(c.name)}</div>
                <div style="font-size:10px;color:#6B7280;margin-top:2px;">&#9733; 4.4 &bull; ${esc(c.city || 'India')}</div>
              </div>
            </div>`
            )
            .join('')}
        </div>

        ${
          brands.length
            ? `
          <div class="af-sec"><h3 class="af-sec-title"><span class="af-sec-accent"></span>Popular Paint Brands</h3></div>
          <div class="af-hscroll">
            ${brands
              .map(
                (b) => `
              <button class="af-cat-circle" onclick="AFApp.go('company', { id: ${parseInt(b.company_id || 0, 10)}, brandId: ${parseInt(b.id, 10)} })">
                <div class="af-cat-ring" style="border-color:#DC2626;">${imgTag(b.image, b.name)}</div>
                <span class="af-cat-label">${esc(b.name)}</span>
              </button>`
              )
              .join('')}
          </div>`
            : ''
        }

        <div class="af-sec">
          <div class="af-sec-hdr">
            <div>
              <h3 class="af-sec-title">Top Products to Explore</h3>
              <div style="font-size:11px;color:#6B7280;">Featured Direct Factory Items &bull; Fast Dispatch</div>
            </div>
            <button class="af-icon-btn" style="width:34px;height:34px;" onclick="State.feedCompactMode=!State.feedCompactMode;AFApp.paintHomeBody();" title="Switch View">
              ${State.feedCompactMode ? '&#9776;' : '&#8862;'}
            </button>
          </div>
        </div>
        ${
          State.feedCompactMode
            ? `<div class="af-grid2">${topProducts.map((p) => this.renderGridCard(p)).join('')}</div>`
            : topProducts.map((p) => this.renderWideCard(p)).join('')
        }

        ${shelves
          .map(
            (sh) => `
          <div class="af-sec" style="margin-top:6px;">
            <div class="af-sec-hdr">
              <h3 class="af-sec-title"><span class="af-sec-accent"></span>${esc(sh.name || sh.title)}</h3>
              <span class="af-pill-badge">Direct Factory</span>
            </div>
          </div>
          <div class="af-hscroll">
            ${(sh.products || [])
              .slice(0, 10)
              .map((p) => `<div style="flex:0 0 162px;">${this.renderGridCard(p)}</div>`)
              .join('')}
          </div>`
          )
          .join('')}

        <div class="af-sec" style="margin-top:6px;">
          <div class="af-sec-hdr">
            <h3 class="af-sec-title"><span class="af-sec-accent"></span>Explore All Products</h3>
            <span style="font-size:11px;color:#6B7280;font-weight:600;">${filteredRandoms.length} Items</span>
          </div>
        </div>
        <div class="af-grid2">
          ${filteredRandoms.slice(0, 60).map((p) => this.renderGridCard(p)).join('')}
        </div>
        <div style="text-align:center;padding:8px 0 22px;">
          <button class="af-btn af-btn-outline" style="width:auto;padding:0 18px;height:36px;border-radius:999px;font-size:12px;" onclick="window.scrollTo({top:0,behavior:'smooth'})">&uarr; Back to top</button>
        </div>
      `;
    },

    selectMainCat(id) {
      State.selectedMainCatId = id;
      this.paintHomeBody();
    },

    storePayload(obj) {
      if (!State._payloads) State._payloads = {};
      if (!State._pseq) State._pseq = 0;
      const k = 'p_' + (++State._pseq);
      State._payloads[k] = obj;
      return k;
    },

    openSizeSheetByKey(k) {
      const item = State._payloads && State._payloads[k];
      if (item) this.openSizeSheet(item);
    },

    renderGridCard(p) {
      const pid = parseInt(p.pid || p.id || 0, 10);
      const cid = parseInt(p.cid || p.category_id || 0, 10);
      const colId = String(p.colorid || p.color_id || '0');
      const title = stripColorSuffix(p.name, p.color);
      const hex = p.hexcode || p.colorcode || '#FFFFFF';
      const packLabel = formatPackPcs(p.pack_size || p.boxpacking || 'Standard', p.pack_pcs);
      const isWish = !!State.wishlistPidMap[pid];
      const pKey = this.storePayload({
        productId: pid,
        colorId: colId,
        name: title,
        image: p.image || '',
        company: p.companyname || p.company_name || '',
        city: p.city || p.company_city || '',
        companyId: parseInt(p.company_id || p.cmpid || 0, 10),
        categoryId: cid,
        shadeHex: hex,
        price: p.price || 0,
        oldprice: p.oldprice || 0,
        attributeId: parseInt(p.attribute_id || 0, 10),
        packSize: p.pack_size || '',
        packPcs: p.pack_pcs || null,
        attributes: p.attributes || [],
      });

      return `
        <div class="af-pcard">
          <div>
            <div class="af-pcard-imgbox" onclick="AFApp.go('product',{productId:${pid},colorId:'${esc(colId)}'})">
              ${imgTag(p.image, title)}
              <div class="af-swatch"><div class="af-swatch-fill" style="background:${esc(hex)};"></div></div>
              <button class="af-wish-btn ${isWish ? 'saved' : ''}" onclick="event.stopPropagation();AFApp.onWishClick(${pid}, this)">${ICONS.heart(isWish)}</button>
            </div>
            <div class="af-pcard-co">${esc(p.companyname || p.company_name || 'Verified Factory')}</div>
            <div class="af-pcard-city">${esc(p.city || p.categoryname || '')}</div>
            <div class="af-pcard-name">${esc(title)}</div>
          </div>
          <div>
            ${packLabel ? `<span class="af-pack-chip">${esc(packLabel)}</span>` : ''}
            <div class="af-price-row">
              <div>
                ${parseFloat(p.oldprice || 0) > parseFloat(p.price || 0) ? `<span class="af-oldprice">${money(p.oldprice)}</span>` : ''}
                <span class="af-price">${money(p.price)}</span>
              </div>
              <button class="af-add-btn" onclick="AFApp.openSizeSheetByKey('${pKey}')">ADD +</button>
            </div>
          </div>
        </div>
      `;
    },

    renderWideCard(p) {
      const pid = parseInt(p.pid || p.id || 0, 10);
      const colId = String(p.colorid || p.color_id || '0');
      const title = stripColorSuffix(p.name, p.color);
      const packLabel = formatPackPcs(p.pack_size || p.boxpacking || '', p.pack_pcs);
      const cmpId = parseInt(p.company_id || p.cmpid || 0, 10);
      const pKey = this.storePayload({
        productId: pid,
        colorId: colId,
        name: title,
        image: p.image || '',
        company: p.companyname || p.company_name || '',
        city: p.city || p.company_city || '',
        companyId: cmpId,
        categoryId: parseInt(p.cid || p.category_id || 0, 10),
        shadeHex: p.hexcode || '#FFFFFF',
        price: p.price || 0,
        oldprice: p.oldprice || 0,
        attributeId: parseInt(p.attribute_id || 0, 10),
        packSize: p.pack_size || '',
        packPcs: p.pack_pcs || null,
        attributes: p.attributes || [],
      });

      return `
        <div class="af-wide-card">
          <div class="af-wide-thumb" onclick="AFApp.go('product',{productId:${pid},colorId:'${esc(colId)}'})">
            ${imgTag(p.image, title)}
          </div>
          <div style="flex:1;min-width:0;display:flex;flex-direction:column;justify-content:space-between;">
            <div>
              <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:3px;">
                <span style="font-size:9px;font-weight:700;color:#EA580C;background:#FFF7ED;border:1px solid #FED7AA;padding:2px 6px;border-radius:5px;">FACTORY DIRECT</span>
                ${packLabel ? `<span style="font-size:9.5px;font-weight:700;color:#334155;background:#F1F5F9;padding:2px 7px;border-radius:5px;">${esc(packLabel)}</span>` : ''}
              </div>
              <div style="font-size:13px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(p.companyname || p.company_name || '')}</div>
              <div style="font-size:10.5px;color:#6B7280;">&#9733; 4.2 &bull; ${esc(p.city || 'Bulk Dispatch')}</div>
              <div style="font-size:11.5px;font-weight:600;color:#334155;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(title)}</div>
            </div>
            <div>
              <div style="display:flex;align-items:center;justify-content:space-between;margin-top:6px;">
                <span style="font-size:15px;font-weight:800;">${money(p.price)}</span>
                <button class="af-add-btn" onclick="AFApp.openSizeSheetByKey('${pKey}')">ADD +</button>
              </div>
              ${
                cmpId > 0
                  ? `<div onclick="AFApp.go('company',{id:${cmpId}})" style="margin-top:6px;background:#FFF5F5;border:1px solid #FECACA;border-radius:7px;padding:4px 8px;display:flex;justify-content:space-between;font-size:10px;font-weight:700;color:#C81E1E;cursor:pointer;">
                      <span>FACTORY RATES</span><span>Visit Factory &rarr;</span>
                    </div>`
                  : ''
              }
            </div>
          </div>
        </div>
      `;
    },

    async onWishClick(pid, btnEl) {
      const saved = await toggleWishlist(pid);
      if (btnEl) {
        btnEl.classList.toggle('saved', saved);
        btnEl.innerHTML = ICONS.heart(saved);
      }
    },

    // =========================================================
    // 3. UNIVERSAL ALL-SIZE + PCS PICKER SHEET
    // =========================================================
    async openSizeSheet(item) {
      openSheet(`<div class="af-spinner"></div><div style="text-align:center;font-size:12px;color:#6B7280;">Loading pack sizes &amp; piece counts...</div>`);
      let options = [];
      let sellerCmpId = item.companyId || 0;
      let categoryId = item.categoryId || 0;

      try {
        const res = await req('POST', 'productdetail', {
          productid: item.productId,
          colorid: item.colorId || '0',
          userid: State.user ? State.user.id : 0,
        });
        const dt = (res && res.data) || {};
        if (dt.sellerdetail && dt.sellerdetail.company_id) sellerCmpId = parseInt(dt.sellerdetail.company_id, 10);
        if (dt.category_id) categoryId = parseInt(dt.category_id, 10);
        const attrs = dt.attributes || [];
        const seen = new Set();
        attrs.forEach((a) => {
          const aid = parseInt(a.attributeid || a.attribute_id || 0, 10);
          if (aid <= 0 || seen.has(aid)) return;
          seen.add(aid);
          options.push({
            attributeId: aid,
            packSize: a.boxpacking || 'Standard Pack',
            packPcs: parseInt(a.quantity || a.pack_pcs || 0, 10) || null,
            price: parseFloat(a.price || 0),
            oldPrice: parseFloat(a.oldprice || 0),
          });
        });
      } catch (_) {}

      if (!options.length && Array.isArray(item.attributes)) {
        item.attributes.forEach((a) => {
          const aid = parseInt(a.attribute_id || a.attributeid || 0, 10);
          if (aid > 0) {
            options.push({
              attributeId: aid,
              packSize: a.pack_size || a.boxpacking || 'Standard Pack',
              packPcs: parseInt(a.pack_pcs || a.quantity || 0, 10) || null,
              price: parseFloat(a.price || 0),
              oldPrice: parseFloat(a.oldprice || 0),
            });
          }
        });
      }

      if (!options.length && item.attributeId > 0) {
        options.push({
          attributeId: item.attributeId,
          packSize: item.packSize || 'Standard Pack',
          packPcs: parseInt(item.packPcs || 0, 10) || null,
          price: parseFloat(item.price || 0),
          oldPrice: parseFloat(item.oldprice || 0),
        });
      }

      this.renderSizeSheetRows(item, options, sellerCmpId, categoryId);
    },

    renderSizeSheetRows(item, options, sellerCmpId, categoryId) {
      State._sheetCtx = { item, options, sellerCmpId, categoryId };
      const rowsHtml = options
        .map((opt) => {
          const inCart = State.cartMap[opt.attributeId];
          const qty = inCart ? inCart.qty : 0;
          const hasDisc = opt.oldPrice > opt.price && opt.price > 0;
          const pct = hasDisc ? Math.round(((opt.oldPrice - opt.price) / opt.oldPrice) * 100) : 0;
          const pcsBadge = opt.packPcs > 0 ? `<span class="af-pcs-badge">${opt.packPcs} ${opt.packPcs === 1 ? 'Pc' : 'Pcs'} / Pack</span>` : '';

          return `
            <div class="af-pack-row ${qty > 0 ? 'in-cart' : ''}">
              <div style="min-width:0;flex:1;">
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                  <span style="font-size:13.5px;font-weight:700;">${esc(opt.packSize)}</span>
                  ${pcsBadge}
                  ${pct > 0 ? `<span style="font-size:9px;font-weight:700;background:#16A34A;color:#FFF;padding:2px 6px;border-radius:5px;">${pct}% OFF</span>` : ''}
                </div>
                <div style="margin-top:3px;">
                  <span style="font-size:14px;font-weight:800;color:#C81E1E;">${money(opt.price)}</span>
                  ${hasDisc ? `<span style="font-size:11px;color:#9CA3AF;text-decoration:line-through;margin-left:6px;">${money(opt.oldPrice)}</span>` : ''}
                </div>
              </div>
              <div>
                ${
                  qty > 0
                    ? `<div class="af-stepper">
                        <button onclick="AFApp.updateSheetQtyCtx(${opt.attributeId}, ${inCart.cartAttrId}, ${qty - 1})">&minus;</button>
                        <span>${qty}</span>
                        <button onclick="AFApp.updateSheetQtyCtx(${opt.attributeId}, ${inCart.cartAttrId}, ${qty + 1})">+</button>
                      </div>`
                    : `<button class="af-add-btn" onclick="AFApp.addAttrFromSheetCtx(${opt.attributeId}, false)">ADD +</button>`
                }
              </div>
            </div>
          `;
        })
        .join('');

      openSheet(`
        <div style="width:40px;height:4px;border-radius:2px;background:#D1D5DB;margin:0 auto 12px;"></div>
        <div style="display:flex;align-items:center;gap:11px;margin-bottom:14px;">
          <div style="width:52px;height:52px;border:1px solid #E5E7EB;border-radius:10px;padding:4px;background:#FFF;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
            ${imgTag(item.image, item.name)}
          </div>
          <div style="flex:1;min-width:0;">
            ${item.company ? `<div style="font-size:10px;font-weight:700;color:#C2410C;background:#FFF7ED;border:1px solid #FED7AA;display:inline-block;padding:1px 6px;border-radius:5px;margin-bottom:3px;">${esc(item.company)}</div>` : ''}
            <div style="font-size:13.5px;font-weight:800;line-height:1.25;">${esc(item.name)}</div>
            <div style="font-size:11px;color:#6B7280;margin-top:2px;">${options.length} Pack ${options.length === 1 ? 'Size' : 'Sizes'} Available</div>
          </div>
          <button onclick="AFApi.closeSheet()" style="border:0;background:#F1F5F9;width:32px;height:32px;border-radius:50%;cursor:pointer;">&times;</button>
        </div>
        ${rowsHtml || '<div style="padding:16px;text-align:center;color:#6B7280;font-size:12.5px;">No pack options available right now.</div>'}
        <div style="display:grid;grid-template-columns:${sellerCmpId > 0 ? '1fr 1fr' : '1fr'};gap:10px;margin-top:12px;">
          ${sellerCmpId > 0 ? `<button class="af-btn af-btn-outline" style="height:42px;color:#EA580C;border-color:#FDBA74;background:#FFF7ED;" onclick="AFApi.closeSheet();AFApp.go('company',{id:${sellerCmpId}})">Factory &amp; Shades</button>` : ''}
          <button class="af-btn af-btn-dark" style="height:42px;" onclick="AFApi.closeSheet()">Close</button>
        </div>
      `);
    },

    async addAttrFromSheetCtx(attrId, replaceCart = false) {
      const ctx = State._sheetCtx;
      if (!ctx) return;
      const { item, options, sellerCmpId, categoryId } = ctx;
      if (!State.user || !State.user.id) {
        closeSheet();
        return this.go('login');
      }
      const res = await req('POST', 'addtocart', {
        productid: item.productId,
        userid: State.user.id,
        replace_cart: replaceCart,
        attributes: [{ id: attrId, qty: 1 }],
      });
      if (res && res.code === 409 && res.conflict && !replaceCart) {
        openModal(`
          <h3 style="margin:0 0 8px;font-size:16px;font-weight:800;">Replace Cart Items?</h3>
          <p style="margin:0 0 16px;font-size:13px;color:#4B5563;">${esc(res.msg)}</p>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
            <button class="af-btn af-btn-outline" onclick="AFApi.closeModal()">Keep Old</button>
            <button class="af-btn af-btn-red" onclick="AFApi.closeModal();AFApp.addAttrFromSheetCtx(${attrId}, true)">Replace &amp; Add</button>
          </div>
        `);
        return;
      }
      if (res && res.status) {
        await refreshCart(true);
        toast('Added to Cart!');
        this.renderSizeSheetRows(item, options, sellerCmpId, categoryId);
      } else {
        toast((res && res.msg) || 'Unable to add item');
      }
    },

    async updateSheetQtyCtx(attrId, cartAttrId, newQty) {
      const ctx = State._sheetCtx;
      if (!ctx) return;
      const { item, options, sellerCmpId, categoryId } = ctx;
      const res = await req('POST', 'increasecartqty', {
        cartattributeid: cartAttrId,
        qty: Math.max(0, newQty),
      });
      if (res && res.status) {
        await refreshCart(true);
        this.renderSizeSheetRows(item, options, sellerCmpId, categoryId);
      } else toast((res && res.msg) || 'Could not update quantity');
    },

    // =========================================================
    // 4. SEARCH / COMPANY STORE / CATEGORY RAIL / PRODUCT DETAIL
    // =========================================================
    renderSearch() {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-subbar">
          <button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button>
          <div class="af-search-bar" style="flex:1;">
            ${ICONS.search}
            <input id="af-search-input" type="text" placeholder="Search paints, shades, factories..." autofocus>
          </div>
        </div>
        <div id="af-search-results" style="padding:14px;"><div style="text-align:center;color:#6B7280;font-size:12.5px;padding-top:30px;">Type a product name, shade, or factory name...</div></div>
      `;
      let timer = null;
      const inp = document.getElementById('af-search-input');
      inp.addEventListener('input', () => {
        clearTimeout(timer);
        const w = inp.value.trim();
        if (!w) return;
        timer = setTimeout(async () => {
          const box = document.getElementById('af-search-results');
          box.innerHTML = '<div class="af-spinner"></div>';
          const res = await req('POST', 'search', { word: w });
          const list = (res && res.data) || [];
          if (!list.length) {
            box.innerHTML = `<div style="text-align:center;color:#6B7280;padding:30px 0;">No results for "${esc(w)}"</div>`;
            return;
          }
          box.innerHTML = list
            .map((it) => {
              const scr = it.screen || 'product';
              const onclick =
                scr === 'company'
                  ? `AFApp.go('company',{id:${parseInt(it.id, 10)}})`
                  : scr === 'category'
                  ? `AFApp.go('category',{cid:${parseInt(it.id, 10)},title:'${esc(it.name)}'})`
                  : `AFApp.go('product',{productId:${parseInt(it.id, 10)},colorId:'0'})`;
              return `
                <div class="af-card" style="display:flex;align-items:center;gap:12px;padding:10px;cursor:pointer;" onclick="${onclick}">
                  <div style="width:48px;height:48px;border-radius:10px;background:#F8FAFC;border:1px solid #E5E7EB;overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
                    ${imgTag(it.image, it.name)}
                  </div>
                  <div style="flex:1;min-width:0;">
                    <div style="font-size:13px;font-weight:700;">${esc(it.name)}</div>
                    <div style="font-size:10.5px;color:#C81E1E;text-transform:uppercase;font-weight:700;">${esc(scr)}</div>
                  </div>
                </div>`;
            })
            .join('');
        }, 320);
      });
    },

    async renderCompany({ id, brandId = 0 }) {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-subbar">
          <button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button>
          <div style="flex:1;min-width:0;">
            <div id="cmp-hdr-title" style="font-size:14.5px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Factory Storefront</div>
            <div style="font-size:10.5px;color:#16A34A;font-weight:600;">Select a Brand &amp; Category &bull; Single Factory Order</div>
          </div>
          <button class="af-icon-btn" onclick="AFApp.go('cart')">${ICONS.cart}</button>
        </div>
        <div id="cmp-body"><div class="af-spinner"></div></div>
      `;

      const res = await req('GET', `brandscreen?cmpid=${id}`);
      const dt = (res && res.data) || {};
      const comp = dt.company || {};
      const brands = dt.brands || [];
      const cats = dt.categories || [];
      document.getElementById('cmp-hdr-title').textContent = comp.name || 'Factory Store';

      const body = document.getElementById('cmp-body');
      body.innerHTML = `
        <div style="padding:14px;">
          <div style="border-radius:16px;overflow:hidden;position:relative;height:164px;background:#1E293B;margin-bottom:14px;">
            ${imgTag(comp.photo, comp.name)}
            <div class="af-factory-overlay" style="padding:14px;">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <span style="background:#16A34A;color:#FFF;font-size:10px;font-weight:700;padding:4px 9px;border-radius:999px;">&#10004; FACTORY DIRECT</span>
                <span style="background:rgba(15,23,42,0.82);color:#FFF;font-size:10.5px;font-weight:700;padding:4px 10px;border-radius:999px;">MOV: ₹${esc(comp.minordervalue || 0)}</span>
              </div>
              <div style="color:#FFF;">
                <div style="font-size:17px;font-weight:800;">${esc(comp.name || '')}</div>
                <div style="font-size:11.5px;color:#E2E8F0;">${esc(comp.city || '')} &bull; ${brands.length} Brands &bull; ${cats.length} Categories</div>
              </div>
            </div>
          </div>

          ${
            brands.length
              ? `<div class="af-sec-hdr"><h3 class="af-sec-title"><span class="af-sec-accent"></span>Brands</h3><span class="af-pcs-badge">${brands.length} Brands</span></div>
                 <div class="af-hscroll" style="padding-left:0;padding-right:0;">
                   ${brands
                     .map(
                       (b) => `
                     <div onclick="AFApp.go('category',{cmpid:${id},bid:${parseInt(b.id, 10)},cid:${cats[0] ? parseInt(cats[0].id, 10) : 0},title:'${esc(b.name)}'})" style="flex:0 0 92px;background:#FFF;border:1.5px solid ${brandId == b.id ? '#EA580C' : '#E5E7EB'};border-radius:12px;padding:8px;text-align:center;cursor:pointer;">
                       <div style="height:48px;display:flex;align-items:center;justify-content:center;">${imgTag(b.image, b.name)}</div>
                       <div style="font-size:10.5px;font-weight:700;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(b.name)}</div>
                     </div>`
                     )
                     .join('')}
                 </div>`
              : ''
          }

          <div class="af-sec-hdr" style="margin-top:6px;"><h3 class="af-sec-title"><span class="af-sec-accent"></span>Company Categories</h3><span class="af-pcs-badge">${cats.length} Categories</span></div>
          <div class="af-grid2" style="padding:0;">
            ${cats
              .map(
                (c) => `
              <div class="af-card" style="padding:9px;margin:0;cursor:pointer;" onclick="AFApp.go('category',{cmpid:${id},cid:${parseInt(c.id, 10)},bid:${brandId || 0},title:'${esc(c.name)}',cmpName:'${esc(comp.name || '')}'})">
                <div style="height:105px;border-radius:10px;overflow:hidden;background:#F8FAFC;margin-bottom:8px;">
                  ${imgTag(c.image, c.name)}
                </div>
                <div style="font-size:12px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(c.name)}</div>
                <div style="font-size:10.5px;color:#16A34A;font-weight:600;margin-top:2px;">Explore SKUs &rarr;</div>
              </div>`
              )
              .join('')}
          </div>
        </div>
      `;
    },

    async renderCategory({ cmpid = 0, cid = 0, bid = 0, title = 'Products', cmpName = '' }) {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-subbar">
          <button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button>
          <div style="flex:1;min-width:0;">
            <div style="font-size:14.5px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(cmpName || title)}</div>
            <div style="font-size:10.5px;color:#16A34A;font-weight:600;">Verified Company Factory</div>
          </div>
          <button class="af-icon-btn" onclick="AFApp.go('cart')">${ICONS.cart}</button>
        </div>
        <div class="af-rail-wrap">
          <div class="af-rail-left" id="cat-rail"></div>
          <div class="af-rail-right" id="cat-prods"><div class="af-spinner"></div></div>
        </div>
      `;

      let railCats = [];
      if (cmpid > 0) {
        const bRes = await req('GET', `brandscreen?cmpid=${cmpid}`);
        railCats = (bRes && bRes.data && bRes.data.categories) || [];
      }
      const railEl = document.getElementById('cat-rail');
      if (railCats.length) {
        railEl.innerHTML = railCats
          .map(
            (c) => `
          <button class="af-rail-item ${parseInt(c.id, 10) === parseInt(cid, 10) ? 'active' : ''}" onclick="AFApp.go('category',{cmpid:${cmpid},cid:${parseInt(c.id, 10)},bid:${bid},title:'${esc(c.name)}',cmpName:'${esc(cmpName)}'},false)">
            ${imgTag(c.image, c.name)}
            <span>${esc(c.name)}</span>
          </button>`
          )
          .join('');
      } else {
        railEl.classList.add('hidden');
      }

      const pRes = await req('GET', `productlist?cmpid=${cmpid}&cid=${cid}&bid=${bid}`);
      const prods = (pRes && pRes.data && pRes.data.product) || [];
      const box = document.getElementById('cat-prods');
      box.innerHTML = `
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 10px 4px;">
          <span style="font-size:12px;font-weight:700;color:#475569;">Showing ${prods.length} Items</span>
          <span style="font-size:9.5px;font-weight:700;color:#16A34A;background:#F0FDF4;padding:3px 8px;border-radius:6px;">FACTORY RATES</span>
        </div>
        <div class="af-grid2">
          ${prods.map((p) => this.renderGridCard(p)).join('') || '<div style="grid-column:span 2;text-align:center;padding:30px;color:#6B7280;">No products found in this category.</div>'}
        </div>
      `;
    },

    async renderProductDetail({ productId, colorId = '0' }) {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-subbar">
          <button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button>
          <div style="flex:1;font-size:14.5px;font-weight:800;">Product Details</div>
          <button class="af-icon-btn" onclick="AFApp.go('cart')">${ICONS.cart}</button>
        </div>
        <div id="pd-body"><div class="af-spinner"></div></div>
      `;

      const res = await req('POST', 'productdetail', {
        productid: productId,
        colorid: colorId || '0',
        userid: State.user ? State.user.id : 0,
      });
      const dt = (res && res.data) || {};
      const attrs = dt.attributes || [];
      const allColors = dt.allcolors || [];
      const seller = dt.sellerdetail || {};
      const selAttr = attrs[0] || {};
      const title = stripColorSuffix(dt.name || 'Product', selAttr.color);
      const isWish = !!dt.wishlist || !!State.wishlistPidMap[productId];

      document.getElementById('pd-body').innerHTML = `
        <div style="padding:14px;">
          <div style="background:#FFF;border:1px solid #E5E7EB;border-radius:18px;padding:18px;height:250px;display:flex;align-items:center;justify-content:center;position:relative;margin-bottom:14px;">
            ${imgTag(dt.image, title)}
            <button class="af-wish-btn ${isWish ? 'saved' : ''}" style="top:12px;right:12px;width:36px;height:36px;" onclick="AFApp.onWishClick(${productId}, this)">${ICONS.heart(isWish)}</button>
          </div>

          <div class="af-card">
            ${seller.name ? `<div style="font-size:11px;font-weight:700;color:#EA580C;margin-bottom:4px;" onclick="AFApp.go('company',{id:${parseInt(seller.company_id || 0, 10)}})">${esc(seller.name)} &bull; ${esc(seller.city || '')} &rarr;</div>` : ''}
            <h1 style="margin:0 0 6px;font-size:17px;font-weight:800;line-height:1.3;">${esc(title)}</h1>
            ${dt.hsncode ? `<div style="font-size:11px;color:#6B7280;">HSN Code: ${esc(dt.hsncode)}</div>` : ''}
            <div style="display:flex;align-items:baseline;gap:8px;margin-top:10px;">
              <span style="font-size:22px;font-weight:800;color:#C81E1E;">${money(selAttr.price || 0)}</span>
              ${parseFloat(selAttr.oldprice || 0) > parseFloat(selAttr.price || 0) ? `<span style="font-size:13px;color:#9CA3AF;text-decoration:line-through;">${money(selAttr.oldprice)}</span>` : ''}
            </div>
          </div>

          ${
            allColors.length
              ? `<div class="af-card">
                  <div style="font-size:12.5px;font-weight:700;margin-bottom:10px;">Select Shade (${esc(selAttr.color || 'Available')})</div>
                  <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    ${allColors
                      .map(
                        (c) => `
                      <button onclick="AFApp.go('product',{productId:${productId},colorId:'${esc(c.id)}'},false)" style="display:flex;align-items:center;gap:6px;padding:6px 10px;border-radius:10px;background:#FFF;border:1.5px solid ${String(c.id) === String(colorId) ? '#C81E1E' : '#E5E7EB'};cursor:pointer;">
                        <span style="width:16px;height:16px;border-radius:4px;border:1px solid #9CA3AF;background:${esc(c.hexcode || '#FFF')};display:inline-block;"></span>
                        <span style="font-size:11px;font-weight:600;">${esc(c.name)}</span>
                      </button>`
                      )
                      .join('')}
                  </div>
                </div>`
              : ''
          }

          <div class="af-card">
            <div style="font-size:12.5px;font-weight:700;margin-bottom:10px;">Pack Sizes &amp; Pieces</div>
            ${attrs
              .map((a) => {
                const aid = parseInt(a.attributeid || 0, 10);
                const pcs = parseInt(a.quantity || 1, 10);
                const inC = State.cartMap[aid];
                const qty = inC ? inC.qty : 0;
                return `
                  <div class="af-pack-row ${qty > 0 ? 'in-cart' : ''}">
                    <div>
                      <div style="display:flex;align-items:center;gap:6px;">
                        <strong style="font-size:13px;">${esc(a.boxpacking || 'Pack')}</strong>
                        <span class="af-pcs-badge">${pcs} ${pcs === 1 ? 'Pc' : 'Pcs'} / Pack</span>
                      </div>
                      <div style="font-size:13.5px;font-weight:800;color:#C81E1E;margin-top:2px;">${money(a.price)}</div>
                    </div>
                    <button class="af-add-btn" onclick="AFApp.addDirectFromDetail(${productId}, '${esc(colorId)}', ${aid}, ${inC ? inC.cartAttrId : 0}, ${qty})">
                      ${qty > 0 ? `In Cart (${qty}) +` : 'ADD +'}
                    </button>
                  </div>`;
              })
              .join('')}
          </div>

          ${
            dt.description
              ? `<div class="af-card">
                  <div style="font-size:12.5px;font-weight:700;margin-bottom:6px;">Description</div>
                  <div style="font-size:12px;color:#4B5563;line-height:1.55;">${dt.description}</div>
                </div>`
              : ''
          }
        </div>
      `;
    },

    async addDirectFromDetail(productId, colorId, attrId, cartAttrId, curQty) {
      if (!State.user || !State.user.id) return this.go('login');
      if (curQty > 0 && cartAttrId > 0) {
        await req('POST', 'increasecartqty', { cartattributeid: cartAttrId, qty: curQty + 1 });
        await refreshCart(true);
        toast('Quantity updated!');
        return this.renderProductDetail({ productId, colorId });
      }
      const res = await req('POST', 'addtocart', {
        productid: productId,
        userid: State.user.id,
        attributes: [{ id: attrId, qty: 1 }],
      });
      if (res && res.code === 409 && res.conflict) {
        openModal(`
          <h3 style="margin:0 0 8px;font-size:16px;font-weight:800;">Replace Cart Items?</h3>
          <p style="margin:0 0 16px;font-size:13px;color:#4B5563;">${esc(res.msg)}</p>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
            <button class="af-btn af-btn-outline" onclick="AFApi.closeModal()">Cancel</button>
            <button class="af-btn af-btn-red" onclick="AFApi.closeModal();AFApi.req('POST','addtocart',{productid:${productId},userid:${State.user.id},replace_cart:true,attributes:[{id:${attrId},qty:1}]}).then(async()=>{await AFApi.refreshCart(true);AFApi.toast('Added to Cart');AFApp.renderProductDetail({productId:${productId},colorId:'${esc(colorId)}'});})">Replace &amp; Add</button>
          </div>
        `);
        return;
      }
      if (res && res.status) {
        await refreshCart(true);
        toast('Added to Cart!');
        this.renderProductDetail({ productId, colorId });
      } else toast((res && res.msg) || 'Failed to add to cart');
    },

    openLocationPrompt() {
      const cur = getSavedLocation() || '';
      openModal(`
        <h3 style="margin:0 0 8px;font-size:16px;font-weight:800;">Delivery City / Site</h3>
        <div class="af-field">
          <label>Enter City &amp; Pincode</label>
          <input class="af-input" id="loc-inp" value="${esc(cur)}" placeholder="e.g. Indore, 452001">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <button class="af-btn af-btn-outline" onclick="AFApi.closeModal()">Cancel</button>
          <button class="af-btn af-btn-red" onclick="AFApi.saveLocation(document.getElementById('loc-inp').value.trim());AFApi.closeModal();AFApp.renderHome();">Save Location</button>
        </div>
      `);
    },
  };

  window.AFApp = AFApp;
})();
