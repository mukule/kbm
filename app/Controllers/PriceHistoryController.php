<?php

namespace App\Controllers;

use App\Libraries\PriceHistory;

/** Material > Price history: every price change, or one item's: price-history/{sheet|edging}/{id}. */
class PriceHistoryController extends BaseController
{
    public function index(?string $type = null, ?int $id = null)
    {
        $item = null;
        if ($type !== null) {
            $item = db_connect()->table(PriceHistory::TABLES[$type])->select('name')->where('id', $id)->get()->getRowArray();
            if (! $item) {
                return redirect()->to('/price-history')->with('error', 'That item no longer exists.');
            }
        }

        return view('material/price_history', [
            'title'    => 'Price history',
            'itemName' => $item['name'] ?? null,
            'changes'  => (new PriceHistory())->changes($type, $id),
        ]);
    }
}
