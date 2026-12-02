/**
 * Persian Datepicker — Self-contained v2
 * بدون هیچ وابستگی — fully local
 */
(function (global) {
    'use strict';

    // ═══════════════════════════════════════════════════════
    // تبدیل Jalali ↔ Gregorian
    // ═══════════════════════════════════════════════════════

    function g2j(gy, gm, gd) {
        var g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        var gy2 = (gm > 2) ? (gy + 1) : gy;
        var days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4)
                 - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400)
                 + gd + g_d_m[gm - 1];
        var jy = -1595 + (33 * Math.floor(days / 12053));
        days %= 12053;
        jy += 4 * Math.floor(days / 1461);
        days %= 1461;
        if (days > 365) {
            jy += Math.floor((days - 1) / 365);
            days = (days - 1) % 365;
        }
        var jm, jd;
        if (days < 186) {
            jm = 1 + Math.floor(days / 31);
            jd = 1 + (days % 31);
        } else {
            jm = 7 + Math.floor((days - 186) / 30);
            jd = 1 + ((days - 186) % 30);
        }
        return [jy, jm, jd];
    }

    function j2g(jy, jm, jd) {
        jy += 1595;
        var days = -355668 + (365 * jy) + (Math.floor(jy / 33) * 8)
                 + Math.floor(((jy % 33) + 3) / 4) + jd
                 + ((jm < 7) ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
        var gy = 400 * Math.floor(days / 146097);
        days %= 146097;
        if (days > 36524) {
            gy += 100 * Math.floor(--days / 36524);
            days %= 36524;
            if (days >= 365) days++;
        }
        gy += 4 * Math.floor(days / 1461);
        days %= 1461;
        if (days > 365) {
            gy += Math.floor((days - 1) / 365);
            days = (days - 1) % 365;
        }
        var gd = days + 1;
        var sal_a = [0, 31,
            ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0)) ? 29 : 28,
            31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        var gm;
        for (gm = 0; gm < 13 && gd > sal_a[gm]; gm++) gd -= sal_a[gm];
        return [gy, gm, gd];
    }

    function isLeapJalali(jy) {
        var breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210,
                      1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];
        var jp = breaks[0], jump = 0;
        for (var i = 1; i < breaks.length; i++) {
            var jm = breaks[i];
            jump = jm - jp;
            if (jy < jm) break;
            jp = jm;
        }
        var n = jy - jp;
        if (jump - n < 6) n = n - jump + Math.floor((jump + 4) / 33) * 33;
        var leap = ((n + 1) % 33 - 1) % 4;
        if (leap === -1) leap = 4;
        return leap === 0;
    }

    function monthLen(jy, jm) {
        if (jm <= 6) return 31;
        if (jm <= 11) return 30;
        return isLeapJalali(jy) ? 30 : 29;
    }

    function pad2(n) { return n < 10 ? '0' + n : '' + n; }

    function toLatinDigits(s) {
        return String(s)
            .replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
            .replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
    }

    function toPersianDigits(s) {
        return String(s).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; });
    }

    var MONTHS = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
                  'مهر','آبان','آذر','دی','بهمن','اسفند'];
    var WEEKDAYS = ['ش','ی','د','س','چ','پ','ج'];

    // ═══════════════════════════════════════════════════════
    // Datepicker
    // ═══════════════════════════════════════════════════════

    function Datepicker(input) {
        this.input = input;
        this.popup = null;
        this.selected = null;
        this.viewYear = null;
        this.viewMonth = null;
        this._scrollHandler = null;
        this._resizeHandler = null;
        this._init();
    }

    Datepicker.prototype._init = function () {
        var self = this;

        // ─── پارس مقدار اولیه ───
        var initial = toLatinDigits((this.input.value || '').trim());
        var m = initial.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/);
        if (m) {
            this.selected = [parseInt(m[1], 10), parseInt(m[2], 10), parseInt(m[3], 10)];
            this.viewYear = this.selected[0];
            this.viewMonth = this.selected[1];
        } else {
            var now = new Date();
            var j = g2j(now.getFullYear(), now.getMonth() + 1, now.getDate());
            this.viewYear = j[0];
            this.viewMonth = j[1];
        }

        this.input.setAttribute('autocomplete', 'off');
        this.input.setAttribute('readonly', 'readonly');
        this.input.style.cursor = 'pointer';

        // ─── رویدادها ───
        this.input.addEventListener('focus', function () {
            self.show();
        });
        this.input.addEventListener('click', function (e) {
            e.stopPropagation();
            self.show();
        });
        this.input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') self.hide();
        });

        // ─── کلیک بیرون: بستن ───
        this._outsideClick = function (e) {
            if (!self.popup) return;
            if (self.popup.contains(e.target)) return;
            if (e.target === self.input) return;
            self.hide();
        };
        document.addEventListener('mousedown', this._outsideClick, true);
    };

    Datepicker.prototype.show = function () {
        if (this.popup) return;

        var self = this;
        var rect = this.input.getBoundingClientRect();

        // ─── ساخت popup ───
        this.popup = document.createElement('div');
        this.popup.className = 'pdp-popup';
        this.popup.style.position = 'fixed';
        this.popup.style.zIndex = '2147483000';
        document.body.appendChild(this.popup);

        this._render();

        // ─── تعیین موقعیت (viewport coords چون fixed است) ───
        var pr = this.popup.getBoundingClientRect();
        var popupW = pr.width  || 290;
        var popupH = pr.height || 340;

        var top  = rect.bottom + 4;
        var left = rect.left;

        // سرریز افقی
        if (left + popupW > window.innerWidth - 8) {
            left = window.innerWidth - popupW - 8;
        }
        if (left < 8) left = 8;

        // سرریز عمودی
        if (top + popupH > window.innerHeight - 8) {
            // اگر فضای بالا کافی است، بالای input برو
            if (rect.top > popupH + 8) {
                top = rect.top - popupH - 4;
            } else {
                // در غیر این صورت، هرچه هست فیت کن
                top = Math.max(8, window.innerHeight - popupH - 8);
            }
        }

        this.popup.style.top  = top  + 'px';
        this.popup.style.left = left + 'px';

        // ─── بستن روی اسکرول یا resize ───
        this._scrollHandler = function () { self.hide(); };
        this._resizeHandler = function () { self.hide(); };
        window.addEventListener('scroll', this._scrollHandler, { passive: true, capture: true });
        window.addEventListener('resize', this._resizeHandler, { passive: true });
    };

    Datepicker.prototype.hide = function () {
        if (this.popup) {
            this.popup.remove();
            this.popup = null;
        }
        if (this._scrollHandler) {
            window.removeEventListener('scroll', this._scrollHandler, { capture: true });
            this._scrollHandler = null;
        }
        if (this._resizeHandler) {
            window.removeEventListener('resize', this._resizeHandler);
            this._resizeHandler = null;
        }
    };

    Datepicker.prototype._render = function () {
        var self = this;
        var popup = this.popup;
        popup.innerHTML = '';

        // ═══════ Header ═══════
        var header = document.createElement('div');
        header.className = 'pdp-header';

        // ⚡ prev: on right in RTL, arrow points RIGHT (›)
        var prev = document.createElement('button');
        prev.type = 'button';
        prev.className = 'pdp-nav';
        prev.setAttribute('aria-label', 'ماه قبل');
        prev.textContent = '›';        // RIGHT chevron
        prev.addEventListener('click', function (e) {
            e.stopPropagation();
            self._prevMonth();
        });

        var title = document.createElement('div');
        title.className = 'pdp-title';
        title.textContent = MONTHS[self.viewMonth - 1] + ' ' + toPersianDigits(self.viewYear);

        // ⚡ next: on left in RTL, arrow points LEFT (‹)
        var next = document.createElement('button');
        next.type = 'button';
        next.className = 'pdp-nav';
        next.setAttribute('aria-label', 'ماه بعد');
        next.textContent = '‹';        // LEFT chevron
        next.addEventListener('click', function (e) {
            e.stopPropagation();
            self._nextMonth();
        });

        header.appendChild(prev);
        header.appendChild(title);
        header.appendChild(next);
        popup.appendChild(header);

        // ═══════ Weekdays ═══════
        var wk = document.createElement('div');
        wk.className = 'pdp-weekdays';
        WEEKDAYS.forEach(function (w) {
            var el = document.createElement('div');
            el.className = 'pdp-weekday';
            el.textContent = w;
            wk.appendChild(el);
        });
        popup.appendChild(wk);

        // ═══════ Grid ═══════
        var grid = document.createElement('div');
        grid.className = 'pdp-grid';

        // روز اول ماه چه روزی از هفته است؟
        var g = j2g(self.viewYear, self.viewMonth, 1);
        var firstJS = new Date(g[0], g[1] - 1, g[2]).getDay();
        // نگاشت: Saturday(6)→0، Sunday(0)→1، ...
        var startOffset = (firstJS + 1) % 7;

        for (var i = 0; i < startOffset; i++) {
            var b = document.createElement('div');
            b.className = 'pdp-day pdp-blank';
            grid.appendChild(b);
        }

        var today = new Date();
        var tJ = g2j(today.getFullYear(), today.getMonth() + 1, today.getDate());
        var days = monthLen(self.viewYear, self.viewMonth);

        for (var d = 1; d <= days; d++) {
            (function (day) {
                var el = document.createElement('button');
                el.type = 'button';
                el.className = 'pdp-day';
                el.textContent = toPersianDigits(day);

                if (tJ[0] === self.viewYear && tJ[1] === self.viewMonth && tJ[2] === day) {
                    el.classList.add('pdp-today');
                }
                if (self.selected &&
                    self.selected[0] === self.viewYear &&
                    self.selected[1] === self.viewMonth &&
                    self.selected[2] === day) {
                    el.classList.add('pdp-selected');
                }

                el.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    self._pick(day);
                });

                grid.appendChild(el);
            })(d);
        }
        popup.appendChild(grid);

        // ═══════ Footer ═══════
        var footer = document.createElement('div');
        footer.className = 'pdp-footer';

        var todayBtn = document.createElement('button');
        todayBtn.type = 'button';
        todayBtn.className = 'pdp-today-btn';
        todayBtn.textContent = 'امروز';
        todayBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            self._pickToday();
        });

        var clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'pdp-clear-btn';
        clearBtn.textContent = 'پاک کردن';
        clearBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            self.input.value = '';
            self.selected = null;
            self.input.dispatchEvent(new Event('change', { bubbles: true }));
            self.hide();
        });

        footer.appendChild(todayBtn);
        footer.appendChild(clearBtn);
        popup.appendChild(footer);
    };

    // ═══════════════════════════════════════════════════════
    // عملیات
    // ═══════════════════════════════════════════════════════

    Datepicker.prototype._prevMonth = function () {
        if (--this.viewMonth < 1) { this.viewMonth = 12; this.viewYear--; }
        this._render();
    };

    Datepicker.prototype._nextMonth = function () {
        if (++this.viewMonth > 12) { this.viewMonth = 1; this.viewYear++; }
        this._render();
    };

    Datepicker.prototype._pick = function (day) {
        this.selected = [this.viewYear, this.viewMonth, day];
        // ⚡ مقدار لاتین ذخیره می‌شود (برای DB)
        this.input.value = pad2(this.viewYear) + '/' + pad2(this.viewMonth) + '/' + pad2(day);
        this.input.dispatchEvent(new Event('input',  { bubbles: true }));
        this.input.dispatchEvent(new Event('change', { bubbles: true }));
        this.hide();
    };

    Datepicker.prototype._pickToday = function () {
        var today = new Date();
        var j = g2j(today.getFullYear(), today.getMonth() + 1, today.getDate());
        this.selected = j;
        this.input.value = pad2(j[0]) + '/' + pad2(j[1]) + '/' + pad2(j[2]);
        this.input.dispatchEvent(new Event('input',  { bubbles: true }));
        this.input.dispatchEvent(new Event('change', { bubbles: true }));
        this.hide();
    };

    // ═══════════════════════════════════════════════════════
    // Public API
    // ═══════════════════════════════════════════════════════

    global.initPersianDatepickers = function (sel) {
        sel = sel || 'input.datepicker';
        document.querySelectorAll(sel).forEach(function (el) {
            if (el.dataset.pdpInit === '1') return;
            el.dataset.pdpInit = '1';
            new Datepicker(el);
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { initPersianDatepickers(); });
    } else {
        initPersianDatepickers();
    }
})(window);