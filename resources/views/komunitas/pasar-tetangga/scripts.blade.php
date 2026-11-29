<script>
const PPMT_INITIAL_SHARED_ITEM = @json($sharedItem);
const PPMT_CART_STORAGE_KEY = 'ppmt_marketplace_cart_v1';

function ppmtMarketplace() {
    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,
        liveItems: [],
        activeStoresCount: 0,
        searchQuery: '',
        selectedCategory: 'all',
        selectedAvailability: 'all',
        sortBy: 'featured',

        // Progressive Pagination (2 halaman awal: 1 terlihat + 1 siap di bawah)
        pageSize: 12,
        visibleCount: 24,
        loadingMore: false,
        sentinelObserver: null,
        loadTimer: null,

        // Detail & Deep Link
        selectedItem: null,
        guestSharedItem: null,
        shareCopied: false,
        orderQty: 1,
        orderDelivery: 'Antar ke Kavling Saya',
        orderNote: '',

        // Keranjang Terkelompok per Lapak
        cartItems: [],
        storeDeliveryPrefs: {},
        storeNotes: {},
        cartModalOpen: false,
        cartToastMessage: '',
        cartToastTimer: null,

        categories: [
            { code: 'all', label: 'Semua Etalase', icon: '🏪' },
            { code: 'kuliner', label: 'Kuliner & Minuman', icon: '🍱' },
            { code: 'sembako', label: 'Sembako, Galon & Gas', icon: '💧' },
            { code: 'jasa', label: 'Jasa & Pertukangan', icon: '🛠️' },
            { code: 'pinjam_alat', label: 'Pinjam / Sewa Alat', icon: '🪜' },
            { code: 'lainnya', label: 'Lainnya', icon: '📦' }
        ],

        mockupItems: [
            {
                id: 'mock-1',
                storeId: null,
                itemKey: null,
                storeKey: 'mock-store-1',
                isMockup: true,
                isFeatured: false,
                isAvailable: true,
                storeStatus: 'open',
                operatingHours: '07.00 – 20.00 WIB',
                name: 'Galon Air Mineral & Isi Ulang RO Antar Depan Pintu',
                category: 'sembako',
                categoryLabel: 'Sembako, Galon & Gas',
                badgeType: 'ready',
                badgeLabel: 'Ready Stock',
                numericPrice: 6000,
                priceLabel: 'Rp 6.000 – Rp 19.000',
                unitNote: 'RO Rp 6rb • Aqua/Le Minerale Rp 19rb',
                unitCode: 'R-1',
                storeName: 'Depot & Toko Ruko R1',
                ownerName: 'Pak Hendra',
                deliveryTag: 'Gratis antar semua blok',
                imageUrl: '',
                emoji: '💧',
                coverGradient: 'bg-gradient-to-br from-sky-100 via-cyan-50 to-blue-100',
                whatsapp: '6281234567801',
                description: 'Sedia air isi ulang RO higienis (Rp 6.000) dan galon segel pabrik Aqua / Cleo (Rp 19.000). Pesan lewat WA langsung diantar sampai depan teras rumah.'
            },
            {
                id: 'mock-2',
                storeId: null,
                itemKey: null,
                storeKey: 'mock-store-2',
                isMockup: true,
                isFeatured: false,
                isAvailable: true,
                storeStatus: 'open',
                operatingHours: '06.00 – 09.30 WIB',
                name: 'Nasi Pecel Madiun Komplit + Rempeyek Kacang',
                category: 'kuliner',
                categoryLabel: 'Kuliner & Minuman',
                badgeType: 'ready',
                badgeLabel: 'Ready Stock',
                numericPrice: 10000,
                priceLabel: 'Rp 10.000',
                unitNote: 'Tambah telur / ayam +Rp 4.000',
                unitCode: 'B-4',
                storeName: 'Warung Sarapan Bu Siti',
                ownerName: 'Bu Siti Aminah',
                deliveryTag: 'Bisa titip antar jam 06.30',
                imageUrl: '',
                emoji: '🍛',
                coverGradient: 'bg-gradient-to-br from-amber-100 via-orange-50 to-yellow-100',
                whatsapp: '6281234567802',
                description: 'Sarapan pagi hangat dengan bumbu pecel kacang sangrai asli Madiun, sayuran segar, tahu tempe bacem, dan rempeyek renyah.'
            },
            {
                id: 'mock-3',
                storeId: null,
                itemKey: null,
                storeKey: 'mock-store-3',
                isMockup: true,
                isFeatured: false,
                isAvailable: true,
                storeStatus: 'open',
                operatingHours: '08.00 – 17.00 WIB',
                name: 'Jasa Cuci & Servis AC Split (Semua Merk)',
                category: 'jasa',
                categoryLabel: 'Jasa & Pertukangan',
                badgeType: 'service',
                badgeLabel: 'Layanan Jasa',
                numericPrice: 65000,
                priceLabel: 'Rp 65.000 / unit',
                unitNote: 'Harga khusus tetangga PPMT',
                unitCode: 'C-11',
                storeName: 'Turen Cool Teknik',
                ownerName: 'Mas Arifin',
                deliveryTag: 'Tanpa ongkos transport',
                imageUrl: '',
                emoji: '❄️',
                coverGradient: 'bg-gradient-to-br from-indigo-100 via-blue-50 to-sky-100',
                whatsapp: '6281234567804',
                description: 'Layanan cuci rutin unit indoor & outdoor, pengecekan tekanan freon, perbaikan AC bocor air/tidak dingin, serta bongkar pasang AC.'
            },
            {
                id: 'mock-4',
                storeId: null,
                itemKey: null,
                storeKey: 'mock-store-4',
                isMockup: true,
                isFeatured: false,
                isAvailable: true,
                storeStatus: 'open',
                operatingHours: '07.00 – 21.00 WIB',
                name: 'Pinjam / Sewa Tangga Lipat Aluminium 2,5 Meter',
                category: 'pinjam_alat',
                categoryLabel: 'Pinjam / Sewa Alat',
                badgeType: 'loan',
                badgeLabel: 'Pinjam / Sewa',
                numericPrice: 0,
                priceLabel: 'Gratis (Khusus Warga)',
                unitNote: 'Maksimal pinjam 1x24 jam',
                unitCode: 'B-15',
                storeName: 'Inventaris & Alat Kav. B-15',
                ownerName: 'Pak Bambang',
                deliveryTag: 'Ambil & kembalikan bersih',
                imageUrl: '',
                emoji: '🪜',
                coverGradient: 'bg-gradient-to-br from-teal-100 via-emerald-50 to-cyan-100',
                whatsapp: '6281234567806',
                description: 'Tangga lipat aluminium kokoh tinggi 2,5 meter (bisa dibentang 5 meter) untuk pasang lampu teras, bersihkan talang, atau pasang kanopi.'
            }
        ],

        get isVerifiedCitizen() {
            return Boolean(this.user && this.user.is_verified);
        },

        formatSharedItemForGuest(raw) {
            if (!raw) return null;
            const catCode = raw.category || 'lainnya';
            const meta = this.categoryMeta(catCode);
            const priceNum = Number(raw.numericPrice || 0);
            const badgeType = raw.badgeType || 'ready';

            return {
                ...raw,
                category: catCode,
                categoryLabel: meta.label,
                badgeType,
                badgeLabel: this.badgeLabelFor(badgeType),
                numericPrice: priceNum,
                priceLabel: priceNum > 0 ? this.formatRupiah(priceNum) : (raw.itemKey === 'store' ? 'Tanya Harga via WA' : 'Gratis / Pinjam'),
                emoji: meta.emoji,
                coverGradient: meta.grad,
            };
        },

        loadSavedCart() {
            try {
                const raw = JSON.parse(localStorage.getItem(PPMT_CART_STORAGE_KEY) || '{}');
                this.cartItems = Array.isArray(raw.items) ? raw.items : [];
                this.storeDeliveryPrefs = (raw.deliveryPrefs && typeof raw.deliveryPrefs === 'object') ? raw.deliveryPrefs : {};
                this.storeNotes = (raw.storeNotes && typeof raw.storeNotes === 'object') ? raw.storeNotes : {};
            } catch (e) {
                this.cartItems = [];
                this.storeDeliveryPrefs = {};
                this.storeNotes = {};
            }
        },

        persistCart() {
            try {
                localStorage.setItem(PPMT_CART_STORAGE_KEY, JSON.stringify({
                    items: this.cartItems,
                    deliveryPrefs: this.storeDeliveryPrefs,
                    storeNotes: this.storeNotes
                }));
            } catch (e) {}
        },

        syncCartWithLiveCatalog() {
            if (!this.liveItems.length || !this.cartItems.length) return;
            const liveMap = new Map(this.liveItems.map(i => [i.id, i]));
            this.cartItems = this.cartItems
                .filter(entry => liveMap.has(entry.itemId))
                .map(entry => {
                    const fresh = liveMap.get(entry.itemId);
                    return {
                        ...entry,
                        name: fresh.name,
                        numericPrice: fresh.numericPrice,
                        priceLabel: fresh.priceLabel,
                        badgeType: fresh.badgeType,
                        storeKey: fresh.storeKey,
                        storeName: fresh.storeName,
                        unitCode: fresh.unitCode,
                        storeStatus: fresh.storeStatus,
                        operatingHours: fresh.operatingHours,
                        whatsapp: fresh.whatsapp
                    };
                });
            this.persistCart();
        },

        showCartToast(msg) {
            this.cartToastMessage = msg;
            if (this.cartToastTimer) clearTimeout(this.cartToastTimer);
            this.cartToastTimer = setTimeout(() => {
                this.cartToastMessage = '';
                this.cartToastTimer = null;
            }, 2200);
        },

        getCartItemQty(itemId) {
            const found = this.cartItems.find(c => c.itemId === itemId);
            return found ? found.qty : 0;
        },

        upsertCartItem(item, qtyToAdd = 1, note = '', deliveryPref = null) {
            if (!item || item.isMockup) return;
            const addCount = Math.max(1, Math.min(50, Number(qtyToAdd || 1)));

            if (!this.storeDeliveryPrefs[item.storeKey]) {
                this.storeDeliveryPrefs[item.storeKey] = deliveryPref || 'Antar ke Kavling Saya';
            } else if (deliveryPref) {
                this.storeDeliveryPrefs[item.storeKey] = deliveryPref;
            }

            const existingIdx = this.cartItems.findIndex(c => c.itemId === item.id);
            if (existingIdx >= 0) {
                const updated = [...this.cartItems];
                const current = updated[existingIdx];
                updated[existingIdx] = {
                    ...current,
                    qty: Math.min(50, current.qty + addCount),
                    note: note.trim() ? note.trim() : current.note
                };
                this.cartItems = updated;
            } else {
                this.cartItems = [
                    ...this.cartItems,
                    {
                        itemId: item.id,
                        storeKey: item.storeKey,
                        storeName: item.storeName,
                        unitCode: item.unitCode,
                        storeStatus: item.storeStatus,
                        operatingHours: item.operatingHours || '',
                        whatsapp: item.whatsapp,
                        name: item.name,
                        badgeType: item.badgeType,
                        numericPrice: item.numericPrice,
                        priceLabel: item.priceLabel,
                        qty: addCount,
                        note: note.trim()
                    }
                ];
            }
            this.persistCart();
        },

        addCurrentModalItemToCart() {
            if (!this.selectedItem || this.selectedItem.isMockup) return;
            const addedName = this.selectedItem.name;
            const addedQty = this.orderQty;
            this.upsertCartItem(this.selectedItem, addedQty, this.orderNote, this.orderDelivery);
            this.closeItemDetail();
            this.showCartToast(`+${addedQty} ${addedName} masuk keranjang`);
        },

        quickAddSiblingToCart(otherItem) {
            if (!otherItem || otherItem.isMockup) return;
            if (!this.storeDeliveryPrefs[otherItem.storeKey]) {
                this.storeDeliveryPrefs[otherItem.storeKey] = this.orderDelivery || 'Antar ke Kavling Saya';
            }
            this.upsertCartItem(otherItem, 1, '', null);
            this.showCartToast(`+1 ${otherItem.name} masuk keranjang`);
        },

        updateCartItemQty(itemId, newQty) {
            if (newQty <= 0) {
                this.cartItems = this.cartItems.filter(c => c.itemId !== itemId);
            } else {
                this.cartItems = this.cartItems.map(c => c.itemId === itemId
                    ? { ...c, qty: Math.min(50, newQty) }
                    : c
                );
            }
            this.persistCart();
            if (this.cartItems.length === 0) {
                this.cartModalOpen = false;
            }
        },

        clearStoreFromCart(storeKey) {
            this.cartItems = this.cartItems.filter(c => c.storeKey !== storeKey);
            delete this.storeDeliveryPrefs[storeKey];
            delete this.storeNotes[storeKey];
            this.persistCart();
            if (this.cartItems.length === 0) {
                this.cartModalOpen = false;
            }
        },

        markStoreCartSent(storeKey) {
            const storeName = this.cartItems.find(c => c.storeKey === storeKey)?.storeName || 'Lapak';
            setTimeout(() => {
                this.clearStoreFromCart(storeKey);
                this.showCartToast(`Pesanan ke ${storeName} diteruskan ke WhatsApp`);
            }, 300);
        },

        get cartTotalItems() {
            return this.cartItems.reduce((sum, item) => sum + Number(item.qty || 0), 0);
        },

        get cartEstimatedTotal() {
            return this.cartItems.reduce((sum, item) => sum + (Number(item.numericPrice || 0) * Number(item.qty || 0)), 0);
        },

        get cartStoreGroups() {
            const map = new Map();
            for (const entry of this.cartItems) {
                if (!map.has(entry.storeKey)) {
                    map.set(entry.storeKey, {
                        storeKey: entry.storeKey,
                        storeName: entry.storeName,
                        unitCode: entry.unitCode,
                        storeStatus: entry.storeStatus,
                        operatingHours: entry.operatingHours,
                        whatsapp: entry.whatsapp,
                        items: [],
                        totalQty: 0,
                        subtotal: 0
                    });
                }
                const g = map.get(entry.storeKey);
                g.items.push(entry);
                g.totalQty += Number(entry.qty || 0);
                g.subtotal += Number(entry.numericPrice || 0) * Number(entry.qty || 0);
            }
            return Array.from(map.values());
        },

        get sameStoreOtherItems() {
            if (!this.selectedItem || this.selectedItem.isMockup || !this.selectedItem.storeKey) {
                return [];
            }
            return this.liveItems
                .filter(i => i.storeKey === this.selectedItem.storeKey
                    && i.id !== this.selectedItem.id
                    && i.isAvailable !== false)
                .slice(0, 4);
        },

        async init() {
            this.loadSavedCart();
            this.guestSharedItem = this.formatSharedItemForGuest(PPMT_INITIAL_SHARED_ITEM);

            if (!this.token && !this.guestSharedItem) {
                localStorage.setItem('ppmt_intended_url', window.location.pathname);
                window.location.href = '/?login=1';
                return;
            }

            const resetPagination = () => {
                if (this.loadTimer) {
                    clearTimeout(this.loadTimer);
                    this.loadTimer = null;
                }
                this.loadingMore = false;
                this.visibleCount = this.pageSize * 2;
                this.$nextTick(() => this.checkSentinelImmediate());
            };

            this.$watch('searchQuery', resetPagination);
            this.$watch('selectedCategory', resetPagination);
            this.$watch('selectedAvailability', resetPagination);
            this.$watch('sortBy', resetPagination);

            if (!this.token) {
                this.loading = false;
                return;
            }

            try {
                const [meRes, storesRes] = await Promise.all([
                    fetch('/api/v1/me', { headers: this.headers() }),
                    fetch('/api/v1/umkm/stores', { headers: this.headers() }),
                ]);

                if (!meRes.ok) {
                    localStorage.removeItem('ppmt_token');
                    this.token = null;
                    if (!this.guestSharedItem) {
                        localStorage.setItem('ppmt_intended_url', window.location.pathname);
                        window.location.href = '/?login=1';
                        return;
                    }
                    this.loading = false;
                    return;
                }

                const meJson = await meRes.json();
                this.user = meJson.data;

                if (!this.user?.is_verified) {
                    if (!this.guestSharedItem) {
                        window.location.href = '/dashboard';
                        return;
                    }
                    this.loading = false;
                    return;
                }

                if (storesRes.ok) {
                    const storesJson = await storesRes.json();
                    this.hydrateStoresCatalog(storesJson.data || []);
                    this.syncCartWithLiveCatalog();

                    if (this.guestSharedItem) {
                        const matched = this.liveItems.find(i => i.id === this.guestSharedItem.id);
                        if (matched) {
                            this.openItemDetail(matched, false);
                        }
                    }
                }
            } catch (e) {
                localStorage.removeItem('ppmt_token');
                this.token = null;
                if (!this.guestSharedItem) {
                    window.location.href = '/?login=1';
                    return;
                }
            } finally {
                this.loading = false;
                if (this.isVerifiedCitizen) {
                    this.$nextTick(() => this.setupScrollObserver());
                }
            }
        },

        redirectToLoginForOrder() {
            if (this.user && !this.user.is_verified) {
                window.location.href = '/dashboard';
                return;
            }
            localStorage.setItem('ppmt_intended_url', window.location.pathname);
            window.location.href = '/?login=1';
        },

        setupScrollObserver() {
            const el = this.$refs.scrollSentinel;
            if (!el || typeof IntersectionObserver === 'undefined') return;

            if (this.sentinelObserver) {
                this.sentinelObserver.disconnect();
            }

            this.sentinelObserver = new IntersectionObserver((entries) => {
                if (entries.some(entry => entry.isIntersecting)) {
                    this.loadNextPage();
                }
            }, {
                root: null,
                rootMargin: '250px 0px',
                threshold: 0
            });

            this.sentinelObserver.observe(el);
        },

        checkSentinelImmediate() {
            const el = this.$refs.scrollSentinel;
            if (!el || !this.hasMoreItems) return;
            const rect = el.getBoundingClientRect();
            if (rect.top <= window.innerHeight + 250) {
                this.loadNextPage();
            }
        },

        loadNextPage() {
            if (this.loadingMore || !this.hasMoreItems) return;
            this.loadingMore = true;

            this.loadTimer = setTimeout(() => {
                this.visibleCount += this.pageSize;
                this.loadingMore = false;
                this.loadTimer = null;
                this.$nextTick(() => this.checkSentinelImmediate());
            }, 220);
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Accept': 'application/json'
            };
        },

        categoryMeta(cat) {
            const map = {
                kuliner: { label: 'Kuliner & Minuman', emoji: '🍱', grad: 'bg-gradient-to-br from-amber-100 via-orange-50 to-yellow-100' },
                sembako: { label: 'Sembako, Galon & Gas', emoji: '💧', grad: 'bg-gradient-to-br from-sky-100 via-cyan-50 to-blue-100' },
                jasa: { label: 'Jasa & Pertukangan', emoji: '🛠️', grad: 'bg-gradient-to-br from-indigo-100 via-blue-50 to-sky-100' },
                pinjam_alat: { label: 'Pinjam / Sewa Alat', emoji: '🪜', grad: 'bg-gradient-to-br from-teal-100 via-emerald-50 to-cyan-100' },
                lainnya: { label: 'Produk & Jasa Warga', emoji: '📦', grad: 'bg-gradient-to-br from-emerald-100 via-teal-50 to-green-100' }
            };
            return map[cat] || map.lainnya;
        },

        badgeLabelFor(type) {
            const map = {
                ready: 'Ready Stock',
                po: 'Open PO',
                service: 'Layanan Jasa',
                loan: 'Pinjam / Sewa'
            };
            return map[type] || 'Ready Stock';
        },

        normalizeWhatsapp(raw) {
            const digits = String(raw || '').replace(/[^0-9]/g, '');
            if (!digits) return '';
            return digits.startsWith('0') ? '62' + digits.slice(1) : digits;
        },

        rotateArray(arr, offset) {
            if (!Array.isArray(arr) || arr.length <= 1) return arr;
            const shift = ((offset % arr.length) + arr.length) % arr.length;
            return [...arr.slice(shift), ...arr.slice(0, shift)];
        },

        hydrateStoresCatalog(stores) {
            this.activeStoresCount = stores.length;
            const flattened = [];

            for (const store of stores) {
                const rawCatalog = Array.isArray(store.catalog_items) ? store.catalog_items : [];
                const catalog = this.rotateArray(rawCatalog, Number(store.rotation_seed || 0));
                const unitCode = store.unit?.code || 'PPMT';
                const ownerName = store.owner?.name || 'Warga PPMT';
                const wa = this.normalizeWhatsapp(store.whatsapp_number);
                const storeKey = `store-${store.id}`;
                const isFeatured = Boolean(store.is_currently_featured);
                const normalizedStoreStatus = store.status === 'closed' ? 'closed' : 'open';

                if (catalog.length > 0) {
                    catalog.forEach((prod, idx) => {
                        const catCode = prod.category || store.category || 'lainnya';
                        const meta = this.categoryMeta(catCode);
                        const badgeType = prod.badge_type || (store.status === 'open_po' ? 'po' : 'ready');
                        const priceNum = Number(prod.price || 0);
                        const itemKey = String(prod.id ?? idx);

                        flattened.push({
                            id: `live-${store.id}-${itemKey}`,
                            storeId: store.id,
                            itemKey,
                            storeKey,
                            isMockup: false,
                            isFeatured,
                            isAvailable: prod.is_available !== false,
                            storeStatus: normalizedStoreStatus,
                            operatingHours: store.operating_hours || '',
                            name: prod.name,
                            category: catCode,
                            categoryLabel: meta.label,
                            badgeType,
                            badgeLabel: this.badgeLabelFor(badgeType),
                            numericPrice: priceNum,
                            priceLabel: priceNum > 0 ? this.formatRupiah(priceNum) : 'Gratis / Pinjam',
                            unitNote: prod.unit_note || '',
                            unitCode,
                            storeName: store.store_name,
                            ownerName,
                            deliveryTag: prod.delivery_tag || '',
                            imageUrl: prod.image_url || '',
                            emoji: meta.emoji,
                            coverGradient: meta.grad,
                            whatsapp: wa,
                            description: prod.description || store.description || ''
                        });
                    });
                } else {
                    const catCode = store.category || 'lainnya';
                    const meta = this.categoryMeta(catCode);
                    const badgeType = store.status === 'open_po' ? 'po' : (catCode === 'jasa' ? 'service' : (catCode === 'pinjam_alat' ? 'loan' : 'ready'));

                    flattened.push({
                        id: `store-${store.id}`,
                        storeId: store.id,
                        itemKey: 'store',
                        storeKey,
                        isMockup: false,
                        isFeatured,
                        isAvailable: true,
                        storeStatus: normalizedStoreStatus,
                        operatingHours: store.operating_hours || '',
                        name: store.store_name,
                        category: catCode,
                        categoryLabel: meta.label,
                        badgeType,
                        badgeLabel: this.badgeLabelFor(badgeType),
                        numericPrice: 0,
                        priceLabel: 'Tanya Harga via WA',
                        unitNote: 'Lapak Usaha Warga',
                        unitCode,
                        storeName: store.store_name,
                        ownerName,
                        deliveryTag: '',
                        imageUrl: '',
                        emoji: meta.emoji,
                        coverGradient: meta.grad,
                        whatsapp: wa,
                        description: store.description || ''
                    });
                }
            }

            this.liveItems = flattened;
        },

        interleaveByStore(items) {
            const storeOrder = [];
            const buckets = new Map();

            for (const item of items) {
                const key = item.storeKey || item.storeName || item.id;
                if (!buckets.has(key)) {
                    buckets.set(key, []);
                    storeOrder.push(key);
                }
                buckets.get(key).push(item);
            }

            const result = [];
            let round = 0;
            let addedInRound = true;

            while (addedInRound) {
                addedInRound = false;
                for (const key of storeOrder) {
                    const list = buckets.get(key);
                    if (round < list.length) {
                        result.push(list[round]);
                        addedInRound = true;
                    }
                }
                round++;
            }

            return result;
        },

        get liveItemsCount() {
            return this.liveItems.length;
        },

        get combinedItems() {
            if (this.liveItems.length >= 4) {
                return this.liveItems;
            }
            const needed = Math.max(0, 4 - this.liveItems.length);
            return [...this.liveItems, ...this.mockupItems.slice(0, needed)];
        },

        get filteredItems() {
            const q = this.searchQuery.trim().toLowerCase();
            let list = this.combinedItems.filter(item => {
                if (this.selectedCategory !== 'all' && item.category !== this.selectedCategory) {
                    return false;
                }
                if (this.selectedAvailability === 'ready' && (item.badgeType !== 'ready' || item.storeStatus === 'closed' || item.isAvailable === false)) {
                    return false;
                }
                if (this.selectedAvailability === 'po' && item.badgeType !== 'po') {
                    return false;
                }
                if (this.selectedAvailability === 'service' && !['service', 'loan'].includes(item.badgeType)) {
                    return false;
                }
                if (!q) return true;
                return (item.name || '').toLowerCase().includes(q)
                    || (item.storeName || '').toLowerCase().includes(q)
                    || (item.description || '').toLowerCase().includes(q)
                    || (item.unitCode || '').toLowerCase().includes(q);
            });

            if (this.sortBy === 'price_asc') {
                return [...list].sort((a, b) => a.numericPrice - b.numericPrice);
            }
            if (this.sortBy === 'price_desc') {
                return [...list].sort((a, b) => b.numericPrice - a.numericPrice);
            }

            const featuredItems = list.filter(i => i.isFeatured && i.storeStatus !== 'closed' && i.isAvailable !== false && !i.isMockup);
            const activeAvailable = list.filter(i => !i.isFeatured && i.storeStatus !== 'closed' && i.isAvailable !== false && !i.isMockup);
            const closedStores = list.filter(i => i.storeStatus === 'closed' && !i.isMockup);
            const outOfStock = list.filter(i => i.storeStatus !== 'closed' && i.isAvailable === false && !i.isMockup);
            const mockups = list.filter(i => i.isMockup);

            return [
                ...this.interleaveByStore(featuredItems),
                ...this.interleaveByStore(activeAvailable),
                ...this.interleaveByStore(closedStores),
                ...this.interleaveByStore(outOfStock),
                ...mockups,
            ];
        },

        get visibleItems() {
            return this.filteredItems.slice(0, this.visibleCount);
        },

        get hasMoreItems() {
            return this.visibleCount < this.filteredItems.length;
        },

        get remainingItemsCount() {
            return Math.max(0, this.filteredItems.length - this.visibleCount);
        },

        formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        },

        getShareablePath(item) {
            if (!item || item.isMockup || !item.storeId) {
                return '/komunitas/pasar-tetangga';
            }
            const itemKey = item.itemKey || 'store';
            return `/komunitas/pasar-tetangga/p/${item.storeId}/${encodeURIComponent(itemKey)}`;
        },

        openItemDetail(item, syncUrl = true) {
            this.selectedItem = item;
            this.shareCopied = false;
            this.orderQty = 1;
            this.orderDelivery = this.storeDeliveryPrefs[item.storeKey] || 'Antar ke Kavling Saya';
            this.orderNote = '';

            if (syncUrl && window.history && typeof window.history.replaceState === 'function') {
                const targetPath = this.getShareablePath(item);
                if (window.location.pathname !== targetPath) {
                    window.history.replaceState({ itemId: item.id }, '', targetPath);
                }
            }
        },

        closeItemDetail() {
            if (!this.selectedItem) return;
            this.selectedItem = null;
            this.shareCopied = false;

            if (window.history && typeof window.history.replaceState === 'function') {
                if (window.location.pathname !== '/komunitas/pasar-tetangga') {
                    window.history.replaceState({}, '', '/komunitas/pasar-tetangga');
                }
            }
        },

        async shareCurrentItem() {
            if (!this.selectedItem) return;
            const shareUrl = window.location.origin + this.getShareablePath(this.selectedItem);
            const shareText = `${this.selectedItem.name} (${this.selectedItem.priceLabel}) di ${this.selectedItem.storeName} — Pasar Tetangga PPMT`;

            if (navigator.share) {
                try {
                    await navigator.share({
                        title: this.selectedItem.name,
                        text: shareText,
                        url: shareUrl
                    });
                    return;
                } catch (e) {}
            }

            try {
                await navigator.clipboard.writeText(shareUrl);
                this.shareCopied = true;
                setTimeout(() => { this.shareCopied = false; }, 2500);
            } catch (e) {
                window.prompt('Salin tautan produk berikut:', shareUrl);
            }
        },

        buildOrderWhatsappUrl() {
            if (!this.selectedItem) return '#';
            const item = this.selectedItem;
            const myName = this.user?.display_name || this.user?.name || 'Warga PPMT';
            const myUnit = this.user?.memberships?.[0]?.unit?.code || 'PPMT';
            const isClosed = item.storeStatus === 'closed';

            const introLine = isClosed
                ? `Mohon maaf mengganggu waktu istirahatnya. Saya *${myName}* dari *Kavling ${myUnit}* ingin menitipkan pesanan untuk besok / saat lapak buka kembali:`
                : (item.badgeType === 'po'
                    ? `Saya *${myName}* dari *Kavling ${myUnit}* ingin ikut Pre-Order (PO) dari Pasar Tetangga PPMT:`
                    : `Saya *${myName}* dari *Kavling ${myUnit}* ingin memesan dari Pasar Tetangga PPMT:`);

            const lines = [
                `Halo *${item.storeName}* (Kav. ${item.unitCode}),`,
                introLine,
                ``,
                `• *Item:* ${item.name}`,
                `• *Jumlah:* ${this.orderQty}`,
                `• *Pengambilan:* ${this.orderDelivery}`,
                this.orderNote.trim() ? `• *Catatan:* ${this.orderNote.trim()}` : null,
                ``,
                `Terima kasih!`
            ].filter(Boolean).join('\n');

            return `https://wa.me/${item.whatsapp}?text=${encodeURIComponent(lines)}`;
        },

        buildStoreCartWhatsappUrl(group) {
            if (!group) return '#';
            const myName = this.user?.display_name || this.user?.name || 'Warga PPMT';
            const myUnit = this.user?.memberships?.[0]?.unit?.code || 'PPMT';
            const isClosed = group.storeStatus === 'closed';
            const delivery = this.storeDeliveryPrefs[group.storeKey] || 'Antar ke Kavling Saya';
            const generalNote = (this.storeNotes[group.storeKey] || '').trim();

            const introLine = isClosed
                ? `Mohon maaf mengganggu waktu istirahatnya. Saya *${myName}* dari *Kavling ${myUnit}* ingin menitipkan pesanan untuk besok / saat lapak buka kembali:`
                : `Saya *${myName}* dari *Kavling ${myUnit}* ingin memesan beberapa item dari Pasar Tetangga PPMT:`;

            const itemLines = group.items.map(entry => {
                const subText = entry.numericPrice > 0
                    ? ` (${this.formatRupiah(entry.numericPrice * entry.qty)})`
                    : '';
                const noteText = entry.note ? ` — _${entry.note}_` : '';
                return `• *${entry.qty}x ${entry.name}*${subText}${noteText}`;
            });

            const lines = [
                `Halo *${group.storeName}* (Kav. ${group.unitCode}),`,
                introLine,
                ``,
                ...itemLines,
                ``,
                group.subtotal > 0 ? `• *Estimasi Total:* ${this.formatRupiah(group.subtotal)}` : null,
                `• *Pengambilan:* ${delivery}`,
                generalNote ? `• *Catatan:* ${generalNote}` : null,
                ``,
                `Terima kasih!`
            ].filter(Boolean).join('\n');

            return `https://wa.me/${group.whatsapp}?text=${encodeURIComponent(lines)}`;
        }
    }
}
</script>