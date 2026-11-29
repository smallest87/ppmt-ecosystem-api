<script>
function ppmtMyLapakSettings() {
    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        store: null,
        loading: true,
        saving: false,
        uploadingImage: false,
        toastMessage: '',
        toastType: 'success',
        showItemModal: false,
        showEditStoreModal: false,
        editingItemIndex: null,

        unitOptions: [
            'Porsi',
            'Bungkus',
            'Kilogram',
            'Liter',
            'Galon',
            'Unit',
            'Jam',
            'Gratis',
        ],

        createForm: {
            unit_code: '',
            store_name: '',
            category: 'kuliner',
            whatsapp_number: '',
            operating_hours: '',
            description: ''
        },

        editStoreForm: {
            store_name: '',
            category: 'kuliner',
            whatsapp_number: '',
            operating_hours: '',
            description: ''
        },

        itemForm: {
            name: '',
            category: 'kuliner',
            badge_type: 'ready',
            price: 10000,
            unit_note: 'Porsi',
            delivery_tag: '',
            description: '',
            image_url: '',
            is_available: true
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            try {
                const meRes = await fetch('/api/v1/me', { headers: this.headers() });
                if (!meRes.ok) throw new Error('Unauthorized');
                const meJson = await meRes.json();
                this.user = meJson.data;

                if (this.approvedMemberships.length > 0) {
                    this.createForm.unit_code = this.approvedMemberships[0].unit.code;
                }
                if (this.user?.phone) {
                    this.createForm.whatsapp_number = this.user.phone;
                }

                await this.loadMyStore();
            } catch (e) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
            } finally {
                this.loading = false;
            }
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        get approvedMemberships() {
            return (this.user?.memberships || []).filter(m => m.is_approved && m.unit);
        },

        get catalogItems() {
            return Array.isArray(this.store?.catalog_items) ? this.store.catalog_items : [];
        },

        get availableUnitOptions() {
            const current = (this.itemForm.unit_note || '').trim();
            if (current && !this.unitOptions.includes(current)) {
                return [...this.unitOptions, current];
            }
            return this.unitOptions;
        },

        toggleUnitOption(unit) {
            this.itemForm.unit_note = this.itemForm.unit_note === unit ? '' : unit;
        },

        defaultBadgeByCategory(cat) {
            if (cat === 'jasa') return 'service';
            if (cat === 'pinjam_alat') return 'loan';
            return 'ready';
        },

        onItemCategoryChange() {
            this.itemForm.badge_type = this.defaultBadgeByCategory(this.itemForm.category);
        },

        formatRupiah(val) {
            return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
        },

        formatDateId(isoString) {
            if (!isoString) return '';
            const d = new Date(isoString);
            if (Number.isNaN(d.getTime())) return '';
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        },

        categoryEmoji(cat) {
            const map = {
                kuliner: '🍱',
                sembako: '💧',
                jasa: '🛠️',
                pinjam_alat: '🪜',
                lainnya: '🏪'
            };
            return map[cat] || '🏪';
        },

        badgeLabel(type) {
            const map = {
                ready: 'Ready Stock',
                po: 'Open PO',
                service: 'Layanan Jasa',
                loan: 'Pinjam / Sewa'
            };
            return map[type] || 'Ready Stock';
        },

        async compressImageClientSide(file) {
            return new Promise((resolve) => {
                const img = new Image();
                const objectUrl = URL.createObjectURL(file);
                img.onload = () => {
                    URL.revokeObjectURL(objectUrl);
                    const maxSide = 1000;
                    let w = img.width;
                    let h = img.height;
                    if (w > maxSide || h > maxSide) {
                        if (w >= h) {
                            h = Math.round((h * maxSide) / w);
                            w = maxSide;
                        } else {
                            w = Math.round((w * maxSide) / h);
                            h = maxSide;
                        }
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                    canvas.toBlob((blob) => resolve(blob || file), 'image/webp', 0.82);
                };
                img.onerror = () => {
                    URL.revokeObjectURL(objectUrl);
                    resolve(file);
                };
                img.src = objectUrl;
            });
        },

        async handleItemImageSelected(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file || !this.store) return;

            if (file.size > 5 * 1024 * 1024) {
                this.toastType = 'error';
                this.toastMessage = 'Ukuran foto maksimal 5 MB.';
                return;
            }

            this.uploadingImage = true;
            try {
                const compressedBlob = await this.compressImageClientSide(file);
                const formData = new FormData();
                formData.append('image', compressedBlob, 'upload.webp');

                const res = await fetch(`/api/v1/umkm/stores/${this.store.id}/items/image`, {
                    method: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + this.token,
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                const json = await res.json();
                if (res.ok && json.image_url) {
                    this.itemForm.image_url = json.image_url;
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal mengunggah foto.';
                }
            } catch (e) {
                this.toastType = 'error';
                this.toastMessage = 'Terjadi gangguan jaringan saat mengunggah foto.';
            } finally {
                this.uploadingImage = false;
            }
        },

        async loadMyStore() {
            const res = await fetch('/api/v1/umkm/my-store', { headers: this.headers() });
            if (res.ok) {
                const json = await res.json();
                this.store = json.data || null;
            }
        },

        async createStore() {
            this.saving = true;
            try {
                const res = await fetch('/api/v1/umkm/stores', {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify(this.createForm)
                });
                const json = await res.json();
                if (res.ok) {
                    this.store = json.data;
                    this.toastType = 'success';
                    this.toastMessage = json.message;
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal membuka lapak.';
                }
            } finally {
                this.saving = false;
            }
        },

        openEditStoreModal() {
            if (!this.store) return;
            this.editStoreForm = {
                store_name: this.store.store_name,
                category: this.store.category,
                whatsapp_number: this.store.whatsapp_number,
                operating_hours: this.store.operating_hours || '',
                description: this.store.description || ''
            };
            this.showEditStoreModal = true;
        },

        async updateStoreProfile() {
            if (!this.store) return;
            this.saving = true;
            try {
                const res = await fetch(`/api/v1/umkm/stores/${this.store.id}`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify(this.editStoreForm)
                });
                const json = await res.json();
                if (res.ok) {
                    this.store = json.data;
                    this.showEditStoreModal = false;
                    this.toastType = 'success';
                    this.toastMessage = json.message;
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal memperbarui profil lapak.';
                }
            } finally {
                this.saving = false;
            }
        },

        async changeStatus(status) {
            if (!this.store) return;
            const currentNormalized = this.store.status === 'closed' ? 'closed' : 'open';
            if (currentNormalized === status) return;

            const res = await fetch(`/api/v1/umkm/stores/${this.store.id}/status`, {
                method: 'PATCH',
                headers: this.headers(),
                body: JSON.stringify({ status })
            });
            const json = await res.json();
            if (res.ok) {
                this.store.status = status;
                this.toastType = 'success';
                this.toastMessage = json.message;
            }
        },

        openNewItemModal() {
            this.editingItemIndex = null;
            const defaultUnitByCat = {
                kuliner: 'Porsi',
                sembako: 'Kilogram',
                jasa: 'Unit',
                pinjam_alat: 'Gratis',
                lainnya: 'Unit',
            };
            const cat = this.store?.category || 'kuliner';
            this.itemForm = {
                name: '',
                category: cat,
                badge_type: this.defaultBadgeByCategory(cat),
                price: 10000,
                unit_note: defaultUnitByCat[cat] || 'Porsi',
                delivery_tag: '',
                description: '',
                image_url: '',
                is_available: true
            };
            this.showItemModal = true;
        },

        openEditItemModal(index) {
            const target = this.catalogItems[index];
            if (!target) return;
            this.editingItemIndex = index;
            this.itemForm = {
                id: target.id || Date.now(),
                name: target.name,
                category: target.category || 'kuliner',
                badge_type: target.badge_type || 'ready',
                price: Number(target.price || 0),
                unit_note: target.unit_note || '',
                delivery_tag: target.delivery_tag || '',
                description: target.description || '',
                image_url: target.image_url || '',
                is_available: target.is_available !== false
            };
            this.showItemModal = true;
        },

        async saveCatalogItem() {
            if (this.uploadingImage) return;
            const nextItems = [...this.catalogItems];
            const payloadItem = {
                id: this.editingItemIndex !== null ? (this.itemForm.id || Date.now()) : Date.now(),
                name: this.itemForm.name.trim(),
                category: this.itemForm.category,
                badge_type: this.itemForm.badge_type,
                price: Number(this.itemForm.price || 0),
                unit_note: this.itemForm.unit_note.trim(),
                delivery_tag: this.itemForm.delivery_tag.trim(),
                description: this.itemForm.description.trim(),
                image_url: (this.itemForm.image_url || '').trim(),
                is_available: this.itemForm.is_available !== false
            };

            if (this.editingItemIndex !== null) {
                nextItems[this.editingItemIndex] = payloadItem;
            } else {
                nextItems.unshift(payloadItem);
            }

            await this.syncCatalogItems(nextItems);
            this.showItemModal = false;
        },

        async toggleItemAvailability(index) {
            const nextItems = [...this.catalogItems];
            if (!nextItems[index]) return;
            nextItems[index] = {
                ...nextItems[index],
                is_available: nextItems[index].is_available === false
            };
            await this.syncCatalogItems(nextItems);
        },

        async removeCatalogItem(index) {
            if (!confirm('Hapus item ini dari etalase lapak?')) return;
            const nextItems = this.catalogItems.filter((_, i) => i !== index);
            await this.syncCatalogItems(nextItems);
        },

        async syncCatalogItems(items) {
            if (!this.store) return;
            this.saving = true;
            try {
                const res = await fetch(`/api/v1/umkm/stores/${this.store.id}`, {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify({ catalog_items: items })
                });
                const json = await res.json();
                if (res.ok) {
                    this.store = json.data;
                    this.toastType = 'success';
                    this.toastMessage = json.message;
                } else {
                    this.toastType = 'error';
                    this.toastMessage = json.message || 'Gagal menyimpan katalog.';
                }
            } finally {
                this.saving = false;
            }
        }
    }
}
</script>