export function polar(cx, cy, r, deg) {
    const rad = (deg * Math.PI) / 180;
    return {
        x: cx + r * Math.cos(rad),
        y: cy + r * Math.sin(rad),
    };
}

export function annularSectorPath(cx, cy, rIn, rOut, startDeg, endDeg, radius) {
    const sweep = endDeg - startDeg;
    const cr = Math.min(radius, (rOut - rIn) / 2.5, ((sweep * Math.PI) / 180) * (rIn / 2.5));
    const dOut = (cr / rOut) * (180 / Math.PI);
    const dIn = (cr / rIn) * (180 / Math.PI);
    const largeArc = sweep > 180 ? 1 : 0;

    const p1 = polar(cx, cy, rOut, startDeg + dOut);
    const p2 = polar(cx, cy, rOut, endDeg - dOut);
    const p3 = polar(cx, cy, rOut - cr, endDeg);
    const p4 = polar(cx, cy, rIn + cr, endDeg);
    const p5 = polar(cx, cy, rIn, endDeg - dIn);
    const p6 = polar(cx, cy, rIn, startDeg + dIn);
    const p7 = polar(cx, cy, rIn + cr, startDeg);
    const p8 = polar(cx, cy, rOut - cr, startDeg);

    const cOutEnd = polar(cx, cy, rOut, endDeg);
    const cInEnd = polar(cx, cy, rIn, endDeg);
    const cInStart = polar(cx, cy, rIn, startDeg);
    const cOutStart = polar(cx, cy, rOut, startDeg);

    return [
        `M ${p1.x.toFixed(2)} ${p1.y.toFixed(2)}`,
        `A ${rOut} ${rOut} 0 ${largeArc} 1 ${p2.x.toFixed(2)} ${p2.y.toFixed(2)}`,
        `Q ${cOutEnd.x.toFixed(2)} ${cOutEnd.y.toFixed(2)} ${p3.x.toFixed(2)} ${p3.y.toFixed(2)}`,
        `L ${p4.x.toFixed(2)} ${p4.y.toFixed(2)}`,
        `Q ${cInEnd.x.toFixed(2)} ${cInEnd.y.toFixed(2)} ${p5.x.toFixed(2)} ${p5.y.toFixed(2)}`,
        `A ${rIn} ${rIn} 0 ${largeArc} 0 ${p6.x.toFixed(2)} ${p6.y.toFixed(2)}`,
        `Q ${cInStart.x.toFixed(2)} ${cInStart.y.toFixed(2)} ${p7.x.toFixed(2)} ${p7.y.toFixed(2)}`,
        `L ${p8.x.toFixed(2)} ${p8.y.toFixed(2)}`,
        `Q ${cOutStart.x.toFixed(2)} ${cOutStart.y.toFixed(2)} ${p1.x.toFixed(2)} ${p1.y.toFixed(2)}`,
        'Z',
    ].join(' ');
}