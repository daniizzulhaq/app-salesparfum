<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\Request;

class StoreLookupController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['note_no' => ['required', 'string', 'max:80']]);
        $code = mb_strtoupper(trim($data['note_no']));
        $store = $code === '00' ? null : Store::query()->where('is_active', true)->where('note_no', $code)->first();

        return response()->json(['store' => $store?->only(['id', 'note_no', 'name', 'address', 'village', 'district', 'city'])])->header('Cache-Control', 'private, no-store');
    }
}
