/**
 * Graphique « Ventes — 7 derniers jours » (resources/views/dashboard/index.blade.php).
 *
 * Chart.js est chargé à la demande : le reste de l'application n'embarque pas cette bibliothèque.
 * `serie` : [{ jour: 'AAAA-MM-JJ', total, nombre }] — un point par jour, jours sans vente à 0.
 */
const nombre = new Intl.NumberFormat('fr-FR');

export function ventesChart(serie = []) {
    return {
        chart: null,
        sansVente: serie.every((p) => !p.total),

        async init() {
            const { default: Chart } = await import('chart.js/auto');
            const jours = serie.map((p) => { const [, m, j] = p.jour.split('-'); return `${j}/${m}`; });

            this.chart = new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels: jours,
                    datasets: [{
                        label: 'Ventes (FCFA)',
                        data: serie.map((p) => p.total),
                        backgroundColor: 'rgba(123, 63, 160, 0.18)',
                        borderColor: '#7B3FA0',
                        borderWidth: 2,
                        borderRadius: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${nombre.format(ctx.parsed.y)} FCFA`,
                                afterLabel: (ctx) => {
                                    const n = serie[ctx.dataIndex].nombre;
                                    return `${n} vente${n > 1 ? 's' : ''}`;
                                },
                            },
                        },
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { callback: (v) => nombre.format(v) } },
                        x: { grid: { display: false } },
                    },
                },
            });
        },

        destroy() { this.chart?.destroy(); },
    };
}
