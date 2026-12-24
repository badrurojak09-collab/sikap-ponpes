// Grafik ringan berbasis SVG, tanpa library eksternal dan tanpa CDN.
// Data dibaca dari atribut data-nilai (JSON) pada elemen.

function bacaData(el) {
    try {
        const data = JSON.parse(el.getAttribute('data-nilai') || '[]');
        return Array.isArray(data) ? data : [];
    } catch (e) {
        return [];
    }
}

function buatSvg(tag, atribut) {
    const node = document.createElementNS('http://www.w3.org/2000/svg', tag);
    Object.entries(atribut || {}).forEach(([kunci, nilai]) => node.setAttribute(kunci, String(nilai)));
    return node;
}

const WARNA = ['#047857', '#d4af37', '#dc2626', '#0284c7', '#7c3aed', '#0f766e'];

function gambarDonat(el) {
    const data = bacaData(el).filter((d) => Number(d.nilai) > 0);
    const total = data.reduce((acc, d) => acc + Number(d.nilai), 0);
    const ukuran = 190;
    const jari = 72;
    const tebal = 26;
    const pusat = ukuran / 2;
    const keliling = 2 * Math.PI * jari;

    const svg = buatSvg('svg', {
        viewBox: `0 0 ${ukuran} ${ukuran}`,
        role: 'img',
        'aria-label': 'Komposisi pelanggaran',
        class: 'grafik-donat',
        width: '100%',
        height: 'auto',
        style: `max-width:${ukuran}px`,
    });

    svg.appendChild(
        buatSvg('circle', {
            cx: pusat,
            cy: pusat,
            r: jari,
            fill: 'none',
            stroke: '#f1f0e9',
            'stroke-width': tebal,
        })
    );

    let geser = 0;
    data.forEach((d, i) => {
        const bagian = Number(d.nilai) / total;
        const lingkaran = buatSvg('circle', {
            cx: pusat,
            cy: pusat,
            r: jari,
            fill: 'none',
            stroke: d.warna || WARNA[i % WARNA.length],
            'stroke-width': tebal,
            'stroke-dasharray': `${bagian * keliling} ${keliling}`,
            'stroke-dashoffset': -geser * keliling,
            transform: `rotate(-90 ${pusat} ${pusat})`,
            'stroke-linecap': 'butt',
        });
        const judul = buatSvg('title');
        judul.textContent = `${d.label}: ${d.nilai}`;
        lingkaran.appendChild(judul);
        svg.appendChild(lingkaran);
        geser += bagian;
    });

    const angka = buatSvg('text', {
        x: pusat,
        y: pusat - 2,
        'text-anchor': 'middle',
        'font-size': '26',
        'font-weight': '800',
        fill: '#065f46',
        'font-family': 'inherit',
    });
    angka.textContent = String(total);
    svg.appendChild(angka);

    const label = buatSvg('text', {
        x: pusat,
        y: pusat + 18,
        'text-anchor': 'middle',
        'font-size': '11',
        fill: '#6b7f77',
        'font-family': 'inherit',
    });
    label.textContent = 'pelanggaran';
    svg.appendChild(label);

    const legenda = document.createElement('div');
    legenda.className = 'grafik-legenda';
    if (data.length === 0) {
        legenda.innerHTML = '<span class="teks-redup">Belum ada data.</span>';
    }
    data.forEach((d, i) => {
        const baris = document.createElement('div');
        baris.style.display = 'flex';
        baris.style.alignItems = 'center';
        baris.style.gap = '.5rem';
        const persen = total > 0 ? ((Number(d.nilai) / total) * 100).toFixed(0) : 0;
        const dot = document.createElement('span');
        dot.className = 'grafik-legenda-dot';
        dot.style.background = d.warna || WARNA[i % WARNA.length];
        const teks = document.createElement('span');
        teks.textContent = `${d.label}`;
        teks.style.flex = '1';
        const nilai = document.createElement('strong');
        nilai.textContent = `${d.nilai} (${persen}%)`;
        baris.append(dot, teks, nilai);
        legenda.appendChild(baris);
    });

    el.innerHTML = '';
    const bungkus = document.createElement('div');
    bungkus.style.display = 'flex';
    bungkus.style.flexWrap = 'wrap';
    bungkus.style.gap = '1rem';
    bungkus.style.alignItems = 'center';
    bungkus.appendChild(svg);
    bungkus.appendChild(legenda);
    el.appendChild(bungkus);
}

