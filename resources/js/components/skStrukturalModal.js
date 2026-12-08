export default function skStrukturalModal(seed = {}) {
    const initialItems = Array.isArray(seed.initialItems) ? seed.initialItems : [];
    const draftMap = {};

    initialItems.forEach((item) => {
        if (!item?.jabatan) return;
        draftMap[item.jabatan] = {
            jabatan: item.jabatan,
            jenis_sk: item.jenis_sk || 'SK Jabatan Struktural',
            nomor_sk: item.nomor_sk || '',
            sk_mulai_tanggal: item.sk_mulai_tanggal || '',
            sk_selesai_tanggal: item.sk_selesai_tanggal || '',
            has_existing_file: Boolean(item.has_existing_file),
            existing_file_name: item.existing_file_name || '',
            existing_file_url: item.existing_file_url || '',
            orig_nomor_sk: item.nomor_sk || '',
            orig_mulai: item.sk_mulai_tanggal || '',
            orig_selesai: item.sk_selesai_tanggal || '',
        };
    });

    return {
        open: false,
        selectedList: Array.isArray(seed.selectedList) ? [...seed.selectedList] : [],
        skDraftMap: draftMap,
        skItems: [],

        init() {
            this.syncItems();
            this.$watch('selectedList', () => this.syncItems());
        },

        openModal() {
            this.syncItems();
            this.open = true;
        },

        closeModal() {
            this.open = false;
        },

        syncItems() {
            const uniqueSelected = [...new Set((this.selectedList || []).map((s) => String(s).trim()).filter(Boolean))];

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
                        orig_nomor_sk: '',
                        orig_mulai: '',
                        orig_selesai: '',
                    };
                }

                return this.skDraftMap[jabatan];
            });
        },

        isFileRequired(item) {
            if (!item.has_existing_file) return true;

            return String(item.nomor_sk || '').trim() !== String(item.orig_nomor_sk || '').trim()
                || String(item.sk_mulai_tanggal || '').trim() !== String(item.orig_mulai || '').trim()
                || String(item.sk_selesai_tanggal || '').trim() !== String(item.orig_selesai || '').trim();
        },
    };
}