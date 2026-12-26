<style>
    .kamus-page {
        width: 100%;
        min-width: 0;
        color: var(--pos-text, var(--text-primary, #1d1d1f));
    }

    .kamus-card {
        background: var(--surface, #fff);
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.06));
        border-radius: 18px;
        box-shadow: var(--shadow-card, 0 8px 30px rgba(0, 0, 0, 0.06));
        padding: 18px;
    }

    .kamus-head {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }

    .kamus-title {
        margin: 0;
        font-size: 20px;
        font-weight: 700;
    }

    .kamus-hint {
        margin: 4px 0 0;
        font-size: 13px;
        color: var(--text-muted, #86868b);
    }

    .kamus-search {
        min-width: min(100%, 280px);
        height: 42px;
        padding: 0 14px;
        border-radius: 12px;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.08));
        background: var(--surface-secondary, #f2f2f7);
        color: inherit;
    }

    .kamus-brands {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }

    .kamus-chip {
        height: 34px;
        padding: 0 12px;
        border: 0;
        border-radius: 999px;
        background: var(--surface-secondary, #f2f2f7);
        color: inherit;
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
    }

    .kamus-chip.is-on {
        background: #007aff;
        color: #fff;
    }

    .kamus-table-wrap {
        overflow: auto;
        border-radius: 14px;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.06));
    }

    .kamus-table {
        width: 100%;
        min-width: 720px;
        border-collapse: collapse;
        font-size: 14px;
    }

    .kamus-table th,
    .kamus-table td {
        padding: 10px 12px;
        border-bottom: 1px solid var(--divider, #e5e5ea);
        text-align: left;
        white-space: nowrap;
        vertical-align: middle;
    }

    .kamus-table th {
        position: sticky;
        top: 0;
        background: var(--surface-secondary, #f2f2f7);
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.02em;
        z-index: 1;
    }

    .kamus-table td.kamus-price,
    .kamus-table th.kamus-price {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .kamus-edit {
        width: 100%;
        min-width: 72px;
        height: 32px;
        padding: 0 8px;
        border-radius: 8px;
        border: 1px solid #007aff;
        background: var(--surface, #fff);
        color: inherit;
    }

    .kamus-table td[data-editable],
    .kamus-table th[data-editable] {
        cursor: pointer;
    }

    .kamus-empty {
        padding: 28px 12px;
        text-align: center;
        color: var(--text-muted, #86868b);
    }

    .kamus-error {
        margin: 0 0 10px;
        color: #ff3b30;
        font-size: 13px;
    }

    .kamus-add-row td {
        color: var(--text-muted, #86868b);
        font-style: italic;
    }
</style>

<div class="kamus-page" x-data="kamusService()" x-init="load()">
    <div class="kamus-card">
        <div class="kamus-head">
            <div>
                <h2 class="kamus-title">Kamus Service</h2>
                <p class="kamus-hint">Klik dua kali untuk menambah atau mengubah data. Enter menyimpan, Esc membatalkan.</p>
            </div>
            <input class="kamus-search" type="search" placeholder="Cari tipe HP" x-model="query">
        </div>

        <div class="kamus-brands">
            <button type="button" class="kamus-chip" :class="{ 'is-on': brandFilter === '' }"
                @click="brandFilter = ''">Semua</button>
            <template x-for="brand in brands" :key="brand.id">
                <button type="button" class="kamus-chip" :class="{ 'is-on': Number(brandFilter) === Number(brand.id) }"
                    @click="brandFilter = brand.id" @dblclick.prevent="beginBrandRename(brand)"
                    x-text="brand.brand"></button>
            </template>
            <button type="button" class="kamus-chip" title="Klik dua kali untuk menambah brand"
                @dblclick.prevent="beginAddBrand()">+ Brand</button>
        </div>

        <p class="kamus-error" x-show="error" x-text="error"></p>
        <p class="kamus-hint" x-show="loading">Memuat kamus service...</p>

        <div class="kamus-table-wrap" x-show="!loading">
            <table class="kamus-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Brand</th>
                        <th>Tipe HP</th>
                        <template x-for="type in types" :key="'h-' + type.id">
                            <th class="kamus-price" data-editable title="Klik dua kali untuk ubah nama servis"
                                @dblclick.prevent="beginTypeRename(type)">
                                <template x-if="edit.kind === 'type' && Number(edit.id) === Number(type.id)">
                                    <input class="kamus-edit" x-model="edit.value" data-kamus-edit
                                        @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                                        @blur="saveEdit()" @click.stop>
                                </template>
                                <template x-if="!(edit.kind === 'type' && Number(edit.id) === Number(type.id))">
                                    <span x-text="type.name"></span>
                                </template>
                            </th>
                        </template>
                        <th class="kamus-price" data-editable title="Klik dua kali untuk menambah jenis servis"
                            @dblclick.prevent="beginAddType()">
                            <template x-if="edit.kind === 'new-type'">
                                <input class="kamus-edit" x-model="edit.value" placeholder="Jenis servis" data-kamus-edit
                                    @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                                    @blur="saveEdit()" @click.stop>
                            </template>
                            <template x-if="edit.kind !== 'new-type'">
                                <span>+ Servis</span>
                            </template>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="edit.kind === 'new-brand'">
                        <tr>
                            <td colspan="99">
                                <input class="kamus-edit" x-model="edit.value" placeholder="Nama brand" data-kamus-edit
                                    @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                                    @blur="saveEdit()">
                            </td>
                        </tr>
                    </template>
                    <template x-if="edit.kind === 'rename-brand'">
                        <tr>
                            <td colspan="99">
                                <input class="kamus-edit" x-model="edit.value" placeholder="Nama brand" data-kamus-edit
                                    @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                                    @blur="saveEdit()">
                            </td>
                        </tr>
                    </template>

                    <template x-for="(device, index) in filteredDevices" :key="device.id">
                        <tr>
                            <td x-text="index + 1"></td>
                            <td data-editable title="Klik dua kali untuk ganti brand"
                                @dblclick.prevent="beginBrandEdit(device)">
                                <template x-if="edit.kind === 'brand' && Number(edit.id) === Number(device.id)">
                                    <select class="kamus-edit" x-model="edit.value" data-kamus-edit
                                        @change="saveEdit()" @keydown.escape.prevent="cancelEdit()" @blur="saveEdit()"
                                        @click.stop>
                                        <template x-for="brand in brands" :key="'opt-' + brand.id">
                                            <option :value="brand.id" x-text="brand.brand"></option>
                                        </template>
                                    </select>
                                </template>
                                <template x-if="!(edit.kind === 'brand' && Number(edit.id) === Number(device.id))">
                                    <span x-text="device.brand"></span>
                                </template>
                            </td>
                            <td data-editable title="Klik dua kali untuk ganti tipe HP"
                                @dblclick.prevent="beginModelEdit(device)">
                                <template x-if="edit.kind === 'model' && Number(edit.id) === Number(device.id)">
                                    <input class="kamus-edit" x-model="edit.value" data-kamus-edit
                                        @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                                        @blur="saveEdit()" @click.stop>
                                </template>
                                <template x-if="!(edit.kind === 'model' && Number(edit.id) === Number(device.id))">
                                    <span x-text="device.model"></span>
                                </template>
                            </td>
                            <template x-for="type in types" :key="device.id + '-' + type.id">
                                <td class="kamus-price" data-editable title="Klik dua kali untuk ubah harga"
                                    @dblclick.prevent="beginPriceEdit(device, type)">
                                    <template x-if="isPriceEdit(device.id, type.id)">
                                        <input class="kamus-edit" x-model="edit.value" inputmode="numeric" data-kamus-edit
                                            @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()"
                                            @blur="saveEdit()" @click.stop>
                                    </template>
                                    <template x-if="!isPriceEdit(device.id, type.id)">
                                        <span x-text="formatPrice(device.prices[type.id])"></span>
                                    </template>
                                </td>
                            </template>
                            <td class="kamus-price"></td>
                        </tr>
                    </template>

                    <tr class="kamus-add-row" data-editable title="Klik dua kali untuk menambah tipe HP"
                        @dblclick.prevent="beginAddDevice()">
                        <td colspan="99">
                            <template x-if="edit.kind === 'new-device'">
                                <div style="display:flex; gap:8px; align-items:center;" @click.stop>
                                    <select class="kamus-edit" style="max-width:160px" x-model="edit.brandId" data-kamus-edit>
                                        <option value="">Brand</option>
                                        <template x-for="brand in brands" :key="'new-' + brand.id">
                                            <option :value="brand.id" x-text="brand.brand"></option>
                                        </template>
                                    </select>
                                    <input class="kamus-edit" style="max-width:180px" x-model="edit.value"
                                        placeholder="Tipe HP, contoh Y20" data-kamus-edit
                                        @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()">
                                    <button type="button" class="kamus-chip is-on" @click="saveEdit()">Simpan</button>
                                </div>
                            </template>
                            <template x-if="edit.kind !== 'new-device'">
                                <span>Klik dua kali untuk menambah tipe HP</span>
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="kamus-empty" x-show="!filteredDevices.length && edit.kind !== 'new-device'">
                Belum ada tipe HP. Klik dua kali baris bawah untuk menambah.
            </div>
        </div>
    </div>
</div>

<script>
    function kamusService() {
        const kamusBase = @json(route('kamus.service'));
        return {
            loading: false,
            saving: false,
            error: '',
            query: '',
            brandFilter: '',
            brands: [],
            types: [],
            devices: [],
            edit: { kind: '', id: null, typeId: null, value: '', brandId: '' },
            skipBlur: false,

            get filteredDevices() {
                const q = this.query.trim().toLowerCase();
                return this.devices.filter((device) => {
                    if (this.brandFilter && Number(device.repair_brand_id) !== Number(this.brandFilter)) return false;
                    if (!q) return true;
                    return String(device.model).toLowerCase().includes(q)
                        || String(device.brand).toLowerCase().includes(q);
                });
            },

            csrf() {
                return document.querySelector('meta[name="csrf-token"]')?.content || '';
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
                    throw new Error(data.message || 'Gagal menyimpan kamus service.');
                }
                if (data.dictionary) this.apply(data.dictionary);
                return data;
            },

            apply(payload) {
                this.brands = payload.brands || [];
                this.types = payload.types || [];
                this.devices = payload.devices || [];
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

            focusEdit() {
                this.$nextTick(() => {
                    const input = this.$el.querySelector('[data-kamus-edit]');
                    if (!input) return;
                    input.focus();
                    if (input.select) input.select();
                });
            },

            cancelEdit() {
                this.skipBlur = true;
                this.edit = { kind: '', id: null, typeId: null, value: '', brandId: '' };
                this.$nextTick(() => { this.skipBlur = false; });
            },

            beginAddBrand() {
                this.edit = { kind: 'new-brand', id: null, typeId: null, value: '', brandId: '' };
                this.focusEdit();
            },

            beginBrandRename(brand) {
                this.edit = { kind: 'rename-brand', id: brand.id, typeId: null, value: brand.brand, brandId: '' };
                this.focusEdit();
            },

            beginBrandEdit(device) {
                this.edit = { kind: 'brand', id: device.id, typeId: null, value: String(device.repair_brand_id), brandId: '' };
                this.focusEdit();
            },

            beginModelEdit(device) {
                this.edit = { kind: 'model', id: device.id, typeId: null, value: device.model, brandId: '' };
                this.focusEdit();
            },

            beginTypeRename(type) {
                this.edit = { kind: 'type', id: type.id, typeId: null, value: type.name, brandId: '' };
                this.focusEdit();
            },

            beginAddType() {
                this.edit = { kind: 'new-type', id: null, typeId: null, value: '', brandId: '' };
                this.focusEdit();
            },

            beginAddDevice() {
                this.edit = {
                    kind: 'new-device',
                    id: null,
                    typeId: null,
                    value: '',
                    brandId: this.brandFilter ? String(this.brandFilter) : (this.brands[0] ? String(this.brands[0].id) : ''),
                };
                this.focusEdit();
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

            parsePrice(raw) {
                const digits = String(raw || '').replace(/[^\d]/g, '');
                if (digits === '') return null;
                return Number(digits);
            },

            async saveEdit() {
                if (this.skipBlur || this.saving || !this.edit.kind) return;
                const kind = this.edit.kind;
                this.saving = true;
                this.error = '';
                try {
                    if (kind === 'new-brand') {
                        const brand = this.edit.value.trim();
                        if (!brand) return this.cancelEdit();
                        await this.request(kamusBase + '/brands', { method: 'POST', body: JSON.stringify({ brand }) });
                    } else if (kind === 'rename-brand') {
                        const brand = this.edit.value.trim();
                        if (!brand) return this.cancelEdit();
                        await this.request(kamusBase + '/brands/' + this.edit.id, { method: 'PATCH', body: JSON.stringify({ brand }) });
                    } else if (kind === 'brand') {
                        const device = this.devices.find((row) => Number(row.id) === Number(this.edit.id));
                        if (!device) return this.cancelEdit();
                        await this.request(kamusBase + '/devices/' + device.id, {
                            method: 'PATCH',
                            body: JSON.stringify({ repair_brand_id: Number(this.edit.value), model: device.model }),
                        });
                    } else if (kind === 'model') {
                        const device = this.devices.find((row) => Number(row.id) === Number(this.edit.id));
                        const model = this.edit.value.trim();
                        if (!device || !model) return this.cancelEdit();
                        await this.request(kamusBase + '/devices/' + device.id, {
                            method: 'PATCH',
                            body: JSON.stringify({ repair_brand_id: device.repair_brand_id, model }),
                        });
                    } else if (kind === 'type') {
                        const name = this.edit.value.trim();
                        if (!name) return this.cancelEdit();
                        await this.request(kamusBase + '/types/' + this.edit.id, { method: 'PATCH', body: JSON.stringify({ name }) });
                    } else if (kind === 'new-type') {
                        const name = this.edit.value.trim();
                        if (!name) return this.cancelEdit();
                        await this.request(kamusBase + '/types', { method: 'POST', body: JSON.stringify({ name }) });
                    } else if (kind === 'new-device') {
                        const model = this.edit.value.trim();
                        if (!this.edit.brandId || !model) {
                            this.error = 'Pilih brand dan isi tipe HP.';
                            return;
                        }
                        await this.request(kamusBase + '/devices', {
                            method: 'POST',
                            body: JSON.stringify({ repair_brand_id: Number(this.edit.brandId), model }),
                        });
                    } else if (kind === 'price') {
                        await this.request(kamusBase + '/prices', {
                            method: 'PUT',
                            body: JSON.stringify({
                                repair_device_id: this.edit.id,
                                repair_service_type_id: this.edit.typeId,
                                price: this.parsePrice(this.edit.value),
                            }),
                        });
                    }
                    this.cancelEdit();
                } catch (error) {
                    this.error = error.message;
                } finally {
                    this.saving = false;
                }
            },
        };
    }
</script>
