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
        height: 36px;
        padding: 0 10px;
        border-radius: 10px;
        border: 1px solid #007aff;
        background: var(--surface, #fff);
        color: inherit;
        outline: none;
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

    .kamus-add-form {
        display: flex;
        gap: 8px;
        align-items: center;
        font-style: normal;
    }

    .kamus-dd {
        position: relative;
        min-width: 160px;
        max-width: 200px;
    }

    .kamus-dd-btn {
        width: 100%;
        height: 36px;
        padding: 0 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        border-radius: 10px;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.1));
        background: var(--surface, #fff);
        color: inherit;
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
    }

    .kamus-dd.is-open .kamus-dd-btn,
    .kamus-dd-btn:focus {
        border-color: #007aff;
        outline: none;
    }

    .kamus-dd-btn.is-placeholder {
        color: var(--text-muted, #86868b);
        font-weight: 550;
    }

    .kamus-dd-caret {
        width: 8px;
        height: 8px;
        border-right: 1.6px solid currentColor;
        border-bottom: 1.6px solid currentColor;
        transform: rotate(45deg) translateY(-2px);
        opacity: 0.55;
        flex-shrink: 0;
    }

    .kamus-dd.is-open .kamus-dd-caret {
        transform: rotate(225deg) translateY(-1px);
    }

    .kamus-dd-menu {
        position: fixed;
        z-index: 80;
        max-height: 220px;
        overflow: auto;
        padding: 6px;
        border-radius: 12px;
        border: 1px solid var(--border-hairline, rgba(0, 0, 0, 0.08));
        background: var(--surface, #fff);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.14);
    }

    .kamus-dd-option {
        width: 100%;
        min-height: 34px;
        padding: 0 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: inherit;
        font-size: 13px;
        font-weight: 600;
        text-align: left;
        cursor: pointer;
    }

    .kamus-dd-option:hover,
    .kamus-dd-option.is-on {
        background: var(--surface-secondary, #f2f2f7);
    }

    .kamus-dd-option.is-on {
        color: #007aff;
    }

    .kamus-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 90;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(0, 0, 0, 0.42);
    }

    .kamus-modal {
        width: min(100%, 380px);
        padding: 20px;
        border-radius: 18px;
        background: var(--surface, #fff);
        color: inherit;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
    }

    .kamus-modal h3 {
        margin: 0 0 6px;
        font-size: 18px;
        font-weight: 700;
    }

    .kamus-modal p {
        margin: 0 0 14px;
        font-size: 13px;
        color: var(--text-muted, #86868b);
    }

    .kamus-modal input {
        width: 100%;
        height: 42px;
        padding: 0 12px;
        border-radius: 12px;
        border: 1px solid #007aff;
        background: var(--surface-secondary, #f2f2f7);
        color: inherit;
        outline: none;
    }

    .kamus-toast {
        position: fixed;
        right: 20px;
        bottom: 24px;
        z-index: 100;
        padding: 10px 14px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
        color: #fff;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.16);
    }

    .kamus-toast.is-ok {
        background: #059669;
    }

    .kamus-toast.is-bad {
        background: #1d1d1f;
    }

    html.dark .kamus-dd-menu,
    html.dark .kamus-modal,
    html.dark .kamus-dd-btn,
    html.dark .kamus-edit {
        background: #1c1c1e;
        color: #f5f5f7;
    }

    html.dark .kamus-dd-option:hover,
    html.dark .kamus-dd-option.is-on,
    html.dark .kamus-modal input {
        background: #2c2c2e;
    }

    html.dark .kamus-toast.is-bad {
        background: #f5f5f7;
        color: #1d1d1f;
    }
</style>

<div class="kamus-page" x-data="kamusService()" x-init="init()" @keydown.escape.window="onEscape()">
    <div class="kamus-card">
        <div class="kamus-head">
            <div>
                <h2 class="kamus-title">Kamus Service</h2>
                <p class="kamus-hint">Klik + Brand atau + Servis untuk menambah. Klik dua kali untuk mengubah data. Enter menyimpan, Esc membatalkan.</p>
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
            <button type="button" class="kamus-chip" title="Tambah brand" @click="openModal('brand')">+ Brand</button>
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
                        <th class="kamus-price" data-editable title="Tambah jenis servis" @click="openModal('type')">
                            <span>+ Servis</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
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
                                    <div class="kamus-dd" :class="{ 'is-open': brandMenuOpen }" @click.stop
                                        @click.outside="onBrandEditOutside($event)">
                                        <button type="button" class="kamus-dd-btn" data-kamus-dd-btn data-kamus-edit
                                            @click="toggleBrandMenu($event)">
                                            <span x-text="brandLabel(edit.value) || 'Brand'"></span>
                                            <span class="kamus-dd-caret"></span>
                                        </button>
                                    </div>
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
                                <div class="kamus-add-form" data-kamus-add-form @click.stop>
                                    <div class="kamus-dd" :class="{ 'is-open': brandMenuOpen }">
                                        <button type="button" class="kamus-dd-btn" data-kamus-dd-btn data-kamus-edit
                                            :class="{ 'is-placeholder': !edit.brandId }"
                                            @click="toggleBrandMenu($event)">
                                            <span x-text="brandLabel(edit.brandId) || 'Brand'"></span>
                                            <span class="kamus-dd-caret"></span>
                                        </button>
                                    </div>
                                    <input class="kamus-edit" style="max-width:180px" x-model="edit.value"
                                        placeholder="Tipe HP, contoh Y20" data-kamus-model
                                        @keydown.enter.prevent="saveEdit()" @keydown.escape.prevent="cancelEdit()">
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

    <template x-teleport="body">
        <div class="kamus-dd-menu" data-kamus-dd-menu x-show="brandMenuOpen" x-cloak :style="brandMenuStyle" @click.stop>
            <template x-for="brand in brands" :key="'menu-' + brand.id">
                <button type="button" class="kamus-dd-option"
                    :class="{ 'is-on': Number(currentBrandId()) === Number(brand.id) }"
                    @click="pickBrand(brand)">
                    <span x-text="brand.brand"></span>
                </button>
            </template>
        </div>
    </template>

    <template x-teleport="body">
        <div class="kamus-modal-overlay" x-show="modal.kind" x-cloak @click.self="closeModal()">
            <div class="kamus-modal" @click.stop>
                <h3 x-text="modal.kind === 'brand' ? 'Tambah Brand' : 'Tambah Servis'"></h3>
                <p>Tekan Enter untuk menambah. Esc atau klik luar untuk batal.</p>
                <input type="text" x-model="modal.value" data-kamus-modal
                    :placeholder="modal.kind === 'brand' ? 'Nama brand, contoh Vivo' : 'Jenis servis, contoh Ganti LCD'"
                    @keydown.enter.prevent="saveModal()" @keydown.escape.prevent="closeModal()">
            </div>
        </div>
    </template>

    <template x-teleport="body">
        <div class="kamus-toast" x-show="toast.show" x-cloak
            :class="toast.ok ? 'is-ok' : 'is-bad'" x-text="toast.message"></div>
    </template>
</div>

@include('repair.kamus-script', ['kamusUi' => 'pos'])
