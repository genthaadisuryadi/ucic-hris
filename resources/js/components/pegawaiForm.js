export default function pegawaiPayrollForm(seed = {}) {
    const initialSkItems = Array.isArray(seed.initialSkItems) ? seed.initialSkItems : [];
    const skDraftMap = {};

    initialSkItems.forEach((item) => {
        if (!item?.jabatan) return;
        skDraftMap[item.jabatan] = {
            jabatan: item.jabatan,
            jenis_sk: item.jenis_sk || 'SK Jabatan Struktural',
            nomor_sk: item.nomor_sk || '',
            sk_mulai_tanggal: item.sk_mulai_tanggal || '',
            sk_selesai_tanggal: item.sk_selesai_tanggal || '',
            has_existing_file: Boolean(item.has_existing_file),
            existing_file_name: item.existing_file_name || '',
            existing_file_url: item.existing_file_url || '',
        };
    });

    const defaultSchedule = {
        tunj_fungsional: 'REGULER',
        tunj_struktural: 'REGULER',
        tunj_kos: 'REGULER',
        tunj_kehadiran: 'REGULER',
        honor_kelebihan_mengajar: 'TAMBAHAN',
        honor_bimbingan_penguji: 'TAMBAHAN',
        tunjangan_serdos: 'REGULER',
        tunj_lain: 'TAMBAHAN',
    };

    return {
        isEdit: Boolean(seed.isEdit),
        jenis: seed.jenis,
        periode: seed.periode,
        fakultasId: seed.fakultas_id,
        prodiId: seed.prodi_id,
        statusKepegawaianId: seed.status_kepegawaian_id,
        serdos: seed.serdos,
        tglNidn: seed.tgl_nidn,
        tglMasuk: seed.tgl_masuk,
        jad: seed.jad,
        tglMasukJad: seed.tgl_masuk_jad,
        jadList: seed.jadList || [],
        originalStruktural: seed.originalStruktural || [],
        selectedStruktural: seed.selectedStruktural || [],
        skDraftMap,
        skItems: [],
        schedule: { ...defaultSchedule, ...(seed.schedule || {}) },
        gajiPokok: seed.gaji_pokok,
        tunjFungsional: seed.tunj_fungsional,
        tunjStruktural: seed.tunj_struktural,
        tunjKos: seed.tunj_kos,
        tunjKehadiran: seed.tunj_kehadiran,
        kelebihanSks: seed.kelebihan_mengajar_sks,
        honorKelebihan: seed.honor_kelebihan_mengajar,
        honorBimbingan: seed.honor_bimbingan_penguji,
        tunjLain: seed.tunj_lain,
        tunjanganSerdos: seed.tunjangan_serdos,
        pph21: seed.pph21,
        koperasi: seed.koperasi,
        pinjamanKasbon: seed.pinjaman_kasbon,
        potonganAbsensi: seed.potongan_absensi,
        potonganLain: seed.potongan_lain,
        rincian: seed.rincian,
        prodiList: seed.prodiList || [],
        bpjsMap: seed.bpjsMap || {},
        permanentMap: seed.permanentMap || {},
        params: seed.params || {},

        init() {
            this.syncSkItems();
            this.$watch('selectedStruktural', () => this.syncSkItems());
        },

        syncSkItems() {
            const uniqueSelected = [...new Set((this.selectedStruktural || []).map((s) => String(s).trim()).filter(Boolean))];

            this.skItems = uniqueSelected.map((jabatan) => {
                if (!this.skDraftMap[jabatan]) {
                    this.skDraftMap[jabatan] = {
                        jabatan,
                        jenis_sk: 'SK Jabatan Struktural',
                        nomor_sk: '',
                        sk_mulai_tanggal: '',
                        sk_selesai_tanggal: '',
                        has_existing_file: false,
                        existing_file_name: '',
                        existing_file_url: '',
                    };
                }

                return this.skDraftMap[jabatan];
            });
        },

        get filteredProdis() {
            return this.prodiList.filter((p) => p.parent_id === String(this.fakultasId));
        },

        get isBpjsEligible() {
            return Boolean(this.bpjsMap[String(this.statusKepegawaianId)]);
        },

        get isNonPermanent() {
            if (!this.statusKepegawaianId) return false;
            return !Boolean(this.permanentMap[String(this.statusKepegawaianId)]);
        },

        get selectedJadInfo() {
            if (!this.jad) return null;
            return this.jadList.find((j) => j.name === this.jad) || null;
        },

        get jadLiveSummary() {
            const info = this.selectedJadInfo;
            if (!info || !this.tglMasukJad || !this.periode) {
                return {
                    masaLabel: 'Isi TMT JAD',
                    targetDate: info?.durasi_bulan ? 'Menunggu TMT' : '—',
                    status: '',
                    tone: 'blue',
                };
            }

            const [py, pm] = this.periode.split('-').map(Number);
            const endMonth = new Date(py, pm, 0);
            const start = new Date(this.tglMasukJad + 'T00:00:00');
            if (start > endMonth) {
                return { masaLabel: 'Belum mulai', targetDate: '—', status: 'Belum mulai', tone: 'blue' };
            }

            let years = endMonth.getFullYear() - start.getFullYear();
            let months = endMonth.getMonth() - start.getMonth();
            if (endMonth.getDate() < start.getDate()) months--;
            if (months < 0) {
                years--;
                months += 12;
            }

            const totalMonths = Math.max(0, years) * 12 + Math.max(0, months);
            const masaLabel = `${Math.max(0, years)} thn ${Math.max(0, months)} bln (${totalMonths} bln)`;

            if (!info.durasi_bulan) {
                return { masaLabel, targetDate: 'Jabatan Puncak', status: 'Jabatan Puncak', tone: 'blue' };
            }

            const target = new Date(start.getTime());
            target.setMonth(target.getMonth() + Number(info.durasi_bulan));
            const targetDate = target.toLocaleDateString('id-ID', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
            });

            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const sisaHari = Math.round((target - today) / (1000 * 60 * 60 * 24));

            if (sisaHari <= 0) {
                return {
                    masaLabel,
                    targetDate,
                    status: info.next_level ? `Seharusnya Naik ke ${info.next_level}` : 'Seharusnya Naik Jenjang',
                    tone: 'emerald',
                };
            }

            if (sisaHari <= Number(info.peringatan_hari || 30)) {
                return {
                    masaLabel,
                    targetDate,
                    status: `H-${sisaHari} hari (Masuk Dashboard)`,
                    tone: 'amber',
                };
            }

            return {
                masaLabel,
                targetDate,
                status: `Berjalan (${sisaHari} hari lagi)`,
                tone: 'blue',
            };
        },

        get hasMissingSkFile() {
            return this.skItems.some((item) => !item.has_existing_file);
        },

        get masaKerjaPreview() {
            const refDate = this.jenis === 'DOSEN' ? this.tglNidn : this.tglMasuk;
            if (!refDate || !this.periode) return 'Isi tanggal & periode';

            const [y, m] = this.periode.split('-').map(Number);
            const endMonth = new Date(y, m, 0);
            const start = new Date(refDate + 'T00:00:00');
            if (start > endMonth) return 'Belum mulai';

            let years = endMonth.getFullYear() - start.getFullYear();
            let months = endMonth.getMonth() - start.getMonth();
            if (endMonth.getDate() < start.getDate()) months--;
            if (months < 0) {
                years--;
                months += 12;
            }
            return `${Math.max(0, years)} thn ${Math.max(0, months)} bln`;
        },

        sumNominal(list) {
            return (list || []).reduce((acc, r) => acc + (Number(r.nominal) || 0), 0);
        },

        get effectiveTunjFungsional() {
            return this.rincian.tunj_fungsional.length
                ? this.sumNominal(this.rincian.tunj_fungsional)
                : (Number(this.tunjFungsional) || 0);
        },

        get effectiveTunjStruktural() {
            return this.rincian.tunj_struktural.length
                ? this.sumNominal(this.rincian.tunj_struktural)
                : (Number(this.tunjStruktural) || 0);
        },

        get effectiveKelebihanSks() {
            if (this.jenis !== 'DOSEN') return 0;
            return this.rincian.kelebihan_mengajar.length
                ? this.rincian.kelebihan_mengajar.reduce((a, r) => a + (Number(r.sks) || 0), 0)
                : (Number(this.kelebihanSks) || 0);
        },

        get effectiveHonorKelebihan() {
            if (this.jenis !== 'DOSEN') return 0;
            return this.rincian.kelebihan_mengajar.length
                ? this.sumNominal(this.rincian.kelebihan_mengajar)
                : (Number(this.honorKelebihan) || 0);
        },

        get effectiveHonorBimbingan() {
            if (this.jenis !== 'DOSEN') return 0;
            return this.rincian.honor_bimbingan.length
                ? this.sumNominal(this.rincian.honor_bimbingan)
                : (Number(this.honorBimbingan) || 0);
        },

        get effectiveTunjLain() {
            return this.rincian.tunj_lain.length
                ? this.sumNominal(this.rincian.tunj_lain)
                : (Number(this.tunjLain) || 0);
        },

        get totalInternal() {
            return (Number(this.gajiPokok) || 0)
                + this.effectiveTunjFungsional
                + this.effectiveTunjStruktural
                + (Number(this.tunjKos) || 0)
                + (Number(this.tunjKehadiran) || 0)
                + this.effectiveHonorKelebihan
                + this.effectiveHonorBimbingan
                + this.effectiveTunjLain;
        },

        get totalSerdos() {
            return (this.jenis === 'DOSEN' && this.serdos === 'Sudah')
                ? (Number(this.tunjanganSerdos) || 0)
                : 0;
        },

        get totalPenghasilan() {
            return this.totalInternal + this.totalSerdos;
        },

        get scheduledComponents() {
            return [
                { key: 'tunj_fungsional', amount: this.effectiveTunjFungsional },
                { key: 'tunj_struktural', amount: this.effectiveTunjStruktural },
                { key: 'tunj_kos', amount: Number(this.tunjKos) || 0 },
                { key: 'tunj_kehadiran', amount: Number(this.tunjKehadiran) || 0 },
                { key: 'honor_kelebihan_mengajar', amount: this.effectiveHonorKelebihan },
                { key: 'honor_bimbingan_penguji', amount: this.effectiveHonorBimbingan },
                { key: 'tunjangan_serdos', amount: this.totalSerdos },
                { key: 'tunj_lain', amount: this.effectiveTunjLain },
            ];
        },

        get totalPayrollReguler() {
            let total = Number(this.gajiPokok) || 0;
            this.scheduledComponents.forEach(({ key, amount }) => {
                if (this.schedule[key] !== 'TAMBAHAN') {
                    total += amount;
                }
            });
            return total;
        },

        get totalPayrollTambahan() {
            let total = 0;
            this.scheduledComponents.forEach(({ key, amount }) => {
                if (this.schedule[key] === 'TAMBAHAN') {
                    total += amount;
                }
            });
            return total;
        },

        get bpjsKesKaryawan() {
            return this.isBpjsEligible
                ? Math.round((Number(this.gajiPokok) || 0) * (Number(this.params.bpjs_kes_karyawan) / 100))
                : 0;
        },

        get bpjsJhtKaryawan() {
            return this.isBpjsEligible
                ? Math.round((Number(this.gajiPokok) || 0) * (Number(this.params.jht_karyawan) / 100))
                : 0;
        },

        get bpjsJpKaryawan() {
            return this.isBpjsEligible
                ? Math.round((Number(this.gajiPokok) || 0) * (Number(this.params.jp_karyawan) / 100))
                : 0;
        },

        get totalPotonganManual() {
            return (Number(this.pph21) || 0)
                + (Number(this.koperasi) || 0)
                + (Number(this.pinjamanKasbon) || 0)
                + (Number(this.potonganAbsensi) || 0)
                + (Number(this.potonganLain) || 0);
        },

        get totalPotongan() {
            return this.bpjsKesKaryawan + this.bpjsJhtKaryawan + this.bpjsJpKaryawan + this.totalPotonganManual;
        },

        get takeHomePay() {
            return this.totalPenghasilan - this.totalPotongan;
        },

        get thpReguler() {
            return this.totalPayrollReguler - this.totalPotongan;
        },

        get thpTambahan() {
            return this.totalPayrollTambahan;
        },

        get totalIuranYayasan() {
            if (!this.isBpjsEligible) return 0;
            const gp = Number(this.gajiPokok) || 0;
            const pct = Number(this.params.bpjs_kes_yayasan)
                + Number(this.params.jht_yayasan)
                + Number(this.params.jp_yayasan)
                + Number(this.params.jkk_yayasan)
                + Number(this.params.jkm_yayasan);
            return Math.round(gp * (pct / 100));
        },

        get totalBiayaPegawai() {
            return this.totalPenghasilan + this.totalIuranYayasan;
        },

        addRow(key) {
            this.rincian[key].push({ keterangan: '', nominal: 0 });
        },

        addSksRow() {
            this.rincian.kelebihan_mengajar.push({ keterangan: '', sks: 0, nominal: 0 });
        },

        removeRow(key, idx) {
            this.rincian[key].splice(idx, 1);
        },
    };
}