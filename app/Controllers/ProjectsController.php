<?php

namespace App\Controllers;

use App\Models\BillingAddressModel;
use App\Models\JobModel;

/** Billing details. Pieces are added and changed only in the job editor (JobController::saveProjectsToJob). */
class ProjectsController extends BaseController
{
    protected $jobModel;
    protected $billingAddressModel;

    public function __construct()
    {
        $this->jobModel = new JobModel();
        $this->billingAddressModel = new BillingAddressModel();
    }

public function update_address()
{
    $userId = session()->get('user_id');
    if (!$userId) {
        return redirect()->back()->with('error', 'User not logged in.');
    }

    // The signed-in user's own address, or, when sales send it from a client's job, that
    // client's. Any billing_id sent with the form is ignored.
    $jobSlug = (string) $this->request->getPost('job_slug');
    if ($jobSlug !== '') {
        $job = $this->jobModel->findAccessibleBySlug($jobSlug);
        if (! $job || ! authz()->actsFor((int) $job['created_by'])) {
            return redirect()->to('/jobs')->with('error', 'Job not found.');
        }
        $userId = (int) $job['created_by'];
    }
    $existing = $this->billingAddressModel->where('user_id', $userId)->first();

    if (! $this->validate([
        'customer_name'    => 'required|max_length[255]',
        'phone'            => 'required|max_length[50]|regex_match[/^[0-9+() \-]+$/]',
        'email'            => 'required|valid_email|max_length[255]',
        'postal_address'   => 'required|max_length[255]',
        'physical_address' => 'required|max_length[255]',
    ])) {
        return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
    }

    $data = [
        'user_id'         => $userId,
        'customer_name'   => $this->request->getPost('customer_name'),
        'phone'           => $this->request->getPost('phone'),
        'email'           => $this->request->getPost('email'),
        'postal_address'  => $this->request->getPost('postal_address'),
        'physical_address'=> $this->request->getPost('physical_address'),
    ];

    // Validate required fields
    if (
        empty($data['customer_name']) ||
        empty($data['phone']) ||
        empty($data['email']) ||
        empty($data['postal_address']) ||
        empty($data['physical_address'])
    ) {
        return redirect()->back()->with('error', 'Please fill in all required fields.');
    }

    if ($existing) {
        $this->billingAddressModel->update($existing['id'], $data);
    } else {
        $this->billingAddressModel->insert($data);
    }

    // Invoices with nothing paid yet take the corrected details; once a payment is made
    // an invoice keeps the details it was issued with.
    $db = \Config\Database::connect();
    $db->table('invoices')
        ->whereIn('job_id', static fn ($q) => $q->select('id')->from('jobs')->where('created_by', $userId))
        ->where('status !=', 'cancelled')
        ->groupStart()
            ->groupStart()->where('status', 'unpaid')->where('amount_paid <=', 0)->groupEnd()
            // An older invoice issued without billing details gets them, paid or not.
            ->orGroupStart()->where('bill_name', null)->orWhere('bill_name', '')->groupEnd()
        ->groupEnd()
        ->update(\App\Models\InvoiceModel::billingSnapshot($data) + ['updated_at' => date('Y-m-d H:i:s')]);

    return redirect()->back()->with('success', 'Billing details saved.');
}
}
