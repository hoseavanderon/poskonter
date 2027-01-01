<script>
    function kamusService() {
        const kamusBase = @json(route('kamus.service'));
        const kamusUi = @json($kamusUi ?? 'pos');
        return {
            ui: kamusUi,
            loading: false,
            saving: false,
            error: '',
            query: '',
            brandFilter: '',
            viewMode: 'grid',
            searchOpen: false,
            highlightIndex: 0,
            brands: [],
            types: [],
            devices: [],
            lcdGroups: [],
            edit: { kind: '', id: null, typeId: null, value: '' },
            skipBlur: false,
            brandEditLock: false,
            modal: { kind: '', value: '', brandId: '', deviceA: '', deviceB: '', groupId: '', anchorLabel: '', labels: [], draft: '' },
            selectOpen: '',
            toast: { show: false, ok: true, message: '' },
            toastTimer: null,
            copiedDeviceId: null,
            copyTimer: null,
            statusNote: '',
            statusTimer: null,

            get filteredDevices() {
                return this.devices
                    .filter((device) => this.deviceMatches(device))
                    .sort((a, b) => this.compareDevices(a, b));
            },

            get filteredLcdGroups() {
                const q = this.query.trim().toLowerCase();
                return this.devices.filter((device) => {
                    const labels = device.lcd_labels || [];
                    if (!labels.length) return false;
                    if (this.brandFilter && Number(device.repair_brand_id) !== Number(this.brandFilter)) return false;
                    if (!q) return true;
                    return this.deviceLabel(device).toLowerCase().includes(q)
                        || String(device.brand || '').toLowerCase().includes(q)
                        || labels.some((row) => String(row.label || '').toLowerCase().includes(q));
                }).sort((a, b) => this.compareDevices(a, b));
            },

            get searchSuggestions() {
                const q = this.query.trim().toLowerCase();
                if (!q) return [];
                return this.devices
                    .map((device) => {
                        const direct = this.deviceLabel(device).toLowerCase().includes(q)
                            || String(device.brand || '').toLowerCase().includes(q)
                            || String(device.model || '').toLowerCase().includes(q);
                        const peer = this.deviceLcdPeers(device).find((row) => String(row.label || '').toLowerCase().includes(q));
                        if (!direct && !peer) return null;
                        return {
                            device,
                            lcdMatch: !direct && peer ? peer.label : '',
                        };
                    })
                    .filter(Boolean)
                    .sort((a, b) => this.compareDevices(a.device, b.device))
                    .slice(0, 5);
            },

            csrf() {
                return document.querySelector('meta[name="csrf-token"]')?.content || '';
            },

            showToast(message, ok = true) {
                if (this.ui === 'filament' && window.FilamentNotification) {
                    const notification = new FilamentNotification().title(message);
                    if (ok) notification.success();
                    else notification.danger();
                    notification.send();
                } else {
                    this.toast = { show: true, ok, message };
                    clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => { this.toast.show = false; }, 1800);
                }
                if (ok) this.flashStatus(message);
            },

            flashStatus(message) {
                this.statusNote = message;
                clearTimeout(this.statusTimer);
                this.statusTimer = setTimeout(() => { this.statusNote = ''; }, 1800);
            },

            async request(url, options = {}) {
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrf(),
                        ...(options.headers || {}),
                    },
                    ...options,
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const firstError = data.errors ? Object.values(data.errors)[0] : null;
                    throw new Error((firstError && firstError[0]) || data.message || 'Gagal menyimpan kamus service.');
                }
                if (data.dictionary) this.apply(data.dictionary);
                return data;
            },

            apply(payload) {
                this.brands = payload.brands || [];
                this.types = payload.types || [];
                this.devices = payload.devices || [];
                this.lcdGroups = payload.lcd_groups || [];
                this.$nextTick(() => this.syncBrandSwitch({ instant: true }));
            },

            init() {
                this.load();
                this.bindViewSwitch();
                this.bindBrandSwitch();
                this.$watch('viewMode', () => {
                    this.$nextTick(() => this.syncViewSwitch());
                });
                this.$watch('brandFilter', () => {
                    this.$nextTick(() => this.syncBrandSwitch({ scroll: true }));
                });
                this.$watch('edit.kind', (kind) => {
                    if (kind !== 'brand') return;
                    const focus = (attempt = 0) => {
                        if (this.edit.kind !== 'brand') return;
                        const input = [...this.$el.querySelectorAll('.kamus-brand-edit')]
                            .find((node) => node.getClientRects().length > 0);
                        if (!input) {
                            if (attempt < 40) setTimeout(() => focus(attempt + 1), 40);
                            return;
                        }
                        input.focus();
                        input.select?.();
                        if (document.activeElement !== input && attempt < 40) setTimeout(() => focus(attempt + 1), 40);
                    };
                    this.$nextTick(() => focus());
                });
                document.addEventListener('click', (event) => {
                    if (!event.target.closest('.kamus-search-wrap')) this.searchOpen = false;
                });
            },

            setViewMode(mode) {
                this.viewMode = mode;
            },

            bindViewSwitch() {
                this.$nextTick(() => {
                    this.syncViewSwitch({ instant: true });
                    requestAnimationFrame(() => this.syncViewSwitch({ instant: true }));
                    if (this._viewSwitchBound) return;
                    this._viewSwitchBound = true;
                    const track = this.$refs.viewSwitch;
                    if (track && typeof ResizeObserver !== 'undefined') {
                        this._viewSwitchRo = new ResizeObserver(() => this.syncViewSwitch({ instant: true }));
                        this._viewSwitchRo.observe(track);
                    }
                    window.addEventListener('resize', () => this.syncViewSwitch({ instant: true }));
                    if (typeof IntersectionObserver !== 'undefined') {
                        this._viewSwitchIo = new IntersectionObserver(() => this.syncViewSwitch({ instant: true }));
                        this._viewSwitchIo.observe(this.$el);
                    }
                    if (document.fonts && document.fonts.ready) {
                        document.fonts.ready.then(() => this.syncViewSwitch({ instant: true }));
                    }
                });
            },

            syncViewSwitch(opts = {}) {
                const track = this.$refs.viewSwitch;
                const wrap = track?.closest('.kamus-switch');
                const btn = track?.querySelector(`[data-kamus-mode="${this.viewMode}"]`);
                const pill = track?.querySelector('.kamus-switch-pill');
                if (!track || !wrap || !btn || !pill) return;

                const x = btn.offsetLeft;
                const w = btn.offsetWidth;
                const h = btn.offsetHeight;
                if (w <= 0 || h <= 0) return;

                const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const ready = wrap.classList.contains('is-ready');
                const instant = opts.instant || reduce || !ready;

                if (instant) wrap.classList.add('noanim');

                pill.style.width = `${w}px`;
                pill.style.height = `${h}px`;
                pill.style.transform = `translate3d(${x}px, 0, 0)`;

                if (!ready) {
                    void pill.offsetWidth;
                    wrap.classList.add('is-ready');
                }

                if (instant) {
                    void pill.offsetWidth;
                    requestAnimationFrame(() => wrap.classList.remove('noanim'));
                }
            },

            pageVisible() {
                return this.$el.getClientRects().length > 0;
            },

            async load() {
                this.loading = true;
                this.error = '';
                try {
                    const data = await this.request(kamusBase);
                    this.apply(data);
                } catch (error) {
                    this.error = error.message;
                } finally {
                    this.loading = false;
                }
            },

            formatPrice(value) {
                if (value === undefined || value === null || value === '') return '—';
                return String(value);
            },

            hasPrice(device, type) {
                const value = device?.prices?.[type.id];
                return !(value === undefined || value === null || value === '');
            },

            priceDensity() {
                const count = this.types.length;
                if (count <= 4) return 'cozy';
                if (count <= 6) return 'compact';
                if (count <= 9) return 'tight';
                return 'mini';
            },

            fullDevice(device) {
                if (!device) return null;
                return this.devices.find((row) => Number(row.id) === Number(device.id)) || device;
            },

            lcdPriceLabel(device) {
                const type = this.lcdType();
                const full = this.fullDevice(device);
                if (!full || !type) return '—';
                return this.formatPrice(full.prices?.[type.id]);
            },

            lcdType() {
                return this.types.find((type) => String(type.name || '').toLowerCase().includes('ganti lcd'))
                    || this.types.find((type) => String(type.name || '').toLowerCase().includes('lcd'))
                    || this.types[0]
                    || null;
            },

            brandLabel(id) {
                const brand = this.brands.find((row) => Number(row.id) === Number(id));
                return brand ? brand.brand : '';
            },

            selectedDeviceLabel(id) {
                const device = this.devices.find((row) => Number(row.id) === Number(id));
                return device ? this.deviceLabel(device) : '';
            },

            toggleSelect(key) {
                this.selectOpen = this.selectOpen === key ? '' : key;
            },

            closeSelect() {
                this.selectOpen = '';
            },

            chooseBrand(id) {
                this.modal.brandId = String(id);
                this.closeSelect();
            },

            chooseDevice(field, id) {
                this.modal[field] = String(id);
                this.closeSelect();
            },

            brandDeviceCount(id) {
                return this.devices.filter((device) => Number(device.repair_brand_id) === Number(id)).length;
            },

            deviceLabel(device) {
                return [device?.brand, device?.model].filter(Boolean).join(' ');
            },

            compareDevices(a, b) {
                const brand = String(a?.brand || '').localeCompare(String(b?.brand || ''), 'id', { sensitivity: 'base' });
                if (brand) return brand;
                return String(a?.model || '').localeCompare(String(b?.model || ''), 'id', { numeric: true, sensitivity: 'base' });
            },

            padIndex(index) {
                return '#' + String(index + 1).padStart(2, '0');
            },

            deviceLcdPeers(device) {
                return (device?.lcd_labels || []).filter((row) => String(row.label || '').trim() !== '');
            },

            lcdShareText(device) {
                const name = this.deviceLabel(device) || 'Tipe HP';
                const peers = this.deviceLcdPeers(device)
                    .map((peer) => String(peer.label || '').trim())
                    .filter(Boolean);
                const lines = ['*Persamaan LCD*', '*' + name + '*', ''];
                if (!peers.length) {
                    lines.push('Belum ada persamaan LCD.');
                } else {
                    peers.forEach((label) => lines.push('• ' + label));
                }
                return lines.join('\n');
            },

            copyText(text) {
                const fallback = () => {
                    const area = document.createElement('textarea');
                    area.value = text;
                    area.setAttribute('readonly', '');
                    area.style.position = 'fixed';
                    area.style.left = '-9999px';
                    document.body.appendChild(area);
                    area.select();
                    const ok = document.execCommand('copy');
                    document.body.removeChild(area);
                    if (!ok) throw new Error('copy failed');
                };

                if (navigator.clipboard && window.isSecureContext) {
                    return navigator.clipboard.writeText(text).catch(() => fallback());
                }

                fallback();
                return Promise.resolve();
            },

            copyLcdInfo(device) {
                if (!device) return;
                this.copyText(this.lcdShareText(device))
                    .then(() => {
                        this.copiedDeviceId = device.id;
                        this.showToast('Persamaan LCD disalin');
                        clearTimeout(this.copyTimer);
                        this.copyTimer = setTimeout(() => {
                            if (this.copiedDeviceId === device.id) this.copiedDeviceId = null;
                        }, 1600);
                    })
                    .catch(() => {
                        this.showToast('Gagal menyalin teks', false);
                    });
            },

            deviceMatchKeys(device) {
                return [this.deviceLabel(device), device?.model]
                    .map((value) => String(value || '').trim().toLowerCase())
                    .filter(Boolean);
            },

            lcdGroupTitle(group) {
                const primary = this.lcdGroupPrimary(group);
                if (primary) return this.deviceLabel(primary);
                return (group?.aliases || [])[0]?.label || 'Persamaan LCD';
            },

            deviceMatches(device) {
                if (this.brandFilter && Number(device.repair_brand_id) !== Number(this.brandFilter)) return false;
                const q = this.query.trim().toLowerCase();
                if (!q) return true;
                if (this.deviceLabel(device).toLowerCase().includes(q)) return true;
                if (String(device.brand || '').toLowerCase().includes(q)) return true;
                if (String(device.model || '').toLowerCase().includes(q)) return true;
                return this.deviceLcdPeers(device).some((peer) => String(peer.label || '').toLowerCase().includes(q));
            },

            lcdGroupPrimary(device) {
                return this.fullDevice(device);
            },

            lcdGroupCode(device) {
                const brand = String(device?.brand || 'LCD').replace(/[^a-z0-9]/gi, '').slice(0, 2).toUpperCase() || 'LC';
                const model = String(device?.model || device?.id || '').replace(/[^a-z0-9]/gi, '').toUpperCase() || String(device?.id || '');
                return 'LCD-' + brand + '-' + model;
            },

            isEmptyResult() {
                if (this.viewMode === 'lcd') return !this.filteredLcdGroups.length;
                return !this.filteredDevices.length;
            },

            footerSummary() {
                if (this.viewMode === 'lcd') {
                    return 'Menampilkan ' + this.filteredLcdGroups.length + ' dari ' + this.devices.filter((device) => (device.lcd_labels || []).length).length + ' tipe HP dengan persamaan LCD';
                }
                return 'Menampilkan ' + this.filteredDevices.length + ' dari ' + this.devices.length + ' tipe HP';
            },

            bindBrandSwitch() {
                this.$nextTick(() => {
                    this.syncBrandSwitch({ instant: true });
                    requestAnimationFrame(() => this.syncBrandSwitch({ instant: true }));
                    if (this._brandSwitchBound) return;
                    this._brandSwitchBound = true;
                    const track = this.$refs.brandSwitch;
                    if (track && typeof ResizeObserver !== 'undefined') {
                        this._brandSwitchRo = new ResizeObserver(() => this.syncBrandSwitch({ instant: true }));
                        this._brandSwitchRo.observe(track);
                    }
                    window.addEventListener('resize', () => this.syncBrandSwitch({ instant: true }));
                    if (track) {
                        track.addEventListener('wheel', (event) => this.onBrandRowWheel(event), { passive: false });
                    }
                    if (document.fonts && document.fonts.ready) {
                        document.fonts.ready.then(() => this.syncBrandSwitch({ instant: true }));
                    }
                });
            },

            syncBrandSwitch(opts = {}) {
                const track = this.$refs.brandSwitch;
                const key = this.brandFilter === '' || this.brandFilter === null ? '' : String(this.brandFilter);
                const btn = [...(track?.querySelectorAll(`[data-kamus-brand="${key}"]`) || [])]
                    .find((node) => node.getClientRects().length > 0);
                const pill = track?.querySelector('.kamus-chip-pill');
                if (!track || !btn || !pill) return;

                const x = btn.offsetLeft;
                const y = btn.offsetTop;
                const w = btn.offsetWidth;
                const h = btn.offsetHeight;
                if (w <= 0 || h <= 0) return;

                const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const ready = track.classList.contains('is-ready');
                const instant = opts.instant || reduce || !ready;

                if (instant) track.classList.add('noanim');

                pill.style.width = `${w}px`;
                pill.style.height = `${h}px`;
                pill.style.transform = `translate3d(${x}px, ${y}px, 0)`;

                if (!ready) {
                    void pill.offsetWidth;
                    track.classList.add('is-ready');
                }

                if (instant) {
                    void pill.offsetWidth;
                    requestAnimationFrame(() => track.classList.remove('noanim'));
                }

                if (opts.scroll) this.scrollActiveBrandIntoView(btn);
            },

            onBrandRowWheel(event) {
                const track = this.$refs.brandSwitch;
                if (!track || track.scrollWidth <= track.clientWidth + 1) return;
                if (Math.abs(event.deltaY) <= Math.abs(event.deltaX)) return;
                track.scrollLeft += event.deltaY;
                event.preventDefault();
            },

            scrollActiveBrandIntoView(btn) {
                const track = this.$refs.brandSwitch;
                if (!track || !btn) return;
                const left = btn.offsetLeft;
                const right = left + btn.offsetWidth;
                const viewLeft = track.scrollLeft;
                const viewRight = viewLeft + track.clientWidth;
                if (left < viewLeft + 8) {
                    track.scrollTo({ left: Math.max(0, left - 8), behavior: 'smooth' });
                } else if (right > viewRight - 8) {
                    track.scrollTo({ left: right - track.clientWidth + 8, behavior: 'smooth' });
                }
            },

            selectBrand(id) {
                this.brandFilter = id === '' || id === null ? '' : id;
            },

            clearSearch() {
                this.query = '';
                this.searchOpen = false;
                this.$refs.searchInput?.focus();
            },

            resetFilters() {
                this.query = '';
                this.brandFilter = '';
                this.searchOpen = false;
            },

            applySuggestion(item) {
                this.query = this.deviceLabel(item.device);
                this.searchOpen = false;
            },

            moveHighlight(step) {
                if (!this.searchSuggestions.length) return;
                const max = this.searchSuggestions.length - 1;
                this.highlightIndex = Math.min(max, Math.max(0, this.highlightIndex + step));
            },

            chooseHighlighted() {
                const item = this.searchSuggestions[this.highlightIndex];
                if (item) this.applySuggestion(item);
                else this.searchOpen = false;
            },

            jumpToLcd(peer) {
                this.viewMode = 'lcd';
                this.query = peer?.label || this.deviceLabel(peer);
                this.searchOpen = false;
            },

            jumpToLcdAlias(alias) {
                const device = this.devices.find((row) => Number(row.id) === Number(alias?.repair_device_id));
                if (device) {
                    this.jumpToGrid(device);
                    return;
                }
                this.query = alias?.label || '';
                this.searchOpen = false;
            },

            jumpToGrid(device) {
                if (!device) return;
                this.viewMode = 'grid';
                this.query = this.deviceLabel(device);
                this.searchOpen = false;
            },

            onHeaderLcdClick() {
                if (this.viewMode === 'lcd') return this.openLcdModal();
                this.viewMode = 'lcd';
            },

            onSlash(event) {
                if (!this.pageVisible()) return;
                if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
                const tag = String(event.target?.tagName || '').toLowerCase();
                if (['input', 'textarea', 'select'].includes(tag) || event.target?.isContentEditable) return;
                event.preventDefault();
                this.$refs.searchInput?.focus();
                this.searchOpen = true;
            },

            onEscape() {
                if (this.selectOpen) return this.closeSelect();
                if (this.modal.kind) return this.closeModal();
                if (this.searchOpen) {
                    this.searchOpen = false;
                    return;
                }
                if (this.edit.kind) this.cancelEdit();
            },

            openModal(kind) {
                this.selectOpen = '';
                this.modal = { kind, value: '', brandId: '', deviceA: '', deviceB: '', groupId: '', anchorLabel: '', labels: [], draft: '' };
                this.$nextTick(() => document.querySelector('[data-kamus-modal]')?.focus());
            },

            openDeviceModal() {
                this.openModal('device');
            },

            openLcdModal(device = null) {
                if (!device) {
                    this.viewMode = 'lcd';
                    return;
                }
                this.selectOpen = '';
                this.modal = {
                    kind: 'lcd',
                    value: '',
                    brandId: '',
                    deviceA: String(device.id),
                    deviceB: '',
                    groupId: '',
                    anchorLabel: this.deviceLabel(device),
                    labels: (device.lcd_labels || []).map((row) => row.label),
                    draft: '',
                };
                this.$nextTick(() => this.$refs.lcdAliasInput?.focus());
            },

            openLcdGroup(device) {
                this.openLcdModal(device);
            },

            closeModal() {
                this.selectOpen = '';
                this.modal = { kind: '', value: '', brandId: '', deviceA: '', deviceB: '', groupId: '', anchorLabel: '', labels: [], draft: '' };
            },

            onLcdAliasKey(event) {
                if (event.key === ' ' || event.code === 'Space') {
                    const draft = String(this.modal.draft || '');
                    if (!draft.trim()) {
                        event.preventDefault();
                        return;
                    }
                    if (/\s$/.test(draft)) {
                        event.preventDefault();
                        this.commitLcdDraft(false);
                    }
                    return;
                }
                if (event.key === 'Backspace' && !String(this.modal.draft || '') && this.modal.labels.length) {
                    event.preventDefault();
                    this.modal.labels.pop();
                }
            },

            commitLcdDraft(fromEnter) {
                const label = String(this.modal.draft || '').trim().replace(/\s+/g, ' ');
                this.modal.draft = '';
                if (!label) {
                    if (fromEnter) this.saveLcdPair();
                    return;
                }
                const key = label.toLowerCase();
                const exists = key === String(this.modal.anchorLabel || '').toLowerCase()
                    || this.modal.labels.some((item) => String(item).toLowerCase() === key);
                if (!exists) this.modal.labels.push(label);
                this.$nextTick(() => this.$refs.lcdAliasInput?.focus());
            },

            removeLcdLabel(index) {
                this.modal.labels.splice(index, 1);
                this.$nextTick(() => this.$refs.lcdAliasInput?.focus());
            },

            parsePrice(raw) {
                const digits = String(raw || '').replace(/[^\d]/g, '');
                if (digits === '') return null;
                return Number(digits);
            },

            async saveModal() {
                if (this.saving || !this.modal.kind) return;
                const value = this.modal.value.trim();
                if (!value) {
                    this.showToast(this.modal.kind === 'brand' ? 'Isi nama brand.' : 'Isi jenis servis.', false);
                    return;
                }
                this.saving = true;
                this.error = '';
                try {
                    if (this.modal.kind === 'brand') {
                        await this.request(kamusBase + '/brands', { method: 'POST', body: JSON.stringify({ brand: value }) });
                        this.showToast('Tersimpan');
                    } else {
                        await this.request(kamusBase + '/types', { method: 'POST', body: JSON.stringify({ name: value }) });
                        this.showToast('Tersimpan');
                    }
                    this.closeModal();
                } catch (error) {
                    this.error = error.message;
                    this.showToast(error.message, false);
                } finally {
                    this.saving = false;
                }
            },

            async saveDeviceModal() {
                if (this.saving) return;
                const model = this.modal.value.trim();
                if (!this.modal.brandId || !model) {
                    this.showToast('Pilih merek dan isi tipe HP.', false);
                    return;
                }
                this.saving = true;
                this.error = '';
                try {
                    await this.request(kamusBase + '/devices', {
                        method: 'POST',
                        body: JSON.stringify({ repair_brand_id: Number(this.modal.brandId), model }),
                    });
                    this.showToast('Tersimpan');
                    this.closeModal();
                } catch (error) {
                    this.error = error.message;
                    this.showToast(error.message, false);
                } finally {
                    this.saving = false;
                }
            },

            groupForDevice(deviceId) {
                const device = this.devices.find((row) => Number(row.id) === Number(deviceId));
                const keys = device ? this.deviceMatchKeys(device) : [];
                return this.lcdGroups.find((group) => {
                    if ((group.devices || []).some((row) => Number(row.id) === Number(deviceId))) return true;
                    return (group.aliases || []).some((alias) => Number(alias.repair_device_id) === Number(deviceId)
                        || keys.includes(String(alias.label || '').toLowerCase()));
                }) || null;
            },

            async saveLcdPair() {
                if (this.saving) return;
                this.commitLcdDraft(false);
                const labels = [];
                this.modal.labels.forEach((label) => labels.push(label));
                const unique = [];
                const seen = new Set();
                labels.forEach((label) => {
                    const clean = String(label || '').trim().replace(/\s+/g, ' ');
                    const key = clean.toLowerCase();
                    if (!clean || seen.has(key)) return;
                    seen.add(key);
                    unique.push(clean);
                });
                const deviceId = Number(this.modal.deviceA);
                if (!deviceId) {
                    this.showToast('Buka persamaan dari kartu tipe HP.', false);
                    return;
                }
                if (!unique.length) {
                    this.showToast('Ketik minimal 1 tipe HP.', false);
                    return;
                }
                this.saving = true;
                this.error = '';
                try {
                    await this.request(kamusBase + '/devices/' + deviceId + '/lcd-labels', {
                        method: 'PUT',
                        body: JSON.stringify({ labels: unique }),
                    });
                    this.showToast('Tersimpan');
                    this.closeModal();
                } catch (error) {
                    this.error = error.message;
                    this.showToast(error.message, false);
                } finally {
                    this.saving = false;
                }
            },

            beginNameEdit(device) {
                this.edit = {
                    kind: 'name',
                    id: device.id,
                    typeId: null,
                    value: this.deviceLabel(device),
                };
                const focusName = () => {
                    const input = [...this.$el.querySelectorAll('[data-kamus-edit]')]
                        .find((node) => node.getClientRects().length > 0);
                    if (!input) return;
                    input.focus();
                    input.select?.();
                };
                this.$nextTick(() => {
                    focusName();
                    setTimeout(focusName, 0);
                });
            },

            isNameEdit(deviceId) {
                return this.edit.kind === 'name' && Number(this.edit.id) === Number(deviceId);
            },

            beginBrandEdit(brand) {
                this.selectBrand(brand.id);
                this.edit = {
                    kind: 'brand',
                    id: brand.id,
                    typeId: null,
                    value: brand.brand,
                };
                this.brandEditLock = true;
                const focusBrand = (attempt = 0) => {
                    if (this.edit.kind !== 'brand') return;
                    const input = [...this.$el.querySelectorAll('.kamus-brand-edit')]
                        .find((node) => node.getClientRects().length > 0);
                    if (!input || document.activeElement !== input) {
                        if (input) {
                            input.focus();
                            input.select?.();
                        }
                        if (attempt < 16) setTimeout(() => focusBrand(attempt + 1), 30);
                        return;
                    }
                    if (input.selectionStart !== 0 || input.selectionEnd !== input.value.length) input.select?.();
                };
                this.$nextTick(() => {
                    focusBrand();
                    this.syncBrandSwitch({ instant: true });
                });
                setTimeout(() => { this.brandEditLock = false; }, 500);
            },

            isBrandEdit(brandId) {
                return this.edit.kind === 'brand' && Number(this.edit.id) === Number(brandId);
            },

            modelFromEditedName(device, value) {
                const brand = String(device?.brand || '').trim();
                let model = String(value || '').trim();
                if (brand && model.toLowerCase().startsWith(brand.toLowerCase() + ' ')) {
                    model = model.slice(brand.length).trim();
                }
                return model;
            },

            beginPriceEdit(device, type) {
                const current = device.prices[type.id];
                this.edit = {
                    kind: 'price',
                    id: device.id,
                    typeId: type.id,
                    value: current === undefined || current === null ? '' : String(current),
                };
                this.$nextTick(() => {
                    const input = [...this.$el.querySelectorAll('[data-kamus-edit]')]
                        .find((node) => node.getClientRects().length > 0);
                    if (input) {
                        input.focus();
                        input.select?.();
                    }
                });
            },

            isPriceEdit(deviceId, typeId) {
                return this.edit.kind === 'price'
                    && Number(this.edit.id) === Number(deviceId)
                    && Number(this.edit.typeId) === Number(typeId);
            },

            cancelEdit() {
                this.skipBlur = true;
                this.edit = { kind: '', id: null, typeId: null, value: '' };
                this.$nextTick(() => { this.skipBlur = false; });
            },

            async saveEdit() {
                await this.$nextTick();
                if (this.skipBlur || this.saving) return;
                if (this.edit.kind === 'name') {
                    await this.saveNameEdit();
                    return;
                }
                if (this.edit.kind === 'brand') {
                    await this.saveBrandEdit();
                    return;
                }
                if (this.edit.kind !== 'price') return;
                this.saving = true;
                this.error = '';
                try {
                    await this.request(kamusBase + '/prices', {
                        method: 'PUT',
                        body: JSON.stringify({
                            repair_device_id: this.edit.id,
                            repair_service_type_id: this.edit.typeId,
                            price: this.parsePrice(this.edit.value),
                        }),
                    });
                    this.showToast('Harga diperbarui');
                    this.cancelEdit();
                } catch (error) {
                    this.error = error.message;
                    this.showToast(error.message, false);
                } finally {
                    this.saving = false;
                }
            },

            async saveNameEdit() {
                const device = this.devices.find((row) => Number(row.id) === Number(this.edit.id));
                const typed = String(this.edit.value || '').trim();
                if (!device) {
                    this.cancelEdit();
                    return;
                }
                if (typed === this.deviceLabel(device)) {
                    this.cancelEdit();
                    return;
                }
                const model = this.modelFromEditedName(device, typed);
                if (!model) {
                    this.showToast('Nama tipe HP wajib diisi.', false);
                    return;
                }
                this.saving = true;
                this.error = '';
                try {
                    await this.request(kamusBase + '/devices/' + device.id, {
                        method: 'PATCH',
                        body: JSON.stringify({
                            repair_brand_id: device.repair_brand_id,
                            model,
                        }),
                    });
                    this.showToast('Nama diperbarui');
                    this.cancelEdit();
                } catch (error) {
                    this.error = error.message;
                    this.showToast(error.message, false);
                } finally {
                    this.saving = false;
                }
            },

            async saveBrandEdit() {
                const brand = this.brands.find((row) => Number(row.id) === Number(this.edit.id));
                const typed = String(this.edit.value || '').trim();
                if (!brand) {
                    this.cancelEdit();
                    return;
                }
                if (typed === brand.brand) {
                    this.cancelEdit();
                    return;
                }
                if (!typed) {
                    this.showToast('Nama brand wajib diisi.', false);
                    return;
                }
                this.saving = true;
                this.error = '';
                try {
                    await this.request(kamusBase + '/brands/' + brand.id, {
                        method: 'PATCH',
                        body: JSON.stringify({ brand: typed }),
                    });
                    this.showToast('Brand diperbarui');
                    this.cancelEdit();
                    this.$nextTick(() => this.syncBrandSwitch({ instant: true }));
                } catch (error) {
                    this.error = error.message;
                    this.showToast(error.message, false);
                } finally {
                    this.saving = false;
                }
            },
        };
    }
</script>
