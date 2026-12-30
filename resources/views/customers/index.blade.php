@extends('layouts.app')

@section('content')
    <style>
        .cust-hero {
            background: #FFFFFF;
            color: #1D1D1F;
            padding: 20px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
        }

        html.dark .cust-hero {
            background: #1C1C1E;
            color: #F5F5F7;
            border-color: rgba(255, 255, 255, 0.08);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.45);
        }

        .cust-hero-title {
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.03em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #1D1D1F;
        }

        html.dark .cust-hero-title {
            color: #F5F5F7;
        }

        .cust-hero-icon {
            color: #007AFF;
        }

        html.dark .cust-hero-icon {
            color: #0A84FF;
        }

        .cust-hero-sub {
            margin-top: 4px;
            font-size: 0.875rem;
            color: #6E6E73;
        }

        html.dark .cust-hero-sub {
            color: #AEAEB2;
        }

        .copy-chip {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 32px;
            width: 32px;
            padding: 0;
            border: none;
            border-radius: 50%;
            background: rgba(120, 120, 128, 0.12);
            color: #8E8E93;
            flex-shrink: 0;
            z-index: 2;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
            transition: background-color 0.2s ease, color 0.2s ease, transform 0.28s cubic-bezier(0.2, 0.9, 0.3, 1);
        }

        html.dark .copy-chip {
            background: rgba(120, 120, 128, 0.28);
            color: #AEAEB2;
        }

        .copy-chip--card {
            position: absolute;
            top: 14px;
            right: 14px;
        }

        .copy-chip:hover {
            background: rgba(120, 120, 128, 0.2);
        }

        html.dark .copy-chip:hover {
            background: rgba(120, 120, 128, 0.38);
        }

        .copy-chip:active {
            transform: scale(0.86);
        }

        .copy-chip.is-copied {
            background: rgba(0, 122, 255, 0.12);
            color: #007AFF;
            animation: iosCopyPop 0.46s cubic-bezier(0.2, 0.9, 0.3, 1);
        }

        html.dark .copy-chip.is-copied {
            background: rgba(10, 132, 255, 0.22);
            color: #0A84FF;
        }

        .copy-chip-inner,
        .copy-icons {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
        }

        .copy-icons svg {
            position: absolute;
            inset: 0;
            width: 16px;
            height: 16px;
        }

        .icon-copy {
            transition: opacity 0.16s ease, transform 0.16s ease;
        }

        .icon-check {
            opacity: 0;
            transform: scale(0.6);
        }

        .copy-chip.is-copied .icon-copy {
            opacity: 0;
            transform: scale(0.6);
        }

        .copy-chip.is-copied .icon-check {
            opacity: 1;
            animation: iosCheckIn 0.42s cubic-bezier(0.2, 0.9, 0.2, 1.05) forwards;
        }

        @keyframes iosCopyPop {
            0% { transform: scale(0.86); }
            55% { transform: scale(1.06); }
            100% { transform: scale(1); }
        }

        @keyframes iosCheckIn {
            0% { opacity: 0; transform: scale(0.55); }
            70% { opacity: 1; transform: scale(1.08); }
            100% { opacity: 1; transform: scale(1); }
        }

        @media (prefers-reduced-motion: reduce) {
            .copy-chip,
            .copy-chip.is-copied,
            .copy-chip.is-copied .icon-check {
                animation: none;
                transition: none;
            }
        }

        .cust-pay-amount {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            height: 46px;
            margin-bottom: 12px;
            padding: 0 14px;
            box-sizing: border-box;
            background: #FFFFFF;
            border: 1px solid #D1D5DB;
            border-radius: 12px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        html.dark .cust-pay-amount {
            background: #111827;
            border-color: #4B5563;
        }

        .cust-pay-amount:focus-within {
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
        }

        .cust-pay-rp {
            flex-shrink: 0;
            font-size: 14px;
            font-weight: 700;
            color: #6B7280;
            line-height: 1;
        }

        html.dark .cust-pay-rp {
            color: #9CA3AF;
        }

        .cust-pay-amount input,
        .cust-pay-amount input:focus {
            flex: 1 1 auto;
            min-width: 0;
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
            border: 0 !important;
            outline: none !important;
            box-shadow: none !important;
            background: transparent !important;
            border-radius: 0 !important;
            font-size: 16px;
            font-weight: 600;
            color: #1F2937;
            --tw-ring-shadow: 0 0 #0000 !important;
            --tw-ring-offset-shadow: 0 0 #0000 !important;
        }

        html.dark .cust-pay-amount input,
        html.dark .cust-pay-amount input:focus {
            color: #F3F4F6;
        }

        .cust-pay-amount input::placeholder {
            color: #9CA3AF;
            font-weight: 500;
        }
    </style>

    <div x-data="customerPage()" class="p-6 space-y-6 relative">

        <!-- HEADER -->
        <div class="cust-hero page-enter" style="--d:0">
            <div>
                <h1 class="cust-hero-title">
                    <x-heroicon-o-users class="w-6 h-6 cust-hero-icon" />
                    Pelanggan
                </h1>
                <p class="cust-hero-sub">Total: <span x-text="customers.length"></span> Pelanggan</p>
            </div>
        </div>

        <!-- SEARCH BAR -->
        <div
            class="page-enter flex items-center gap-2 bg-white dark:bg-gray-800 p-3 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 hover:shadow-md transition duration-300"
            style="--d:80">
            <x-heroicon-o-magnifying-glass class="w-5 h-5 text-gray-500 dark:text-gray-400" />
            <input type="text" x-model="search" placeholder="Cari customer berdasarkan nama..."
                class="w-full bg-transparent focus:outline-none text-sm text-gray-700 dark:text-gray-200 placeholder-gray-400 transition-all duration-300 focus:ring-0">
        </div>

        <!-- CUSTOMER GRID -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5">
            <template x-for="(item, index) in filteredCustomers" :key="item.id">
                <div @click="openCustomer(item)"
                    class="page-enter-item group relative bg-gray-800 border border-gray-700 rounded-xl shadow-md hover:shadow-blue-900/30 hover:border-blue-500 hover:-translate-y-1 transition-all duration-300 cursor-pointer p-5 flex flex-col items-start justify-between"
                    :style="'--i:' + index">
                    <button type="button" @click.stop="copyCustomer(item)"
                        class="copy-chip copy-chip--card"
                        :class="{ 'is-copied': copiedId === item.id }"
                        :aria-label="'Salin utang ' + item.name + ' untuk WhatsApp'"
                        title="Salin untuk WhatsApp">
                        <span class="copy-chip-inner">
                            <span class="copy-icons" aria-hidden="true">
                                <svg class="icon-copy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="9" y="9" width="11" height="11" rx="2"></rect>
                                    <path d="M5 15V5a2 2 0 0 1 2-2h10"></path>
                                </svg>
                                <svg class="icon-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                                    <path class="check-path" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </span>
                        </span>
                    </button>
                    <div class="flex items-center gap-3 mb-3 w-full pr-10">
                        <div
                            class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-600 to-blue-400 flex items-center justify-center text-white font-bold shadow-md">
                            <span x-text="item.name.charAt(0).toUpperCase()"></span>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-gray-100 group-hover:text-blue-400 transition truncate"
                                x-text="item.name"></h2>
                            <p class="text-xs text-gray-400 italic" x-text="item.attributes.length + ' nomor'"></p>
                        </div>
                    </div>

                    <div class="flex justify-between items-center w-full mt-auto">
                        <p class="text-xs text-gray-400">Utang:</p>
                        <p class="text-sm font-semibold"
                            :class="debtTotal(item) > 0 ? 'text-yellow-400' : 'text-gray-400'"
                            x-text="debtTotal(item) > 0 ? formatRupiah(debtTotal(item)) : 'Lunas'">
                        </p>
                    </div>
                </div>
            </template>
        </div>

        <!-- ❗ Pesan jika hasil pencarian kosong -->
        <template x-if="search && filteredCustomers.length === 0">
            <div class="text-center text-gray-500 dark:text-gray-400 py-10 italic">
                Pelanggan dengan nama "<span class="font-semibold" x-text="search"></span>" tidak ditemukan.
            </div>
        </template>

        <!-- 🟢 Modal Detail Customer -->
        <div x-show="selectedCustomer" x-transition.opacity.duration.300ms
            class="fixed inset-0 z-[999] flex items-center justify-center bg-black/60 backdrop-blur-sm p-3">

            <div @click.outside="if (!showPayConfirm && !showPayForm) selectedCustomer = null" x-transition.scale.duration.300ms
                class="bg-gray-900 text-gray-100 rounded-2xl shadow-2xl p-6 w-full max-w-3xl border border-gray-700 relative
                max-h-[80vh] overflow-y-auto">

                <button @click="selectedCustomer = null"
                    class="absolute top-3 right-3 text-gray-400 hover:text-white transition">
                    <x-heroicon-o-x-mark class="w-6 h-6" />
                </button>

                <div class="flex items-center gap-4 mb-6">
                    <div
                        class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-600 to-blue-400 flex items-center justify-center text-white font-bold shadow-md">
                        <span x-text="selectedCustomer.name.charAt(0).toUpperCase()"></span>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-2xl font-bold text-blue-400" x-text="selectedCustomer.name"></h2>
                        <p class="text-gray-400 text-sm" x-text="selectedCustomer.attributes.length + ' nomor terdaftar'">
                        </p>
                    </div>
                    <button type="button" @click.stop="copyCustomer(selectedCustomer)"
                        class="copy-chip ml-auto mr-8"
                        :class="{ 'is-copied': selectedCustomer && copiedId === selectedCustomer.id }"
                        aria-label="Salin utang untuk WhatsApp"
                        title="Salin untuk WhatsApp">
                        <span class="copy-chip-inner">
                            <span class="copy-icons" aria-hidden="true">
                                <svg class="icon-copy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="9" y="9" width="11" height="11" rx="2"></rect>
                                    <path d="M5 15V5a2 2 0 0 1 2-2h10"></path>
                                </svg>
                                <svg class="icon-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                                    <path class="check-path" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </span>
                        </span>
                    </button>
                </div>

                <!-- Detail Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <!-- Nomor Pelanggan -->
                    <div>
                        <h3 class="text-sm font-semibold mb-2 text-gray-300 uppercase tracking-wide">Nomor Pelanggan</h3>
                        <template x-if="selectedCustomer.attributes.length > 0">
                            <div class="space-y-2">
                                <template x-for="attr in selectedCustomer.attributes" :key="attr.id">
                                    <div
                                        class="bg-gray-800 border border-gray-700 rounded-lg p-3 hover:border-blue-500 transition">
                                        <p class="text-sm font-semibold text-blue-400" x-text="attr.attribute_value"></p>
                                        <p class="text-xs text-gray-400 italic mt-1" x-text="attr.attribute_notes || '—'">
                                        </p>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="selectedCustomer.attributes.length === 0">
                            <p class="text-gray-500 italic text-sm">Tidak ada nomor pelanggan.</p>
                        </template>
                    </div>

                    <!-- Utang Pelanggan -->
                    <div>
                        <div class="flex items-center justify-between gap-3 mb-2">
                            <h3 class="text-sm font-semibold text-gray-300 uppercase tracking-wide">Utang Pelanggan</h3>
                            <button type="button" x-show="debtTotal(selectedCustomer) > 0"
                                @click.stop="openPayForm()"
                                class="text-xs bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-md shadow-sm transition">
                                Terima Pembayaran
                            </button>
                        </div>
                        <p class="text-sm font-semibold text-yellow-400 mb-3" x-show="debtTotal(selectedCustomer) > 0"
                            x-text="'Sisa utang ' + formatRupiah(debtTotal(selectedCustomer))"></p>
                        <template x-if="selectedCustomer.debts.length > 0">
                            <div class="space-y-2">
                                <template x-for="debt in selectedCustomer.debts" :key="debt.type + '-' + debt.id">
                                    <div
                                        class="bg-gray-800 border border-gray-700 rounded-lg p-3 hover:border-yellow-500 transition">
                                        <div class="flex justify-between text-sm">
                                            <p class="font-semibold text-yellow-400">Nota: <span
                                                    x-text="debt.nomor_nota"></span></p>
                                            <p class="text-gray-400 text-xs" x-text="formatLongDate(debt.created_at)"></p>
                                        </div>
                                        <p class="text-sm text-gray-300 mt-1">
                                            Produk: <span class="font-semibold text-gray-100"
                                                x-text="debtItemName(debt)"></span>
                                        </p>
                                        <p class="text-sm font-bold text-yellow-400 mt-1"
                                            x-text="'Sisa ' + formatRupiah(debtRemaining(debt))"></p>
                                        <p class="text-xs text-gray-400 mt-1"
                                            x-text="'Total ' + formatRupiah(debt.subtotal) + ' · Dibayar ' + formatRupiah(debtPaid(debt))"></p>

                                        <div class="flex justify-end mt-3">
                                            <button @click.stop="openPayConfirm(debt, selectedCustomer)"
                                                class="text-xs bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded-md shadow-sm transition-all duration-300 hover:shadow-lg active:scale-95 flex items-center gap-1">
                                                <x-heroicon-o-check class="w-4 h-4" /> Lunaskan
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="selectedCustomer.debts.length === 0">
                            <p class="text-gray-500 italic text-sm">Tidak ada utang pelanggan.</p>
                        </template>
                        <template x-if="(selectedCustomer.payments || []).length > 0">
                            <div class="mt-4">
                                <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2">Riwayat Pembayaran</h4>
                                <div class="space-y-1">
                                    <template x-for="payment in selectedCustomer.payments" :key="payment.id">
                                        <div class="flex justify-between text-xs text-gray-300">
                                            <span x-text="formatLongDate(payment.paid_at)"></span>
                                            <span class="font-semibold text-green-400" x-text="formatRupiah(payment.amount)"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                </div>
            </div>
        </div>

        <!-- 🔵 Modal Konfirmasi Pelunasan -->
        <div x-show="showPayConfirm" x-transition.opacity.duration.300ms
            class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div x-show="showPayConfirm" x-transition.scale.duration.300ms
                class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-6 w-[90%] max-w-sm text-center">
                <h3 class="text-lg font-semibold mb-2 text-gray-800 dark:text-gray-100">Lunaskan Utang?</h3>
                <p class="text-sm text-gray-600 dark:text-gray-300 mb-5">
                    Lunasi sisa
                    <span class="font-semibold text-green-600 dark:text-green-400"
                        x-text="formatRupiah(debtRemaining(debtToPay))"></span>
                    <br> untuk nota
                    <span class="font-semibold text-green-600 dark:text-green-400"
                        x-text="debtToPay?.nomor_nota || '-'"></span>?
                </p>
                <div class="flex justify-center gap-3">
                    <button @click="showPayConfirm = false"
                        class="px-4 py-2 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100 hover:bg-gray-300 dark:hover:bg-gray-600 transition">
                        Batal
                    </button>
                    <button @click="confirmPayDebt()" :disabled="isPaying"
                        :class="isPaying ? 'opacity-50 cursor-not-allowed' : ''"
                        class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700 active:scale-[0.97] transition shadow-md">

                        <span x-text="isPaying ? 'Memproses...' : 'Lunaskan'"></span>

                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Terima Pembayaran -->
        <div x-show="showPayForm" x-transition.opacity.duration.300ms
            class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/50 backdrop-blur-sm p-3">
            <div x-show="showPayForm" x-transition.scale.duration.300ms
                class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-6 w-full max-w-md">
                <h3 class="text-lg font-semibold mb-1 text-gray-800 dark:text-gray-100">Terima Pembayaran</h3>
                <p class="text-sm text-gray-600 dark:text-gray-300 mb-4"
                    x-text="'Sisa utang ' + formatRupiah(debtTotal(selectedCustomer))"></p>
                <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Nominal diterima</label>
                <div class="cust-pay-amount">
                    <span class="cust-pay-rp">Rp</span>
                    <input type="text" inputmode="numeric" x-model="payAmount"
                        placeholder="200.000" @input="formatPayAmount($event)"
                        @keydown.enter.prevent="confirmReceivePayment()">
                </div>
                <div class="mb-4 space-y-1" x-show="paymentPreview().length">
                    <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Alokasi dari nota tertua</p>
                    <template x-for="row in paymentPreview()" :key="row.key">
                        <div class="flex justify-between text-xs text-gray-700 dark:text-gray-200">
                            <span x-text="row.nomor_nota"></span>
                            <span x-text="formatRupiah(row.amount) + (row.remaining > 0 ? ' · sisa ' + formatRupiah(row.remaining) : ' · lunas')"></span>
                        </div>
                    </template>
                </div>
                <p class="text-xs text-red-500 mb-3" x-show="payError" x-text="payError"></p>
                <div class="flex justify-end gap-3">
                    <button @click="closePayForm()"
                        class="px-4 py-2 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Batal</button>
                    <button @click="confirmReceivePayment()" :disabled="isPaying"
                        :class="isPaying ? 'opacity-50 cursor-not-allowed' : ''"
                        class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                        <span x-text="isPaying ? 'Memproses...' : 'Simpan Pembayaran'"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ✅ Toast Notification -->
        <div x-show="toast.show" x-transition.opacity.duration.500ms class="fixed bottom-5 right-5 z-[1000]">
            <div class="bg-green-600 text-white px-5 py-3 rounded-lg shadow-lg flex items-center gap-2">
                <x-heroicon-o-check-circle class="w-5 h-5 text-white" />
                <span x-text="toast.message"></span>
            </div>
        </div>

    </div>

    <script>
        function customerPage() {
            return {
                customers: @json($customers ?? []),
                search: '',
                selectedCustomer: null,
                showPayConfirm: false,
                showPayForm: false,
                payAmount: '',
                payError: '',
                debtToPay: null,
                customerOfDebt: null,
                toast: {
                    show: false,
                    message: ''
                },
                isPaying: false,
                copiedId: null,
                copyTimer: null,

                get filteredCustomers() {
                    if (!this.search) return this.customers;
                    return this.customers.filter(c =>
                        c.name.toLowerCase().includes(this.search.toLowerCase())
                    );
                },

                openCustomer(cust) {
                    this.selectedCustomer = cust;
                },

                formatRupiah(amount) {
                    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
                },

                debtPaid(debt) {
                    return Number(debt?.paid_amount || 0);
                },

                debtRemaining(debt) {
                    if (!debt) return 0;
                    if (debt.remaining !== undefined && debt.remaining !== null) return Number(debt.remaining || 0);
                    return Math.max(0, Number(debt.subtotal || 0) - this.debtPaid(debt));
                },

                debtTotal(customer) {
                    return (customer?.debts || []).reduce((sum, debt) => sum + this.debtRemaining(debt), 0);
                },

                applyCustomerUpdate(payload) {
                    if (!payload) return;
                    const index = this.customers.findIndex(item => Number(item.id) === Number(payload.id));
                    if (index >= 0) this.customers[index] = payload;
                    if (this.selectedCustomer && Number(this.selectedCustomer.id) === Number(payload.id)) {
                        this.selectedCustomer = payload;
                    }
                    if (this.customerOfDebt && Number(this.customerOfDebt.id) === Number(payload.id)) {
                        this.customerOfDebt = payload;
                    }
                },

                shortName(name) {
                    const clean = String(name || '').replace(/\s+/g, ' ').trim();
                    if (clean.length <= 24) return clean;
                    const cut = clean.slice(0, 24);
                    const lastSpace = cut.lastIndexOf(' ');
                    const base = lastSpace > 12 ? cut.slice(0, lastSpace) : cut;
                    return base.trim() + '…';
                },

                debtItemName(debt) {
                    const names = (debt.details || [])
                        .map(detail => detail.product?.name)
                        .filter(Boolean);
                    if (names.length) return names.join(', ');

                    const digital = [debt.brand?.name, debt.product?.name].filter(Boolean).join(' ');
                    if (digital) return digital;

                    return '—';
                },

                buildDebtMessage(item) {
                    const debts = item.debts || [];
                    if (!debts.length) return `*${item.name}*\nLunas`;

                    const lines = [`*${item.name}*`];
                    debts.forEach((debt) => {
                        const remaining = this.debtRemaining(debt);
                        const paid = this.debtPaid(debt);
                        const suffix = paid > 0 ? ` (sisa dari ${this.formatRupiah(debt.subtotal)})` : '';
                        lines.push(`${this.shortName(this.debtItemName(debt))} — ${this.formatRupiah(remaining)}${suffix}`);
                    });

                    const total = this.debtTotal(item);
                    lines.push(`*Total ${this.formatRupiah(total)}*`);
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

                copyCustomer(item) {
                    this.copyText(this.buildDebtMessage(item))
                        .then(() => {
                            this.copiedId = item.id;
                            clearTimeout(this.copyTimer);
                            this.copyTimer = setTimeout(() => {
                                if (this.copiedId === item.id) this.copiedId = null;
                            }, 1600);
                        })
                        .catch(() => {
                            this.showToast('Gagal menyalin teks');
                        });
                },

                openPayConfirm(debt, customer) {
                    this.debtToPay = debt;
                    this.customerOfDebt = customer;
                    this.showPayConfirm = true;
                },

                confirmPayDebt() {
                    if (!this.debtToPay) return;

                    this.isPaying = true;

                    const debtId = this.debtToPay.id;
                    const customer = this.customerOfDebt;

                    fetch(`/customers/pay-debt/${debtId}`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                type: this.debtToPay.type
                            })
                        })
                        .then(async res => {
                            const data = await res.json().catch(() => ({}));
                            if (!res.ok) throw new Error(data.error || 'Gagal memperbarui status');

                            this.applyCustomerUpdate(data.customer);

                            this.showToast('Utang berhasil dilunaskan ✅');

                            // ⏳ delay dikit biar user lihat feedback
                            setTimeout(() => {
                                this.showPayConfirm = false;
                                this.debtToPay = null;
                                this.customerOfDebt = null;
                            }, 800);
                        })
                        .catch(err => {
                            alert('Terjadi kesalahan: ' + err.message);
                        })
                        .finally(() => {
                            this.isPaying = false;
                        });
                },

                openPayForm() {
                    this.payAmount = '';
                    this.payError = '';
                    this.showPayForm = true;
                },

                closePayForm() {
                    this.showPayForm = false;
                    this.payAmount = '';
                    this.payError = '';
                },

                parsedPayAmount() {
                    return Number(String(this.payAmount || '').replace(/[^\d]/g, '')) || 0;
                },

                formatPayAmount(event) {
                    const raw = String(event.target.value || '').replace(/\D/g, '');
                    this.payAmount = raw === '' ? '' : new Intl.NumberFormat('id-ID').format(Number(raw));
                    event.target.value = this.payAmount;
                },

                paymentPreview() {
                    const amount = this.parsedPayAmount();
                    if (!amount || !this.selectedCustomer) return [];

                    let left = amount;
                    return [...(this.selectedCustomer.debts || [])]
                        .sort((a, b) => new Date(a.created_at) - new Date(b.created_at) || a.id - b.id)
                        .map((debt) => {
                            if (left <= 0) return null;
                            const remaining = this.debtRemaining(debt);
                            const pay = Math.min(left, remaining);
                            left -= pay;
                            return {
                                key: debt.type + '-' + debt.id,
                                nomor_nota: debt.nomor_nota,
                                amount: pay,
                                remaining: remaining - pay,
                            };
                        })
                        .filter(Boolean);
                },

                confirmReceivePayment() {
                    if (!this.selectedCustomer || this.isPaying) return;

                    const amount = this.parsedPayAmount();
                    const total = this.debtTotal(this.selectedCustomer);
                    if (amount <= 0) {
                        this.payError = 'Isi nominal pembayaran.';
                        return;
                    }
                    if (amount > total) {
                        this.payError = 'Nominal melebihi sisa utang.';
                        return;
                    }

                    this.isPaying = true;
                    this.payError = '';

                    fetch(`/customers/${this.selectedCustomer.id}/payments`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ amount })
                        })
                        .then(async res => {
                            const data = await res.json().catch(() => ({}));
                            if (!res.ok) throw new Error(data.error || 'Gagal mencatat pembayaran');
                            this.applyCustomerUpdate(data.customer);
                            this.closePayForm();
                            this.showToast('Pembayaran ' + this.formatRupiah(amount) + ' tercatat');
                        })
                        .catch(err => {
                            this.payError = err.message;
                        })
                        .finally(() => {
                            this.isPaying = false;
                        });
                },

                formatLongDate(dateString) {
                    if (!dateString) return '-';
                    const date = new Date(dateString);
                    return date.toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'long',
                        year: 'numeric'
                    });
                },

                showToast(msg) {
                    this.toast.message = msg;
                    this.toast.show = true;
                    setTimeout(() => this.toast.show = false, 3000);
                }
            }
        }
    </script>
@endsection
