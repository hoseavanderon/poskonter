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
            brands: [],
            types: [],
            devices: [],
            lcdGroups: [],
            lcdOpen: false,
            lcdQuery: '',
            lcdEditor: { open: false, id: null, name: '', query: '', deviceIds: [] },
            edit: { kind: '', id: null, typeId: null, value: '', brandId: '' },
            brandRename: { id: null, value: '' },
            skipBlur: false,
            brandMenuOpen: false,
            brandMenuStyle: '',
            brandPickTimer: null,
            renameFromMenu: false,
            brandPillObserver: null,
            modal: { kind: '', value: '' },
            toast: { show: false, ok: true, message: '' },
            toastTimer: null,
            ignoreOutside: false,

            get filteredDevices() {
                const q = this.query.trim().toLowerCase();
                return this.devices.filter((device) => {
                    if (this.brandFilter && Number(device.repair_brand_id) !== Number(this.brandFilter)) return false;
                    if (!q) return true;
                    return this.deviceLabel(device).toLowerCase().includes(q);
                });
            },

            get filteredLcdGroups() {
                const q = this.lcdQuery.trim().toLowerCase();
                if (!q) return this.lcdGroups;
                return this.lcdGroups.filter((group) => {
                    const hay = [
                        this.lcdGroupTitle(group),
                        ...(group.devices || []).map((device) => this.deviceLabel(device)),
                    ].join(' ').toLowerCase();
                    return hay.includes(q);
                });
            },

            get selectedLcdDevices() {
                return this.lcdEditor.deviceIds
                    .map((id) => this.devices.find((device) => Number(device.id) === Number(id)))
                    .filter(Boolean)
                    .sort((a, b) => this.deviceLabel(a).localeCompare(this.deviceLabel(b), 'id', { sensitivity: 'base' }));
            },

            get lcdPickerDevices() {
                const q = this.lcdEditor.query.trim().toLowerCase();
                return this.devices.filter((device) => {
                    if (!q) return true;
                    return this.deviceLabel(device).toLowerCase().includes(q);
                });
            },

            get lcdPickerGroups() {
                return this.groupDevicesByBrand(this.lcdPickerDevices);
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
                    return;
                }
                this.toast = { show: true, ok, message };
                clearTimeout(this.toastTimer);
                this.toastTimer = setTimeout(() => { this.toast.show = false; }, 2200);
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
            },

            init() {
                this.load();
                document.addEventListener('click', (event) => this.onDocumentClick(event));
                this.$watch('brandFilter', () => this.$nextTick(() => this.syncBrandPill()));
                this.$watch('brands', () => this.$nextTick(() => this.syncBrandPill({ instant: true })));
                this.$watch('loading', (loading) => {
                    if (!loading) this.$nextTick(() => this.syncBrandPill({ instant: true }));
                });
                this.$watch('brandRename.value', () => {
                    if (this.brandRename.id !== null) this.$nextTick(() => this.syncBrandPill({ instant: true }));
                });
                this.$nextTick(() => {
                    const track = this.$refs.brandTabs;
                    if (track && window.ResizeObserver) {
                        this.brandPillObserver = new ResizeObserver(() => this.syncBrandPill({ instant: true }));
                        this.brandPillObserver.observe(track);
                    }
                    window.addEventListener('resize', () => this.syncBrandPill({ instant: true }));
                    this.syncBrandPill({ instant: true });
                });
            },

            onDocumentClick(event) {
                if (!this.$el.isConnected || this.ignoreOutside || this.modal.kind || this.lcdOpen || this.lcdEditor.open || this.saving) return;
                if (this.brandRename.id !== null) {
                    if (event.target.closest('[data-kamus-brand-edit]')) return;
                    this.saveBrandRename();
                    return;
                }
                if (this.edit.kind !== 'new-device' && this.edit.kind !== 'device') return;
                if (event.target.closest('[data-kamus-add-form]') || event.target.closest('[data-kamus-dd-menu]')) return;
                this.saveEdit();
            },

            onBrandEditOutside(event) {
                if (event.target.closest('[data-kamus-dd-menu]')) return;
                this.closeBrandMenu(true);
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
                if (value === undefined || value === null || value === '') return '-';
                return Number(value).toLocaleString('id-ID');
            },

            brandLabel(id) {
                const brand = this.brands.find((row) => Number(row.id) === Number(id));
                return brand ? brand.brand : '';
            },

            deviceLabel(device) {
                return [device.brand, device.model].filter(Boolean).join(' ');
            },

            groupDevicesByBrand(devices) {
                const sections = new Map();
                (devices || []).forEach((device) => {
                    const brand = String(device.brand || 'Lainnya').trim() || 'Lainnya';
                    const key = brand.toLowerCase();
                    if (!sections.has(key)) sections.set(key, { brand, devices: [] });
                    sections.get(key).devices.push(device);
                });
                return Array.from(sections.values())
                    .sort((a, b) => a.brand.localeCompare(b.brand, 'id', { sensitivity: 'base' }))
                    .map((section) => ({
                        brand: section.brand,
                        devices: section.devices.slice().sort((a, b) => String(a.model || '').localeCompare(String(b.model || ''), 'id', { sensitivity: 'base' })),
                    }));
            },

            lcdGroupBrandSections(group) {
                return this.groupDevicesByBrand(group?.devices || []);
            },

            currentBrandId() {
                return (this.edit.kind === 'new-device' || this.edit.kind === 'device')
                    ? this.edit.brandId
                    : this.edit.value;
            },

            focusEdit() {
                this.$nextTick(() => {
                    const input = (this.renameFromMenu
                        ? document.querySelector('[data-kamus-dd-menu] [data-kamus-brand-edit]')
                        : document.querySelector('.kamus-chip [data-kamus-brand-edit]'))
                        || document.querySelector('[data-kamus-brand-edit]')
                        || this.$el.querySelector('[data-kamus-model]')
                        || this.$el.querySelector('[data-kamus-edit]');
                    if (!input) return;
                    input.focus();
                    if (input.select) input.select();
                });
            },

            focusModal() {
                this.$nextTick(() => {
                    const input = document.querySelector('[data-kamus-modal]');
                    if (input) input.focus();
                });
            },

            onEscape() {
                if (this.lcdEditor.open) return this.closeLcdEditor();
                if (this.lcdOpen) return this.closeLcdPanel();
                if (this.modal.kind) return this.closeModal();
                if (this.brandRename.id !== null) return this.cancelBrandRename();
                if (this.brandMenuOpen) return this.closeBrandMenu(false);
                if (this.edit.kind) this.cancelEdit();
            },

            lcdGroupTitle(group) {
                const name = String(group?.name || '').trim();
                if (name) return name;
                const index = this.lcdGroups.findIndex((row) => Number(row.id) === Number(group?.id));
                return 'Kelompok ' + ((index >= 0 ? index : 0) + 1);
            },

            openLcdPanel() {
                this.cancelBrandRename();
                this.cancelEdit();
                this.closeModal();
                this.lcdQuery = '';
                this.lcdOpen = true;
            },

            closeLcdPanel() {
                this.closeLcdEditor();
                this.lcdOpen = false;
            },

            openLcdEditor(group = null) {
                this.lcdEditor = {
                    open: true,
                    id: group ? group.id : null,
                    name: group?.name || '',
                    query: '',
                    deviceIds: group ? (group.devices || []).map((device) => Number(device.id)) : [],
                };
            },

            closeLcdEditor() {
                this.lcdEditor = { open: false, id: null, name: '', query: '', deviceIds: [] };
            },

            isLcdDeviceSelected(id) {
                return this.lcdEditor.deviceIds.some((deviceId) => Number(deviceId) === Number(id));
            },

            toggleLcdDevice(id) {
                if (this.isLcdDeviceSelected(id)) {
                    this.lcdEditor.deviceIds = this.lcdEditor.deviceIds.filter((deviceId) => Number(deviceId) !== Number(id));
                    return;
                }
                this.lcdEditor.deviceIds = [...this.lcdEditor.deviceIds, Number(id)];
            },

            async saveLcdGroup() {
                if (this.saving) return;
                if (this.lcdEditor.deviceIds.length < 2) {
                    this.showToast('Pilih minimal 2 tipe HP.', false);
                    return;
                }
                this.saving = true;
                this.error = '';
                try {
                    const payload = {
                        name: this.lcdEditor.name,
                        note: '',
                        device_ids: this.lcdEditor.deviceIds,
                    };
                    if (this.lcdEditor.id) {
                        await this.request(kamusBase + '/lcd-groups/' + this.lcdEditor.id, {
                            method: 'PATCH',
                            body: JSON.stringify(payload),
                        });
                        this.showToast('Kelompok LCD diubah.');
                    } else {
                        await this.request(kamusBase + '/lcd-groups', {
                            method: 'POST',
                            body: JSON.stringify(payload),
                        });
                        this.showToast('Kelompok LCD ditambahkan.');
                    }
                    this.closeLcdEditor();
                } catch (error) {
                    this.error = error.message;
                    this.showToast(error.message, false);
                } finally {
                    this.saving = false;
                }
            },

            async deleteLcdGroup() {
                if (this.saving || !this.lcdEditor.id) return;
                this.saving = true;
                this.error = '';
                try {
                    await this.request(kamusBase + '/lcd-groups/' + this.lcdEditor.id, { method: 'DELETE' });
                    this.showToast('Kelompok LCD dihapus.');
                    this.closeLcdEditor();
                } catch (error) {
                    this.error = error.message;
                    this.showToast(error.message, false);
                } finally {
                    this.saving = false;
                }
            },

            cancelEdit() {
                this.skipBlur = true;
                this.brandMenuOpen = false;
                this.edit = { kind: '', id: null, typeId: null, value: '', brandId: '' };
                this.$nextTick(() => {
                    this.skipBlur = false;
                    this.syncBrandPill({ instant: true });
                });
            },

            cancelBrandRename() {
                const keepMenu = this.renameFromMenu;
                this.skipBlur = true;
                this.brandRename = { id: null, value: '' };
                this.renameFromMenu = false;
                if (!keepMenu && this.edit.kind !== 'new-device' && this.edit.kind !== 'device') {
                    this.brandMenuOpen = false;
                }
                this.$nextTick(() => {
                    this.skipBlur = false;
                    this.syncBrandPill({ instant: true });
                });
            },

            selectBrand(id) {
                if (this.brandRename.id !== null) return;
                this.brandFilter = id === '' || id === null ? '' : id;
            },

            isBrandRename(id) {
                return this.brandRename.id !== null && Number(this.brandRename.id) === Number(id);
            },

            syncBrandPill(opts = {}) {
                const track = this.$refs.brandTabs;
                const pill = this.$refs.brandPill;
                if (!track || !pill) return;
                const btn = track.querySelector('.kamus-chip.is-on');
                if (!btn) return;
                const w = btn.offsetWidth;
                const h = btn.offsetHeight;
                if (w <= 0 || h <= 0) return;

                const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const ready = track.classList.contains('is-ready');
                const instant = opts.instant || reduce || !ready;

                if (instant) track.classList.add('kamus-brands-noanim');

                pill.style.width = `${w}px`;
                pill.style.height = `${h}px`;
                pill.style.transform = `translate3d(${btn.offsetLeft}px, ${btn.offsetTop}px, 0)`;

                if (!ready) {
                    void pill.offsetWidth;
                    track.classList.add('is-ready');
                }

                if (instant) {
                    void pill.offsetWidth;
                    requestAnimationFrame(() => track.classList.remove('kamus-brands-noanim'));
                }
            },

            openModal(kind) {
                this.cancelBrandRename();
                this.cancelEdit();
                this.modal = { kind, value: '' };
                this.focusModal();
            },

            closeModal() {
                this.modal = { kind: '', value: '' };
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
                        this.showToast('Brand ditambahkan.');
                    } else {
                        await this.request(kamusBase + '/types', { method: 'POST', body: JSON.stringify({ name: value }) });
                        this.showToast('Servis ditambahkan.');
                    }
                    this.closeModal();
                } catch (error) {
                    this.error = error.message;
                    this.showToast(error.message, false);
                } finally {
                    this.saving = false;
                }
            },

            beginBrandRename(brand, fromMenu = false) {
                this.renameFromMenu = !!fromMenu;
                if (!fromMenu) this.brandMenuOpen = false;
                this.brandRename = { id: brand.id, value: brand.brand };
                this.focusEdit();
                this.$nextTick(() => {
                    requestAnimationFrame(() => this.syncBrandPill({ instant: true }));
                });
            },

            async saveBrandRename() {
                if (this.skipBlur || this.saving || this.brandRename.id === null) return;
                const id = this.brandRename.id;
                const brand = this.brandRename.value.trim();
                const current = this.brands.find((row) => Number(row.id) === Number(id));
                if (!brand || (current && current.brand === brand)) return this.cancelBrandRename();
                this.saving = true;
                this.error = '';
                try {
                    await this.request(kamusBase + '/brands/' + id, { method: 'PATCH', body: JSON.stringify({ brand }) });
                    this.showToast('Brand diubah.');
                    const keepMenu = this.renameFromMenu;
                    this.cancelBrandRename();
                    if (keepMenu) this.brandMenuOpen = true;
                } catch (error) {
                    this.error = error.message;
                    this.showToast(error.message, false);
                } finally {
                    this.saving = false;
                }
            },

            beginBrandEdit(device) {
                this.edit = { kind: 'brand', id: device.id, typeId: null, value: String(device.repair_brand_id), brandId: '' };
                this.$nextTick(() => {
                    if (this.ui === 'filament') {
                        this.focusEdit();
                        return;
                    }
                    const button = this.$el.querySelector('[data-kamus-dd-btn]');
                    if (button) this.toggleBrandMenu({ currentTarget: button });
                });
            },

            beginModelEdit(device) {
                this.edit = { kind: 'model', id: device.id, typeId: null, value: device.model, brandId: '' };
                this.focusEdit();
            },

            beginDeviceEdit(device) {
                this.edit = {
                    kind: 'device',
                    id: device.id,
                    typeId: null,
                    value: device.model,
                    brandId: String(device.repair_brand_id),
                };
                this.ignoreOutside = true;
                this.$nextTick(() => {
                    this.ignoreOutside = false;
                    this.focusEdit();
                });
            },

            beginTypeRename(type) {
                this.edit = { kind: 'type', id: type.id, typeId: null, value: type.name, brandId: '' };
                this.focusEdit();
            },

            beginAddDevice() {
                if (!this.brands.length) {
                    this.showToast('Tambah brand dulu.', false);
                    this.openModal('brand');
                    return;
                }
                this.edit = {
                    kind: 'new-device',
                    id: null,
                    typeId: null,
                    value: '',
                    brandId: '',
                };
                this.ignoreOutside = true;
                this.$nextTick(() => {
                    this.ignoreOutside = false;
                    this.focusEdit();
                });
            },

            beginPriceEdit(device, type) {
                const current = device.prices[type.id];
                this.edit = {
                    kind: 'price',
                    id: device.id,
                    typeId: type.id,
                    value: current === undefined || current === null ? '' : String(current),
                    brandId: '',
                };
                this.focusEdit();
            },

            isPriceEdit(deviceId, typeId) {
                return this.edit.kind === 'price'
                    && Number(this.edit.id) === Number(deviceId)
                    && Number(this.edit.typeId) === Number(typeId);
            },

            toggleBrandMenu(event) {
                if (this.brandMenuOpen) {
                    this.brandMenuOpen = false;
                    return;
                }
                const rect = event.currentTarget.getBoundingClientRect();
                this.brandMenuStyle = `top:${Math.round(rect.bottom + 6)}px;left:${Math.round(rect.left)}px;min-width:${Math.round(rect.width)}px`;
                this.brandMenuOpen = true;
            },

            closeBrandMenu(saveIfBrandEdit) {
                this.brandMenuOpen = false;
                if (saveIfBrandEdit && this.edit.kind === 'brand') this.saveEdit();
            },

            onBrandOptionClick(brand) {
                if (this.brandRename.id !== null) return;
                clearTimeout(this.brandPickTimer);
                this.brandPickTimer = setTimeout(() => this.pickBrand(brand), 240);
            },

            onBrandOptionDblClick(brand) {
                clearTimeout(this.brandPickTimer);
                this.beginBrandRename(brand, true);
            },

            pickBrand(brand) {
                if (this.brandRename.id !== null) return;
                if (this.edit.kind === 'new-device' || this.edit.kind === 'device') {
                    this.edit.brandId = String(brand.id);
                    this.brandMenuOpen = false;
                    this.$nextTick(() => {
                        const input = this.$el.querySelector('[data-kamus-model]');
                        if (input) input.focus();
                    });
                    return;
                }
                if (this.edit.kind === 'brand') {
                    this.edit.value = String(brand.id);
                    this.brandMenuOpen = false;
                    this.saveEdit();
                }
            },

            parsePrice(raw) {
                const digits = String(raw || '').replace(/[^\d]/g, '');
                if (digits === '') return null;
                return Number(digits);
            },

            async saveEdit() {
                if (this.skipBlur || this.saving || !this.edit.kind) return;
                const kind = this.edit.kind;
                if ((kind === 'new-device' || kind === 'device') && this.brandMenuOpen) {
                    this.brandMenuOpen = false;
                    return;
                }
                this.saving = true;
                this.error = '';
                try {
                    if (kind === 'brand') {
                        const device = this.devices.find((row) => Number(row.id) === Number(this.edit.id));
                        if (!device) return this.cancelEdit();
                        if (Number(device.repair_brand_id) === Number(this.edit.value)) return this.cancelEdit();
                        await this.request(kamusBase + '/devices/' + device.id, {
                            method: 'PATCH',
                            body: JSON.stringify({ repair_brand_id: Number(this.edit.value), model: device.model }),
                        });
                        this.showToast('Brand HP diubah.');
                    } else if (kind === 'model') {
                        const device = this.devices.find((row) => Number(row.id) === Number(this.edit.id));
                        const model = this.edit.value.trim();
                        if (!device || !model) return this.cancelEdit();
                        if (device.model === model) return this.cancelEdit();
                        await this.request(kamusBase + '/devices/' + device.id, {
                            method: 'PATCH',
                            body: JSON.stringify({ repair_brand_id: device.repair_brand_id, model }),
                        });
                        this.showToast('Tipe HP diubah.');
                    } else if (kind === 'device') {
                        const device = this.devices.find((row) => Number(row.id) === Number(this.edit.id));
                        const model = this.edit.value.trim();
                        if (!device) return this.cancelEdit();
                        if (!this.edit.brandId || !model) {
                            this.showToast('Pilih brand dan isi tipe HP.', false);
                            return;
                        }
                        if (Number(device.repair_brand_id) === Number(this.edit.brandId) && device.model === model) {
                            return this.cancelEdit();
                        }
                        await this.request(kamusBase + '/devices/' + device.id, {
                            method: 'PATCH',
                            body: JSON.stringify({ repair_brand_id: Number(this.edit.brandId), model }),
                        });
                        this.showToast('Tipe HP diubah.');
                    } else if (kind === 'type') {
                        const name = this.edit.value.trim();
                        if (!name) return this.cancelEdit();
                        await this.request(kamusBase + '/types/' + this.edit.id, { method: 'PATCH', body: JSON.stringify({ name }) });
                        this.showToast('Servis diubah.');
                    } else if (kind === 'new-device') {
                        const model = this.edit.value.trim();
                        if (!this.edit.brandId && !model) return this.cancelEdit();
                        if (!this.edit.brandId || !model) {
                            this.showToast('Pilih brand dan isi tipe HP.', false);
                            return;
                        }
                        await this.request(kamusBase + '/devices', {
                            method: 'POST',
                            body: JSON.stringify({ repair_brand_id: Number(this.edit.brandId), model }),
                        });
                        this.showToast('Tipe HP ditambahkan.');
                    } else if (kind === 'price') {
                        await this.request(kamusBase + '/prices', {
                            method: 'PUT',
                            body: JSON.stringify({
                                repair_device_id: this.edit.id,
                                repair_service_type_id: this.edit.typeId,
                                price: this.parsePrice(this.edit.value),
                            }),
                        });
                        this.showToast('Harga disimpan.');
                    }
                    this.cancelEdit();
                    this.$nextTick(() => this.syncBrandPill({ instant: true }));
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
