import { annularSectorPath } from '../utils/svgGeometry';
import { formatShortRupiah } from '../utils/formatters';

const SVG_NS = 'http://www.w3.org/2000/svg';

export default function steppedRadialChart(items = [], total = 0) {
    return {
        hovered: null,
        total: Number(total) || 0,
        slices: [],
        pathEls: [],

        init() {
            const rawList = Array.isArray(items) ? items : Object.values(items || {});
            const validItems = rawList.filter((item) => Number(item?.value || 0) > 0);

            if (validItems.length > 0 && this.total > 0) {
                const cx = 130;
                const cy = 130;
                const rIn = 54;
                const maxOuter = 114;
                const minOuter = 78;
                const gapDeg = validItems.length > 1 ? 4 : 0;
                let cursorDeg = -90;

                this.slices = validItems.map((item, idx) => {
                    const value = Number(item.value) || 0;
                    const rawSweep = (value / this.total) * 360;
                    const sweep = validItems.length === 1 ? 356 : Math.max(8, rawSweep - gapDeg);
                    const startDeg = cursorDeg + gapDeg / 2;
                    const endDeg = startDeg + sweep;
                    cursorDeg += rawSweep;

                    const ratio = validItems.length > 1 ? 1 - (idx / (validItems.length - 1)) : 1;
                    const rOut = minOuter + (maxOuter - minOuter) * ratio;

                    return {
                        ...item,
                        value,
                        path: annularSectorPath(cx, cy, rIn, rOut, startDeg, endDeg, 7),
                    };
                });
            }

            this.$nextTick(() => this.renderSvg());
            this.$watch('hovered', () => this.syncHoverStyles());
        },

        renderSvg() {
            const svg = this.$refs.sliceLayer || this.$el.querySelector('svg');
            if (!svg) return;

            svg.querySelectorAll('[data-radial-layer]').forEach((el) => el.remove());

            const group = document.createElementNS(SVG_NS, 'g');
            group.setAttribute('data-radial-layer', '1');
            this.pathEls = [];

            if (this.slices.length === 0) {
                const ring = document.createElementNS(SVG_NS, 'circle');
                ring.setAttribute('cx', '130');
                ring.setAttribute('cy', '130');
                ring.setAttribute('r', '82');
                ring.setAttribute('fill', 'none');
                ring.setAttribute('stroke', '#F1F5F9');
                ring.setAttribute('stroke-width', '28');
                group.appendChild(ring);
                svg.appendChild(group);
                return;
            }

            this.slices.forEach((slice, idx) => {
                const path = document.createElementNS(SVG_NS, 'path');
                path.setAttribute('d', slice.path);
                path.setAttribute('fill', slice.color || '#004B9B');
                path.style.transformOrigin = '130px 130px';
                path.style.transition = 'opacity 180ms ease, transform 180ms ease';
                path.style.cursor = 'pointer';

                path.addEventListener('mouseenter', () => {
                    this.hovered = idx;
                });
                path.addEventListener('mouseleave', () => {
                    this.hovered = null;
                });

                group.appendChild(path);
                this.pathEls.push(path);
            });

            svg.appendChild(group);
            this.syncHoverStyles();
        },

        syncHoverStyles() {
            this.pathEls.forEach((path, idx) => {
                const isActive = this.hovered === null || this.hovered === idx;
                path.style.opacity = isActive ? '1' : '0.22';
                path.style.transform = this.hovered === idx ? 'scale(1.035)' : 'scale(1)';
            });
        },

        formatShort(val) {
            return formatShortRupiah(val);
        },
    };
}