const REFRESH_MS = 30_000;

/** Dashboard super admin: ganti periode dan auto refresh lewat JSON, tanpa reload halaman. */
export default ({ data, url }) => {
    let drawChart = () => {};
    let latestRequest = 0;

    return {
        data,
        period: data.period.key,
        from: data.period.from,
        to: data.period.to,
        loading: false,
        error: '',

        async init() {
            const timer = setInterval(() => document.hidden || this.refresh(), REFRESH_MS);
            const onVisible = () => document.hidden || this.refresh();
            document.addEventListener('visibilitychange', onVisible);
            this.destroy = () => {
                clearInterval(timer);
                document.removeEventListener('visibilitychange', onVisible);
            };

            const { createRevenueChart } = await import('./chart');
            drawChart = createRevenueChart(this.$refs.chart);
            drawChart(this.data.chart.days);
        },

        get maxQty() {
            return Math.max(1, ...this.data.products.map((product) => product.qty));
        },

        /** Periode yang sedang ditampilkan, bukan chip custom yang belum diterapkan. */
        query() {
            const { key, from, to } = this.data.period;

            return key === 'custom' ? { period: key, from, to } : { period: key };
        },

        choose(key) {
            this.period = key;
            this.error = '';

            if (key !== 'custom') {
                this.load({ period: key });
            }
        },

        applyCustom() {
            this.load({ period: 'custom', from: this.from, to: this.to });
        },

        refresh() {
            return this.load(this.query(), true);
        },

        async load(query, background = false) {
            const request = ++latestRequest;
            const params = new URLSearchParams(query);
            this.loading = !background;

            try {
                const response = await fetch(`${url}?${params}`, { headers: { Accept: 'application/json' } });

                if (request !== latestRequest) return;
                if ([401, 403, 419].includes(response.status)) return window.location.reload();

                const body = await response.json();

                if (response.status === 422) {
                    this.error = Object.values(body.errors)[0][0];
                    return;
                }
                if (!response.ok) throw new Error(response.statusText);

                this.data = body;
                this.error = '';
                drawChart(body.chart.days);

                if (!background) {
                    window.history.replaceState(null, '', `?${params}`);
                }
            } catch {
                if (request === latestRequest) {
                    this.error = `Belum bisa memuat data terbaru. Angka di bawah dari pukul ${this.data.updated_at}.`;
                }
            } finally {
                if (request === latestRequest) this.loading = false;
            }
        },
    };
};
