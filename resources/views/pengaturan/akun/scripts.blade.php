<script>
function ppmtAccountSettings() {
    return {
        token: localStorage.getItem('ppmt_token'),
        user: null,
        securityLogs: [],
        loading: true,
        toastMessage: '',
        toastType: 'success',
        activeModal: null,
        modalError: '',
        savingModal: false,
        modalForm: {
            display_name: '',
            name: '',
            show_full_name: false,
            username: '',
            phone: '',
            show_phone: false,
            birth_date: '',
            gender: '',
            current_password: '',
            new_password: '',
            new_password_confirmation: '',
            nik: '',
            kk: ''
        },

        async init() {
            if (!this.token) {
                window.location.href = '/';
                return;
            }
            await Promise.all([this.loadMe(), this.loadSecurityLogs()]);
        },

        headers() {
            return {
                'Authorization': 'Bearer ' + this.token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
        },

        todayIso() {
            const now = new Date();
            const offsetMs = now.getTimezoneOffset() * 60000;
            return new Date(now.getTime() - offsetMs).toISOString().slice(0, 10);
        },

        formatBirthDate(value) {
            if (!value) return '';
            const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (!match) return String(value);
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const day = Number(match[3]);
            const month = months[Number(match[2]) - 1] || match[2];
            const year = match[1];
            return `${day} ${month} ${year}`;
        },

        formatGender(value) {
            if (value === 'male') return 'Laki-laki';
            if (value === 'female') return 'Perempuan';
            return '';
        },

        formatSecurityAction(action) {
            const labels = {
                'password_recovery_requested': 'Permintaan Reset Sandi',
                'password_recovery_issued': 'Kode Reset Diterbitkan Pengurus',
                'password_reset_completed': 'Kata Sandi Diperbarui',
                'impersonation_started': 'Sesi Bantuan Teknis Admin Dimulai',
                'impersonation_ended': 'Sesi Bantuan Teknis Admin Diakhiri'
            };
            return labels[action] || action;
        },

        get modalTitle() {
            const titles = {
                'display_name': 'Ubah Nama Panggilan Lingkungan',
                'name': 'Nama Lengkap Resmi & Privasi',
                'username': 'Atur Username Login Alternatif',
                'phone': 'Nomor WhatsApp & Privasi',
                'birth_date': 'Tanggal Lahir',
                'gender': 'Jenis Kelamin',
                'password': 'Ubah Kata Sandi Akun',
                'nik': 'Perbarui NIK (Terenkripsi AES-256)',
                'kk': 'Perbarui Nomor KK (Terenkripsi AES-256)'
            };
            return titles[this.activeModal] || '';
        },

        openModal(type) {
            this.modalError = '';
            this.modalForm = {
                display_name: this.user?.display_name || '',
                name: this.user?.name || '',
                show_full_name: Boolean(this.user?.privacy_settings?.show_full_name),
                username: this.user?.username || '',
                phone: this.user?.phone || '',
                show_phone: Boolean(this.user?.privacy_settings?.show_phone),
                birth_date: this.user?.birth_date ? String(this.user.birth_date).slice(0, 10) : '',
                gender: this.user?.gender || '',
                current_password: '',
                new_password: '',
                new_password_confirmation: '',
                nik: '',
                kk: ''
            };
            this.activeModal = type;
        },

        closeModal() {
            this.activeModal = null;
            this.modalError = '';
        },

        async submitModal() {
            this.savingModal = true;
            this.modalError = '';
            try {
                const payload = {
                    name: this.user.name,
                    display_name: this.user.display_name,
                    phone: this.user.phone || null,
                    username: this.user.username || null,
                    birth_date: this.user.birth_date || null,
                    gender: this.user.gender || null
                };

                if (this.activeModal === 'display_name') {
                    payload.display_name = this.modalForm.display_name;
                } else if (this.activeModal === 'name') {
                    payload.name = this.modalForm.name;
                    payload.privacy_settings = {
                        show_full_name: Boolean(this.modalForm.show_full_name)
                    };
                } else if (this.activeModal === 'username') {
                    payload.username = this.modalForm.username || null;
                } else if (this.activeModal === 'phone') {
                    payload.phone = this.modalForm.phone || null;
                    payload.privacy_settings = {
                        show_phone: Boolean(this.modalForm.show_phone)
                    };
                } else if (this.activeModal === 'birth_date') {
                    payload.birth_date = this.modalForm.birth_date || null;
                } else if (this.activeModal === 'gender') {
                    payload.gender = this.modalForm.gender || null;
                } else if (this.activeModal === 'password') {
                    payload.current_password = this.modalForm.current_password;
                    payload.new_password = this.modalForm.new_password;
                    payload.new_password_confirmation = this.modalForm.new_password_confirmation;
                } else if (this.activeModal === 'nik') {
                    payload.nik = this.modalForm.nik;
                } else if (this.activeModal === 'kk') {
                    payload.kk = this.modalForm.kk;
                }

                const res = await fetch('/api/v1/profile', {
                    method: 'PATCH',
                    headers: this.headers(),
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (!res.ok) {
                    this.modalError = json.message || 'Gagal menyimpan perubahan.';
                    return;
                }
                this.closeModal();
                this.toastType = 'success';
                this.toastMessage = json.message || 'Data akun berhasil diperbarui.';
                await Promise.all([this.loadMe(), this.loadSecurityLogs()]);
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
        },

        async loadSecurityLogs() {
            try {
                const res = await fetch('/api/v1/me/security-logs', { headers: this.headers() });
                if (res.ok) {
                    const json = await res.json();
                    this.securityLogs = json.data || [];
                }
            } catch (e) {}
        }
    }
}
</script>