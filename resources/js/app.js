import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { formatRupiah, formatShortRupiah } from './utils/formatters';
import { initSortableTables } from './utils/tableSorter';
import sidebarLayout from './components/sidebar';
import salaryReviewPage from './components/salaryReview';
import pegawaiPayrollForm from './components/pegawaiForm';
import skStrukturalModal from './components/skStrukturalModal';
import steppedRadialChart from './components/steppedRadialChart';
import { payrollPlanningIndex, payrollPlanningDetail } from './components/payrollPlanning';

window.Alpine = Alpine;
window.Chart = Chart;
window.formatRupiah = formatRupiah;
window.formatShortRupiah = formatShortRupiah;

Alpine.data('sidebarLayout', sidebarLayout);
Alpine.data('salaryReviewPage', salaryReviewPage);
Alpine.data('pegawaiPayrollForm', pegawaiPayrollForm);
Alpine.data('skStrukturalModal', skStrukturalModal);
Alpine.data('steppedRadialChart', steppedRadialChart);
Alpine.data('payrollPlanningIndex', payrollPlanningIndex);
Alpine.data('payrollPlanningDetail', payrollPlanningDetail);

Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initSortableTables());
} else {
    initSortableTables();
}