<x-filament-panels::page>
    <div
        class="fi-kamus-service space-y-4"
        x-data="kamusService()"
        x-init="init()"
        @keydown.escape.window="onEscape()"
    >
        <x-filament::section>
            <x-slot name="description">
                Klik + Brand atau + Servis untuk menambah. Klik dua kali untuk mengubah data. Enter menyimpan, Esc membatalkan.
            </x-slot>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    class="fi-btn relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 rounded-lg fi-btn-size-sm gap-1 px-2.5 py-1.5 text-sm inline-grid shadow-sm"
                    x-bind:class="brandFilter === '' ? 'bg-primary-600 text-white hover:bg-primary-500 dark:bg-primary-500' : 'bg-white text-gray-950 hover:bg-gray-50 dark:bg-white/5 dark:text-white dark:hover:bg-white/10 ring-1 ring-gray-950/10 dark:ring-white/20'"
                    x-on:click="brandFilter = ''"
                >
                    Semua
                </button>

                <template x-for="brand in brands" :key="brand.id">
                    <button
                        type="button"
                        class="fi-btn relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 rounded-lg fi-btn-size-sm gap-1 px-2.5 py-1.5 text-sm inline-grid shadow-sm bg-white text-gray-950 hover:bg-gray-50 dark:bg-white/5 dark:text-white dark:hover:bg-white/10 ring-1 ring-gray-950/10 dark:ring-white/20"
                        x-bind:class="Number(brandFilter) === Number(brand.id) ? 'bg-primary-600 text-white hover:bg-primary-500 dark:bg-primary-500 ring-transparent' : ''"
                        x-on:click="brandFilter = brand.id"
                        x-on:dblclick.prevent="beginBrandRename(brand)"
                        x-text="brand.brand"
                    ></button>
                </template>

                <x-filament::button
                    type="button"
                    size="sm"
                    icon="heroicon-m-plus"
                    x-on:click="openModal('brand')"
                >
                    Brand
                </x-filament::button>
            </div>
            <div class="w-full" style="max-width: 18rem;">
                <x-filament::input.wrapper
                    inline-prefix
                    prefix-icon="heroicon-m-magnifying-glass"
                >
                    <x-filament::input
                        type="search"
                        placeholder="Cari tipe HP"
                        x-model="query"
                        inline-prefix
                    />
                </x-filament::input.wrapper>
            </div>
            </div>
        </x-filament::section>

        <p class="text-sm text-danger-600 dark:text-danger-400" x-show="error" x-text="error"></p>
        <p class="text-sm text-gray-500 dark:text-gray-400" x-show="loading">Memuat kamus service...</p>

        <div
            class="fi-ta-ctn divide-y divide-gray-200 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10"
            x-show="!loading"
        >
            <div class="fi-ta-content overflow-x-auto">
                <table class="fi-ta-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                    <thead class="divide-y divide-gray-200 dark:divide-white/5">
                        <tr class="bg-gray-50 dark:bg-white/5">
                            <th class="fi-ta-header-cell px-3 py-3.5 sm:first-of-type:ps-6">
                                <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">No</span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5">
                                <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">Brand</span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5">
                                <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">Tipe HP</span>
                            </th>
                            <template x-for="type in types" :key="'h-' + type.id">
                                <th
                                    class="fi-ta-header-cell px-3 py-3.5 text-end cursor-pointer"
                                    title="Klik dua kali untuk ubah nama servis"
                                    @dblclick.prevent="beginTypeRename(type)"
                                >
                                    <template x-if="edit.kind === 'type' && Number(edit.id) === Number(type.id)">
                                        <x-filament::input.wrapper>
                                            <x-filament::input
                                                type="text"
                                                x-model="edit.value"
                                                data-kamus-edit
                                                @keydown.enter.prevent="saveEdit()"
                                                @keydown.escape.prevent="cancelEdit()"
                                                @blur="saveEdit()"
                                                @click.stop
                                            />
                                        </x-filament::input.wrapper>
                                    </template>
                                    <template x-if="!(edit.kind === 'type' && Number(edit.id) === Number(type.id))">
                                        <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white" x-text="type.name"></span>
                                    </template>
                                </th>
                            </template>
                            <th class="fi-ta-header-cell px-3 py-3.5 sm:last-of-type:pe-6 text-end">
                                <x-filament::button
                                    type="button"
                                    size="xs"
                                    color="gray"
                                    icon="heroicon-m-plus"
                                    x-on:click="openModal('type')"
                                >
                                    Servis
                                </x-filament::button>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 whitespace-nowrap dark:divide-white/5">
                        <template x-if="edit.kind === 'rename-brand'">
                            <tr class="fi-ta-row">
                                <td class="fi-ta-cell px-3 py-4 sm:ps-6" colspan="99">
                                    <x-filament::input.wrapper>
                                        <x-filament::input
                                            type="text"
                                            x-model="edit.value"
                                            placeholder="Nama brand"
                                            data-kamus-edit
                                            @keydown.enter.prevent="saveEdit()"
                                            @keydown.escape.prevent="cancelEdit()"
                                            @blur="saveEdit()"
                                        />
                                    </x-filament::input.wrapper>
                                </td>
                            </tr>
                        </template>

                        <template x-for="(device, index) in filteredDevices" :key="device.id">
                            <tr class="fi-ta-row">
                                <td class="fi-ta-cell px-3 py-4 text-sm text-gray-950 dark:text-white sm:ps-6" x-text="index + 1"></td>
                                <td
                                    class="fi-ta-cell px-3 py-4 text-sm text-gray-950 dark:text-white cursor-pointer"
                                    title="Klik dua kali untuk ganti brand"
                                    @dblclick.prevent="beginBrandEdit(device)"
                                >
                                    <template x-if="edit.kind === 'brand' && Number(edit.id) === Number(device.id)">
                                        <x-filament::input.wrapper>
                                            <select
                                                class="fi-select-input block w-full border-none bg-transparent py-1.5 pe-8 ps-3 text-base text-gray-950 transition duration-75 focus:ring-0 dark:text-white sm:text-sm sm:leading-6"
                                                x-model="edit.value"
                                                data-kamus-edit
                                                @change="saveEdit()"
                                                @keydown.escape.prevent="cancelEdit()"
                                                @blur="saveEdit()"
                                                @click.stop
                                            >
                                                <template x-for="brand in brands" :key="'opt-' + brand.id">
                                                    <option :value="brand.id" x-text="brand.brand"></option>
                                                </template>
                                            </select>
                                        </x-filament::input.wrapper>
                                    </template>
                                    <template x-if="!(edit.kind === 'brand' && Number(edit.id) === Number(device.id))">
                                        <span x-text="device.brand"></span>
                                    </template>
                                </td>
                                <td
                                    class="fi-ta-cell px-3 py-4 text-sm text-gray-950 dark:text-white cursor-pointer"
                                    title="Klik dua kali untuk ganti tipe HP"
                                    @dblclick.prevent="beginModelEdit(device)"
                                >
                                    <template x-if="edit.kind === 'model' && Number(edit.id) === Number(device.id)">
                                        <x-filament::input.wrapper>
                                            <x-filament::input
                                                type="text"
                                                x-model="edit.value"
                                                data-kamus-edit
                                                @keydown.enter.prevent="saveEdit()"
                                                @keydown.escape.prevent="cancelEdit()"
                                                @blur="saveEdit()"
                                                @click.stop
                                            />
                                        </x-filament::input.wrapper>
                                    </template>
                                    <template x-if="!(edit.kind === 'model' && Number(edit.id) === Number(device.id))">
                                        <span x-text="device.model"></span>
                                    </template>
                                </td>
                                <template x-for="type in types" :key="device.id + '-' + type.id">
                                    <td
                                        class="fi-ta-cell px-3 py-4 text-sm text-end text-gray-950 dark:text-white cursor-pointer"
                                        title="Klik dua kali untuk ubah harga"
                                        @dblclick.prevent="beginPriceEdit(device, type)"
                                    >
                                        <template x-if="isPriceEdit(device.id, type.id)">
                                            <x-filament::input.wrapper>
                                                <x-filament::input
                                                    type="text"
                                                    inputmode="numeric"
                                                    x-model="edit.value"
                                                    data-kamus-edit
                                                    @keydown.enter.prevent="saveEdit()"
                                                    @keydown.escape.prevent="cancelEdit()"
                                                    @blur="saveEdit()"
                                                    @click.stop
                                                />
                                            </x-filament::input.wrapper>
                                        </template>
                                        <template x-if="!isPriceEdit(device.id, type.id)">
                                            <span x-text="formatPrice(device.prices[type.id])"></span>
                                        </template>
                                    </td>
                                </template>
                                <td class="fi-ta-cell px-3 py-4 sm:pe-6"></td>
                            </tr>
                        </template>

                        <tr
                            class="fi-ta-row cursor-pointer"
                            title="Klik dua kali untuk menambah tipe HP"
                            @dblclick.prevent="beginAddDevice()"
                        >
                            <td class="fi-ta-cell px-3 py-4 text-sm text-gray-500 dark:text-gray-400 sm:ps-6 sm:pe-6" colspan="99">
                                <template x-if="edit.kind === 'new-device'">
                                    <div class="flex flex-wrap items-center gap-2" data-kamus-add-form @click.stop>
                                        <div class="min-w-40">
                                            <x-filament::input.wrapper>
                                                <select
                                                    class="fi-select-input block w-full border-none bg-transparent py-1.5 pe-8 ps-3 text-base text-gray-950 transition duration-75 focus:ring-0 dark:text-white sm:text-sm sm:leading-6"
                                                    x-model="edit.brandId"
                                                    data-kamus-edit
                                                >
                                                    <option value="">Brand</option>
                                                    <template x-for="brand in brands" :key="'new-' + brand.id">
                                                        <option :value="brand.id" x-text="brand.brand"></option>
                                                    </template>
                                                </select>
                                            </x-filament::input.wrapper>
                                        </div>
                                        <div class="min-w-44">
                                            <x-filament::input.wrapper>
                                                <x-filament::input
                                                    type="text"
                                                    x-model="edit.value"
                                                    placeholder="Tipe HP, contoh Y20"
                                                    data-kamus-model
                                                    @keydown.enter.prevent="saveEdit()"
                                                    @keydown.escape.prevent="cancelEdit()"
                                                />
                                            </x-filament::input.wrapper>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="edit.kind !== 'new-device'">
                                    <span>Klik dua kali untuk menambah tipe HP</span>
                                </template>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="fi-ta-empty-state px-6 py-12" x-show="!filteredDevices.length && edit.kind !== 'new-device'">
                <div class="fi-ta-empty-state-content mx-auto grid max-w-lg justify-items-center text-center">
                    <div class="fi-ta-empty-state-icon-ctn mb-4 rounded-full bg-gray-100 p-3 dark:bg-gray-500/20">
                        <x-filament::icon icon="heroicon-o-device-phone-mobile" class="fi-ta-empty-state-icon h-6 w-6 text-gray-500 dark:text-gray-400" />
                    </div>
                    <h4 class="fi-ta-empty-state-heading text-base font-semibold leading-6 text-gray-950 dark:text-white">
                        Belum ada tipe HP
                    </h4>
                    <p class="fi-ta-empty-state-description mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Klik dua kali baris bawah untuk menambah.
                    </p>
                </div>
            </div>
        </div>

        <template x-teleport="body">
            <div
                class="fixed inset-0 z-40 flex items-center justify-center bg-gray-950/50 p-4 dark:bg-gray-950/75"
                x-show="modal.kind"
                x-cloak
                @click.self="closeModal()"
            >
                <div class="fi-modal-window pointer-events-auto relative w-full max-w-md rounded-xl bg-white shadow-xl ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <div class="fi-modal-header flex flex-col gap-y-1 px-6 py-4">
                        <h2 class="fi-modal-heading text-base font-semibold leading-6 text-gray-950 dark:text-white" x-text="modal.kind === 'brand' ? 'Tambah Brand' : 'Tambah Servis'"></h2>
                        <p class="fi-modal-description text-sm text-gray-500 dark:text-gray-400">Tekan Enter untuk menambah. Esc atau klik luar untuk batal.</p>
                    </div>
                    <div class="fi-modal-content px-6 pb-6">
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="text"
                                x-model="modal.value"
                                data-kamus-modal
                                x-bind:placeholder="modal.kind === 'brand' ? 'Nama brand, contoh Vivo' : 'Jenis servis, contoh Ganti LCD'"
                                @keydown.enter.prevent="saveModal()"
                                @keydown.escape.prevent="closeModal()"
                            />
                        </x-filament::input.wrapper>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @include('repair.kamus-script', ['kamusUi' => 'filament'])
</x-filament-panels::page>
