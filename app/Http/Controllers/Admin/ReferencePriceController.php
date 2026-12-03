<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commodity;
use App\Models\ReferencePrice;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CONTROLLER: the administrator encodes prices from outside the market's
 * stalls: DTI suggested retail prices, government price monitoring reports,
 * other public markets, grocery stores and other retailers.
 */
class ReferencePriceController extends Controller
{
    public function index(Request $request)
    {
        $query = ReferencePrice::with(['commodity', 'encoder'])->orderByDesc('price_date')->orderBy('commodity_id');

        if ($source = $request->query('source')) {
            $query->where('source_type', $source);
        }
        if ($commodityId = $request->query('commodity')) {
            $query->where('commodity_id', (int) $commodityId);
        }

        return view('admin.reference.index', [
            'prices' => $query->paginate(20)->withQueryString(),
            'commodities' => Commodity::active()->orderBy('name')->get(),
            'sources' => ReferencePrice::SOURCES,
            'filters' => $request->only(['source', 'commodity']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'commodity_id' => ['required', Rule::exists('commodities', 'id')],
            'source_type' => ['required', Rule::in(array_keys(ReferencePrice::SOURCES))],
            'source_name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'price_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], [
            'commodity_id' => 'commodity', 'source_type' => 'source', 'source_name' => 'source name', 'price_date' => 'date',
        ]);

        $data['price_date'] = \Illuminate\Support\Carbon::parse($data['price_date'])->toDateString();
        $data['encoded_by'] = $request->user()->id;
        ReferencePrice::create($data);

        return redirect()->route('admin.reference.index')->with('success', 'Reference price saved.');
    }

    public function destroy(ReferencePrice $reference)
    {
        $reference->delete();

        return back()->with('success', 'Reference price removed.');
    }
}
