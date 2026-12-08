"use strict";

(() => {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || "";

  const rp = (n) => "Rp" + Math.round(Number(n) || 0).toLocaleString("id-ID");
  const esc = (s) =>
    String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  const toastEl = document.getElementById("toast");
  let toastTimer = null;
  window.showToast = (msg) => {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("on");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove("on"), 2600);
  };

  const loaderEl = document.getElementById("loader");
  const loaderTxt = document.getElementById("loader-text");
  window.setLoading = (on, msg = "Memuat…") => {
    if (!loaderEl) return;
    if (loaderTxt) loaderTxt.textContent = msg;
    loaderEl.hidden = !on;
  };

  // Walking Store Cat Interaction
  const storeCat = document.getElementById("store-cat");
  const catBubble = document.getElementById("cat-bubble");
  if (storeCat && catBubble) {
    const phrases = ["Meong!", "Mau beli apa?", "Purr…", "Stok aman, kok.", "Yuk belanja!"];
    storeCat.addEventListener("click", () => {
      catBubble.textContent = phrases[Math.floor(Math.random() * phrases.length)];
      storeCat.classList.add("hop");
      setTimeout(() => storeCat.classList.remove("hop"), 1200);
    });
  }

  // Cart Bubble Notification & Floating "+1" Burst
  const cbt = document.getElementById("cart-bubble-toast");
  const cbtThumb = document.getElementById("cbt-thumb");
  const cbtTitle = document.getElementById("cbt-title");
  const cbtSub = document.getElementById("cbt-sub");
  const cbtOpenCart = document.getElementById("cbt-open-cart");
  let cbtTimer = null;

  function showCartBubble({ name, img, emoji, count, subtotal }) {
    if (!cbt) return;
    if (cbtThumb) {
      const bagIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1.2 12H7.2z"/><path d="M9 7V5.5a3 3 0 0 1 6 0V7"/></svg>';
      cbtThumb.innerHTML = img
        ? `<img src="${esc(img)}" alt="${esc(name)}">`
        : (emoji ? `<span>${esc(emoji)}</span>` : bagIcon);
    }
    if (cbtTitle) cbtTitle.textContent = `${name} masuk keranjang!`;
    if (cbtSub) cbtSub.textContent = `${count} item · Subtotal ${rp(subtotal)}`;
    cbt.classList.add("on");
    clearTimeout(cbtTimer);
    cbtTimer = setTimeout(() => cbt.classList.remove("on"), 3400);
  }

  function spawnFloatBubble(triggerEl, text = "+1") {
    if (!triggerEl) return;
    const rect = triggerEl.getBoundingClientRect();
    const b = document.createElement("div");
    b.className = "add-float-bubble";
    b.textContent = text;
    b.style.left = `${rect.left + rect.width / 2}px`;
    b.style.top = `${rect.top}px`;
    document.body.appendChild(b);
    setTimeout(() => b.remove(), 800);
  }

  if (cbtOpenCart) {
    cbtOpenCart.addEventListener("click", () => {
      cbt?.classList.remove("on");
      toggleDrawer(true);
    });
  }

  // Mobile Menu Toggle
  const menuBtn = document.getElementById("menu-toggle");
  const navLinks = document.getElementById("nav-links");
  if (menuBtn && navLinks) {
    menuBtn.addEventListener("click", () => {
      const isOpen = navLinks.classList.toggle("open");
      menuBtn.setAttribute("aria-expanded", String(isOpen));
    });
  }

  // Cart Slide-Over Drawer
  const drawer = document.getElementById("cart-drawer");
  const overlay = document.getElementById("drawer-overlay");
  const openCartBtn = document.getElementById("open-cart-drawer");
  const closeCartBtn = document.getElementById("close-cart-drawer");

  const toggleDrawer = (open) => {
    if (!drawer || !overlay) return;
    drawer.classList.toggle("on", open);
    overlay.classList.toggle("on", open);
    drawer.setAttribute("aria-hidden", String(!open));
  };

  if (openCartBtn) openCartBtn.addEventListener("click", () => toggleDrawer(true));
  if (closeCartBtn) closeCartBtn.addEventListener("click", () => toggleDrawer(false));
  if (overlay) overlay.addEventListener("click", () => toggleDrawer(false));
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") toggleDrawer(false);
  });

  async function requestJson(url, method = "GET", body = null) {
    const opts = {
      method,
      credentials: "same-origin",
      headers: {
        Accept: "application/json",
        "X-CSRF-TOKEN": csrfToken,
      },
    };
    if (body !== null) {
      opts.headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify(body);
    }
    const res = await fetch(url, opts);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(data.error || data.message || "Terjadi kesalahan pada server.");
    }
    return data;
  }

  function renderDrawer(summary) {
    const badge = document.getElementById("cart-count-badge");
    const itemsBox = document.getElementById("drawer-items");
    const subEl = document.getElementById("drawer-subtotal");
    const taxEl = document.getElementById("drawer-tax");
    const checkoutBtn = document.getElementById("drawer-checkout-btn");

    if (badge) {
      badge.textContent = String(summary.count || 0);
      badge.classList.remove("pop");
      void badge.offsetWidth;
      badge.classList.add("pop");
    }
    if (subEl) subEl.textContent = rp(summary.subtotal || 0);
    if (taxEl) taxEl.textContent = rp(summary.tax_amount || 0);
    if (checkoutBtn) {
      const disabled = !summary.items || summary.items.length === 0 || summary.has_issues;
      checkoutBtn.classList.toggle("disabled", disabled);
      checkoutBtn.setAttribute("aria-disabled", String(disabled));
    }

    if (!itemsBox) return;
    if (!summary.items || summary.items.length === 0) {
      itemsBox.innerHTML = '<div style="text-align:center;padding:36px 12px;color:var(--muted)">Keranjang belanja masih kosong.</div>';
      return;
    }

    itemsBox.innerHTML = summary.items
      .map((item) => {
        const thumb = item.image_url
          ? `<img src="${esc(item.image_url)}" alt="${esc(item.name)}">`
          : (item.emoji
              ? `<span>${esc(item.emoji)}</span>`
              : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1.2 12H7.2z"/><path d="M9 7V5.5a3 3 0 0 1 6 0V7"/></svg>');
        return `
          <div class="cart-item">
            <div class="cart-item-ico">${thumb}</div>
            <div>
              <div style="font-weight:600;font-size:0.92rem">${esc(item.name)}</div>
              <div style="font-size:0.8rem;color:var(--muted)">${rp(item.price)} × ${item.quantity} = <b>${rp(item.subtotal)}</b></div>
              ${item.issue ? `<div class="err-msg">${esc(item.issue_message)}</div>` : ""}
              <div class="qty-ctrl">
                <button type="button" data-cart-qty="${item.id}" data-qty="${item.quantity - 1}" aria-label="Kurangi jumlah">−</button>
                <span style="min-width:20px;text-align:center;font-weight:600">${item.quantity}</span>
                <button type="button" data-cart-qty="${item.id}" data-qty="${item.quantity + 1}" aria-label="Tambah jumlah">+</button>
              </div>
            </div>
            <button type="button" class="btn danger-ghost sm" data-cart-remove="${item.id}">Hapus</button>
          </div>
        `;
      })
      .join("");
  }

  // Intercept Add-to-Cart Forms & Drawer Actions
  document.addEventListener("submit", async (e) => {
    const form = e.target.closest("form[data-ajax-cart]");
    if (form) {
      e.preventDefault();
      const btn = form.querySelector('button[type="submit"]');
      const productId = form.querySelector('input[name="product_id"]')?.value;
      const qty = form.querySelector('input[name="quantity"]')?.value || 1;
      try {
        const data = await requestJson(form.action, "POST", { product_id: Number(productId), quantity: Number(qty) });
        renderDrawer(data);
        spawnFloatBubble(btn, `+${qty}`);
        showCartBubble({
          name: form.dataset.productName || "Produk",
          img: form.dataset.productImg || "",
          emoji: form.dataset.productEmoji || "",
          count: data.count || 0,
          subtotal: data.subtotal || 0,
        });
      } catch (err) {
        window.showToast(err.message);
      }
      return;
    }

    // Show Cat Loading Screen on regular search/tracking/admin form submits
    const normalForm = e.target.closest("form");
    if (normalForm && !normalForm.matches("#multi-checkout-form") && !normalForm.dataset.noLoader) {
      window.setLoading(true, "Memuat data…");
    }
  });

  document.addEventListener("click", async (e) => {
    const qtyBtn = e.target.closest("[data-cart-qty]");
    if (qtyBtn) {
      const id = qtyBtn.dataset.cartQty;
      const qty = Math.max(0, Number(qtyBtn.dataset.qty));
      try {
        const data = await requestJson(`/keranjang/${id}`, "PATCH", { quantity: qty });
        renderDrawer(data);
        if (data.capped) window.showToast(data.message);
      } catch (err) {
        window.showToast(err.message);
      }
      return;
    }

    const rmBtn = e.target.closest("[data-cart-remove]");
    if (rmBtn) {
      const id = rmBtn.dataset.cartRemove;
      try {
        const data = await requestJson(`/keranjang/${id}`, "DELETE");
        renderDrawer(data);
        window.showToast(data.message || "Produk dihapus");
      } catch (err) {
        window.showToast(err.message);
      }
    }
  });

  // Load initial drawer state
  if (document.getElementById("cart-drawer")) {
    requestJson("/keranjang/data").then(renderDrawer).catch(() => {});
  }

  // Multi-Step Checkout Controller
  const checkoutForm = document.getElementById("multi-checkout-form");
  if (checkoutForm) {
    let step = 1;
    const totalSteps = 6;
    let latestQuote = null;
    let submitting = false;

    const panes = [...checkoutForm.querySelectorAll(".step-pane")];
    const pills = [...document.querySelectorAll(".step-pill")];
    const prevBtn = document.getElementById("co-prev");
    const nextBtn = document.getElementById("co-next");
    const submitBtn = document.getElementById("co-submit");
    const quoteBox = document.getElementById("shipping-quote-box");

    const showStep = (nextStep) => {
      step = Math.max(1, Math.min(totalSteps, nextStep));
      panes.forEach((p, idx) => p.classList.toggle("active", idx + 1 === step));
      pills.forEach((p, idx) => {
        p.classList.toggle("active", idx + 1 === step);
        p.classList.toggle("done", idx + 1 < step);
      });
      if (prevBtn) prevBtn.hidden = step === 1;
      if (nextBtn) nextBtn.hidden = step === totalSteps;
      if (submitBtn) submitBtn.hidden = step !== totalSteps;
      if (step >= 4) refreshQuote();
      if (step === 6) fillConfirmation();
      window.scrollTo({ top: 0, behavior: "smooth" });
    };

    const setErr = (name, msg) => {
      const el = checkoutForm.querySelector(`[data-err="${name}"]`);
      if (el) el.textContent = msg || "";
    };

    const deliveryRadios = [...checkoutForm.querySelectorAll('input[name="delivery_method"]')];
    const deliveryDetails = document.getElementById("delivery-fields");
    const paymentSelect = checkoutForm.querySelector('select[name="payment_method"]');

    const syncDeliveryUI = () => {
      const method = checkoutForm.querySelector('input[name="delivery_method"]:checked')?.value || "pickup";
      if (deliveryDetails) deliveryDetails.hidden = method !== "delivery";
      if (paymentSelect) {
        if (method === "pickup" && paymentSelect.value === "cod") {
          paymentSelect.value = "bayar_di_toko";
        }
      }
      refreshQuote();
    };
    deliveryRadios.forEach((r) => r.addEventListener("change", syncDeliveryUI));

    const latInput = checkoutForm.querySelector('input[name="customer_lat"]');
    const lngInput = checkoutForm.querySelector('input[name="customer_lng"]');
    const geoStatus = document.getElementById("geo-status");
    const geoBtn = document.getElementById("btn-geolocation");

    if (geoBtn) {
      geoBtn.addEventListener("click", () => {
        if (!navigator.geolocation) {
          if (geoStatus) geoStatus.textContent = "Browser Anda tidak mendukung Geolocation. Silakan masukkan koordinat secara manual.";
          return;
        }
        if (geoStatus) geoStatus.textContent = "Meminta izin lokasi perangkat...";
        navigator.geolocation.getCurrentPosition(
          (pos) => {
            if (latInput) latInput.value = pos.coords.latitude.toFixed(6);
            if (lngInput) lngInput.value = pos.coords.longitude.toFixed(6);
            if (geoStatus) geoStatus.textContent = "Lokasi berhasil diambil. Klik Hitung Ongkir atau lanjutkan.";
            refreshQuote();
          },
          (err) => {
            if (geoStatus) {
              geoStatus.textContent =
                err.code === 1
                  ? "Izin lokasi ditolak oleh browser. Anda dapat mengisi Latitude & Longitude secara manual (misal dari Google Maps) atau memilih Ambil di Toko (Rp0)."
                  : "Gagal mengambil lokasi otomatis. Silakan isi Latitude & Longitude secara manual.";
            }
          },
          { enableHighAccuracy: true, timeout: 10000 }
        );
      });
    }

    if (latInput) latInput.addEventListener("change", () => refreshQuote());
    if (lngInput) lngInput.addEventListener("change", () => refreshQuote());

    async function refreshQuote() {
      const method = checkoutForm.querySelector('input[name="delivery_method"]:checked')?.value || "pickup";
      const lat = latInput?.value.trim() || null;
      const lng = lngInput?.value.trim() || null;

      try {
        const data = await requestJson(checkoutForm.dataset.quoteUrl, "POST", {
          delivery_method: method,
          customer_lat: lat !== "" ? lat : null,
          customer_lng: lng !== "" ? lng : null,
        });
        latestQuote = data;

        const setTxt = (id, val) => {
          const el = document.getElementById(id);
          if (el) el.textContent = val;
        };
        setTxt("sum-subtotal", rp(data.subtotal));
        setTxt("sum-discount", rp(data.discount_amount));
        setTxt("sum-tax", rp(data.tax_amount));
        setTxt("sum-shipping", rp(data.shipping?.shipping_cost || 0));
        setTxt("sum-total", rp(data.total_amount));

        setTxt("pay-subtotal", rp(data.subtotal));
        setTxt("pay-discount", rp(data.discount_amount));
        setTxt("pay-tax", rp(data.tax_amount));
        setTxt("pay-shipping", rp(data.shipping?.shipping_cost || 0));
        setTxt("pay-total", rp(data.total_amount));

        if (quoteBox && data.shipping) {
          const s = data.shipping;
          const distText =
            s.delivery_method === "pickup"
              ? "0 km (Ambil di toko)"
              : s.distance_km !== null
              ? `${Number(s.distance_km).toFixed(3)} km (${s.distance_meters} m)`
              : "Belum dihitung";
          quoteBox.innerHTML = `
            <div class="${s.available ? "note-box" : "warn-box"}">
              <strong>Status Jangkauan:</strong> ${esc(s.message)}<br>
              <small>Jarak garis lurus: ${esc(distText)} · Tarif: ${rp(s.rate_per_km)}/km · Ongkir: <b>${rp(s.shipping_cost)}</b></small>
            </div>
          `;
        }
      } catch (err) {
        if (quoteBox) {
          quoteBox.innerHTML = `<div class="warn-box">${esc(err.message)}</div>`;
        }
      }
    }

    function validateCurrentStep() {
      const f = checkoutForm.elements;
      let ok = true;

      if (step === 2) {
        setErr("recipient_name", "");
        setErr("recipient_phone", "");
        setErr("recipient_email", "");
        if (f.recipient_name.value.trim().length < 3) {
          setErr("recipient_name", "Nama penerima minimal 3 karakter.");
          ok = false;
        }
        if (!/^(\+62|0)[0-9\s-]{8,16}$/.test(f.recipient_phone.value.trim())) {
          setErr("recipient_phone", "Nomor telepon harus valid, contoh: 081234567890.");
          ok = false;
        }
        const email = f.recipient_email.value.trim();
        if (email !== "" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
          setErr("recipient_email", "Format email tidak valid.");
          ok = false;
        }
      }

      if (step === 3) {
        setErr("delivery_address", "");
        setErr("customer_lat", "");
        const method = checkoutForm.querySelector('input[name="delivery_method"]:checked')?.value || "pickup";
        if (method === "delivery") {
          if (f.delivery_address.value.trim().length < 8) {
            setErr("delivery_address", "Alamat pengantaran wajib diisi lengkap (min. 8 karakter).");
            ok = false;
          }
          const lat = parseFloat(f.customer_lat.value);
          const lng = parseFloat(f.customer_lng.value);
          if (Number.isNaN(lat) || Number.isNaN(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
            setErr("customer_lat", "Koordinat Latitude & Longitude wajib valid untuk menghitung ongkir.");
            ok = false;
          }
        }
      }

      if (step === 4) {
        if (latestQuote && latestQuote.shipping && !latestQuote.shipping.available) {
          window.showToast(latestQuote.shipping.message);
          ok = false;
        }
      }

      return ok;
    }

    function fillConfirmation() {
      const f = checkoutForm.elements;
      const method = checkoutForm.querySelector('input[name="delivery_method"]:checked')?.value || "pickup";
      const box = document.getElementById("confirm-summary-box");
      if (!box) return;
      const q = latestQuote;
      box.innerHTML = `
        <div class="row-line"><span>Penerima</span><b>${esc(f.recipient_name.value)} (${esc(f.recipient_phone.value)})</b></div>
        <div class="row-line"><span>Email</span><span>${esc(f.recipient_email.value || "-")}</span></div>
        <div class="row-line"><span>Metode</span><b>${method === "delivery" ? "Diantar" : "Ambil di Toko (Pickup)"}</b></div>
        ${method === "delivery" ? `<div class="row-line"><span>Alamat</span><span>${esc(f.delivery_address.value)}</span></div>` : ""}
        ${method === "delivery" && q?.shipping?.distance_km != null ? `<div class="row-line"><span>Jarak Pengiriman</span><span>${Number(q.shipping.distance_km).toFixed(3)} km</span></div>` : ""}
        <div class="row-line"><span>Pembayaran</span><span>${f.payment_method.value === "cod" ? "Bayar di tempat (COD)" : "Bayar di toko"}</span></div>
        ${q ? `
          <div class="row-line"><span>Subtotal</span><span>${rp(q.subtotal)}</span></div>
          <div class="row-line"><span>Diskon</span><span>${rp(q.discount_amount)}</span></div>
          <div class="row-line"><span>Pajak (0,5%)</span><span>${rp(q.tax_amount)}</span></div>
          <div class="row-line"><span>Ongkir</span><span>${rp(q.shipping?.shipping_cost || 0)}</span></div>
          <div class="total-line"><span>Total Pembayaran</span><span style="color:var(--green)">${rp(q.total_amount)}</span></div>
        ` : ""}
      `;
    }

    if (prevBtn) prevBtn.addEventListener("click", () => showStep(step - 1));
    if (nextBtn) {
      nextBtn.addEventListener("click", () => {
        if (validateCurrentStep()) showStep(step + 1);
      });
    }

    checkoutForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      if (submitting) return;
      submitting = true;
      window.setLoading(true, "Memvalidasi stok, pajak 0,5%, dan ongkir...");
      try {
        const f = checkoutForm.elements;
        const method = checkoutForm.querySelector('input[name="delivery_method"]:checked')?.value || "pickup";
        const payload = {
          recipient_name: f.recipient_name.value.trim(),
          recipient_phone: f.recipient_phone.value.trim(),
          recipient_email: f.recipient_email.value.trim() || null,
          delivery_method: method,
          delivery_address: method === "delivery" ? f.delivery_address.value.trim() : null,
          customer_lat: method === "delivery" && f.customer_lat.value !== "" ? f.customer_lat.value : null,
          customer_lng: method === "delivery" && f.customer_lng.value !== "" ? f.customer_lng.value : null,
          payment_method: f.payment_method.value,
          note: f.note.value.trim() || null,
          idempotency_token: f.idempotency_token.value,
        };
        const res = await requestJson(checkoutForm.action, "POST", payload);
        window.showToast("Pesanan berhasil dibuat!");
        window.location.href = res.order.redirect_url;
      } catch (err) {
        submitting = false;
        window.setLoading(false);
        window.showToast(err.message);
      }
    });

    showStep(1);
  }
})();