function gambarGaris(el) {
    // data: { labels: [...bulan], seri: [{ nama, warna, nilai: [...] }] }
    const mentah = el.getAttribute('data-nilai');
    let data;
    try {
        data = JSON.parse(mentah || '{}');
    } catch (e) {
        data = {};
    }
    const labels = data.labels || [];
    const seri = data.seri || [];
    if (labels.length === 0 || seri.length === 0) {
        el.innerHTML = '<p class="teks-redup" style="font-size:.85rem">Belum ada data tren.</p>';
        return;
    }

    const lebar = 720;
    const tinggi = 260;
    const kiri = 34;
    const kanan = 12;
    const atas = 12;
    const bawah = 28;
    const maks = Math.max(1, ...seri.flatMap((s) => s.nilai.map(Number)));

    const svg = buatSvg('svg', {
        viewBox: `0 0 ${lebar} ${tinggi}`,
        width: '100%',
        height: 'auto',
        role: 'img',
        'aria-label': 'Tren pelanggaran per jenjang',
        preserveAspectRatio: 'none',
        style: 'max-height:280px',
    });

    // Garis bantu horizontal.
    for (let i = 0; i <= 4; i++) {
        const y = atas + ((tinggi - atas - bawah) / 4) * i;
        svg.appendChild(
            buatSvg('line', { x1: kiri, y1: y, x2: lebar - kanan, y2: y, stroke: '#eceae1', 'stroke-width': 1 })
        );
        const teks = buatSvg('text', { x: 2, y: y + 3, 'font-size': 9, fill: '#8b9a94', 'font-family': 'inherit' });
        teks.textContent = String(Math.round(maks - (maks / 4) * i));
        svg.appendChild(teks);
    }

    const xPosisi = (i) => kiri + ((lebar - kiri - kanan) / Math.max(1, labels.length - 1)) * i;
    const yPosisi = (n) => atas + (tinggi - atas - bawah) * (1 - Number(n) / maks);

    seri.forEach((s, indeks) => {
        const warna = s.warna || WARNA[indeks % WARNA.length];
        const titik = s.nilai.map((n, i) => `${xPosisi(i)},${yPosisi(n)}`).join(' ');
        svg.appendChild(
            buatSvg('polyline', {
                points: titik,
                fill: 'none',
                stroke: warna,
                'stroke-width': 2.4,
                'stroke-linejoin': 'round',
                'stroke-linecap': 'round',
            })
        );
        s.nilai.forEach((n, i) => {
            const c = buatSvg('circle', { cx: xPosisi(i), cy: yPosisi(n), r: 3, fill: warna });
            const judul = buatSvg('title');
            judul.textContent = `${s.nama} - ${labels[i]}: ${n}`;
            c.appendChild(judul);
            svg.appendChild(c);
        });
    });

    labels.forEach((label, i) => {
        const teks = buatSvg('text', {
            x: xPosisi(i),
            y: tinggi - 8,
            'text-anchor': 'middle',
            'font-size': 9,
            fill: '#6b7f77',
            'font-family': 'inherit',
        });
        teks.textContent = label;
        svg.appendChild(teks);
    });

    const legenda = document.createElement('div');
    legenda.className = 'grafik-legenda';
    legenda.style.flexDirection = 'row';
    legenda.style.flexWrap = 'wrap';
    legenda.style.gap = '1rem';
    legenda.style.marginTop = '.5rem';
    seri.forEach((s, i) => {
        const baris = document.createElement('span');
        baris.style.display = 'inline-flex';
        baris.style.alignItems = 'center';
        baris.style.gap = '.4rem';
        const dot = document.createElement('span');
        dot.className = 'grafik-legenda-dot';
        dot.style.background = s.warna || WARNA[i % WARNA.length];
        baris.append(dot, document.createTextNode(s.nama));
        legenda.appendChild(baris);
    });

    el.innerHTML = '';
    el.appendChild(svg);
    el.appendChild(legenda);
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-grafik="donat"]').forEach(gambarDonat);
    document.querySelectorAll('[data-grafik="garis"]').forEach(gambarGaris);
});
