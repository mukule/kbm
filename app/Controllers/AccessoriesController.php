<?php

namespace App\Controllers;

use App\Libraries\JobAccessories;
use App\Libraries\PriceHistory;
use App\Libraries\StockRoom;
use App\Models\AccessoryModel;
use App\Models\JobModel;

/** Material > Accessories (materials.manage), and choosing accessories for a job (its customer or salesperson). */
class AccessoriesController extends BaseController
{
    private AccessoryModel $accessories;

    public function __construct()
    {
        $this->accessories = new AccessoryModel();
    }

    public function index()
    {
        return view('material/accessories', [
            'title' => 'Accessories',
            'items' => $this->accessories->orderBy('category')->orderBy('name')->findAll(),
        ]);
    }

    public function create()
    {
        return $this->form(null);
    }

    public function edit(int $id)
    {
        $item = $this->accessories->find($id);

        return $item ? $this->form($item) : redirect()->to('/accessories')->with('error', 'Accessory not found.');
    }

    /** GET the form; POST saves. Stock is entered once here, then changed under Stock. */
    private function form(?array $item)
    {
        if ($this->request->getMethod() !== 'POST') {
            return view('material/accessory_form', [
                'title'      => $item ? 'Edit accessory' : 'Add accessory',
                'item'       => $item,
                'categories' => array_unique(array_merge(
                    array_column($this->accessories->select('category')->distinct()->orderBy('category')->findAll(), 'category'),
                    AccessoryModel::CATEGORIES
                )),
            ]);
        }

        $rules = [
            'name'          => [
                'label'  => 'Name',
                'rules'  => 'required|min_length[3]|max_length[255]|is_unique[accessories.name,id,' . (int) ($item['id'] ?? 0) . ']',
                'errors' => ['is_unique' => 'There is already an accessory with this name.'],
            ],
            'category'      => ['label' => 'Category', 'rules' => 'required|max_length[60]'],
            'unit'          => ['label' => 'Sold per', 'rules' => 'required|in_list[' . implode(',', AccessoryModel::UNITS) . ']'],
            'selling_price' => ['label' => 'Price', 'rules' => 'required|decimal|greater_than_equal_to[0.01]|less_than[10000000]'],
            'discount'      => ['label' => 'Discount', 'rules' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than[100]'],
        ];
        if (! $item) {
            $rules['stock'] = ['label' => 'Opening stock', 'rules' => 'permit_empty|is_natural|less_than_equal_to[100000]'];
        }
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('validation', $this->validator);
        }

        $data = [
            'name'          => trim((string) $this->request->getPost('name')),
            'category'      => trim((string) $this->request->getPost('category')),
            'unit'          => $this->request->getPost('unit'),
            'selling_price' => round((float) $this->request->getPost('selling_price'), 2),
            'discount'      => round((float) $this->request->getPost('discount'), 2),
            'active'        => $this->request->getPost('active') === '1' ? 1 : 0,
        ];
        $userId = (int) session()->get('user_id');
        if (! $item) {
            $data['stock'] = (int) $this->request->getPost('stock');
        }
        $saved = (new PriceHistory())->track('accessory', $item ? (int) $item['id'] : null, $userId, function () use ($item, $data, $userId) {
            if ($item) {
                return $this->accessories->update($item['id'], $data);
            }
            $id = $this->accessories->insert($data);
            if ($id) {
                (new StockRoom())->logOpening('accessory', (int) $id, $data['stock'], $userId);
            }

            return $id;
        });

        return $saved
            ? redirect()->to('/accessories')->with('success', $data['name'] . ' saved.')
            : redirect()->back()->withInput()->with('error', 'Could not save the accessory. Nothing was changed; please try again.');
    }

    public function delete(int $id)
    {
        if (db_connect()->table('job_accessories')->where('accessory_id', $id)->countAllResults() > 0) {
            return redirect()->to('/accessories')->with('error', 'This accessory is on customer jobs, so it cannot be deleted. Edit it and untick "On sale" to stop selling it.');
        }
        $this->accessories->delete($id);

        return redirect()->to('/accessories')->with('success', 'Accessory deleted.');
    }

    /** jobs/accessories/{slug}: choose accessories for a job that is not checked out yet. */
    public function job(string $slug)
    {
        $job = (new JobModel())->findAccessibleBySlug($slug);
        if (! $job || ! authz()->actsFor((int) $job['created_by'])) {
            return redirect()->to('/jobs')->with('error', 'Job not found.');
        }
        $orderUrl = '/projects/cutting_list/' . $job['slug'];
        $jobUrl   = '/jobs/manage-projects/' . $job['slug'];
        if (JobModel::isLocked($job)) {
            return redirect()->to($orderUrl)->with('error', 'This job has been checked out, so its accessories can no longer be changed.');
        }

        $accessories = new JobAccessories();
        if ($this->request->getMethod() === 'POST') {
            $result = $accessories->save((int) $job['id'], (array) $this->request->getPost('qty'));
            if (! $result['ok']) {
                return redirect()->to('/jobs/accessories/' . $job['slug'])->withInput()->with('error', $result['error']);
            }
            // On to the order when there is one to see: a cutting plan, or accessories only.
            $hasPieces = db_connect()->table('projects')->where('job_id', $job['id'])->countAllResults() > 0;
            $ready     = $job['status'] === 'optimized' || (! $hasPieces && $accessories->lines((int) $job['id']) !== []);

            return redirect()->to($ready ? $orderUrl : $jobUrl)->with('success', 'Accessories saved.');
        }

        return view('jobs/accessories', [
            'title'   => 'Accessories: ' . $job['name'],
            'job'     => $job,
            'items'   => $accessories->choices((int) $job['id']),
            'backUrl' => $job['status'] === 'optimized' ? $orderUrl : $jobUrl,
        ]);
    }
}
