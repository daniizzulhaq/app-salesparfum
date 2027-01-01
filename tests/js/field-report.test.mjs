import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import fieldReport from '../../resources/js/field-report.js';

const payload = () => JSON.parse(readFileSync(new URL('../Fixtures/doni-stock.json', import.meta.url), 'utf8'));
const prices = { R8: { price: 7000, cash_price: 5000 }, SP20: { price: 12000, cash_price: 10000 }, SP30: { price: 20000, cash_price: 15000 } };
const form = (data, options = {}) => fieldReport({ payload: data, prices, bottleCredit: 2000, blankVisit: { store_name: '', note_no: '', visit_type: 'existing', lines: Object.fromEntries(Object.keys(prices).map(code => [code, { store_qty: 0, sold: 0, drop: 0, [code === 'R8' ? 'bonus' : 'refill']: 0 }])) }, maxVisits: 30, ...options });

test('sisa stok Doni pada formulir cocok dengan setiap baris manual', () => {
    const state = form(payload());
    const expected = [[150, 56, 24], [150, 53, 24], [143, 50, 24], [143, 50, 20], [139, 45, 20], [139, 42, 20], [139, 38, 20], [126, 38, 20], [126, 31, 20], [101, 31, 11], [76, 31, 2]];
    assert.deepEqual(state.summary.visits.map(visit => Object.values(visit.lines).map(line => line.sales_stock)), expected);
    assert.deepEqual(Object.values(state.summary.types).map(row => row.remaining), [76, 31, 2]);
    assert.equal(state.summary.omzet, 596000);
    assert.equal(state.summary.settlement, 588000);
    assert.equal(state.summary.visits[9].value, 0);
    assert.equal(state.invalidStock, false);
});

test('pilihan toko baru mengosongkan titipan sebelumnya dan laku sambil mempertahankan drop', () => {
    const state = form(payload());
    const visit = state.payload.visits[2];
    visit.visit_type = 'new';
    state.setVisitType(visit);
    assert.equal(visit.lines.R8.store_qty, 0);
    assert.equal(visit.lines.R8.sold, 0);
    assert.equal(visit.lines.R8.drop, 24);
    assert.equal(state.summary.visits[2].value, 0);
});

test('tambah dan hapus kunjungan memperbarui sisa bawaan tanpa mengubah kunjungan lain', () => {
    const state = form(payload());
    state.$nextTick = () => {};
    state.addVisit('new');
    const visit = state.payload.visits.at(-1);
    assert.equal(visit.visit_type, 'new');
    visit.store_name = 'Toko berikutnya';
    visit.lines.R8.drop = 6;
    assert.equal(state.summary.types.R8.remaining, 70);
    state.removeVisit(11);
    assert.equal(state.summary.types.R8.remaining, 76);
    assert.equal(state.payload.visits[0].lines.R8.drop, 0);
});

test('mendeteksi stok negatif di tengah perjalanan walaupun stok akhirnya positif', () => {
    const data = payload();
    data.stocks.R8.initial = 1;
    data.visits = [data.visits[9], data.visits[0]];
    data.visits[1].lines.R8 = { store_qty: 50, sold: 0, drop: 0, bonus: 0 };
    const state = form(data);
    assert.equal(state.summary.types.R8.remaining, 26);
    assert.equal(state.invalidStock, true);
});

test('laporan lama tanpa jenis kunjungan tetap dapat dilanjutkan', () => {
    const data = payload();
    for (const visit of data.visits) delete visit.visit_type;
    const state = form(data);
    state.init();
    assert.equal(state.payload.visits[0].visit_type, 'existing');
    assert.deepEqual(Object.values(state.summary.types).map(row => row.remaining), [76, 31, 2]);
});

test('harga titip per toko memperbarui omzet tanpa mengubah stok', () => {
    const state = form(payload());
    state.init();
    state.payload.visits[2].lines.R8.unit_price = 8000;
    assert.equal(state.summary.omzet, 603000);
    assert.equal(state.summary.settlement, 595000);
    assert.deepEqual(Object.values(state.summary.types).map(row => row.remaining), [76, 31, 2]);
});

test('botol kosong refill terkumpul berdasarkan urutan kunjungan', () => {
    const state = form(payload());
    assert.equal(state.summary.visits[4].lines.SP20.empty_stock, 3);
    assert.equal(state.summary.visits[5].lines.SP20.empty_stock, 4);
    assert.equal(state.summary.visits[10].lines.SP20.empty_stock, 4);
    assert.equal(state.summary.visits[10].lines.R8.empty_stock, 0);
    assert.equal(state.summary.types.SP20.remaining, 31);
});

