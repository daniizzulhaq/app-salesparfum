<?php

namespace App\Http\Controllers;

use App\Services\StoreWorkbookExcel;
use App\Services\StoreWorkbookImport;
use Illuminate\Http\Request;

class StoreWorkbookController extends Controller
{
    public function excel(Request $request, StoreWorkbookExcel $excel)
    {
        $data = $request->validate(['year' => ['nullable', 'integer', 'between:2000,2100']]);
        $year = (int) ($data['year'] ?? today()->year);
        $path = $excel->save($year, $request->user()->isSuperAdmin() ? null : $request->user()->id);

        return response()->download($path, 'DATA-TOKO-OMSET-'.$year.'.xlsx')->deleteFileAfterSend(true);
    }

    public function import(Request $request, StoreWorkbookImport $import)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xls,xlsx', 'max:20480'],
            'stock_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $result = $import->import($request->file('file')->getRealPath(), stockDate: $data['stock_date']);

        return redirect()->route('admin.stores.index')->with('toast', $result['created'].' toko ditambahkan, '.$result['updated'].' toko diperbarui. '.$result['imported'].' stok awal diimpor; '.$result['skipped'].' stok yang sudah ada dipertahankan.');
    }
}
