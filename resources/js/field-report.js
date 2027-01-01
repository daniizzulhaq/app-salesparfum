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
            visit.store_query = this.storeLabel(visit);
            visit.store_results = [];
            visit.open_results = false;
            visit.lookup_version = 0;
            visit.active_result = -1;
            for (const [code, line] of Object.entries(visit.lines)) {
                line.unit_price ??= this.prices[code].price;
            }
        }
    },
    addVisit(visitType = 'existing') {
        if (this.payload.visits.length < this.maxVisits) {
            const visit = { ...JSON.parse(JSON.stringify(this.blankVisit)), visit_type: visitType, note_no: visitType === 'new' ? '00' : '', store_id: null, store_location: {}, store_query: '', store_results: [], open_results: false, lookup_version: 0, active_result: -1 };
            for (const [code, line] of Object.entries(visit.lines)) line.unit_price = this.prices[code].price;
            this.payload.visits.push(visit);
            this.$nextTick(() => this.$root.querySelector('[data-visit]:last-child [data-store]')?.focus());
        }
    },
    removeVisit(index) {
        this.payload.visits[index].lookup_version = (this.payload.visits[index].lookup_version || 0) + 1;
        clearTimeout(lookupTimers.get(this.payload.visits[index]));
        this.payload.visits.splice(index, 1);
    },
    setVisitType(visit) {
        clearTimeout(lookupTimers.get(visit));
        visit.lookup_version = (visit.lookup_version || 0) + 1;
        visit.store_results = [];
        visit.open_results = false;
        if (visit.visit_type === 'new') {
            visit.note_no = '00';
            visit.store_id = null;
            visit.store_location = {};
            visit.lookup_status = '';
            visit.store_query = visit.store_name || '';
            for (const line of Object.values(visit.lines)) {
                line.store_qty = 0;
                line.sold = 0;
            }
        }
    },
    storeLabel(store) {
        return [store.note_no && store.note_no !== '00' ? store.note_no : '', store.store_name || store.name || ''].filter(Boolean).join(' · ');
    },
    editStoreQuery(visit, value) {
        clearTimeout(lookupTimers.get(visit));
        visit.lookup_version = (visit.lookup_version || 0) + 1;
        if (visit.store_id) {
            for (const line of Object.values(visit.lines)) {
                for (const key of ['store_qty', 'sold', 'drop', 'bonus', 'refill']) {
                    if (key in line) line[key] = 0;
                }
            }
        }
        visit.store_query = value.toUpperCase();
        visit.store_id = null;
        visit.store_name = visit.visit_type === 'new' ? visit.store_query.trim() : '';
        visit.note_no = visit.visit_type === 'new' ? '00' : '';
        visit.store_location = {};
        visit.store_results = [];
        visit.stock_known = false;
        visit.active_result = -1;
        visit.open_results = true;
        visit.lookup_status = '';
        if (visit.store_query.trim()) lookupTimers.set(visit, setTimeout(() => this.lookupStore(visit), 300));
    },
    scheduleStoreLookup(visit) {
        clearTimeout(lookupTimers.get(visit));
        visit.lookup_version = (visit.lookup_version || 0) + 1;
        if (visit.store_id) visit.store_name = '';
        visit.store_id = null;
        visit.store_location = {};
        visit.lookup_status = '';
        visit.note_no = (visit.note_no || '').toUpperCase();
        lookupTimers.set(visit, setTimeout(() => this.lookupStore(visit), 300));
    },
    async lookupStore(visit) {
        const combined = typeof visit.store_query === 'string';
        const query = (combined ? visit.store_query : visit.note_no || '').trim().toUpperCase();
        if (!combined) visit.note_no = query;
        if (!query || query === '00' || !this.storeLookupUrl) return;
        const version = visit.lookup_version || 0;
        const current = () => (visit.lookup_version || 0) === version
            && (combined ? visit.store_query : visit.note_no || '').trim().toUpperCase() === query;
        visit.lookup_status = 'loading';
        try {
            const params = combined ? { q: query, date: this.payload.date } : { note_no: query };
            const response = await fetch(`${this.storeLookupUrl}?${new URLSearchParams(params)}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Lookup failed');
            const { store, stores = store ? [store] : [] } = await response.json();
            if (!current()) return;
            visit.store_results = stores;
            visit.active_result = -1;
            visit.open_results = true;
            visit.lookup_status = stores.length ? 'found' : 'missing';
            if (store) this.selectStore(visit, store);
        } catch {
            if (current()) visit.lookup_status = 'error';
        }
    },
    selectStore(visit, store) {
        clearTimeout(lookupTimers.get(visit));
        visit.lookup_version = (visit.lookup_version || 0) + 1;
        visit.store_id = store.id;
        visit.note_no = store.note_no || '00';
        visit.store_name = store.name;
        visit.store_location = store;
        visit.store_query = this.storeLabel(store);
        visit.visit_type = 'existing';
        visit.lookup_status = 'found';
        visit.open_results = false;
        visit.store_results = [];
        visit.stock_known = !!store.stock_known;
        const previous = this.payload.visits.slice(0, this.payload.visits.indexOf(visit)).filter(item => item.store_id === store.id).at(-1);
        if (previous || store.stock_known) {
            for (const [code, line] of Object.entries(visit.lines)) {
                line.store_qty = previous ? count(previous.lines[code].drop) + count(previous.lines[code].bonus) : count(store.stocks?.[code]);
            }
            visit.stock_known = true;
        }
    },
    moveStoreSuggestion(visit, direction) {
        if (!visit.store_results?.length) return;
        visit.open_results = true;
        visit.active_result = (visit.active_result + direction + visit.store_results.length) % visit.store_results.length;
    },
    chooseStoreSuggestion(visit) {
        const store = visit.store_results?.[visit.active_result < 0 ? 0 : visit.active_result];
        if (store && visit.open_results) this.selectStore(visit, store);
    },
    useUnknownStore(visit) {
        clearTimeout(lookupTimers.get(visit));
        visit.lookup_version = (visit.lookup_version || 0) + 1;
        visit.note_no = '00';
        visit.store_id = null;
        visit.store_name = (visit.store_query || visit.store_name || '').trim().toUpperCase();
        visit.store_query = visit.store_name;
        visit.store_location = {};
        visit.lookup_status = '';
        visit.store_results = [];
        visit.open_results = false;
        visit.stock_known = false;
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
