(function () {
  const {
    BOOT, State, saveUser, esc, imgTag, stripColorSuffix, formatPackPcs,
    money, cleanTenPhone, toast, openSheet, closeSheet, openModal, closeModal,
    req, refreshCart, refreshWishlist, submitPayuForm, ICONS,
  } = window.AFApi;

  const AFAppAccount = {
    renderRoute(name, params) {
      if (name === 'wishlist') { this.renderWishlist(); return true; }
      if (name === 'cart') { this.renderCart(); return true; }
      if (name === 'checkout') { this.renderCheckout(); return true; }
      if (name === 'payment-result') { this.renderPaymentResult(params); return true; }
      if (name === 'profile') { this.renderProfile(); return true; }
      if (name === 'edit-profile') { this.renderEditProfile(); return true; }
      if (name === 'orders') { this.renderOrders(); return true; }
      if (name === 'order-detail') { this.renderOrderDetail(params); return true; }
      if (name === 'addresses') { this.renderAddresses(); return true; }
      if (name === 'notifications') { this.renderNotifications(); return true; }
      if (name === 'support') { this.renderSupport(); return true; }
      return false;
    },

    // =========================================================
    // 1. WISHLIST TAB
    // =========================================================
    async renderWishlist() {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-topbar"><div style="font-size:16px;font-weight:800;">My Wishlist</div></div>
        <div id="af-wish-body"><div class="af-spinner"></div></div>
      `;
      await refreshWishlist();
      const box = document.getElementById('af-wish-body');
      if (!box) return;
      if (!State.wishlist.length) {
        box.innerHTML = `
          <div style="text-align:center;padding:56px 24px;">
            <div style="font-size:15px;font-weight:700;margin-bottom:6px;">Your wishlist is empty</div>
            <div style="font-size:12px;color:#6B7280;margin-bottom:16px;">Save paints, distempers or enamels to compare pack sizes and prices.</div>
            <button class="af-btn af-btn-red" style="width:auto;padding:0 22px;" onclick="AFApp.go('home')">Browse Factories</button>
          </div>`;
        return;
      }
      box.innerHTML = `<div class="af-grid2" style="padding-top:12px;">${State.wishlist
        .map((w) => {
          const attrs = w.attribute || [];
          const a0 = attrs[0] || {};
          const pid = parseInt(w.productid || w.product_id || 0, 10);
          const wid = parseInt(w.id || 0, 10);
          const title = stripColorSuffix(w.name, a0.color_name);
          const packLabel = formatPackPcs(a0.pack_size || '', a0.pack_pcs);
          const pKey = window.AFApp.storePayload({
            productId: pid,
            colorId: String(a0.color || '0'),
            name: title,
            image: w.image || '',
            company: w.company || '',
            price: a0.price || 0,
            oldprice: a0.oldprice || 0,
            attributeId: parseInt(a0.id || 0, 10),
            packSize: a0.pack_size || '',
            packPcs: a0.pack_pcs || null,
          });
          return `
            <div class="af-pcard">
              <div>
                <div class="af-pcard-imgbox" onclick="AFApp.go('product',{productId:${pid},colorId:'${esc(a0.color || '0')}'})">
                  ${imgTag(w.image, title)}
                  <button class="af-wish-btn saved" onclick="event.stopPropagation();AFAppAccount.removeWish(${wid})">&times;</button>
                </div>
                <div class="af-pcard-co">${esc(w.company || w.brand || '')}</div>
                <div class="af-pcard-name">${esc(title)}</div>
              </div>
              <div>
                ${packLabel ? `<span class="af-pack-chip">${esc(packLabel)}</span>` : ''}
                <div class="af-price-row">
                  <span class="af-price">${money(a0.price || 0)}</span>
                  <button class="af-add-btn" onclick="AFApp.openSizeSheetByKey('${pKey}')">ADD +</button>
                </div>
              </div>
            </div>`;
        })
        .join('')}</div>`;
    },

    async removeWish(wid) {
      await req('POST', 'deletewishlist', { userid: State.user.id, wishlistid: wid });
      toast('Removed from wishlist');
      this.renderWishlist();
    },

    // =========================================================
    // 2. CART, COUPONS & PAYU CHECKOUT
    // =========================================================
    async renderCart() {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-topbar" style="display:flex;align-items:center;justify-content:space-between;">
          <div style="font-size:16px;font-weight:800;">Factory Cart</div>
          <button id="empty-cart-btn" class="hidden" onclick="AFAppAccount.clearCart()" style="border:0;background:#FEF2F2;color:#DC2626;font-size:11px;font-weight:700;padding:5px 10px;border-radius:8px;cursor:pointer;">Clear Cart</button>
        </div>
        <div id="af-cart-body" style="padding:12px 14px;"><div class="af-spinner"></div></div>
      `;
      await refreshCart(false);
      const box = document.getElementById('af-cart-body');
      const cart = State.cart || {};
      const items = cart.data || [];
      if (!box) return;
      if (!items.length) {
        box.innerHTML = `
          <div style="text-align:center;padding:56px 20px;">
            <div style="font-size:15.5px;font-weight:700;margin-bottom:6px;">Your cart is empty</div>
            <div style="font-size:12px;color:#6B7280;margin-bottom:18px;">Add paints or supplies from a factory to start your bulk order.</div>
            <button class="af-btn af-btn-red" style="width:auto;padding:0 24px;" onclick="AFApp.go('home')">Shop Factories</button>
          </div>`;
        return;
      }

      document.getElementById('empty-cart-btn').classList.remove('hidden');
      const netPayable = parseFloat(cart.totalamount || 0);
      const mov = parseFloat(cart.cmpminordervalue || 0);
      const movOk = mov <= 0 || netPayable >= mov;

      box.innerHTML = `
        <div class="af-card" style="background:${movOk ? '#F0FDF4' : '#FFF7ED'};border-color:${movOk ? '#BBF7D0' : '#FED7AA'};padding:11px 13px;">
          <div style="font-size:12.5px;font-weight:800;color:#111827;">${esc(cart.company_name || 'Verified Factory')}</div>
          <div style="font-size:11px;color:${movOk ? '#15803D' : '#C2410C'};margin-top:2px;font-weight:600;">
            ${movOk ? `&#10004; Minimum Order Value met (MOV ₹${mov.toFixed(0)})` : `Add ${money(mov - netPayable)} more to meet factory MOV (₹${mov.toFixed(0)})`}
          </div>
        </div>

        ${items
          .map((p) => {
            return (p.attribute || [])
              .map((a) => {
                const aid = parseInt(a.id || 0, 10);
                const qty = parseInt(a.qty || 1, 10);
                const pack = formatPackPcs(a.boxpacking || 'Pack', a.pack_pcs);
                return `
                  <div class="af-card" style="display:flex;gap:11px;padding:11px;">
                    <div style="width:64px;height:64px;border:1px solid #E5E7EB;border-radius:10px;padding:4px;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
                      ${imgTag(p.productimage, p.productname)}
                    </div>
                    <div style="flex:1;min-width:0;">
                      <div style="display:flex;justify-content:space-between;gap:6px;">
                        <strong style="font-size:12.5px;line-height:1.25;">${esc(stripColorSuffix(p.productname, a.color))}</strong>
                        <button onclick="AFAppAccount.removeCartAttr(${aid})" style="border:0;background:transparent;color:#9CA3AF;font-size:16px;cursor:pointer;line-height:1;">&times;</button>
                      </div>
                      <div style="font-size:11px;color:#6B7280;margin:2px 0 4px;">Shade: ${esc(a.color || 'Standard')}</div>
                      <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                        <span class="af-pack-chip">${esc(pack)}</span>
                        <div class="af-stepper">
                          <button onclick="AFAppAccount.changeQty(${aid}, ${qty - 1})">&minus;</button>
                          <span>${qty}</span>
                          <button onclick="AFAppAccount.changeQty(${aid}, ${qty + 1})">+</button>
                        </div>
                      </div>
                      <div style="display:flex;justify-content:space-between;font-size:11.5px;margin-top:6px;">
                        <span style="color:#6B7280;">Unit ${money(a.unitprice)} + Tax ${esc(a.tax || 0)}%</span>
                        <strong>${money((parseFloat(a.totalprice || 0) + parseFloat(a.taxamount || 0)))}</strong>
                      </div>
                    </div>
                  </div>`;
              })
              .join('');
          })
          .join('')}

        <div class="af-card" onclick="AFAppAccount.openCouponsSheet()" style="display:flex;align-items:center;justify-content:space-between;cursor:pointer;">
          <div>
            <div style="font-size:13px;font-weight:700;">Apply Factory / Platform Coupon</div>
            <div style="font-size:11px;color:#16A34A;font-weight:600;">${parseFloat(cart.couponbyadmin || 0) > 0 ? `Saved ${money(cart.couponbyadmin)}` : 'Tap to view available coupons'}</div>
          </div>
          <span style="font-weight:700;color:#C81E1E;">View &rarr;</span>
        </div>

        <div class="af-card">
          <div style="font-size:13px;font-weight:800;margin-bottom:8px;">Bill Summary</div>
          <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;"><span>Items Subtotal</span><span>${money(cart.grandtotal || 0)}</span></div>
          <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;"><span>GST &amp; Taxes</span><span>${money(cart.tax || 0)}</span></div>
          ${parseFloat(cart.couponbyadmin || 0) > 0 ? `<div style="display:flex;justify-content:space-between;font-size:12px;color:#16A34A;margin-bottom:4px;"><span>Coupon Discount</span><span>-${money(cart.couponbyadmin)}</span></div>` : ''}
          <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:800;border-top:1px dashed #E5E7EB;padding-top:8px;margin-top:6px;">
            <span>Total Payable</span><span style="color:#C81E1E;">${money(cart.totalamount || 0)}</span>
          </div>
        </div>

        <button class="af-btn af-btn-red" onclick="AFApp.go('checkout')" ${movOk ? '' : 'style="opacity:.88"'}>
          Proceed to Checkout &rarr;
        </button>
      `;
    },

    async changeQty(aid, newQty) {
      await req('POST', 'increasecartqty', { cartattributeid: aid, qty: Math.max(0, newQty) });
      this.renderCart();
    },

    async removeCartAttr(aid) {
      await req('POST', 'deletecartattribute', { cartattributeid: aid });
      toast('Item removed');
      this.renderCart();
    },

    async clearCart() {
      await req('POST', 'emptycart', { customer_id: State.user.id });
      toast('Cart cleared');
      this.renderCart();
    },

    async openCouponsSheet() {
      openSheet('<div class="af-spinner"></div>');
      const [sRes, aRes] = await Promise.all([
        req('POST', 'couponlist', { userid: State.user.id, couponof: 'seller' }),
        req('POST', 'couponlist', { userid: State.user.id, couponof: 'admin' }),
      ]);
      const all = [...((sRes && sRes.data) || []), ...((aRes && aRes.data) || [])];
      if (!all.length) {
        return openSheet('<div style="padding:20px;text-align:center;">No active coupons for items in cart right now.<br><br><button class="af-btn af-btn-dark" onclick="AFApi.closeSheet()">Close</button></div>');
      }
      openSheet(`
        <h3 style="margin:0 0 12px;font-size:15.5px;font-weight:800;">Available Coupons</h3>
        ${all
          .map(
            (c) => `
          <div class="af-card" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
            <div>
              <strong style="color:#C81E1E;">${esc(c.code)}</strong>
              <div style="font-size:12px;font-weight:600;">${esc(c.title || c.name)}</div>
              <div style="font-size:11px;color:#6B7280;">${esc(c.type === 'percentage' ? c.price + '% OFF' : '₹' + c.price + ' OFF')}</div>
            </div>
            <button class="af-add-btn" onclick="AFAppAccount.applyCoupon(${parseInt(c.id, 10)})">Apply</button>
          </div>`
          )
          .join('')}
      `);
    },

    async applyCoupon(couponId) {
      const res = await req('POST', 'applycoupon', { userid: State.user.id, couponid: couponId });
      closeSheet();
      toast((res && res.msg) || 'Coupon applied!');
      this.renderCart();
    },

    async renderCheckout() {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-subbar">
          <button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button>
          <div style="font-size:15px;font-weight:800;">Checkout &amp; PayU Payment</div>
        </div>
        <div id="af-chk-body" style="padding:14px;"><div class="af-spinner"></div></div>
      `;

      const [addrRes] = await Promise.all([
        req('POST', 'address', { customer_id: State.user.id }),
        refreshCart(true),
      ]);
      State.addresses = (addrRes && addrRes.data) || [];
      if (!State.selectedAddressId && State.addresses.length) {
        State.selectedAddressId = parseInt(State.addresses[0].id, 10);
      }

      const cart = State.cart || {};
      const box = document.getElementById('af-chk-body');
      box.innerHTML = `
        <div class="af-card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <strong style="font-size:13.5px;">Delivery / Transport Address</strong>
            <button onclick="AFAppAccount.openAddressFormModal(() => AFAppAccount.renderCheckout())" style="border:0;background:#FEF2F2;color:#C81E1E;font-size:11.5px;font-weight:700;padding:5px 10px;border-radius:8px;cursor:pointer;">+ Add New</button>
          </div>
          ${
            State.addresses.length
              ? State.addresses
                  .map(
                    (ad) => `
                  <label style="display:flex;gap:10px;padding:10px;border-radius:11px;border:1.5px solid ${State.selectedAddressId == ad.id ? '#C81E1E' : '#E5E7EB'};margin-bottom:8px;cursor:pointer;">
                    <input type="radio" name="chk_addr" value="${parseInt(ad.id, 10)}" ${State.selectedAddressId == ad.id ? 'checked' : ''} onchange="AFAppAccount.selectCheckoutAddress(${parseInt(ad.id, 10)})">
                    <div style="font-size:12px;">
                      <strong>${esc(ad.name || ad.identityname || 'Site Address')}</strong>
                      <div style="color:#4B5563;">${esc([ad.landmark1, ad.landmark2, ad.city, ad.state, ad.pincode].filter(Boolean).join(', '))}</div>
                      <div style="color:#6B7280;">Ph: ${esc(ad.phoneno || '')}</div>
                    </div>
                  </label>`
                  )
                  .join('')
              : '<div style="font-size:12px;color:#DC2626;font-weight:600;">Please add a delivery address to proceed.</div>'
          }
        </div>

        <div class="af-card">
          <strong style="font-size:13.5px;display:block;margin-bottom:8px;">Order &amp; GST Summary</strong>
          <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;"><span>Factory</span><strong>${esc(cart.company_name || '')}</strong></div>
          <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;"><span>Subtotal</span><span>${money(cart.grandtotal || 0)}</span></div>
          ${parseFloat(cart.cgst || 0) > 0 ? `<div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;"><span>CGST + SGST</span><span>${money(parseFloat(cart.cgst) + parseFloat(cart.sgst || 0))}</span></div>` : `<div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;"><span>IGST / Tax</span><span>${money(cart.igst || cart.tax || 0)}</span></div>`}
          <div style="display:flex;justify-content:space-between;font-size:16px;font-weight:800;border-top:1px dashed #E5E7EB;padding-top:8px;margin-top:6px;">
            <span>Total Amount</span><span style="color:#C81E1E;">${money(cart.totalamount || 0)}</span>
          </div>
        </div>

        <button class="af-btn af-btn-red" id="payu-checkout-btn" onclick="AFAppAccount.startPayuPayment()">
          Pay Securely with PayU (${money(cart.totalamount || 0)})
        </button>
        <div style="text-align:center;font-size:10.5px;color:#6B7280;margin-top:8px;">Supports UPI, Cards, NetBanking &amp; Wallets via PayU Hosted Checkout</div>
      `;
    },

    async selectCheckoutAddress(addrId) {
      State.selectedAddressId = addrId;
      await req('POST', 'updatecartaddress', { userid: State.user.id, addressid: addrId });
    },

    async startPayuPayment(explicitPhone) {
      if (!State.selectedAddressId) return toast('Please add/select a delivery address first.');
      const btn = document.getElementById('payu-checkout-btn');
      if (btn) { btn.disabled = true; btn.textContent = 'Checking availability...'; }

      try {
        const avail = await req('POST', 'checkavailability', { userid: State.user.id, addressid: State.selectedAddressId });
        if (avail && avail.status === false) {
          toast(avail.msg || 'Delivery is restricted in this city.');
          if (btn) { btn.disabled = false; btn.textContent = 'Pay Securely with PayU'; }
          return;
        }

        const selAddr = State.addresses.find((a) => parseInt(a.id, 10) === parseInt(State.selectedAddressId, 10)) || {};
        let phone = cleanTenPhone(explicitPhone) || cleanTenPhone(selAddr.phoneno) || cleanTenPhone(State.user.mobile) || cleanTenPhone(State.user.whatsappno);
        if (phone.length !== 10) {
          if (btn) { btn.disabled = false; btn.textContent = 'Pay Securely with PayU'; }
          openModal(`
            <h3 style="margin:0 0 8px;font-size:16px;font-weight:800;">Mobile Number Required</h3>
            <p style="margin:0 0 12px;font-size:12px;color:#4B5563;">Enter a 10-digit mobile number for PayU payment confirmation:</p>
            <input class="af-input" id="payu-mob-inp" type="tel" maxlength="10" placeholder="98XXXXXXXX" style="margin-bottom:12px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
              <button class="af-btn af-btn-outline" onclick="AFApi.closeModal()">Cancel</button>
              <button class="af-btn af-btn-red" onclick="const p=AFApi.cleanTenPhone(document.getElementById('payu-mob-inp').value);if(p.length===10){AFApi.closeModal();AFAppAccount.startPayuPayment(p);}else{AFApi.toast('Enter 10 digits');}">Continue</button>
            </div>
          `);
          return;
        }

        if (btn) btn.textContent = 'Launching PayU Checkout...';
        const orderRes = await req('POST', 'order', {
          userid: State.user.id,
          addressid: State.selectedAddressId,
        });
        if (!orderRes || !orderRes.status || !orderRes.hash) {
          toast((orderRes && orderRes.msg) || 'Unable to initiate PayU order.');
          if (btn) { btn.disabled = false; btn.textContent = 'Pay Securely with PayU'; }
          return;
        }
        submitPayuForm(orderRes, phone);
      } catch (_) {
        toast('Checkout failed. Please retry.');
        if (btn) { btn.disabled = false; btn.textContent = 'Pay Securely with PayU'; }
      }
    },

    renderPaymentResult({ success, orderNo, msg }) {
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div style="padding:48px 20px;text-align:center;">
          <div style="width:72px;height:72px;border-radius:50%;background:${success ? '#DCFCE7' : '#FEE2E2'};color:${success ? '#16A34A' : '#DC2626'};margin:0 auto 16px;display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:800;">
            ${success ? '&#10004;' : '&times;'}
          </div>
          <h2 style="margin:0 0 8px;font-size:21px;font-weight:800;">${success ? 'Order Confirmed!' : 'Payment Not Completed'}</h2>
          ${orderNo ? `<div style="font-size:13px;font-weight:700;color:#475569;margin-bottom:6px;">Order #${esc(orderNo)}</div>` : ''}
          <p style="font-size:13px;color:#6B7280;margin:0 0 24px;">
            ${success ? 'Thank you! Your PayU payment is verified and WhatsApp/Email confirmation is on its way.' : esc(msg || 'Your cart items remain saved so you can retry payment anytime.')}
          </p>
          <div style="display:flex;flex-direction:column;gap:10px;max-width:300px;margin:0 auto;">
            ${success ? `<button class="af-btn af-btn-red" onclick="AFApp.go('orders')">View My Orders</button>` : `<button class="af-btn af-btn-red" onclick="AFApp.go('checkout')">Retry Payment</button>`}
            <button class="af-btn af-btn-outline" onclick="AFApp.go('home')">Back to Home</button>
          </div>
        </div>
      `;
    },

    // =========================================================
    // 3. PROFILE, GST, ORDERS, ADDRESSES, SUPPORT
    // =========================================================
    renderProfile() {
      const main = document.getElementById('af-main');
      const u = State.user || {};
      const menu = [
        { title: 'My Orders & GST Invoices', sub: 'Track dispatch status & download invoices', go: "AFApp.go('orders')" },
        { title: 'Edit Profile & GSTIN', sub: u.gstorpan ? `GSTIN: ${u.gstorpan}` : 'Verify GST & update WhatsApp', go: "AFApp.go('edit-profile')" },
        { title: 'Saved Site Addresses', sub: 'Manage delivery & transport locations', go: "AFApp.go('addresses')" },
        { title: 'Notifications', sub: `${State.unreadNotifs} unread updates`, go: "AFApp.go('notifications')" },
        { title: 'Help, FAQs & WhatsApp Support', sub: 'Instant support, policies & feedback', go: "AFApp.go('support')" },
      ];
      main.innerHTML = `
        <div class="af-topbar"><div style="font-size:16px;font-weight:800;">Account</div></div>
        <div style="padding:14px;">
          <div class="af-card" style="background:linear-gradient(135deg,#0F172A,#3B0D0C);color:#FFF;">
            <div style="font-size:18px;font-weight:800;">${esc(u.name || 'Buyer Account')}</div>
            <div style="font-size:12px;color:#CBD5E1;margin-top:2px;">${esc(u.email || '')} &bull; ${esc(u.mobile || '')}</div>
            ${u.gstorpan ? `<div style="display:inline-block;margin-top:8px;background:rgba(255,255,255,0.14);padding:3px 9px;border-radius:6px;font-size:11px;font-weight:700;">GSTIN: ${esc(u.gstorpan)}</div>` : ''}
          </div>
          ${menu
            .map(
              (m) => `
            <div class="af-card" onclick="${m.go}" style="display:flex;align-items:center;justify-content:space-between;cursor:pointer;padding:13px 15px;">
              <div>
                <div style="font-size:13.5px;font-weight:700;">${esc(m.title)}</div>
                <div style="font-size:11px;color:#6B7280;">${esc(m.sub)}</div>
              </div>
              <span style="font-weight:700;color:#9CA3AF;">&rsaquo;</span>
            </div>`
            )
            .join('')}
          <button class="af-btn af-btn-outline" style="color:#DC2626;border-color:#FECACA;margin-top:8px;" onclick="AFApi.saveUser(null);AFApi.toast('Signed out');AFApp.go('login',{},false);">
            Sign Out
          </button>
        </div>
      `;
    },

    renderEditProfile() {
      const u = State.user || {};
      const main = document.getElementById('af-main');
      main.innerHTML = `
        <div class="af-subbar"><button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button><div style="font-size:15px;font-weight:800;">Edit Profile &amp; Verify GST</div></div>
        <div style="padding:14px;">
          <div class="af-card">
            <div class="af-field"><label>Name</label><input class="af-input" id="ep-name" value="${esc(u.name || '')}"></div>
            <div class="af-field"><label>Email</label><input class="af-input" id="ep-email" value="${esc(u.email || '')}"></div>
            <div class="af-field"><label>Mobile</label><input class="af-input" id="ep-mob" value="${esc(u.mobile || '')}"></div>
            <div class="af-field"><label>WhatsApp Number</label><input class="af-input" id="ep-wa" value="${esc(u.whatsappno || u.mobile || '')}"></div>
            <div class="af-field"><label>City / Location</label><input class="af-input" id="ep-loc" value="${esc(u.location || '')}"></div>
            <div class="af-field">
              <label>GSTIN / PAN</label>
              <div style="display:flex;gap:8px;">
                <input class="af-input" id="ep-gst" style="text-transform:uppercase;" value="${esc(u.gstorpan || '')}" placeholder="15-Digit GST">
                <button type="button" id="ep-gst-btn" class="af-btn af-btn-dark" style="width:auto;padding:0 14px;font-size:12px;">Verify</button>
              </div>
              <small id="ep-gst-msg" style="font-size:11px;display:block;margin-top:4px;"></small>
            </div>
            <button class="af-btn af-btn-red" onclick="AFAppAccount.saveProfile()">Save Profile</button>
          </div>
        </div>
      `;
      document.getElementById('ep-gst-btn').addEventListener('click', async () => {
        const gst = document.getElementById('ep-gst').value.trim().toUpperCase();
        const r = await req('POST', 'gstverification', { gst });
        const m = document.getElementById('ep-gst-msg');
        if (r && r.status) { m.style.color = '#16A34A'; m.textContent = 'GST Verified!'; }
        else { m.style.color = '#DC2626'; m.textContent = (r && r.msg) || 'Verification failed'; }
      });
    },

    async saveProfile() {
      const res = await req('POST', 'updateprofile/' + State.user.id, {
        name: document.getElementById('ep-name').value.trim(),
        email: document.getElementById('ep-email').value.trim(),
        mobile: cleanTenPhone(document.getElementById('ep-mob').value),
        whatsappno: cleanTenPhone(document.getElementById('ep-wa').value),
        location: document.getElementById('ep-loc').value.trim(),
        gstorpan: document.getElementById('ep-gst').value.trim().toUpperCase(),
      });
      if (res && res.status && res.data) {
        saveUser(res.data);
        toast('Profile updated!');
        AFApp.back();
      } else toast((res && res.msg) || 'Could not update profile');
    },

    async renderOrders() {
      const main = document.getElementById('af-main');
      main.innerHTML = `<div class="af-subbar"><button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button><div style="font-size:15px;font-weight:800;">My Orders</div></div><div id="ord-list" style="padding:14px;"><div class="af-spinner"></div></div>`;
      const res = await req('POST', 'orderhistory', { userid: State.user.id });
      const list = (res && res.data) || [];
      const box = document.getElementById('ord-list');
      if (!list.length) {
        box.innerHTML = '<div style="text-align:center;padding:40px;color:#6B7280;">No paid orders yet.</div>';
        return;
      }
      box.innerHTML = list
        .map(
          (o) => `
          <div class="af-card" onclick="AFApp.go('order-detail',{orderno:'${esc(o.orderno)}'})" style="cursor:pointer;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <strong style="font-size:13.5px;">Order #${esc(o.orderno)}</strong>
              <span style="font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:6px;background:#F0FDF4;color:#16A34A;">${esc(o.payment_status || 'Paid')}</span>
            </div>
            <div style="font-size:12px;color:#4B5563;margin-top:4px;">${esc(o.company_name || o.companyname || 'Factory Order')}</div>
            <div style="display:flex;justify-content:space-between;margin-top:8px;font-size:13px;">
              <span style="color:#6B7280;">${esc((o.created_at || '').slice(0, 10))}</span>
              <strong style="color:#C81E1E;">${money(o.totalamount || o.netamount || 0)}</strong>
            </div>
          </div>`
        )
        .join('');
    },

    async renderOrderDetail({ orderno }) {
      const main = document.getElementById('af-main');
      main.innerHTML = `<div class="af-subbar"><button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button><div style="font-size:15px;font-weight:800;">Order #${esc(orderno)}</div></div><div id="od-body" style="padding:14px;"><div class="af-spinner"></div></div>`;
      const res = await req('POST', 'orderdetail', { orderno });
      const o = (res && res.data) || {};
      const items = o.orderdetail || [];
      document.getElementById('od-body').innerHTML = `
        <div class="af-card">
          <div style="font-size:13px;font-weight:700;">Payment: ${esc(o.payment_status || 'Paid')}</div>
          <div style="font-size:15px;font-weight:800;color:#C81E1E;margin-top:4px;">Total: ${money(o.totalamount || 0)}</div>
          <a href="${esc(BOOT.baseUrl)}/invoice/order/${esc(orderno)}" target="_blank" rel="noopener" class="af-btn af-btn-dark" style="margin-top:12px;text-decoration:none;height:40px;font-size:13px;">Download / View GST Invoice</a>
        </div>
        ${items
          .map(
            (it) => `
          <div class="af-card">
            <strong style="font-size:13px;">${esc(it.productname)}</strong>
            <div style="font-size:11px;color:#6B7280;">${esc(it.brdcmpcat || '')}</div>
            ${(it.attribute || [])
              .map((a) => `<div style="font-size:12px;margin-top:5px;">${esc(a.boxpacking)} (${esc(a.color)}) &times; ${esc(a.qty)} &mdash; <strong>${money(a.totalprice)}</strong></div>`)
              .join('')}
          </div>`
          )
          .join('')}
      `;
    },

    async renderAddresses() {
      const main = document.getElementById('af-main');
      main.innerHTML = `<div class="af-subbar"><button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button><div style="flex:1;font-size:15px;font-weight:800;">Saved Addresses</div><button onclick="AFAppAccount.openAddressFormModal(() => AFAppAccount.renderAddresses())" style="border:0;background:#C81E1E;color:#FFF;padding:6px 11px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;">+ Add</button></div><div id="addr-list" style="padding:14px;"><div class="af-spinner"></div></div>`;
      const res = await req('POST', 'address', { customer_id: State.user.id });
      const list = (res && res.data) || [];
      document.getElementById('addr-list').innerHTML = list.length
        ? list
            .map(
              (a) => `
            <div class="af-card">
              <div style="display:flex;justify-content:space-between;">
                <strong>${esc(a.name || a.identityname || 'Address')}</strong>
                <button onclick="AFAppAccount.delAddr(${parseInt(a.id, 10)})" style="border:0;background:transparent;color:#DC2626;font-size:12px;font-weight:700;cursor:pointer;">Delete</button>
              </div>
              <div style="font-size:12px;color:#4B5563;margin-top:4px;">${esc([a.landmark1, a.landmark2, a.city, a.state, a.pincode].filter(Boolean).join(', '))}</div>
              <div style="font-size:11.5px;color:#6B7280;margin-top:3px;">Ph: ${esc(a.phoneno || '')}</div>
            </div>`
            )
            .join('')
        : '<div style="text-align:center;padding:30px;color:#6B7280;">No saved addresses yet.</div>';
    },

    async delAddr(id) {
      await req('DELETE', 'address/' + id);
      toast('Address deleted');
      this.renderAddresses();
    },

    async openAddressFormModal(onSaved) {
      openModal(`
        <h3 style="margin:0 0 10px;font-size:16px;font-weight:800;">Add Delivery Address</h3>
        <div class="af-field"><label>Contact / Shop Name *</label><input class="af-input" id="ad-name" value="${esc(State.user ? State.user.name : '')}"></div>
        <div class="af-field"><label>Street / Transport Name *</label><input class="af-input" id="ad-l1" placeholder="Building, Plot, Market"></div>
        <div class="af-field"><label>State *</label><select class="af-select" id="ad-state"><option value="">Loading states...</option></select></div>
        <div class="af-field"><label>City *</label><select class="af-select" id="ad-city"><option value="">Select state first</option></select></div>
        <div class="af-field"><label>Pincode *</label><input class="af-input" id="ad-pin" type="tel" maxlength="6" placeholder="Pincode"></div>
        <div class="af-field"><label>Phone Number *</label><input class="af-input" id="ad-ph" type="tel" maxlength="10" value="${esc(cleanTenPhone(State.user ? State.user.mobile : ''))}"></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <button class="af-btn af-btn-outline" onclick="AFApi.closeModal()">Cancel</button>
          <button class="af-btn af-btn-red" id="save-new-addr">Save Address</button>
        </div>
      `);
      const stRes = await req('GET', 'statecitypincode?listof=state');
      const states = (stRes && stRes.data) || [];
      const stEl = document.getElementById('ad-state');
      stEl.innerHTML = '<option value="">Select State</option>' + states.map((s) => `<option value="${esc(s)}">${esc(s)}</option>`).join('');
      stEl.addEventListener('change', async () => {
        const cRes = await req('GET', 'statecitypincode?listof=city&name=' + encodeURIComponent(stEl.value));
        const cities = (cRes && cRes.data) || [];
        document.getElementById('ad-city').innerHTML = '<option value="">Select City</option>' + cities.map((c) => `<option value="${esc(c)}">${esc(c)}</option>`).join('');
      });
      document.getElementById('save-new-addr').addEventListener('click', async () => {
        const res = await req('POST', 'addaddress', {
          customer_id: State.user.id,
          name: document.getElementById('ad-name').value.trim(),
          landmark1: document.getElementById('ad-l1').value.trim(),
          landmark2: '',
          state: stEl.value,
          city: document.getElementById('ad-city').value,
          pincode: document.getElementById('ad-pin').value.trim(),
          phoneno: cleanTenPhone(document.getElementById('ad-ph').value),
          type: 'transport',
        });
        if (res && res.status) {
          closeModal();
          toast('Address saved!');
          if (res.data && res.data.id) State.selectedAddressId = parseInt(res.data.id, 10);
          if (typeof onSaved === 'function') onSaved();
        } else toast((res && res.msg) || 'Unable to save address');
      });
    },

    async renderNotifications() {
      const main = document.getElementById('af-main');
      main.innerHTML = `<div class="af-subbar"><button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button><div style="font-size:15px;font-weight:800;">Notifications</div></div><div id="notif-list" style="padding:14px;"><div class="af-spinner"></div></div>`;
      const res = await req('POST', 'notification', { userid: State.user.id });
      const list = (res && res.data) || [];
      State.unreadNotifs = 0;
      req('POST', 'setreadnotification', { userid: State.user.id }).catch(() => {});
      document.getElementById('notif-list').innerHTML = list.length
        ? list
            .map(
              (n) => `
            <div class="af-card">
              <strong style="font-size:13px;">${esc(n.title || 'Update')}</strong>
              <div style="font-size:12px;color:#4B5563;margin-top:3px;">${esc(n.msg || '')}</div>
              <div style="font-size:10px;color:#9CA3AF;margin-top:4px;">${esc((n.created_at || '').slice(0, 16))}</div>
            </div>`
            )
            .join('')
        : '<div style="text-align:center;padding:30px;color:#6B7280;">No notifications yet.</div>';
    },

    async renderSupport() {
      const main = document.getElementById('af-main');
      main.innerHTML = `<div class="af-subbar"><button class="af-back-btn" onclick="AFApp.back()">${ICONS.back}</button><div style="font-size:15px;font-weight:800;">Help, FAQs &amp; Policies</div></div><div id="sup-body" style="padding:14px;"><div class="af-spinner"></div></div>`;
      const [faqRes, pageRes] = await Promise.all([req('GET', 'faq'), req('GET', 'adminapppages')]);
      const faqs = (faqRes && faqRes.data) || [];
      const pages = (pageRes && pageRes.data) || [];
      const waDigits = String(State.helpWhatsapp || '').replace(/\D+/g, '');

      document.getElementById('sup-body').innerHTML = `
        ${
          waDigits
            ? `<a href="https://wa.me/${waDigits}" target="_blank" rel="noopener" class="af-btn" style="background:#16A34A;color:#FFF;margin-bottom:14px;text-decoration:none;">Chat on WhatsApp Support</a>`
            : ''
        }
        <div class="af-card">
          <strong style="font-size:13.5px;display:block;margin-bottom:8px;">Frequently Asked Questions</strong>
          ${faqs
            .map(
              (f) => `
            <details style="border-bottom:1px solid #F1F5F9;padding:8px 0;">
              <summary style="font-size:12.5px;font-weight:700;cursor:pointer;">${esc(f.question)}</summary>
              <div style="font-size:12px;color:#4B5563;margin-top:5px;">${esc(f.answer)}</div>
            </details>`
            )
            .join('') || '<div style="font-size:12px;color:#6B7280;">No FAQs available.</div>'}
        </div>
        ${
          pages.length
            ? `<div class="af-card">
                <strong style="font-size:13.5px;display:block;margin-bottom:8px;">Policies &amp; Terms</strong>
                ${pages
                  .map((pg) => `<a href="${esc(BOOT.apiBase)}/pages/${esc(pg.slug)}" target="_blank" rel="noopener" style="display:block;padding:8px 0;border-bottom:1px solid #F1F5F9;font-size:12.5px;font-weight:600;color:#C81E1E;text-decoration:none;">${esc(pg.name)} &rarr;</a>`)
                  .join('')}
              </div>`
            : ''
        }
      `;
    },
  };

  window.AFAppAccount = AFAppAccount;
})();
