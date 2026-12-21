// =============================================
//  LuxeStay — Chatbot Frontend Script v2.1
//  Fixed: date buttons show readable labels,
//         availability shown clearly to customer
// =============================================

document.addEventListener('DOMContentLoaded', () => {
  const histEl   = document.getElementById('chat-history');
  const inputEl  = document.getElementById('user-input');
  const sendBtn  = document.getElementById('send-btn');
  const typEl    = document.getElementById('typing-wrap');
  const resetBtn = document.getElementById('reset-btn');
  const roomsBtn = document.getElementById('rooms-btn');
  const rPanel   = document.getElementById('rooms-panel');
  const rpHotel  = document.getElementById('rp-hotel');
  const rpType   = document.getElementById('rp-type');
  const BASE     = window.BASE_URL || '';

  initWelcome();
  loadHotelDropdown();

  // ── WELCOME ───────────────────────────────────────────────
  function initWelcome() {
    addBotMsg(
      `Hello, **${window.LUXE_USER?.name || 'Guest'}**! 👋 Welcome to **LuxeStay**.\n\nI'll help you find and book the perfect hotel. Which **city** would you like to stay in?`,
      [
        { label: '🏙️ Mumbai',     value: 'Mumbai' },
        { label: '🕌 Delhi',       value: 'Delhi' },
        { label: '🌿 Bengaluru',   value: 'Bengaluru' },
        { label: '🏖️ Goa',        value: 'Goa' },
        { label: '💎 Surat',       value: 'Surat' },
        { label: '🌆 Dubai',       value: 'Dubai' },
      ]
    );
  }

  // ── ADD BOT MESSAGE ───────────────────────────────────────
  function addBotMsg(text, options=[], hotels=[], roomTypes=[], bookingConfirmed=null) {
    const wrap = el('div','msg bot');
    const av   = el('div','m-avatar'); av.textContent = '🤖';
    const bub  = el('div','bubble');
    bub.innerHTML = mdBold(text || '');
    if (hotels?.length)    bub.appendChild(buildHotelCards(hotels));
    if (roomTypes?.length) bub.appendChild(buildRoomTypeCards(roomTypes));
    if (bookingConfirmed)  bub.appendChild(buildBookingBanner(bookingConfirmed));
    if (options?.length)   bub.appendChild(buildOpts(options));
    wrap.appendChild(av); wrap.appendChild(bub);
    histEl.appendChild(wrap);
    scrollBot();
  }

  function addUserMsg(text) {
    const wrap = el('div','msg user');
    const av   = el('div','m-avatar'); av.textContent = '👤';
    const bub  = el('div','bubble');   bub.textContent = text;
    wrap.appendChild(av); wrap.appendChild(bub);
    histEl.appendChild(wrap);
    scrollBot();
  }

  // ── HOTEL CARDS ────────────────────────────────────────────
  function buildHotelCards(hotels) {
    const grid = el('div','hotels-grid');
    hotels.forEach((h, i) => {
      const card  = el('div','hcard');
      const rts   = h.room_types || [];
      const minP  = h.min_price || (rts[0]?.price_per_night ?? 0);
      const stars = '★'.repeat(h.stars||3) + '☆'.repeat(5-(h.stars||3));

      // Count available rooms across all room types
      const availRooms = rts.reduce((s,rt) => s + (parseInt(rt.available_count)||0), 0);
      const hasAvail   = availRooms > 0;

      // Build availability breakdown per room type
      const rtBreakdown = rts.map(rt => {
        const a = parseInt(rt.available_count) || 0;
        const icon = a > 0 ? '✅' : '❌';
        return `<span style="font-size:.72em;margin-right:8px">${icon} ${esc(rt.type_name)}: ${a > 0 ? a+' room'+(a>1?'s':'')+' free' : 'Fully Booked'}</span>`;
      }).join('');

      card.innerHTML = `
        <img class="hcard-img" src="${esc(h.image_url||'')}" alt="${esc(h.name)}"
             onerror="this.src='https://images.unsplash.com/photo-1455587734955-081b22074882?w=200&q=60'">
        <div class="hcard-body">
          <div class="hcard-top">
            <div>
              <div class="hcard-name">${i+1}. ${esc(h.name)}</div>
              <div class="hcard-meta" style="color:#c9a84c">${stars} ${h.rating}/5 · ${h.stars}★</div>
            </div>
            <div class="hcard-price">₹${fmt(minP)}<span style="font-size:.68em;color:#8a8799">/night</span></div>
          </div>

          <!-- Availability banner — clearly visible -->
          <div class="avail-banner ${hasAvail ? 'avail-yes' : 'avail-no'}">
            ${hasAvail
              ? `✅ <strong>${availRooms} room${availRooms>1?'s':''} available</strong> for your dates`
              : `❌ <strong>No rooms available</strong> for your selected dates`
            }
          </div>

          <!-- Per room type breakdown -->
          <div class="rt-breakdown">${rtBreakdown}</div>

          <div class="hcard-tags">${(h.amenities||'').split(',').slice(0,4).map(a=>`<span class="htag">${esc(a.trim())}</span>`).join('')}</div>

          <div class="hcard-btns">
            <button class="hcbtn det" onclick="hotelAction('detail ${i+1}')">📋 Details</button>
            ${hasAvail
              ? `<button class="hcbtn book" onclick="hotelAction('book ${i+1}')">🏨 Book Now</button>`
              : `<button class="hcbtn book" style="opacity:.4;cursor:default" disabled>Unavailable</button>`
            }
          </div>
        </div>`;
      grid.appendChild(card);
    });
    return grid;
  }

  // ── ROOM TYPE CARDS ────────────────────────────────────────
  function buildRoomTypeCards(types) {
    const wrap = el('div','hotels-grid');
    types.forEach((rt, i) => {
      const card  = el('div','hcard');
      const avail = parseInt(rt.available_count) || 0;
      const hasA  = avail > 0;

      card.innerHTML = `
        <div style="width:6px;background:${hasA?'#4ade80':'#f87171'};flex-shrink:0;border-radius:0"></div>
        <div class="hcard-body" style="padding:10px 13px">
          <div class="hcard-top">
            <div>
              <div class="hcard-name">${i+1}. ${esc(rt.type_name)}</div>
              <div class="hcard-meta">🛏️ ${esc(rt.bed_type||'—')} · ${rt.area_sqft||'—'} sq.ft · Max ${rt.max_guests} guests</div>
            </div>
            <div class="hcard-price">₹${fmt(rt.price_per_night)}/night</div>
          </div>

          <!-- Big clear availability indicator -->
          <div class="avail-banner ${hasA ? 'avail-yes' : 'avail-no'}" style="margin:6px 0">
            ${hasA
              ? `✅ <strong>${avail} room${avail>1?'s':''} available</strong> for your dates`
              : `❌ <strong>Fully Booked</strong> for your selected dates`
            }
          </div>

          <div class="hcard-tags">${(rt.amenities||'').split(',').slice(0,3).map(a=>`<span class="htag">${esc(a.trim())}</span>`).join('')}</div>
          <div class="hcard-btns">
            ${hasA
              ? `<button class="hcbtn book" onclick="selectRoomType('${esc(rt.type_name)}')">Select This Room →</button>`
              : `<button class="hcbtn det" disabled style="opacity:.4;cursor:not-allowed">Not Available</button>`
            }
          </div>
        </div>`;
      wrap.appendChild(card);
    });
    return wrap;
  }

  // ── BOOKING BANNER ─────────────────────────────────────────
  function buildBookingBanner(b) {
    const div = el('div','bk-banner');
    div.innerHTML = `
      <div style="font-size:.72em;color:#8a8799;margin-bottom:4px">🎉 Booking Confirmed!</div>
      <div class="bk-ref">${esc(b.ref)}</div>
      <div class="bk-info">
        ${esc(b.hotel)} · ${esc(b.city)}<br>
        🛏️ ${esc(b.room_type)} · Floor ${b.floor} · Room #${esc(b.room_no)}<br>
        📅 ${fmtDate(b.checkin)} → ${fmtDate(b.checkout)} · ${b.nights} night${b.nights!==1?'s':''}<br>
        👥 ${b.guests} guest${b.guests!==1?'s':''}<br>
        💰 <strong style="color:#4ade80">₹${fmt(b.subtotal)} + GST ₹${fmt(b.tax)} = Total ₹${fmt(b.total)}</strong>
      </div>`;
    return div;
  }

  // ── OPTION BUTTONS ─────────────────────────────────────────
  function buildOpts(options) {
    const row = el('div','opts');
    options.forEach(o => {
      const btn = el('button','opt' + (o.primary ? ' primary' : ''));
      btn.textContent = o.label || o;
      // FIX: use value for sending, label for display
      btn.onclick = () => {
        const sendVal = (typeof o === 'object' && o.value) ? o.value : (o.label || o);
        const dispVal = (typeof o === 'object' && o.label) ? o.label : o;
        sendWithDisplay(sendVal, dispVal);
      };
      row.appendChild(btn);
    });
    return row;
  }

  // ── SEND ───────────────────────────────────────────────────
  // sendWithDisplay: sends value to API but shows label in chat
  async function sendWithDisplay(value, display) {
    const text = String(value).trim();
    if (!text) return;
    inputEl.value = '';
    // Show readable display text in chat bubble
    addUserMsg(display || text);
    typEl.style.display = 'block';
    scrollBot();
    await callAPI(text);
  }

  async function send(override) {
    const text = (override !== undefined ? override : inputEl.value).trim();
    if (!text) return;
    inputEl.value = '';
    addUserMsg(text);
    typEl.style.display = 'block';
    scrollBot();
    await callAPI(text);
  }

  async function callAPI(text) {
    try {
      const res  = await fetch(BASE + 'api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: text }),
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      typEl.style.display = 'none';
      addBotMsg(
        data.reply      || '',
        data.options    || [],
        data.hotels     || [],
        data.room_types || [],
        data.booking_confirmed || null
      );
    } catch (err) {
      typEl.style.display = 'none';
      console.error(err);
      addBotMsg('⚠️ Connection error. Please make sure XAMPP is running and try again.');
    }
  }

  window.hotelAction    = (text) => send(text);
  window.selectRoomType = (name) => send(name);

  sendBtn.addEventListener('click', () => send());
  inputEl.addEventListener('keydown', e => { if (e.key === 'Enter') send(); });

  resetBtn.addEventListener('click', async () => {
    histEl.innerHTML   = '';
    typEl.style.display = 'none';
    try {
      const res  = await fetch(BASE + 'api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: '', action: 'reset' }),
      });
      const data = await res.json();
      addBotMsg(data.reply || 'Session reset!', data.options || []);
    } catch { initWelcome(); }
  });

  // ── ROOMS PANEL ────────────────────────────────────────────
  roomsBtn.addEventListener('click', () => rPanel.classList.toggle('open'));

  async function loadHotelDropdown() {
    try {
      const res  = await fetch(BASE + 'api/rooms.php?action=hotels');
      const data = await res.json();
      (data.hotels || []).forEach(h => {
        const opt = document.createElement('option');
        opt.value = h.id;
        opt.textContent = `${h.name} (${h.city})`;
        rpHotel.appendChild(opt);
      });
    } catch (e) { console.warn(e); }
  }

  rpHotel.addEventListener('change', async () => {
    rpType.innerHTML = '<option value="">All Types</option>';
    const hid = rpHotel.value;
    if (!hid) return;
    try {
      const res  = await fetch(`${BASE}api/rooms.php?action=room_types&hotel_id=${hid}`);
      const data = await res.json();
      (data.room_types || []).forEach(rt => {
        const opt = document.createElement('option');
        opt.value       = rt.id;
        opt.textContent = rt.type_name;
        rpType.appendChild(opt);
      });
    } catch (e) { console.warn(e); }
    loadRooms();
  });

  window.loadRooms = async () => {
    const hid  = rpHotel.value;
    const rtid = rpType.value;
    const grid = document.getElementById('rp-grid');
    if (!hid) {
      grid.innerHTML = '<p style="color:#8a8799;font-size:.8em;padding:10px">Select a hotel above.</p>';
      return;
    }
    grid.innerHTML = '<p style="color:#8a8799;font-size:.8em;padding:10px">Loading…</p>';
    try {
      const res    = await fetch(`${BASE}api/rooms.php?action=rooms&hotel_id=${hid}&room_type_id=${rtid}`);
      const data   = await res.json();
      const floors = data.floors  || {};
      const sum    = data.summary || {};
      grid.innerHTML = '';

      const sb = document.createElement('div');
      sb.style.cssText = 'display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;font-size:.75em';
      sb.innerHTML = `
        <span style="color:#4ade80;font-weight:600">✅ Available: ${sum.available||0}</span>
        <span style="color:#f87171;font-weight:600">❌ Occupied: ${sum.occupied||0}</span>
        <span style="color:#fbbf24;font-weight:600">🔧 Maintenance: ${sum.maintenance||0}</span>
        <span style="color:#8a8799">Total: ${sum.total||0}</span>`;
      grid.appendChild(sb);

      if (!Object.keys(floors).length) {
        grid.insertAdjacentHTML('beforeend','<p style="color:#8a8799;font-size:.8em">No rooms found.</p>');
        return;
      }

      Object.entries(floors).forEach(([floor, rooms]) => {
        const sec = document.createElement('div'); sec.className = 'floor-section';
        const lbl = document.createElement('div'); lbl.className = 'floor-label';
        lbl.textContent = `Floor ${floor} · ${rooms.length} room${rooms.length!==1?'s':''}`;
        sec.appendChild(lbl);

        const row = document.createElement('div'); row.className = 'room-grid-row';
        rooms.forEach(r => {
          const chip = document.createElement('div');
          chip.className = `room-chip ${r.status}`;
          // Show status label clearly
          const statusLabel = {
            available:   '✅ Free',
            occupied:    '❌ Booked',
            maintenance: '🔧 Maint.',
            reserved:    '📌 Reserved',
          }[r.status] || r.status;
          chip.title    = `Room ${r.room_number} · ${r.type_name} · ₹${fmt(r.price_per_night)}/night · ${r.status}`;
          chip.innerHTML = `<div class="rn">${esc(r.room_number)}</div><div class="rs">${statusLabel}</div>`;
          row.appendChild(chip);
        });
        sec.appendChild(row);
        grid.appendChild(sec);
      });
    } catch (e) {
      grid.innerHTML = '<p style="color:#f87171;font-size:.8em;padding:10px">Failed to load rooms.</p>';
    }
  };

  // ── UTILITIES ──────────────────────────────────────────────
  function el(tag, cls='') {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    return e;
  }
  function mdBold(str) {
    return str.replace(/\*\*(.+?)\*\*/g,'<strong>$1</strong>').replace(/\n/g,'<br>');
  }
  function esc(s) {
    return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }
  function fmt(n) {
    return Number(n||0).toLocaleString('en-IN');
  }
  function fmtDate(d) {
    if (!d) return '';
    return new Date(d+'T00:00:00').toLocaleDateString('en-IN',{weekday:'short',day:'numeric',month:'short',year:'numeric'});
  }
  function scrollBot() { histEl.scrollTop = histEl.scrollHeight; }
});
