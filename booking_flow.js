/**
 * ZAIKA Restaurant - Shared Multi-Page Booking Flow State & API Helper
 * Preserves customer inputs, table selection, and food cart across all booking pages:
 *   reservation.html -> select-table.html -> select-menu.html -> booking-review.html
 */

(function (window) {
  'use strict';

  const DRAFT_KEY = 'zaika_booking_draft_v4';
  const STATIC_BOOKINGS_KEY = 'zaika_v4_static_bookings';
  const STATIC_SLOTS_KEY = 'zaika_v4_static_slots';

  const FALLBACK_TABLES = [
    { id: 1, table_number: 1, seats: 2, zone: 'Window Corner' },
    { id: 2, table_number: 2, seats: 2, zone: 'Cozy Alcove' },
    { id: 3, table_number: 3, seats: 4, zone: 'Main Dining Hall' },
    { id: 4, table_number: 4, seats: 4, zone: 'Garden View' },
    { id: 5, table_number: 5, seats: 4, zone: 'Family Hall' },
    { id: 6, table_number: 6, seats: 6, zone: 'Center Lounge' },
    { id: 7, table_number: 7, seats: 6, zone: 'Royal Family Section' },
    { id: 8, table_number: 8, seats: 8, zone: 'Heritage Wing' },
    { id: 9, table_number: 9, seats: 8, zone: 'Grand Celebration Area' },
    { id: 10, table_number: 10, seats: 10, zone: 'VIP Private Suite' }
  ];

  const FALLBACK_OPTIONS = [
    { id: 1, table_name: 'Single Person', seats: 1, table_count: 1, is_custom: 0 },
    { id: 2, table_name: 'Couple', seats: 2, table_count: 1, is_custom: 0 },
    { id: 3, table_name: '2 Seats', seats: 2, table_count: 1, is_custom: 0 },
    { id: 4, table_name: '3 Seats', seats: 3, table_count: 1, is_custom: 0 },
    { id: 5, table_name: 'Overall Table', seats: 6, table_count: 1, is_custom: 0 },
    { id: 6, table_name: '2 Tables', seats: 8, table_count: 2, is_custom: 0 },
    { id: 7, table_name: '3 Tables', seats: 12, table_count: 3, is_custom: 0 },
    { id: 8, table_name: 'Customize for Party', seats: 10, table_count: 4, is_custom: 1 }
  ];

  const FALLBACK_MENU = [
    { id: 1, category: 'Pizza', name: 'Chicken Tikka Pizza (Large)', description: 'Stone-baked crust topped with smoky Karachi chicken tikka, red onions, olives, and rich mozzarella cheese.', price: 1450, image: 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&w=600&q=80' },
    { id: 2, category: 'Pizza', name: 'Creamy Malai Fajita Pizza', description: 'Loaded with marinated fajita chicken, bell peppers, sweet corn, and Zaika creamy garlic sauce.', price: 1550, image: 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=600&q=80' },
    { id: 3, category: 'Burgers', name: 'Zinger Crunch Burger', description: 'Golden crispy spiced chicken fillet layered with crisp lettuce, cheddar cheese, and tangy mayo.', price: 520, image: 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=600&q=80' },
    { id: 4, category: 'Burgers', name: 'Smoky Double Beef Burger', description: 'Double flame-grilled beef patties with melted cheddar, caramelized onions, and smoky BBQ glaze.', price: 780, image: 'https://images.unsplash.com/photo-1550547660-d9450f859349?auto=format&fit=crop&w=600&q=80' },
    { id: 5, category: 'Fast Food', name: 'Loaded Masala Cheese Fries', description: 'Crispy golden fries smothered in melted cheddar sauce, jalapenos, and signature garlic dip.', price: 420, image: 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=600&q=80' },
    { id: 6, category: 'Fast Food', name: 'Crispy BBQ Chicken Wings (8 Pcs)', description: 'Crunchy double-dipped wings tossed in tangy smoky barbecue glaze with ranch dip.', price: 650, image: 'https://images.unsplash.com/photo-1567620832903-9fc6debc209f?auto=format&fit=crop&w=600&q=80' },
    { id: 7, category: 'Fast Food', name: 'Grilled Chicken Club Sandwich', description: 'Triple-decker toasted club sandwich packed with grilled chicken, fried egg, cheese, and fries.', price: 580, image: 'https://images.unsplash.com/photo-1528735602780-2552fd46c7af?auto=format&fit=crop&w=600&q=80' },
    { id: 8, category: 'BBQ', name: 'Chicken Malai Boti', description: 'Tender boneless chicken cubes marinated in cream, green chilli, and mild spices grilled on charcoal.', price: 800, image: 'images/bbq.jfif' },
    { id: 9, category: 'BBQ', name: 'Beef Seekh Kabab Plate', description: 'Four juicy hand-minced beef seekh kababs roasted over live coals with fresh mint raita.', price: 620, image: 'images/kabab.jfif' },
    { id: 10, category: 'BBQ', name: 'Royal BBQ Family Platter', description: 'Assorted seekh kabab, malai boti, chicken tikka, chutney, and freshly baked garlic naans.', price: 2400, image: 'images/platter bbq.jfif' },
    { id: 11, category: 'BBQ', name: 'Charcoal Chicken Tikka', description: 'Classic Karachi-style smoky chicken tikka quarter brushed with butter and lemon.', price: 480, image: 'images/tikka.jfif' },
    { id: 12, category: 'Chinese Food', name: 'Chicken Manchurian with Egg Fried Rice', description: 'Tender chicken bites simmered in sweet & spicy Manchurian sauce served with wok-tossed egg fried rice.', price: 950, image: 'https://images.unsplash.com/photo-1585032226651-759b368d7246?auto=format&fit=crop&w=600&q=80' },
    { id: 13, category: 'Chinese Food', name: 'Special Chicken Chow Mein', description: 'Stir-fried noodles tossed with tender chicken strips, crunchy vegetables, soy, and chili oil.', price: 850, image: 'https://images.unsplash.com/photo-1617093727343-374698b1b08d?auto=format&fit=crop&w=600&q=80' },
    { id: 14, category: 'Chinese Food', name: 'Szechuan Chili Dry Beef', description: 'Crispy seared beef strips glazed in bold Szechuan pepper sauce with green chilies and steamed rice.', price: 1150, image: 'https://images.unsplash.com/photo-1563245372-f21724e3856d?auto=format&fit=crop&w=600&q=80' },
    { id: 15, category: 'Pakistani Food', name: 'Special ZAIKA Chicken Biryani', description: 'Aromatic long-grain basmati rice layered with saffron and spiced Karachi-style dum chicken.', price: 450, image: 'images/chicken biryani.jpg' },
    { id: 16, category: 'Pakistani Food', name: 'Traditional Mutton Karahi (Full)', description: 'Fresh tender mutton cooked in a traditional iron karahi with ripe tomatoes, ginger, and green chillies.', price: 1850, image: 'images/mutton karahi.jfif' },
    { id: 17, category: 'Pakistani Food', name: 'Chicken White Karahi', description: 'Silky creamy chicken karahi infused with crushed black pepper, yogurt, and roasted spices.', price: 1400, image: 'images/white karahi.jfif' },
    { id: 18, category: 'Pakistani Food', name: 'Karachi Beef Dum Biryani', description: 'Rich slow-cooked spiced beef layered with fragrant basmati rice and crispy fried onions.', price: 550, image: 'images/beef biryani.jfif' },
    { id: 19, category: 'Drinks', name: 'Fresh Mango Shake', description: 'Chilled creamy Pakistani Chaunsa mango milkshake blended fresh to order.', price: 280, image: 'images/mango.jfif' },
    { id: 20, category: 'Drinks', name: 'Mint Margarita', description: 'Refreshing crushed-ice fresh lime and mint cooler with a hint of black salt.', price: 250, image: 'images/lime.jfif' },
    { id: 21, category: 'Drinks', name: 'Sweet Desi Lassi', description: 'Traditional chilled hand-churned yogurt drink topped with thick creamy malai.', price: 260, image: 'images/lassi.jfif' },
    { id: 22, category: 'Drinks', name: 'Chilled Soft Drink', description: 'Ice-cold carbonated cola served with fresh lemon wedges.', price: 140, image: 'images/cola.jfif' },
    { id: 23, category: 'Desserts', name: 'Shahi Badami Kheer', description: 'Slow-simmered cardamom rice pudding topped with roasted pistachios, almonds, and silver leaf.', price: 350, image: 'https://images.unsplash.com/photo-1551024506-0bccd828d307?auto=format&fit=crop&w=600&q=80' },
    { id: 24, category: 'Desserts', name: 'Molten Chocolate Lava Cake', description: 'Warm rich dark chocolate cake with a molten center served alongside vanilla bean ice cream.', price: 590, image: 'https://images.unsplash.com/photo-1624353365286-3f8d62daad51?auto=format&fit=crop&w=600&q=80' }
  ];

  const MENU_CATEGORIES = ['Pizza', 'Burgers', 'Fast Food', 'BBQ', 'Chinese Food', 'Pakistani Food', 'Drinks', 'Desserts'];

  function getDefaultDraft() {
    return {
      customer_name: '',
      phone: '',
      booking_date: '',
      booking_time: '',
      table_option_id: '',
      table_option_name: '',
      custom_persons: '',
      table_number: null,
      table_seats: null,
      table_zone: '',
      cart: {}
    };
  }

  function loadDraft() {
    try {
      const raw = sessionStorage.getItem(DRAFT_KEY);
      if (raw) {
        return Object.assign(getDefaultDraft(), JSON.parse(raw));
      }
    } catch (e) {}
    return getDefaultDraft();
  }

  function saveDraft(draft) {
    try {
      sessionStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
    } catch (e) {}
  }

  function clearDraft() {
    try {
      sessionStorage.removeItem(DRAFT_KEY);
    } catch (e) {}
  }

  function formatRs(val) {
    return 'Rs. ' + Number(val || 0).toLocaleString();
  }

  function formatTimeLabel(timeStr) {
    const parts = String(timeStr || '').split(':');
    if (parts.length < 2) return timeStr;
    const h = parseInt(parts[0], 10);
    const m = parts[1];
    const h12 = h % 12 === 0 ? 12 : h % 12;
    const ampm = h >= 12 ? 'PM' : 'AM';
    return h12 + ':' + m + ' ' + ampm;
  }

  function getTodayString() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }

  function addDays(baseStr, days) {
    const d = new Date(baseStr + 'T00:00:00');
    d.setDate(d.getDate() + days);
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }

  function buildDefaultTimeSlots() {
    const list = [];
    for (let h = 12; h <= 23; h++) {
      const val = String(h).padStart(2, '0') + ':00:00';
      list.push({ value: val, label: formatTimeLabel(val) });
    }
    return list;
  }

  function timeToMinutes(tStr) {
    const parts = String(tStr || '').split(':');
    if (parts.length < 2) return -9999;
    return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
  }

  function isSlotExpired(dateStr, timeVal, durationMinutes) {
    const dur = durationMinutes || 60;
    const tClean = String(timeVal || '00:00:00').slice(0, 8);
    const start = new Date(String(dateStr) + 'T' + (tClean.length === 5 ? tClean + ':00' : tClean));
    if (isNaN(start.getTime())) return false;
    const expiresAt = start.getTime() + dur * 60 * 1000;
    return expiresAt <= Date.now();
  }

  function isTableReservedForSlot(reservedSlots, tableNum, dateStr, timeVal, durationMinutes) {
    const dur = durationMinutes || 60;
    const reqMin = timeToMinutes(timeVal);
    return (reservedSlots || []).some(function (rs) {
      if (Number(rs.table_number) !== Number(tableNum)) return false;
      if (String(rs.booking_date) !== String(dateStr)) return false;
      if (String(rs.status).toLowerCase() !== 'reserved') return false;
      if (isSlotExpired(rs.booking_date, rs.booking_time, dur)) return false;
      const slotMin = timeToMinutes(rs.booking_time);
      return Math.abs(slotMin - reqMin) < dur;
    });
  }

  function getCartSummary(cart, menuItems) {
    const items = [];
    let subtotal = 0;
    let totalCount = 0;
    const c = cart || {};
    Object.keys(c).forEach(function (idKey) {
      const qty = parseInt(c[idKey], 10) || 0;
      if (qty <= 0) return;
      const menuItem = (menuItems || []).find(function (m) { return Number(m.id) === Number(idKey); });
      if (!menuItem) return;
      const lineTotal = Number(menuItem.price) * qty;
      subtotal += lineTotal;
      totalCount += qty;
      items.push({
        id: menuItem.id,
        name: menuItem.name,
        category: menuItem.category,
        image: menuItem.image,
        price: Number(menuItem.price),
        quantity: qty,
        line_total: lineTotal
      });
    });
    return { items: items, subtotal: subtotal, total: subtotal, totalCount: totalCount };
  }

  function pruneExpiredStaticState(durationMinutes) {
    const dur = durationMinutes || 60;
    let slots = [];
    let slotsChanged = false;
    const rawSlots = localStorage.getItem(STATIC_SLOTS_KEY);
    if (rawSlots !== null) {
      try {
        const parsed = JSON.parse(rawSlots || '[]');
        if (Array.isArray(parsed)) {
          slots = parsed.map(function (rs) {
            if (String(rs.status).toLowerCase() === 'reserved' && isSlotExpired(rs.booking_date, rs.booking_time, dur)) {
              slotsChanged = true;
              return Object.assign({}, rs, { status: 'Completed' });
            }
            return rs;
          });
        }
      } catch (e) {}
      if (slotsChanged) {
        try { localStorage.setItem(STATIC_SLOTS_KEY, JSON.stringify(slots)); } catch (e) {}
      }
    }

    let bookingsChanged = false;
    try {
      const rawBookings = JSON.parse(localStorage.getItem(STATIC_BOOKINGS_KEY) || '[]');
      if (Array.isArray(rawBookings)) {
        const updatedBookings = rawBookings.map(function (b) {
          if (b && b.status === 'Confirmed' && isSlotExpired(b.booking_date, b.booking_time, dur)) {
            bookingsChanged = true;
            return Object.assign({}, b, { status: 'Completed' });
          }
          return b;
        });
        if (bookingsChanged) {
          localStorage.setItem(STATIC_BOOKINGS_KEY, JSON.stringify(updatedBookings));
        }
      }
    } catch (e) {}

    return slots.filter(function (rs) {
      return String(rs.status).toLowerCase() === 'reserved' && !isSlotExpired(rs.booking_date, rs.booking_time, dur);
    });
  }

  async function fetchBookingSystemData(options) {
    const opts = options || {};
    const params = [];
    if (opts.booking_date) params.push('booking_date=' + encodeURIComponent(opts.booking_date));
    if (opts.booking_time) params.push('booking_time=' + encodeURIComponent(opts.booking_time));
    params.push('_t=' + Date.now());
    const url = 'get_tables.php?' + params.join('&');

    let res;
    try {
      res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
    } catch (networkErr) {
      // Transient network error on an active backend: never fabricate available tables
      return {
        isStaticHost: false,
        backendError: true,
        errorMessage: 'Unable to load live table availability right now. Retrying...',
        tables: [],
        table_options: FALLBACK_OPTIONS.slice(),
        reserved_slots: [],
        time_slots: buildDefaultTimeSlots(),
        menu_items: FALLBACK_MENU.slice(),
        settings: {
          opening_hour: '12:00',
          closing_hour: '23:00',
          booking_duration_minutes: 60,
          max_party_size: 50,
          advance_booking_days: 30,
          today: getTodayString(),
          max_date: addDays(getTodayString(), 30)
        }
      };
    }

    const contentType = res.headers.get('content-type') || '';
    if (contentType.indexOf('application/json') !== -1) {
      let data = null;
      try {
        data = await res.json();
      } catch (parseErr) {
        data = null;
      }
      if (!res.ok || !data || !data.success) {
        // Real PHP backend returned an error — never invent fake available tables
        return {
          isStaticHost: false,
          backendError: true,
          errorMessage: (data && data.message) ? data.message : 'Unable to load live table availability right now. Retrying...',
          tables: [],
          table_options: FALLBACK_OPTIONS.slice(),
          reserved_slots: [],
          time_slots: buildDefaultTimeSlots(),
          menu_items: FALLBACK_MENU.slice(),
          settings: {
            opening_hour: '12:00',
            closing_hour: '23:00',
            booking_duration_minutes: 60,
            max_party_size: 50,
            advance_booking_days: 30,
            today: getTodayString(),
            max_date: addDays(getTodayString(), 30)
          }
        };
      }
      return {
        isStaticHost: false,
        backendError: false,
        tables: data.tables || [],
        table_options: data.table_options || FALLBACK_OPTIONS.slice(),
        reserved_slots: data.reserved_slots || [],
        time_slots: data.time_slots || buildDefaultTimeSlots(),
        menu_items: data.menu_items || FALLBACK_MENU.slice(),
        settings: Object.assign({
          opening_hour: '12:00',
          closing_hour: '23:00',
          booking_duration_minutes: 60,
          max_party_size: 50,
          advance_booking_days: 30,
          today: getTodayString(),
          max_date: addDays(getTodayString(), 30)
        }, data.settings || {})
      };
    }

    // Check whether this host is a static file server (serves raw PHP source or 404)
    // vs a live PHP/MySQL server that encountered an error. Never fabricate available tables on DB errors.
    let rawText = '';
    try {
      rawText = await res.text();
    } catch (e) {}
    const trimmed = String(rawText || '').trim();
    const isRawPhpSource = trimmed.indexOf('<?php') === 0;
    const host = (window.location && window.location.hostname) ? String(window.location.hostname).toLowerCase() : '';
    const isLocalServer = host === '127.0.0.1' || host === '::1' || host.indexOf('local') === 0;
    const isGenuineStaticHost = !isLocalServer && (isRawPhpSource || res.status === 404);

    if (!isGenuineStaticHost) {
      return {
        isStaticHost: false,
        backendError: true,
        errorMessage: 'Unable to load live table availability from the database right now. Retrying...',
        tables: [],
        table_options: FALLBACK_OPTIONS.slice(),
        reserved_slots: [],
        time_slots: buildDefaultTimeSlots(),
        menu_items: FALLBACK_MENU.slice(),
        settings: {
          opening_hour: '12:00',
          closing_hour: '23:00',
          booking_duration_minutes: 60,
          max_party_size: 50,
          advance_booking_days: 30,
          today: getTodayString(),
          max_date: addDays(getTodayString(), 30)
        }
      };
    }

    // Static host fallback when server-side PHP endpoints are unavailable
    const todayStr = getTodayString();
    const durationMinutes = 60;
    const activeSlots = pruneExpiredStaticState(durationMinutes);
    const staticTables = FALLBACK_TABLES.map(function (t) {
      const isBooked = (opts.booking_date && opts.booking_time)
        ? isTableReservedForSlot(activeSlots, t.table_number, opts.booking_date, opts.booking_time, durationMinutes)
        : activeSlots.some(function (rs) { return Number(rs.table_number) === Number(t.table_number); });
      return Object.assign({}, t, {
        booking_status: isBooked ? 'BOOKED' : 'AVAILABLE',
        is_booked: isBooked,
        slot_status: isBooked ? 'BOOKED' : 'AVAILABLE'
      });
    });
    return {
      isStaticHost: true,
      backendError: false,
      tables: staticTables,
      table_options: FALLBACK_OPTIONS.slice(),
      reserved_slots: activeSlots,
      time_slots: buildDefaultTimeSlots(),
      menu_items: FALLBACK_MENU.slice(),
      settings: {
        opening_hour: '12:00',
        closing_hour: '23:00',
        booking_duration_minutes: durationMinutes,
        max_party_size: 50,
        advance_booking_days: 30,
        today: todayStr,
        max_date: addDays(todayStr, 30)
      }
    };
  }

  function updateHeaderCartBadge(cart) {
    const el = document.getElementById('headerCartBadge');
    if (!el) return;
    let total = 0;
    const c = cart || {};
    Object.keys(c).forEach(function (k) { total += parseInt(c[k], 10) || 0; });
    el.textContent = String(total);
  }

  window.ZaikaBooking = {
    MENU_CATEGORIES: MENU_CATEGORIES,
    STATIC_BOOKINGS_KEY: STATIC_BOOKINGS_KEY,
    STATIC_SLOTS_KEY: STATIC_SLOTS_KEY,
    SLOT_WARNING_TEXT: 'Please select another date or time for booking this table.',
    loadDraft: loadDraft,
    saveDraft: saveDraft,
    clearDraft: clearDraft,
    formatRs: formatRs,
    formatTimeLabel: formatTimeLabel,
    getTodayString: getTodayString,
    addDays: addDays,
    isSlotExpired: isSlotExpired,
    pruneExpiredStaticState: pruneExpiredStaticState,
    isTableReservedForSlot: isTableReservedForSlot,
    getCartSummary: getCartSummary,
    fetchBookingSystemData: fetchBookingSystemData,
    updateHeaderCartBadge: updateHeaderCartBadge
  };
})(window);