test('pencarian kode nota mengisi nama dan alamat dari server', async t => {
    const original = globalThis.fetch;
    t.after(() => { globalThis.fetch = original; });
    globalThis.fetch = async url => {
        assert.equal(url, '/sales/data-toko?note_no=0012');
        return { ok: true, json: async () => ({ store: { id: 12, note_no: '0012', name: 'OZORA CELL', address: 'Jl. Ngijo', city: 'Malang' } }) };
    };
    const state = form(payload(), { storeLookupUrl: '/sales/data-toko' });
    const visit = state.payload.visits[0];
    visit.note_no = '0012';
    await state.lookupStore(visit);
    assert.equal(visit.store_name, 'OZORA CELL');
    assert.equal(visit.store_location.city, 'Malang');
    assert.equal(visit.store_id, 12);
    state.useUnknownStore(visit);
    assert.equal(visit.note_no, '00');
    assert.equal(visit.store_id, null);
});

test('jawaban pencarian lama tidak menimpa kode nota yang sudah diganti', async t => {
    const original = globalThis.fetch;
    t.after(() => { globalThis.fetch = original; });
    let respond;
    globalThis.fetch = () => new Promise(resolve => { respond = resolve; });
    const state = form(payload(), { storeLookupUrl: '/sales/data-toko' });
    const visit = state.payload.visits[0];
    visit.note_no = '48';
    const request = state.lookupStore(visit);
    visit.note_no = '00';
    visit.store_name = 'TOKO BARU';
    respond({ ok: true, json: async () => ({ store: { id: 1, name: 'TOKO LAMA' } }) });
    await request;
    assert.equal(visit.store_name, 'TOKO BARU');
});

test('satu kolom mencari nama lalu memilih kode nama dan semua stok', async t => {
    const original = globalThis.fetch;
    t.after(() => { globalThis.fetch = original; });
    const store = { id: 12, note_no: '0012', name: 'TOKO BERKAH', stock_known: true, stocks: { R8: 25, SP20: 9, SP30: 3 } };
    const state = form(payload(), { storeLookupUrl: '/sales/data-toko' });
    state.init();
    const visit = state.payload.visits[0];
    visit.store_query = 'BERKAH';
    globalThis.fetch = async url => {
        assert.equal(new URL(url, 'http://localhost').searchParams.get('q'), 'BERKAH');
        return { ok: true, json: async () => ({ store: null, stores: [store] }) };
    };
    await state.lookupStore(visit);
    assert.equal(visit.store_results.length, 1);
    state.moveStoreSuggestion(visit, 1);
    state.chooseStoreSuggestion(visit);
    assert.equal(visit.store_query, '0012 · TOKO BERKAH');
    assert.equal(visit.note_no, '0012');
    assert.equal(visit.store_name, 'TOKO BERKAH');
    assert.deepEqual(Object.values(visit.lines).map(line => line.store_qty), [25, 9, 3]);
    assert.equal(visit.open_results, false);
});

test('kode tepat langsung mengisi satu kolom dan stok tanpa mengubah jumlah laku', async t => {
    const original = globalThis.fetch;
    t.after(() => { globalThis.fetch = original; });
    const state = form(payload(), { storeLookupUrl: '/sales/data-toko' });
    state.init();
    const visit = state.payload.visits[2];
    visit.store_query = '0012';
    globalThis.fetch = async () => ({ ok: true, json: async () => ({ store: { id: 12, note_no: '0012', name: 'TOKO BERKAH', stock_known: true, stocks: { R8: 25, SP20: 9, SP30: 3 } } }) });
    await state.lookupStore(visit);
    assert.equal(visit.store_id, 12);
    assert.equal(visit.store_query, '0012 · TOKO BERKAH');
    assert.equal(visit.lines.R8.store_qty, 25);
    assert.equal(visit.lines.R8.sold, 7);
});

test('jawaban lama tidak mengisi toko kembali setelah sales memilih toko baru', async t => {
    const original = globalThis.fetch;
    t.after(() => { globalThis.fetch = original; });
    let respond;
    globalThis.fetch = () => new Promise(resolve => { respond = resolve; });
    const state = form(payload(), { storeLookupUrl: '/sales/data-toko' });
    state.init();
    const visit = state.payload.visits[0];
    visit.store_query = '0012';
    const request = state.lookupStore(visit);
    visit.visit_type = 'new';
    state.setVisitType(visit);
    visit.store_query = 'TOKO BARU';
    visit.store_name = 'TOKO BARU';
    respond({ ok: true, json: async () => ({ store: { id: 12, note_no: '0012', name: 'TOKO LAMA', stock_known: true, stocks: { R8: 99 } } }) });
    await request;
    assert.equal(visit.store_name, 'TOKO BARU');
    assert.equal(visit.note_no, '00');
    assert.equal(visit.lines.R8.store_qty, 0);
});

test('kunjungan ulang toko pada laporan yang sama memakai stok setelah kunjungan sebelumnya', () => {
    const state = form(payload());
    state.init();
    state.payload.visits[0].store_id = 12;
    state.payload.visits[0].lines.R8.drop = 10;
    state.payload.visits[0].lines.R8.bonus = 1;
    state.selectStore(state.payload.visits[2], { id: 12, note_no: '0012', name: 'TOKO BERKAH', stock_known: true, stocks: { R8: 25, SP20: 9, SP30: 3 } });
    assert.equal(state.payload.visits[2].lines.R8.store_qty, 11);
});
