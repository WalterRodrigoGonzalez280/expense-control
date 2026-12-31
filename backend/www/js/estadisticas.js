let chartTimeline = null;
let chartCategorias = null;
let chartMetodos = null;

function formatCurrency(value) {
    return new Intl.NumberFormat('es-AR', {
        style: 'currency',
        currency: 'ARS',
        minimumFractionDigits: 0
    }).format(Number(value) || 0);
}

function formatCompact(value) {
    const n = Number(value) || 0;
    if (n >= 1000000) return '$' + (n / 1000000).toFixed(1).replace('.0', '') + 'M';
    if (n >= 1000) return '$' + Math.round(n / 1000) + 'k';
    return '$' + Math.round(n);
}

function cssVar(name, fallback) {
    const value = getComputedStyle(document.body).getPropertyValue(name).trim();
    return value || fallback;
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

function destroyChart(chart) {
    if (chart && typeof chart.destroy === 'function') {
        chart.destroy();
    }
    return null;
}

function renderList(containerId, items, nameKey, total) {
    const container = document.getElementById(containerId);
    container.innerHTML = '';

    if (!items || items.length === 0 || total <= 0) {
        container.innerHTML = '<p class="empty-state">Sin gastos registrados en este período.</p>';
        return;
    }

    items.forEach(item => {
        const amount = Number(item.total) || 0;
        const percent = total > 0 ? ((amount / total) * 100).toFixed(1) : '0.0';
        const div = document.createElement('div');
        div.className = 'category-item';
        div.innerHTML = `
            <div class="category-header">
                <div class="category-name-wrapper">
                    <div class="category-color" style="background-color: ${item.color}"></div>
                    <span class="category-name">${escapeHtml(item[nameKey])}</span>
                </div>
                <span class="category-amount">${formatCurrency(amount)}</span>
            </div>
            <div class="progress-wrapper">
                <div class="progress-bar">
                    <div class="progress-fill" style="width:${percent}%;background-color:${item.color}"></div>
                </div>
                <span class="progress-percentage">${percent}%</span>
            </div>
        `;
        container.appendChild(div);
    });
}

function renderTimeline(serie, total) {
    const host = document.getElementById('timelineChart');
    const empty = document.getElementById('emptyTimelineChart');
    chartTimeline = destroyChart(chartTimeline);

    if (!Array.isArray(serie) || serie.length === 0 || total <= 0 || typeof window.ApexCharts === 'undefined') {
        host.hidden = true;
        empty.hidden = false;
        return;
    }

    host.hidden = false;
    empty.hidden = true;

    const accent = cssVar('--acento', '#7400B8');
    const ink2 = cssVar('--tinta-2', '#525c55');
    const ink3 = cssVar('--tinta-3', '#78827a');
    const line = cssVar('--linea', '#e2e5de');
    const fontTexto = cssVar('--fuente-texto', 'Public Sans, sans-serif');

    chartTimeline = new window.ApexCharts(host, {
        series: [{
            name: 'Gastado',
            data: serie.map(p => Number(p.total) || 0)
        }],
        chart: {
            type: 'bar',
            height: 250,
            toolbar: { show: false },
            fontFamily: fontTexto,
            background: 'transparent'
        },
        colors: [accent],
        plotOptions: {
            bar: {
                borderRadius: 5,
                borderRadiusApplication: 'end',
                columnWidth: serie.length > 18 ? '58%' : '42%'
            }
        },
        dataLabels: { enabled: false },
        grid: {
            borderColor: line,
            strokeDashArray: 4,
            xaxis: { lines: { show: false } }
        },
        xaxis: {
            categories: serie.map(p => p.label),
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: {
                style: { colors: ink3, fontSize: '11px' },
                hideOverlappingLabels: true
            }
        },
        yaxis: {
            labels: {
                style: { colors: ink3, fontSize: '11px' },
                formatter: val => formatCompact(val)
            }
        },
        tooltip: {
            theme: document.body.classList.contains('oscuro') ? 'dark' : 'light',
            y: {
                formatter: val => formatCurrency(val)
            }
        },
        states: {
            hover: {
                filter: { type: 'darken', value: 0.88 }
            }
        }
    });
    chartTimeline.render();
}

function renderDonut(hostId, emptyId, items, nameKey, total, centerLabel, centerValue) {
    const host = document.getElementById(hostId);
    const empty = document.getElementById(emptyId);

    if (!items || items.length === 0 || total <= 0 || typeof window.ApexCharts === 'undefined') {
        host.hidden = true;
        empty.hidden = false;
        return null;
    }

    host.hidden = false;
    empty.hidden = true;

    const paperColor = cssVar('--papel-hoja', '#ffffff');
    const inkColor = cssVar('--tinta', '#161a17');
    const ink2Color = cssVar('--tinta-2', '#525c55');
    const fontTitulo = cssVar('--fuente-titulo', 'Fraunces, serif');
    const fontTexto = cssVar('--fuente-texto', 'Public Sans, sans-serif');

    const chart = new window.ApexCharts(host, {
        series: items.map(i => Number(i.total) || 0),
        labels: items.map(i => i[nameKey]),
        colors: items.map(i => i.color),
        chart: {
            type: 'donut',
            height: 290,
            fontFamily: fontTexto,
            background: 'transparent'
        },
        stroke: {
            width: 2,
            colors: [paperColor]
        },
        dataLabels: { enabled: false },
        legend: {
            position: 'bottom',
            fontSize: '12px',
            labels: { colors: ink2Color },
            markers: { width: 9, height: 9, radius: 99 },
            itemMargin: { horizontal: 10, vertical: 4 }
        },
        plotOptions: {
            pie: {
                donut: {
                    size: '68%',
                    labels: {
                        show: true,
                        name: {
                            show: true,
                            fontSize: '11px',
                            color: ink2Color,
                            offsetY: -4
                        },
                        value: {
                            show: true,
                            fontSize: '20px',
                            fontFamily: fontTitulo,
                            fontWeight: 600,
                            color: inkColor,
                            offsetY: 6,
                            formatter: val => formatCompact(val)
                        },
                        total: {
                            show: true,
                            label: centerLabel,
                            color: ink2Color,
                            fontSize: '11px',
                            formatter: () => centerValue
                        }
                    }
                }
            }
        },
        tooltip: {
            theme: document.body.classList.contains('oscuro') ? 'dark' : 'light',
            y: {
                formatter: val => {
                    const pct = total > 0 ? ((Number(val) / total) * 100).toFixed(1) : '0.0';
                    return `${formatCurrency(val)} (${pct}%)`;
                }
            }
        }
    });
    chart.render();
    return chart;
}

function updatePage(data) {
    const total = Number(data.total) || 0;
    const categorias = Array.isArray(data.categorias) ? data.categorias : [];
    const metodos = Array.isArray(data.metodos) ? data.metodos : [];
    const serie = Array.isArray(data.serie) ? data.serie : [];

    document.getElementById('totalAmount').textContent = formatCurrency(total);
    document.getElementById('averageAmount').textContent = formatCurrency(data.promedio_categoria);
    document.getElementById('currentPeriod').textContent = data.periodo
        ? data.periodo.charAt(0).toUpperCase() + data.periodo.slice(1)
        : 'Mes';

    renderTimeline(serie, total);

    chartCategorias = destroyChart(chartCategorias);
    chartCategorias = renderDonut(
        'expenseChart',
        'emptyCatChart',
        categorias,
        'nombre_categoria',
        total,
        'Total',
        formatCompact(total)
    );
    renderList('categoryList', categorias, 'nombre_categoria', total);

    chartMetodos = destroyChart(chartMetodos);
    chartMetodos = renderDonut(
        'paymentMethodChart',
        'emptyMethodChart',
        metodos,
        'nombre_metodo',
        total,
        'Métodos',
        String(metodos.length)
    );
    renderList('paymentMethodList', metodos, 'nombre_metodo', total);
}

async function fetchData(periodo = 'mes') {
    try {
        const res = await fetch(`api_estadisticas.php?periodo=${encodeURIComponent(periodo)}`);
        const data = await res.json();
        if (data && data.error) {
            throw new Error(data.mensaje || 'Error al obtener estadísticas');
        }
        updatePage(data);
    } catch (error) {
        console.error('Error al cargar estadísticas:', error);
        if (window.EC_Toast && typeof window.EC_Toast.error === 'function') {
            window.EC_Toast.error('No se pudieron cargar las estadísticas.');
        }
    }
}

function changePeriod(period, evt) {
    document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
    const target = evt && (evt.currentTarget || evt.target);
    if (target) {
        target.classList.add('active');
    }
    fetchData(period);
}

window.addEventListener('load', () => fetchData('mes'));
