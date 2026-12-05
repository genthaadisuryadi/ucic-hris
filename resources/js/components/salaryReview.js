export default function salaryReviewPage(options = []) {
    return {
        modalOpen: false,
        options,
        searchQuery: '',
        jenisSearchFilter: 'ALL',
        dropdownOpen: false,
        selectedId: '',
        selectedObj: null,
        tunjanganTambahan: [],
        form: {
            gaji_pokok: 0,
            tunj_jabatan: 0,
            tunj_fungsional: 0,
            tunj_kos: 0,
            tunj_kehadiran: 0,
            tunj_serdos: 0,
            tunj_lain: 0,
        },

        get filteredOptions() {
            const q = (this.searchQuery || '').trim().toLowerCase();

            return this.options
                .filter((opt) => {
                    if (this.jenisSearchFilter !== 'ALL' && opt.jenis_pegawai !== this.jenisSearchFilter) {
                        return false;
                    }
                    if (!q) return true;

                    const haystack = [
                        opt.nama,
                        opt.nip_nik_yayasan,
                        opt.nidn_nidk_nuptk,
                        opt.fakultas,
                        opt.program_studi,
                        opt.unit,
                        opt.periode,
                        opt.jenis_pegawai,
                    ]
                        .filter(Boolean)
                        .join(' ')
                        .toLowerCase();

                    return haystack.includes(q);
                })
                .slice(0, 30);
        },

        selectPegawai(opt) {
            this.selectedId = String(opt.id);
            this.selectedObj = opt;
            this.searchQuery = `${opt.nama} (${opt.jenis_pegawai} · ${opt.periode})`;
            this.dropdownOpen = false;
            this.tunjanganTambahan = [];

            this.form = {
                gaji_pokok: Number(opt.gaji_pokok || 0),
                tunj_jabatan: Number(opt.tunj_struktural || 0),
                tunj_fungsional: Number(opt.tunj_fungsional || 0),
                tunj_kos: Number(opt.tunj_kos || 0),
                tunj_kehadiran: Number(opt.tunj_kehadiran || 0),
                tunj_serdos: Number(opt.tunjangan_serdos || 0),
                tunj_lain: Number(opt.tunj_lain || 0),
            };
        },

        clearSelected() {
            this.selectedId = '';
            this.selectedObj = null;
            this.searchQuery = '';
            this.tunjanganTambahan = [];
            this.dropdownOpen = true;
        },

        addTunjangan() {
            this.tunjanganTambahan.push({
                keterangan: '',
                nominal: 0,
            });
        },

        removeTunjangan(idx) {
            this.tunjanganTambahan.splice(idx, 1);
        },

        get totalTunjanganTambahan() {
            return this.tunjanganTambahan.reduce((acc, item) => acc + (Number(item.nominal) || 0), 0);
        },

        get honorTetap() {
            if (!this.selectedObj || this.selectedObj.jenis_pegawai !== 'DOSEN') return 0;
            return Number(this.selectedObj.honor_kelebihan_mengajar || 0)
                + Number(this.selectedObj.honor_bimbingan_penguji || 0);
        },

        get currentTotal() {
            return Number(this.selectedObj?.total_penghasilan || 0);
        },

        get proposedTotal() {
            return (Number(this.form.gaji_pokok) || 0)
                + (Number(this.form.tunj_jabatan) || 0)
                + (Number(this.form.tunj_fungsional) || 0)
                + (Number(this.form.tunj_kos) || 0)
                + (Number(this.form.tunj_kehadiran) || 0)
                + (this.selectedObj?.jenis_pegawai === 'DOSEN' ? (Number(this.form.tunj_serdos) || 0) : 0)
                + (Number(this.form.tunj_lain) || 0)
                + this.totalTunjanganTambahan
                + this.honorTetap;
        },

        get delta() {
            return this.proposedTotal - this.currentTotal;
        },

        get deltaPct() {
            return this.currentTotal > 0 ? ((this.delta / this.currentTotal) * 100).toFixed(2) : '0.00';
        },
    };
}