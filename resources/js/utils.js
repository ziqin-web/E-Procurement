export const rupiah = (value) =>
    'Rp ' + Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });

export const tanggal = (value) => {
    if (!value) return '-';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return String(value).slice(0, 10);
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

// warna badge per status
const STATUS_COLOR = {
    draft: 'bg-slate-100 text-slate-600',
    pending: 'bg-amber-100 text-amber-700',
    pending_approval: 'bg-amber-100 text-amber-700',
    submitted: 'bg-sky-100 text-sky-700',
    document_check: 'bg-sky-100 text-sky-700',
    published: 'bg-indigo-100 text-indigo-700',
    registration: 'bg-indigo-100 text-indigo-700',
    bidding: 'bg-indigo-100 text-indigo-700',
    aanwijzing: 'bg-indigo-100 text-indigo-700',
    opening: 'bg-cyan-100 text-cyan-700',
    closed: 'bg-slate-200 text-slate-700',
    under_evaluation: 'bg-cyan-100 text-cyan-700',
    evaluation: 'bg-cyan-100 text-cyan-700',
    ongoing: 'bg-cyan-100 text-cyan-700',
    approved: 'bg-emerald-100 text-emerald-700',
    active: 'bg-emerald-100 text-emerald-700',
    verified: 'bg-emerald-100 text-emerald-700',
    completed: 'bg-emerald-100 text-emerald-700',
    matched: 'bg-emerald-100 text-emerald-700',
    paid: 'bg-emerald-100 text-emerald-700',
    sent: 'bg-sky-100 text-sky-700',
    awarded: 'bg-purple-100 text-purple-700',
    winner: 'bg-purple-100 text-purple-700',
    converted: 'bg-purple-100 text-purple-700',
    partially_received: 'bg-amber-100 text-amber-700',
    partially_paid: 'bg-amber-100 text-amber-700',
    in_progress: 'bg-sky-100 text-sky-700',
    received: 'bg-emerald-100 text-emerald-700',
    rejected: 'bg-red-100 text-red-700',
    disqualified: 'bg-red-100 text-red-700',
    invalid: 'bg-red-100 text-red-700',
    cancelled: 'bg-red-100 text-red-700',
    expired: 'bg-red-100 text-red-700',
    terminated: 'bg-red-100 text-red-700',
    overdue: 'bg-red-100 text-red-700',
    revised: 'bg-amber-100 text-amber-700',
    pending_verification: 'bg-amber-100 text-amber-700',
    registered: 'bg-slate-100 text-slate-600',
    blacklisted: 'bg-red-200 text-red-800',
    extended: 'bg-indigo-100 text-indigo-700',
    ready: 'bg-emerald-100 text-emerald-700',
};

export const statusColor = (status) => STATUS_COLOR[status] || 'bg-slate-100 text-slate-600';

// label tiap status
const STATUS_LABEL = {
    draft: 'Draft',
    pending: 'Menunggu',
    pending_approval: 'Menunggu Approval',
    submitted: 'Diajukan',
    document_check: 'Cek Dokumen',
    published: 'Terbit',
    registration: 'Pendaftaran',
    bidding: 'Pengumpulan Penawaran',
    aanwijzing: 'Aanwijzing',
    opening: 'Pembukaan',
    closed: 'Ditutup',
    under_evaluation: 'Evaluasi',
    evaluation: 'Evaluasi',
    ongoing: 'Berjalan',
    approved: 'Disetujui',
    active: 'Aktif',
    verified: 'Terverifikasi',
    completed: 'Selesai',
    matched: 'Cocok (3-Way)',
    paid: 'Lunas',
    sent: 'Terkirim',
    awarded: 'Ditetapkan',
    winner: 'Pemenang',
    converted: 'Sudah Konversi',
    partially_received: 'Sebagian Diterima',
    partially_paid: 'Bayar Sebagian',
    in_progress: 'Berjalan',
    received: 'Diterima',
    rejected: 'Ditolak',
    disqualified: 'Diskualifikasi',
    invalid: 'Tidak Valid',
    cancelled: 'Dibatalkan',
    expired: 'Kedaluwarsa',
    terminated: 'Dihentikan',
    overdue: 'Jatuh Tempo',
    revised: 'Revisi',
    pending_verification: 'Menunggu Verifikasi',
    registered: 'Terdaftar',
    blacklisted: 'Blacklist',
    extended: 'Diperpanjang',
    ready: 'Siap Dibayar',
};

export const statusLabel = (status) => STATUS_LABEL[status] || (status || '-');

export const priorityLabel = (p) =>
    ({ urgent: 'Mendesak', high: 'Tinggi', normal: 'Normal', low: 'Rendah' }[p] || p || '-');

export const priorityColor = (p) =>
    ({
        urgent: 'bg-red-100 text-red-700',
        high: 'bg-orange-100 text-orange-700',
        normal: 'bg-slate-100 text-slate-600',
        low: 'bg-sky-100 text-sky-700',
    }[p] || 'bg-slate-100 text-slate-600');
