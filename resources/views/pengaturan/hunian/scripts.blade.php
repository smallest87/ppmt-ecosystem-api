<script>
function ppmtHousingSettings() {
    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        loading: true,
        toastMessage: '',
        toastType: 'success',
        activeModal: null,
        modalError: '',
        savingModal: false,
        vehiclesForm: [],
        membershipForm: {
            id: null,
            unit_code: '',
            zone: '',
            is_owner: false,
            show_ownership: false,
            owner_role: 'primary_owner',
            is_occupant: true,
            resident_role: 'primary_resident',
            ownership_verification_status: 'none',
            has_nib_shm: false,
            nib_shm: '',
            valid_until: ''
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            await this.loadMe();
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        isMemberOwner(m) {
            return typeof m?.is_owner === 'boolean' ? m.is_owner : m?.entity_type === 'owner';
        },

        isMemberOccupant(m) {
            return typeof m?.is_occupant === 'boolean' ? m.is_occupant : true;
        },

        subRoleLabel(role) {
            const labels = {
                'primary_owner': 'Pemilik Utama',
                'co_owner': 'Pemilik Bersama',
                'primary_resident': 'Penghuni Utama',
                'family_member': 'Anggota Keluarga',
                'co_resident': 'Penghuni Bersama',
                'tenant': 'Penyewa / Kontrak',
                'caretaker': 'Penjaga Rumah'
            };
            return labels[role] || role;
        },

        formatMembershipSummary(m) {
            const owner = this.isMemberOwner(m);
            const occupant = this.isMemberOccupant(m);
            const ownerText = this.subRoleLabel(m.owner_role || (m.entity_type === 'owner' ? m.sub_role : 'primary_owner'));
            const residentText = this.subRoleLabel(m.resident_role || (m.entity_type === 'resident' ? m.sub_role : 'primary_resident'));

            if (owner && occupant) {
                return `${ownerText} • Sekaligus Menghuni (${residentText})`;
            }
            if (owner && !occupant) {
                return `${ownerText} • Tidak Menghuni Kavling`;
            }
            return `Penghuni Kavling • ${residentText}`;
        },

        openVehiclesModal() {
            this.modalError = '';
            const existing = Array.isArray(this.user?.vehicles)
                ? JSON.parse(JSON.stringify(this.user.vehicles))
                : [];
            if (existing.length === 0) {
                existing.push({ type: 'motor', plate: '' });
            }
            this.vehiclesForm = existing;
            this.activeModal = 'vehicles';
        },

        openMembershipModal(m) {
            this.modalError = '';
            const isOwner = this.isMemberOwner(m);
            const isOccupant = this.isMemberOccupant(m);
            this.membershipForm = {
                id: m.id,
                unit_code: m.unit?.code || '',
                zone: m.unit?.zone || '',
                is_owner: isOwner,
                show_ownership: Boolean(this.user?.privacy_settings?.show_ownership),
                owner_role: m.owner_role || (m.entity_type === 'owner' ? m.sub_role : 'primary_owner'),
                is_occupant: isOccupant,
                resident_role: m.resident_role || (m.entity_type === 'resident' ? m.sub_role : 'primary_resident'),
                ownership_verification_status: m.ownership_verification_status || (isOwner ? 'unverified_claim' : 'none'),
                has_nib_shm: Boolean(m.has_nib_shm),
                nib_shm: '',
                valid_until: m.valid_until ? m.valid_until.slice(0, 10) : ''
            };
            this.activeModal = 'membership';
        },

        closeModal() {
            this.activeModal = null;
            this.modalError = '';
        },

        async submitModal() {
            this.savingModal = true;
            this.modalError = '';
            try {
                if (this.activeModal === 'membership') {
                    const m = this.membershipForm;
                    if (!m.is_owner && !m.is_occupant) {
                        this.modalError = 'Centang minimal satu pilihan: Pemilik Kavling, Penghuni Kavling, atau keduanya.';
                        return;
                    }
                    const res = await fetch(`/api/v1/memberships/${m.id}`, {
                        method: 'PATCH',
                        headers: this.headers(),
                        body: JSON.stringify({
                            is_owner: Boolean(m.is_owner),
                            owner_role: m.is_owner ? m.owner_role : null,
                            is_occupant: Boolean(m.is_occupant),
                            resident_role: m.is_occupant ? m.resident_role : null,
                            nib_shm: m.is_owner && (m.nib_shm || '').trim() !== '' ? m.nib_shm.trim() : null,
                            valid_until: (m.is_occupant && m.resident_role === 'tenant' && !m.is_owner)
                                ? (m.valid_until || null)
                                : null
                        })
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.modalError = json.message || 'Gagal memperbarui status kavling.';
                        return;
                    }

                    // Sinkronkan privasi status kepemilikan jika berubah
                    const prevShowOwnership = Boolean(this.user?.privacy_settings?.show_ownership);
                    if (m.is_owner && Boolean(m.show_ownership) !== prevShowOwnership) {
                        await fetch('/api/v1/profile', {
                            method: 'PATCH',
                            headers: this.headers(),
                            body: JSON.stringify({
                                name: this.user.name,
                                display_name: this.user.display_name,
                                phone: this.user.phone || null,
                                username: this.user.username || null,
                                privacy_settings: {
                                    show_ownership: Boolean(m.show_ownership)
                                }
                            })
                        });
                    }

                    this.closeModal();
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Status kepemilikan & hunian kavling berhasil diperbarui.';
                    await this.loadMe();
                    return;
                }

                if (this.activeModal === 'vehicles') {
                    const vehicles = this.vehiclesForm
                        .filter(v => (v.plate || '').trim() !== '')
                        .map(v => ({ type: v.type || 'motor', plate: v.plate.trim().toUpperCase() }));

                    const res = await fetch('/api/v1/profile', {
                        method: 'PATCH',
                        headers: this.headers(),
                        body: JSON.stringify({
                            name: this.user.name,
                            display_name: this.user.display_name,
                            phone: this.user.phone || null,
                            username: this.user.username || null,
                            vehicles: vehicles
                        })
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.modalError = json.message || 'Gagal menyimpan daftar kendaraan.';
                        return;
                    }
                    this.closeModal();
                    this.toastType = 'success';
                    this.toastMessage = json.message || 'Daftar kendaraan berhasil diperbarui.';
                    await this.loadMe();
                }
            } catch (e) {
                this.modalError = 'Terjadi gangguan koneksi saat menyimpan.';
            } finally {
                this.savingModal = false;
            }
        },

        async loadMe() {
            try {
                const res = await fetch('/api/v1/me', { headers: this.headers() });
                if (!res.ok) throw new Error('Unauthorized');
                const json = await res.json();
                this.user = json.data;
            } catch (e) {
                localStorage.removeItem('ppmt_token');
                window.location.href = '/';
            } finally {
                this.loading = false;
            }
        }
    }
}
</script>