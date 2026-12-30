const count = value => Number.parseInt(value, 10) || 0;

export default ({ payload, prices, bottleCredit, blankVisit, maxVisits }) => ({
    payload,
    prices,
    bottleCredit,
    blankVisit,
    maxVisits,
    init() {
        for (const visit of this.payload.visits) {
            visit.visit_type ??= 'existing';
        }
    },
    addVisit(visitType = 'existing') {
        if (this.payload.visits.length < this.maxVisits) {
            this.payload.visits.push({ ...JSON.parse(JSON.stringify(this.blankVisit)), visit_type: visitType });
            this.$nextTick(() => this.$root.querySelector('[data-visit]:last-child [data-store]')?.focus());
        }
    },
    removeVisit(index) {
        this.payload.visits.splice(index, 1);
    },
    setVisitType(visit) {
        if (visit.visit_type === 'new') {
            for (const line of Object.values(visit.lines)) {
                line.store_qty = 0;
                line.sold = 0;
            }
        }
    },
    get summary() {
        const types = {};
        const runningStock = Object.fromEntries(Object.entries(this.payload.stocks).map(([code, stock]) => [code, count(stock.initial)]));
        const visits = this.payload.visits.map(visit => {
            let value = 0;
            const lines = {};
            for (const [code, type] of Object.entries(this.prices)) {
                const source = visit.lines[code];
                const line = { bonus: 0, refill: 0, ...Object.fromEntries(Object.entries(source).map(([key, val]) => [key, count(val)])) };
                line[code === 'R8' ? 'refill' : 'bonus'] = 0;
                line.stock_in = line.store_qty - line.sold;
                line.stock_out = line.stock_in - line.drop - line.bonus;
                runningStock[code] += line.stock_out;
                line.sales_stock = runningStock[code];
                value += line.sold * type.price;
                lines[code] = line;
            }
            return { ...visit, lines, value };
        });
        for (const [code, type] of Object.entries(this.prices)) {
            const stock = Object.fromEntries(Object.entries(this.payload.stocks[code]).map(([key, val]) => [key, count(val)]));
            const sums = Object.fromEntries(['store_qty', 'sold', 'stock_in', 'drop', 'bonus', 'refill', 'stock_out'].map(key => [key, visits.reduce((sum, visit) => sum + visit.lines[code][key], 0)]));
            const total_stock = stock.initial + sums.stock_in;
            const end_stock = total_stock - sums.drop - sums.bonus - stock.cash_qty;
            types[code] = { ...stock, ...sums, empty_return: code === 'R8' ? 0 : sums.refill, total_stock, end_stock, remaining: end_stock - stock.full_return, order_stock: end_stock - stock.full_return + stock.extra, omzet: sums.sold * type.price, cash_total: stock.cash_qty * type.cash_price };
        }
        const sum = key => Object.values(types).reduce((total, row) => total + row[key], 0);
        const omzet = sum('omzet'), cash = sum('cash_total'), bottle_credit = sum('empty_return') * this.bottleCredit;
        return { types, visits, omzet, cash, bottle_credit, settlement: omzet + cash - bottle_credit, bottles: sum('sold') + sum('cash_qty'), stores: visits.length };
    },
    get invalidStock() {
        const summary = this.summary;
        return Object.values(summary.types).some(row => row.remaining < 0)
            || summary.visits.some(visit => Object.values(visit.lines).some(line => line.sales_stock < 0));
    },
});
