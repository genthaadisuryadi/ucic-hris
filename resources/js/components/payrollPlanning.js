export function payrollPlanningIndex(defaultPeriode = '', defaultSourcePeriodId = '') {
    return {
        createModalOpen: false,
        periode: defaultPeriode,
        sourceMode: 'data_pegawai',
        sourcePeriodId: String(defaultSourcePeriodId || ''),
    };
}

export function payrollPlanningDetail(periodId, defaultSourcePeriodId = '') {
    const emptyBaseline = () => ({
        gaji_pokok: 0,
        tunj_fungsional: 0,
        tunj_struktural: 0,
        tunj_kos: 0,
        tunj_kehadiran: 0,
        honor_kelebihan_mengajar: 0,
        honor_bimbingan_penguji: 0,
        tunjangan_serdos: 0,
        tunj_lain: 0,
        pph21: 0,
        koperasi: 0,
        pinjaman_kasbon: 0,
        potongan_absensi: 0,
        potongan_lain: 0,
        total_penghasilan: 0,
        total_potongan: 0,
        take_home_pay: 0,
    });

    return {
        periodId,
        copyModalOpen: false,
        copySourceMode: 'data_pegawai',
        copySourcePeriodId: String(defaultSourcePeriodId || ''),
        editModalOpen: false,
        editAction: '',
        baseline: emptyBaseline(),
        editing: {
            id: null,
            nama: '',
            jenis_pegawai: 'DOSEN',
            serdos: 'Belum',
            gaji_pokok: 0,
            tunj_fungsional: 0,
            tunj_struktural: 0,
            tunj_kos: 0,
            tunj_kehadiran: 0,
            kelebihan_mengajar_sks: 0,
            honor_kelebihan_mengajar: 0,
            honor_bimbingan_penguji: 0,
            tunjangan_serdos: 0,
            tunj_lain: 0,
            tunjangan_tambahan: [],
            pph21: 0,
            koperasi: 0,
            pinjaman_kasbon: 0,
            potongan_absensi: 0,
            potongan_lain: 0,
            alasan_perubahan: '',
        },

        openEdit(item) {
            const base = item.baseline_snapshot || {};
            const extraList = Array.isArray(item.tunjangan_tambahan)
                ? item.tunjangan_tambahan.map((r) => ({
                    keterangan: String(r.keterangan || ''),
                    nominal: Number(r.nominal || 0),
                }))
                : [];
            const extraSum = extraList.reduce((acc, r) => acc + (Number(r.nominal) || 0), 0);
            const tunjLainManual = Math.max(0, Number(item.tunj_lain || 0) - extraSum);

            this.baseline = {
                ...emptyBaseline(),
                gaji_pokok: Number(base.gaji_pokok ?? item.gaji_pokok ?? 0),
                tunj_fungsional: Number(base.tunj_fungsional ?? item.tunj_fungsional ?? 0),
                tunj_struktural: Number(base.tunj_struktural ?? item.tunj_struktural ?? 0),
                tunj_kos: Number(base.tunj_kos ?? item.tunj_kos ?? 0),
                tunj_kehadiran: Number(base.tunj_kehadiran ?? item.tunj_kehadiran ?? 0),
                honor_kelebihan_mengajar: Number(base.honor_kelebihan_mengajar ?? item.honor_kelebihan_mengajar ?? 0),
                honor_bimbingan_penguji: Number(base.honor_bimbingan_penguji ?? item.honor_bimbingan_penguji ?? 0),
                tunjangan_serdos: Number(base.tunjangan_serdos ?? item.tunjangan_serdos ?? 0),
                tunj_lain: Number(base.tunj_lain ?? tunjLainManual ?? 0),
                pph21: Number(base.pph21 ?? item.pph21 ?? 0),
                koperasi: Number(base.koperasi ?? item.koperasi ?? 0),
                pinjaman_kasbon: Number(base.pinjaman_kasbon ?? item.pinjaman_kasbon ?? 0),
                potongan_absensi: Number(base.potongan_absensi ?? item.potongan_absensi ?? 0),
                potongan_lain: Number(base.potongan_lain ?? item.potongan_lain ?? 0),
                total_penghasilan: Number(base.total_penghasilan ?? item.total_penghasilan ?? 0),
                total_potongan: Number(base.total_potongan ?? item.total_potongan ?? 0),
                take_home_pay: Number(base.take_home_pay ?? item.take_home_pay ?? 0),
            };

            this.editing = {
                id: item.id,
                nama: item.nama,
                jenis_pegawai: item.jenis_pegawai,
                serdos: item.serdos || 'Belum',
                gaji_pokok: Number(item.gaji_pokok || 0),
                tunj_fungsional: Number(item.tunj_fungsional || 0),
                tunj_struktural: Number(item.tunj_struktural || 0),
                tunj_kos: Number(item.tunj_kos || 0),
                tunj_kehadiran: Number(item.tunj_kehadiran || 0),
                kelebihan_mengajar_sks: Number(item.kelebihan_mengajar_sks || 0),
                honor_kelebihan_mengajar: Number(item.honor_kelebihan_mengajar || 0),
                honor_bimbingan_penguji: Number(item.honor_bimbingan_penguji || 0),
                tunjangan_serdos: Number(item.tunjangan_serdos || 0),
                tunj_lain: tunjLainManual,
                tunjangan_tambahan: extraList,
                pph21: Number(item.pph21 || 0),
                koperasi: Number(item.koperasi || 0),
                pinjaman_kasbon: Number(item.pinjaman_kasbon || 0),
                potongan_absensi: Number(item.potongan_absensi || 0),
                potongan_lain: Number(item.potongan_lain || 0),
                alasan_perubahan: String(item.alasan_perubahan || ''),
            };

            this.editAction = `/perencanaan-penggajian/${this.periodId}/item/${item.id}`;
            this.editModalOpen = true;
        },

        addExtraAllowance() {
            this.editing.tunjangan_tambahan.push({ keterangan: '', nominal: 0 });
        },

        removeExtraAllowance(index) {
            this.editing.tunjangan_tambahan.splice(index, 1);
        },

        get extraAllowanceTotal() {
            return (this.editing.tunjangan_tambahan || []).reduce(
                (acc, row) => acc + (Number(row.nominal) || 0),
                0
            );
        },

        get proposedTotalPenghasilan() {
            const isDosen = this.editing.jenis_pegawai === 'DOSEN';
            return (Number(this.editing.gaji_pokok) || 0)
                + (Number(this.editing.tunj_fungsional) || 0)
                + (Number(this.editing.tunj_struktural) || 0)
                + (Number(this.editing.tunj_kos) || 0)
                + (Number(this.editing.tunj_kehadiran) || 0)
                + (Number(this.editing.tunj_lain) || 0)
                + this.extraAllowanceTotal
                + (isDosen ? (Number(this.editing.honor_kelebihan_mengajar) || 0) : 0)
                + (isDosen ? (Number(this.editing.honor_bimbingan_penguji) || 0) : 0)
                + (isDosen ? (Number(this.editing.tunjangan_serdos) || 0) : 0);
        },

        get selisihPenghasilan() {
            return this.proposedTotalPenghasilan - (Number(this.baseline.total_penghasilan) || 0);
        },

        get persentaseSelisih() {
            const baseTotal = Number(this.baseline.total_penghasilan) || 0;
            if (baseTotal <= 0) return 0;
            return Math.round((this.selisihPenghasilan / baseTotal) * 1000) / 10;
        },

        diffOf(key) {
            return (Number(this.editing[key]) || 0) - (Number(this.baseline[key]) || 0);
        },
    };
}