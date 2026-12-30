const count = value => Number.parseInt(value, 10) || 0;
const lookupTimers = new WeakMap();

export default ({ payload, prices, bottleCredit, blankVisit, maxVisits, priceLimits = {}, storeLookupUrl = '' }) => ({
    payload,
    prices,
    bottleCredit,
    blankVisit,
    maxVisits,
    priceLimits,
    storeLookupUrl,
    init() {
        for (const visit of this.payload.visits) {
            visit.visit_type ??= 'existing';
            visit.store_name = (visit.store_name || '').toUpperCase();
            visit.store_id ??= null;
            visit.store_location ??= {};
            for (const [code, line] of Object.entries(visit.lines)) {
                line.unit_price ??= this.prices[code].price;
            }
        }
    },
    addVisit(visitType = 'existing') {
        if (this.payload.visits.length < this.maxVisits) {
            const visit = { ...JSON.parse(JSON.stringify(this.blankVisit)), visit_type: visitType, note_no: visitType === 'new' ? '00' : '', store_id: null, store_location: {} };
            for (const [code, line] of Object.entries(visit.lines)) line.unit_price = this.prices[code].price;
            this.payload.visits.push(visit);
            this.$nextTick(() => this.$root.querySelector('[data-visit]:last-child [data-store]')?.focus());
        }
    },
    removeVisit(index) {
        clearTimeout(lookupTimers.get(this.payload.visits[index]));
        this.payload.visits.splice(index, 1);
    },
    setVisitType(visit) {
        if (visit.visit_type === 'new') {
            visit.note_no = '00';
            visit.store_id = null;
            visit.store_location = {};
            visit.lookup_status = '';
            for (const line of Object.values(visit.lines)) {
                line.store_qty = 0;
                line.sold = 0;
            }
        }
    },
    scheduleStoreLookup(visit) {
        clearTimeout(lookupTimers.get(visit));
        if (visit.store_id) visit.store_name = '';
        visit.store_id = null;
        visit.store_location = {};
        visit.lookup_status = '';
        visit.note_no = (visit.note_no || '').toUpperCase();
        lookupTimers.set(visit, setTimeout(() => this.lookupStore(visit), 350));
    },
    async lookupStore(visit) {
        const note = (visit.note_no || '').trim().toUpperCase();
        visit.note_no = note;
        if (!note || note === '00' || !this.storeLookupUrl) return;
        visit.lookup_status = 'loading';
        try {
            const response = await fetch(`${this.storeLookupUrl}?${new URLSearchParams({ note_no: note })}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Lookup failed');
            const { store } = await response.json();
            if (visit.note_no !== note) return;
            visit.lookup_status = store ? 'found' : 'missing';
            visit.store_id = store?.id ?? null;
            visit.store_name = store?.name ?? '';
            visit.store_location = store ?? {};
        } catch {
            if (visit.note_no === note) visit.lookup_status = 'error';
        }
    },
    useUnknownStore(visit) {
        clearTimeout(lookupTimers.get(visit));
        visit.note_no = '00';
        visit.store_id = null;
        visit.store_location = {};
        visit.lookup_status = '';
    },
    get summary() {
        const types = {};
        const runningStock = Object.fromEntries(Object.entries(this.payload.stocks).map(([code, stock]) => [code, count(stock.initial)]));
        const runningEmpty = Object.fromEntries(Object.keys(this.prices).map(code => [code, 0]));
        const visits = this.payload.visits.map(visit => {
            let value = 0;
            const lines = {};
            for (const [code, type] of Object.entries(this.prices)) {
                const source = visit.lines[code];
                const line = { bonus: 0, refill: 0, unit_price: type.price, ...Object.fromEntries(Object.entries(source).map(([key, val]) => [key, count(val)])) };
                line[code === 'R8' ? 'refill' : 'bonus'] = 0;
                line.stock_in = line.store_qty - line.sold;
                line.stock_out = line.stock_in - line.drop - line.bonus;
                runningStock[code] += line.stock_out;
                line.sales_stock = runningStock[code];
                runningEmpty[code] += code === 'R8' ? 0 : line.refill;
                line.empty_stock = runningEmpty[code];
                line.omzet = line.sold * line.unit_price;
                value += line.omzet;
                lines[code] = line;
            }
            return { ...visit, lines, value };
        });
        for (const [code, type] of Object.entries(this.prices)) {
            const stock = Object.fromEntries(Object.entries(this.payload.stocks[code]).map(([key, val]) => [key, count(val)]));
            const sums = Object.fromEntries(['store_qty', 'sold', 'stock_in', 'drop', 'bonus', 'refill', 'stock_out'].map(key => [key, visits.reduce((sum, visit) => sum + visit.lines[code][key], 0)]));
            const total_stock = stock.initial + sums.stock_in;
            const end_stock = total_stock - sums.drop - sums.bonus - stock.cash_qty;
            const omzet = visits.reduce((total, visit) => total + visit.lines[code].omzet, 0);
            types[code] = { ...stock, ...sums, empty_return: code === 'R8' ? 0 : sums.refill, total_stock, end_stock, remaining: end_stock - stock.full_return, order_stock: end_stock - stock.full_return + stock.extra, omzet, cash_total: stock.cash_qty * type.cash_price };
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
