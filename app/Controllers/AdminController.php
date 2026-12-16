<?php

namespace App\Controllers;

use App\Libraries\OptiExport;
use App\Models\JobModel;
use App\Models\ProjectModel;

class AdminController extends BaseController
{
    /** Production may work only on orders staff have confirmed (their stock is taken). */
    public const PRODUCTION_STATUSES = ['confirmed'];


/**
 * Production ticks one piece cut / edged (POST projects/update-piece, permission production.update).
 * Saved straight away from the order page, so ticks are never lost when changing table page.
 *  - Only on an order staff have confirmed, and only that job's pieces.
 *  - "Edged" applies only to pieces that have edging.
 *  - Each tick records who and when; unticking clears them.
 * Replies with JSON: the new stamp, the job's progress and a fresh CSRF token.
 */
public function updatePiece()
{
    $jobId = (int) $this->request->getPost('job_id');
    $id    = (int) $this->request->getPost('project_id');
    $field = (string) $this->request->getPost('field');
    $on    = (string) $this->request->getPost('value') === '1';

    $reply = fn (int $status, array $body) => $this->response->setStatusCode($status)
        ->setJSON($body + ['csrf' => csrf_hash()]);

    if (! in_array($field, ['cut', 'edged'], true)) {
        return $reply(422, ['error' => 'Unknown field.']);
    }

    $job = $jobId ? (new JobModel())->find($jobId) : null;
    if (! $job) {
        return $reply(404, ['error' => 'Job not found.']);
    }
    if (! in_array($job['status'], self::PRODUCTION_STATUSES, true)) {
        return $reply(409, ['error' => 'This order has not been confirmed yet, so it cannot go into production.']);
    }

    $piece = (new ProjectModel())->where('job_id', $jobId)->where('id', $id)->first();
    if (! $piece) {
        log_message('warning', 'Production tick for job {job} on a piece of another job (user {user}).', ['job' => $jobId, 'user' => session()->get('user_id')]);
        return $reply(404, ['error' => 'That piece is not part of this job.']);
    }

    $hasEdge = false;
    foreach (['edging_length1', 'edging_length2', 'edging_width1', 'edging_width2'] as $f) {
        $hasEdge = $hasEdge || (int) ($piece[$f] ?? 0) > 0;
    }
    if ($field === 'edged' && ! $hasEdge) {
        return $reply(422, ['error' => 'This piece has no edging.']);
    }

    [$col, $atCol, $byCol] = $field === 'cut' ? ['complete', 'completed_at', 'completed_by'] : ['edged', 'edged_at', 'edged_by'];
    if ((bool) $piece[$col] !== $on) {
        db_connect()->table('projects')->where('id', $id)->update([
            $col   => $on ? 1 : 0,
            $atCol => $on ? date('Y-m-d H:i:s') : null,
            $byCol => $on ? ((int) session()->get('user_id') ?: null) : null,
        ]);
    }

    return $reply(200, [
        'ok'       => true,
        'stamp'    => $on ? trim((string) session()->get('username') . ' · ' . date('j M, H:i'), ' ·') : '',
        'progress' => get_job_progress($jobId),
    ]);
}

/** Staff confirm a paid order (POST admin/orders/{slug}/confirm, permission orders.confirm): takes its stock. */
public function confirmOrder($slug)
{
    $job = (new JobModel())->where('slug', (string) $slug)->first();
    if (! $job) {
        return redirect()->to('/home')->with('error', 'Order not found.');
    }
    $back   = '/admin/job_details/' . $job['slug'];
    $result = (new \App\Libraries\OrderReview())->confirm((int) $job['id'], (int) session()->get('user_id'));

    return $result['ok']
        ? redirect()->to($back)->with('success', 'Order confirmed. Everything it needs has been taken from stock.')
        : redirect()->to($back)->with('error', $result['error']);
}

/** Staff put a paid order on hold with a reason (POST admin/orders/{slug}/hold, permission orders.confirm). */
public function holdOrder($slug)
{
    $job = (new JobModel())->where('slug', (string) $slug)->first();
    if (! $job) {
        return redirect()->to('/home')->with('error', 'Order not found.');
    }
    $back   = '/admin/job_details/' . $job['slug'];
    $result = (new \App\Libraries\OrderReview())->hold((int) $job['id'], (int) session()->get('user_id'), (string) $this->request->getPost('reason'));

    return $result['ok']
        ? redirect()->to($back)->with('success', 'Order put on hold. No stock was taken; confirm it when it is ready to go ahead.')
        : redirect()->to($back)->withInput()->with('error', $result['error']);
}

/** Staff reject a paid order with a reason (POST admin/orders/{slug}/reject, permission orders.confirm). */
public function rejectOrder($slug)
{
    $job = (new JobModel())->where('slug', (string) $slug)->first();
    if (! $job) {
        return redirect()->to('/home')->with('error', 'Order not found.');
    }
    $back   = '/admin/job_details/' . $job['slug'];
    $result = (new \App\Libraries\OrderReview())->reject((int) $job['id'], (int) session()->get('user_id'), (string) $this->request->getPost('reason'));

    return $result['ok']
        ? redirect()->to($back)->with('success', 'Order rejected. No stock was taken. Finance can see it under rejected orders and arrange the refund.')
        : redirect()->to($back)->withInput()->with('error', $result['error']);
}

/** Staff undo a rejection (POST admin/orders/{slug}/reopen, permission orders.confirm). */
public function reopenOrder($slug)
{
    $job = (new JobModel())->where('slug', (string) $slug)->first();
    if (! $job) {
        return redirect()->to('/home')->with('error', 'Order not found.');
    }
    $result = (new \App\Libraries\OrderReview())->reopen((int) $job['id']);

    return redirect()->to('/admin/job_details/' . $job['slug'])
        ->with($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Order reopened. It is waiting for confirmation again.' : $result['error']);
}

/**
 * Opti Export: the parts list for the JAI OptiCut beam saw (GET admin/opti_export/{slug},
 * permission production.view), an .xls in the saw's import layout (OptiExport). Only for
 * confirmed orders, which are the ones production cuts.
 */
public function optiExport($slug)
{
    $job = (new JobModel())->where('slug', (string) $slug)->first();
    if (! $job) {
        return redirect()->to('/home')->with('error', 'Order not found.');
    }
    $back = '/admin/job_details/' . $job['slug'];
    if (! in_array($job['status'], self::PRODUCTION_STATUSES, true)) {
        return redirect()->to($back)->with('error', 'Opti Export is available once the order is confirmed.');
    }

    $rows = OptiExport::rows($job, OptiExport::customer($job));
    if ($rows === []) {
        return redirect()->to($back)->with('error', 'This order has no cutting plan to export.');
    }

    log_message('info', 'Opti Export for job {job} downloaded by user {user}', ['job' => $job['id'], 'user' => session()->get('user_id')]);

    return $this->response
        ->setHeader('Content-Type', 'application/vnd.ms-excel')
        ->setHeader('Content-Disposition', 'attachment; filename="' . OptiExport::fileName($job) . '.xls"')
        ->setHeader('Cache-Control', 'no-store')
        ->setBody(OptiExport::xls($rows));
}

}
