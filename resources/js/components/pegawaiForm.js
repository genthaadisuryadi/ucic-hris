export default function pegawaiPayrollForm(seed = {}) {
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
        params: seed.params || {},

        get filteredProdis() {
            return this.prodiList.filter((p) => p.parent_id === String(this.fakultasId));
        },

        get isBpjsEligible() {
            return Boolean(this.bpjsMap[String(this.statusKepegawaianId)]);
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

        get isSkRequired() {
            const curr = [...(this.selectedStruktural || [])]
                .map((s) => String(s).trim())
                .filter(Boolean)
                .sort()
                .join('|');
            if (!curr) return false;
            if (!this.isEdit) return true;

            const orig = [...(this.originalStruktural || [])]
                .map((s) => String(s).trim())
                .filter(Boolean)
                .sort()
                .join('|');
            return curr !== orig;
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