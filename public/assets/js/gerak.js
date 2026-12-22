(function () {
  'use strict';

  var akar = document.documentElement;
  var M = window.Motion;
  if (!M || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { akar.classList.remove('lp-gerak'); return; }

  var halus = [0.22, 1, 0.36, 1];
  var pegas = { type: 'spring', visualDuration: 0.25, bounce: 0.15 };
  var BS = window.bootstrap || (window.tabler && (window.tabler.bootstrap || window.tabler)) || {};

  function semua(selektor, induk) { return Array.prototype.slice.call((induk || document).querySelectorAll(selektor)); }
  function selesai(anim) {
    return Promise.race([anim, new Promise(function (r) { setTimeout(r, 700); })]);
  }
  function bersihkan(els) {
    els.forEach(function (el) { ['opacity', 'transform', 'will-change'].forEach(function (p) { el.style.removeProperty(p); }); });
  }
  function masuk(els, jarak, jeda) {
    if (!els.length) return;
    els.forEach(function (el) { el.style.opacity = '0'; });
    els.forEach(function (el, i) {
      var target = { opacity: [0, 1] };
      if (!el.matches('.modal') && !el.querySelector('.modal')) target.y = [jarak, 0];
      selesai(M.animate(el, target, { duration: 0.28, ease: halus, delay: Math.min(i, 8) * (jeda || 0) })).then(function () { bersihkan([el]); });
    });
  }

  function isiBatang(induk) {
    semua('.lp-isi > span, .lp-batang .garis > span, .progress-bar', induk).forEach(function (el) {
      if (!el.offsetParent) return;
      el.style.transformOrigin = 'left';
      M.animate(el, { scaleX: [0, 1] }, { duration: 0.5, ease: halus });
    });
    semua('.lp-gambar-kapal .muatan', induk).forEach(function (el, i) {
      M.animate(el, { scaleY: [0, 1], originY: 1 }, { duration: 0.35, ease: halus, delay: 0.15 + i * 0.12 });
    });
  }

  function geser(wadah, dari, ke) {
    semua('.lp-geser', wadah).forEach(function (x) { x.remove(); });
    var hantu = document.createElement('span');
    hantu.className = 'lp-geser';
    hantu.setAttribute('aria-hidden', 'true');
    hantu.style.height = ke.height + 'px';
    wadah.appendChild(hantu);
    wadah.classList.add('is-geser');
    selesai(M.animate(hantu, { x: [dari.left, ke.left], y: [dari.top, ke.top], width: [dari.width, ke.width] }, pegas)).then(function () {
      hantu.remove();
      if (!wadah.querySelector('.lp-geser')) wadah.classList.remove('is-geser');
    });
  }
  function kotak(el, wadah) {
    var a = el.getBoundingClientRect(), b = wadah.getBoundingClientRect();
    return { left: a.left - b.left - wadah.clientLeft + wadah.scrollLeft, top: a.top - b.top - wadah.clientTop + wadah.scrollTop, width: a.width, height: a.height };
  }

  var utama = document.querySelector('.lp-main');
  if (utama) {
    var bagian = [];
    Array.prototype.forEach.call(utama.children, function (el) {
      if (el.classList.contains('row')) bagian.push.apply(bagian, el.children);
      else bagian.push(el);
    });
    masuk(bagian, 10, 0.03);
  } else {
    masuk(semua('.lp-auth-kotak'), 12);
  }
  akar.classList.remove('lp-gerak');
  isiBatang(document);

  semua('.lp-rail, .lp-bawah').forEach(function (nav) {
    var aktif = nav.querySelector('[aria-current]');
    var kunci = nav.classList.contains('lp-rail') ? 'lp-rail' : 'lp-bawah';
    try {
      var lama = JSON.parse(sessionStorage.getItem(kunci));
      sessionStorage.removeItem(kunci);
      if (aktif && nav.offsetWidth) {
        var kini = kotak(aktif, nav);
        if (lama && (lama.left !== kini.left || lama.top !== kini.top)) geser(nav, lama, kini);
        sessionStorage.setItem(kunci, JSON.stringify(kini));
      }
    } catch (e) {}
  });

  semua('.lp-baru').forEach(function (tr) {
    M.inView(tr, function () { tr.classList.add('is-luntur'); }, { amount: 0.5 });
  });

  document.addEventListener('lp:kerangka', function (ev) {
    M.animate(ev.detail, { opacity: [0, 1] }, { duration: 0.15, ease: halus });
    M.animate(semua('.sk', ev.detail), { opacity: [1, 0.45, 1] }, { duration: 1.4, ease: 'easeInOut', repeat: Infinity });
  });

  document.addEventListener('change', function (ev) {
    var wadah = ev.target.closest('.lp-segmen');
    if (!wadah) return;
    var ke = wadah.querySelector('label[for="' + ev.target.id + '"]');
    var dari = wadah.lpAktif || ke;
    wadah.lpAktif = ke;
    if (dari !== ke) geser(wadah, kotak(dari, wadah), kotak(ke, wadah));
  });
  semua('.lp-segmen input:checked + label').forEach(function (l) { l.parentNode.lpAktif = l; });

  new MutationObserver(function (catatan) {
    var baru = [];
    catatan.forEach(function (c) {
      if (c.type === 'attributes') {
        if (c.oldValue !== null && !c.target.hidden && baru.indexOf(c.target) < 0) baru.push(c.target);
        return;
      }
      Array.prototype.forEach.call(c.addedNodes, function (n) { if (n.nodeType === 1 && n.matches('[data-baris]')) baru.push(n); });
    });
    masuk(baru, 6, 0.02);
    baru.forEach(isiBatang);
  }).observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['hidden'], attributeOldValue: true });

  document.addEventListener('click', function (ev) {
    var tombol = ev.target.closest('.lp-saring-tombol[aria-expanded="true"]');
    if (tombol) masuk([tombol.nextElementSibling], -8);
  });

  M.press('.btn, .lp-ikon, .lp-user, .lp-rail a, .lp-bawah a, .lp-bawah button, .lp-lembar-grid a, .lp-choice label', function (el) {
    M.animate(el, { scale: 0.97 }, { duration: 0.1, ease: halus });
    return function () { M.animate(el, { scale: 1 }, pegas); };
  });

  var boleh = new WeakSet(), menutup = new WeakSet();
  function tutupHalus(acara, Kelas, animasi, metode) {
    if (!Kelas) return;
    document.addEventListener(acara, function (ev) {
      var el = ev.target;
      if (ev.defaultPrevented || boleh.delete(el)) return;
      ev.preventDefault();
      if (menutup.has(el)) return;
      menutup.add(el);
      selesai(animasi(el)).then(function () {
        menutup.delete(el);
        boleh.add(el);
        Kelas.getOrCreateInstance(el)[metode || 'hide']();
        boleh.delete(el);
      });
    });
  }
  function tirai(selektor, buka) {
    var t = semua(selektor).pop();
    if (t) return M.animate(t, { opacity: buka ? [0, Number(getComputedStyle(t).opacity)] : 0 }, { duration: buka ? 0.2 : 0.15, ease: halus });
  }

  document.addEventListener('show.bs.modal', function (ev) {
    var dialog = ev.target.querySelector('.modal-dialog');
    dialog.style.opacity = '0';
    requestAnimationFrame(function () { tirai('.modal-backdrop', true); });
    setTimeout(function () { M.animate(dialog, { opacity: [0, 1], y: [16, 0], scale: [0.97, 1] }, { duration: 0.24, ease: halus }); }, 10);
  });
  tutupHalus('hide.bs.modal', BS.Modal, function (el) {
    tirai('.modal-backdrop', false);
    return M.animate(el.querySelector('.modal-dialog'), { opacity: 0, y: 8, scale: 0.98 }, { duration: 0.15, ease: halus });
  });

  document.addEventListener('show.bs.offcanvas', function (ev) {
    ev.target.style.transform = 'translateY(100%)';
    requestAnimationFrame(function () { tirai('.offcanvas-backdrop', true); });
    M.animate(ev.target, { y: ['100%', '0%'] }, { type: 'spring', visualDuration: 0.3, bounce: 0 });
    masuk(semua('.lp-lembar-grid a', ev.target), 12, 0.02);
  });
  tutupHalus('hide.bs.offcanvas', BS.Offcanvas, function (el) {
    tirai('.offcanvas-backdrop', false);
    return M.animate(el, { y: '100%' }, { duration: 0.18, ease: halus });
  });

  function menuDari(tombol) { return tombol.parentNode.querySelector('.dropdown-menu'); }
  document.addEventListener('shown.bs.dropdown', function (ev) {
    var menu = menuDari(ev.target);
    M.animate(menu, { opacity: [0, 1] }, { duration: 0.15, ease: halus });
    masuk(Array.prototype.slice.call(menu.children), -6, 0.015);
  });
  tutupHalus('hide.bs.dropdown', BS.Dropdown, function (el) {
    return M.animate(menuDari(el), { opacity: 0 }, { duration: 0.1, ease: halus });
  });

  tutupHalus('close.bs.alert', BS.Alert, function (el) {
    el.style.overflow = 'hidden';
    return M.animate(el, { opacity: 0, height: 0, paddingTop: 0, paddingBottom: 0, marginBottom: 0 }, { duration: 0.2, ease: halus });
  }, 'close');

  document.addEventListener('lp:ganti-tema', function (ev) {
    ev.preventDefault();
    var tombol = ev.detail.tombol, k = tombol.getBoundingClientRect();
    var x = k.left + k.width / 2, y = k.top + k.height / 2;
    var jauh = Math.ceil(Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y)));
    var pusat = 'px at ' + Math.round(x) + 'px ' + Math.round(y) + 'px)';
    M.animate(tombol.querySelector('.ti'), { rotate: [0, 180], scale: [0.6, 1] }, pegas);
    M.animateView(ev.detail.ubah, { duration: 0.5, ease: [0.4, 0, 0.2, 1] })
      .old({ opacity: [1, 1] })
      .new({ opacity: [1, 1], clipPath: ['circle(0' + pusat, 'circle(' + jauh + pusat] });
  });
})();
