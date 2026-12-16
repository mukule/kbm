<?= $this->extend('layout'); ?>

<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= asset('assets/css/optimizations.css'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
// Board names for the filter, in the order the layouts appear.
$sheetNames = array_values(array_unique(array_column($layouts, 'sheet_name')));
?>
<div class="container-fluid p-2 p-md-3 mt-2 opt-page">

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
        <a href="<?= base_url('jobs'); ?>" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>

        <h2 class="mb-0 opt-title"><?= esc($title); ?></h2>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if (! \App\Models\JobModel::isLocked($job)) : ?>
                <a href="<?= base_url('jobs/manage-projects/' . $job['slug']); ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil-square"></i> Edit
                </a>
            <?php endif; ?>
            <div class="dropdown">
                <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" id="reportsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    Reports
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="reportsDropdown">
                    <li><a class="dropdown-item" href="<?= base_url('/jobs/cutting-list/' . $job['slug']); ?>" target="_blank">Cutting List</a></li>
                    <li><a class="dropdown-item" href="<?= base_url('/jobs/download-job-layout/' . $job['slug']); ?>" target="_blank">Job Layout</a></li>
                    <li><a class="dropdown-item" href="<?= base_url('/jobs/job-summery/' . $job['slug']); ?>" target="_blank">Job Summary</a></li>
                </ul>
            </div>
        </div>
    </div>

    <hr class="my-2">
    <?= $this->include('partials/messages'); ?>

    <div class="row g-3">
        <!-- Layouts first on phones, summary beside them on large screens -->
        <div class="col-12 col-lg-8 order-lg-2">
            <div class="bg-white p-2 p-md-3 rounded shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                    <h3 class="mb-0">Optimization Layouts</h3>
                    <a class="btn btn-primary btn-sm" href="<?= base_url('/projects/cutting_list/' . $job['slug']); ?>">Place Order</a>
                </div>

                <?php if (! empty($layouts)) : ?>
                <!-- Search: jump to a layout by number, board, panel size or ref -->
                <div class="layout-search mb-2" role="search">
                    <div class="row g-2">
                        <div class="col-12 col-sm-7">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="search" id="layout-q" class="form-control" autocomplete="off"
                                       placeholder="Layout no., size (600x400) or ref"
                                       aria-label="Search layouts" aria-controls="layout-results">
                            </div>
                        </div>
                        <div class="col-12 col-sm-5">
                            <select id="layout-board" class="form-select form-select-sm" aria-label="Filter layouts by board">
                                <option value="">All boards (<?= count($layouts); ?> layouts)</option>
                                <?php foreach ($sheetNames as $name) : ?>
                                    <option value="<?= esc($name, 'attr'); ?>"><?= esc($name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div id="layout-results-wrap" class="d-none mt-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted" id="layout-results-count" aria-live="polite"></span>
                            <button type="button" class="btn btn-link btn-sm p-0" id="layout-clear">Clear</button>
                        </div>
                        <div class="list-group layout-results" id="layout-results"></div>
                    </div>
                </div>

                <!-- Navigation: steps through the matches while a search is active -->
                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                    <button class="btn btn-outline-secondary btn-sm" id="prevSlide" type="button" aria-label="Previous layout">
                        <i class="bi bi-chevron-left"></i><span class="d-none d-sm-inline"> Previous</span>
                    </button>
                    <span class="small text-muted text-center" id="layout-position" aria-live="polite"></span>
                    <button class="btn btn-outline-secondary btn-sm" id="nextSlide" type="button" aria-label="Next layout">
                        <span class="d-none d-sm-inline">Next </span><i class="bi bi-chevron-right"></i>
                    </button>
                </div>

                <div id="optimizationCarousel" class="carousel slide" data-bs-interval="false" data-bs-touch="true">
                    <div class="carousel-inner">
                        <?php foreach ($layouts as $i => $layout) : ?>
                            <div class="carousel-item <?= $i === 0 ? 'active' : ''; ?>"
                                 data-number="<?= (int) $layout['number']; ?>"
                                 data-sheet="<?= esc($layout['sheet_name'], 'attr'); ?>"
                                 data-occurrences="<?= (int) $layout['occurrences']; ?>"
                                 data-panels="<?= (int) $layout['panels']; ?>"
                                 data-waste="<?= esc((string) $layout['waste_pct'], 'attr'); ?>"
                                 data-search="<?= esc($layout['search'], 'attr'); ?>">
                                <h5 class="text-center mb-1"><?= esc($layout['title']); ?></h5>
                                <p class="text-center text-muted small mb-2"><?= esc($layout['subtitle']); ?></p>
                                <div class="row g-2 align-items-start">
                                    <div class="col-12 col-md-8">
                                        <div class="layout-drawing"><?= $layout['svg']; /* built by LayoutSheet::svg(), all text escaped there */ ?></div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="table-responsive">
                                            <table class="table table-sm layout-parts mb-0">
                                                <thead><tr><th>Sym</th><th>Length</th><th>Width</th><th>Qty</th><th>Ref</th></tr></thead>
                                                <tbody>
                                                    <?php foreach ($layout['parts'] as $part) : ?>
                                                        <tr>
                                                            <td class="fw-bold text-primary"><?= esc($part['symbol']); ?></td>
                                                            <td><?= esc($part['length']); ?></td>
                                                            <td><?= esc($part['width']); ?></td>
                                                            <td><?= (int) $part['qty']; ?></td>
                                                            <td><?= esc($part['label']); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else : ?>
                    <p class="text-muted text-center my-4">No layouts yet. Optimize the job to see its cutting layouts.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-12 col-lg-4 order-lg-1">
            <div class="bg-white p-2 p-md-3 rounded shadow-sm mb-3">
                <h4>Optimization Summary</h4>
                <hr class="my-2">
                <dl class="opt-stats mb-2">
                    <div><dt>Total Boards</dt><dd><?= $totalBoardsUsed; ?></dd></div>
                    <div><dt>Total Pieces</dt><dd><?= $totalPieces; ?></dd></div>
                    <div><dt>Wastage</dt><dd><?= $overallWastage; ?> %</dd></div>
                </dl>
                <hr class="my-2">

                <h5 class="mt-2">Board Breakdown</h5>
                <ul class="list-group">
                    <?php foreach ($cuttingLists as $boardName => $data) : ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                            <span><?= esc($boardName); ?></span>
                            <span class="badge bg-primary rounded-pill text-nowrap"><?= $data['numBoardsUsed']; ?> boards</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="accordion" id="cuttingListAccordion">
                <?php if (!empty($cuttingLists)) : ?>
                    <?php $counter = 0; ?>
                    <?php foreach ($cuttingLists as $boardName => $data) : ?>
                        <?php $counter++; ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="heading<?= $counter; ?>">
                                <button class="accordion-button <?= $counter !== 1 ? 'collapsed' : ''; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $counter; ?>" aria-expanded="<?= $counter === 1 ? 'true' : 'false'; ?>" aria-controls="collapse<?= $counter; ?>">
                                    <?= esc($boardName); ?>
                                    <span class="ms-2 text-muted">(Wastage: <?= esc($data['percentageWastage']); ?>%)</span>
                                </button>
                            </h2>
                            <div id="collapse<?= $counter; ?>" class="accordion-collapse collapse <?= $counter === 1 ? 'show' : ''; ?>" aria-labelledby="heading<?= $counter; ?>" data-bs-parent="#cuttingListAccordion">
                                <div class="accordion-body p-2">
                                    <div class="table-responsive">
                                        <table class="table table-striped table-sm mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Cutting Size (L×W)</th>
                                                    <th>Qty</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($data['cuttingList'] as $item) : ?>
                                                    <tr>
                                                        <td><?= esc(\App\Libraries\LayoutSheet::num($item['length']) . ' × ' . \App\Libraries\LayoutSheet::num($item['width'])); ?></td>
                                                        <td><?= esc($item['quantity']); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p class="text-muted text-center">No cutting list available.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script src="<?= asset('assets/js/optimizations.js'); ?>"></script>
<?= $this->endSection(); ?>
