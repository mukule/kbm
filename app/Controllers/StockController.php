<?php

namespace App\Controllers;

use App\Libraries\StockRoom;

/** Stock pages: boards, edging, accessories and history (stock.view); receive / correct (stock.manage). */
class StockController extends BaseController
{
    public function boards()
    {
        return $this->listing('sheet', 'Board stock');
    }

    public function edging()
    {
        return $this->listing('edging', 'Edging stock');
    }

    public function accessories()
    {
        return $this->listing('accessory', 'Accessory stock');
    }

    private function listing(string $type, string $title)
    {
        return view('stock/index', [
            'title' => $title,
            'type'  => $type,
            'items' => (new StockRoom())->items($type),
        ]);
    }

    /** POST stock/{sheet|edging|accessory}/{id}: receive stock or correct the count. */
    public function update(string $type, int $id)
    {
        $result = (new StockRoom())->change(
            $type,
            $id,
            $this->postText('action'),
            $this->postText('quantity'),
            $this->postText('note'),
            $this->postText('seen'),
            (int) session()->get('user_id')
        );

        return redirect()->to(['edging' => '/stock/edging', 'accessory' => '/stock/accessories'][$type] ?? '/stock')
            ->with($result['ok'] ? 'success' : 'error', $result['message'] ?? $result['error']);
    }

    /** All movements, or one item's: stock/history/{sheet|edging|accessory}/{id}. */
    public function history(?string $type = null, ?int $id = null)
    {
        $item = null;
        if ($type !== null) {
            $item = db_connect()->table(StockRoom::TABLES[$type])->select('name')->where('id', $id)->get()->getRowArray();
            if (! $item) {
                return redirect()->to('/stock/history')->with('error', 'That item no longer exists.');
            }
        }

        return view('stock/history', [
            'title'     => 'Stock history',
            'itemName'  => $item['name'] ?? null,
            'movements' => (new StockRoom())->history($type, $id),
        ]);
    }

    private function postText(string $key): string
    {
        $value = $this->request->getPost($key);

        return is_string($value) ? $value : '';
    }
}
