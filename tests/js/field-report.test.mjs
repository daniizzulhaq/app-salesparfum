import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import fieldReport from '../../resources/js/field-report.js';

const payload = () => JSON.parse(readFileSync(new URL('../Fixtures/doni-stock.json', import.meta.url), 'utf8'));
const prices = { R8: { price: 7000, cash_price: 5000 }, SP20: { price: 12000, cash_price: 10000 }, SP30: { price: 20000, cash_price: 15000 } };
const form = data => fieldReport({ payload: data, prices, bottleCredit: 2000, blankVisit: { store_name: '', note_no: '', visit_type: 'existing', lines: Object.fromEntries(Object.keys(prices).map(code => [code, { store_qty: 0, sold: 0, drop: 0, [code === 'R8' ? 'bonus' : 'refill']: 0 }])) }, maxVisits: 30 });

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
