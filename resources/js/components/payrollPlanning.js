export function payrollPlanningIndex(defaultPeriode = '', defaultSourcePeriodId = '') {
    return {
        createModalOpen: false,
        periode: defaultPeriode,
        sourceMode: 'data_pegawai',
        sourcePeriodId: String(defaultSourcePeriodId || ''),
    };
}

export function payrollPlanningDetail(periodId, defaultSourcePeriodId = '') {
    return {
        periodId,
        copyModalOpen: false,
        copySourceMode: 'data_pegawai',
        copySourcePeriodId: String(defaultSourcePeriodId || ''),
        editModalOpen: false,
        editAction: '',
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
            pph21: 0,
            koperasi: 0,
            pinjaman_kasbon: 0,
            potongan_absensi: 0,
            potongan_lain: 0,
        },

        openEdit(item) {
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
                tunj_lain: Number(item.tunj_lain || 0),
                pph21: Number(item.pph21 || 0),
                koperasi: Number(item.koperasi || 0),
                pinjaman_kasbon: Number(item.pinjaman_kasbon || 0),
                potongan_absensi: Number(item.potongan_absensi || 0),
                potongan_lain: Number(item.potongan_lain || 0),
            };
            this.editAction = `/perencanaan-penggajian/${this.periodId}/item/${item.id}`;
            this.editModalOpen = true;
        },
    };
}