<?php $staffShell = authz()->isStaff(); // staff keep the admin menu on pages shared with customers ?>
<!DOCTYPE html>
<html lang="en"<?= $staffShell ? ' class="kbm-admin"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
  
    <noscript>
    <style>
        body { display: none; } 
    </style>
    <meta http-equiv="refresh" content="0;url=<?php echo base_url('logout?reason=js_disabled'); ?>">
</noscript>


    <title><?= esc(company()->name); ?> | <?= esc($title); ?></title>
    <link rel="shortcut icon" href="<?= esc(company()->faviconUrl(), 'attr'); ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-5.3.3/css/bootstrap.min.css'); ?>">
     <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-icons-1.11.3/bootstrap-icons.min.css'); ?>">
      <link rel="stylesheet" href="<?= asset('assets/vendor/datatables-1.11.5/css/jquery.dataTables.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css'); ?>">
    <?php if ($staffShell) : ?>
    <link rel="stylesheet" href="<?= asset('assets/css/vendor/fontawesome-free/css/all.min.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/staff-shell.css'); ?>">
    <?php endif; ?>
    <!-- Brand colours: keep last so it wins -->
    <link rel="stylesheet" href="<?= asset('assets/css/brand.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/loader.css'); ?>">
    <?= $this->renderSection('styles'); ?>
</head>
<body<?= $staffShell ? ' class="staff-shell"' : ''; ?>>
    <?= $this->include($staffShell ? 'includes/staff_shell_top' : 'includes/header'); ?>

    <div id="main-content">
        <?= $this->renderSection('content'); ?>
    </div>

    <?= $this->include($staffShell ? 'includes/staff_shell_bottom' : 'includes/footer'); ?>

<?php if (! $staffShell) : ?>
<script>
   document.getElementById('currentYear').textContent = new Date().getFullYear();
</script>
<?php endif; ?>
  <script src="<?= asset('assets/vendor/jquery/jquery-3.6.0.min.js'); ?>"></script>
<script src="<?= asset('assets/vendor/bootstrap-5.3.3/js/bootstrap.bundle.min.js'); ?>"></script>
 
  <script src="<?= asset('assets/vendor/datatables-1.11.5/js/jquery.dataTables.min.js'); ?>"></script>

    <?php if ($staffShell) : ?><script src="<?= asset('assets/js/admin.js'); ?>"></script><?php endif; ?>
    <!-- Page loader for slow requests (KbmLoader) -->
    <script src="<?= asset('assets/js/loader.js'); ?>"></script>
    <!-- Page scripts: after the libraries above so they can use jQuery/Bootstrap -->
    <?= $this->renderSection('scripts'); ?>



    <script>
        $(document).ready(function() {
            $('#kbm').DataTable({
                "paging": true,
                "searching": true,
                "ordering": true,
                "info": true,
                "lengthChange": true,
                "pageLength": 10
            });
        });
    </script>


<?php if (! $staffShell) : ?>
<script>
    function showBlockedMessage() {
        alert('Action not allowed');
    }

    document.addEventListener('contextmenu', e => {
        e.preventDefault();
        showBlockedMessage();
    });
</script>
<?php endif; ?>



    <script>
        $(document).ready(function() {
            $('[data-toggle="modal"]').click(function() {
                var targetModal = $(this).data('target');
                $(targetModal).modal('show');
            });
        });
    </script>




<script>
document.addEventListener("DOMContentLoaded", function () {

    /* ======================================================
       JOB LIST LOADING LOGIC
    ====================================================== */

    const jobItems   = document.querySelectorAll(".job-item");
    const jobDetails = document.getElementById("jobDetails");

    let currentRequest = null;
    let isLoading = false;

    function loadJobDetails(jobSlug) {

        if (!jobSlug || isLoading) return;

        isLoading = true;
        jobDetails.innerHTML = '';

        if (currentRequest) {
            currentRequest.abort();
        }

        const controller = new AbortController();
        currentRequest = controller;

        const loadingSpinner = document.createElement("div");
        loadingSpinner.classList.add("spinner-border", "spinner-border-sm");
        loadingSpinner.setAttribute("role", "status");
        loadingSpinner.innerHTML = "<span class='visually-hidden'>Loading...</span>";
        jobDetails.appendChild(loadingSpinner);

        fetch("<?= base_url('/jobs/details') ?>/" + jobSlug, {
            signal: controller.signal
        })
        .then(response => {
            if (!response.ok) {
                throw new Error("Network response was not ok");
            }
            return response.json();
        })
        .then(data => {

            isLoading = false;
            loadingSpinner.remove();

            if (!data || !data.success) {
                jobDetails.innerHTML = "<p class='text-danger'>Error loading job details.</p>";
                return;
            }

            // Checked out or paid: pieces can't be changed or optimized again.
            const jobLocked = ['awaiting_payment', 'ordered', 'on_hold', 'rejected', 'confirmed'].includes(data.job.status);
            let projectList = `<ul class="list-group">`;

            if (Array.isArray(data.projects) && data.projects.length > 0) {
                data.projects.forEach(project => {
                    projectList += `
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            ${project.name}
                            <div>${jobLocked ? '' : `
                                <a href="<?= base_url('/projects/update') ?>/${project.slug}" 
                                   class="btn btn-sm btn-outline-primary">
                                    Update
                                </a>`}
                            </div>
                        </li>
                    `;
                });
            } else {
                projectList += `
                    <li class="list-group-item text-muted">
                        No Job Items Available.
                    </li>`;
            }

            projectList += `</ul>`;

            jobDetails.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="mb-3">${data.job.name} Job Items</h4>
                    <div>${jobLocked ? '<span class="text-muted"><i class="bi bi-lock"></i> Checked out</span>' : `
                        <a href="<?= base_url('projects/optimize') ?>/${jobSlug}" 
                           class="btn btn-success" data-loader="optimize">
                            <i class="bi bi-gear-wide-connected"></i> Optimize Job
                        </a>
                        <a href="<?= base_url('jobs/manage-projects') ?>/${jobSlug}" 
                           class="btn btn-primary">
                            <i class="bi bi-play-circle-fill"></i> Add Job Item
                        </a>`}
                    </div>
                </div>
                <hr>
                ${projectList}
            `;
        })
        .catch(error => {

            isLoading = false;

            if (error.name === 'AbortError') return;

            console.error("Fetch error:", error);
            jobDetails.innerHTML = "<p class='text-danger'>Error loading job details.</p>";
        });
    }

    jobItems.forEach(item => {
        item.addEventListener("click", function () {

            if (this.classList.contains("active")) return;

            const jobSlug = this.getAttribute("data-slug");
            if (!jobSlug) return;

            jobItems.forEach(job => job.classList.remove("active"));
            this.classList.add("active");

            loadJobDetails(jobSlug);
        });
    });

    if (jobItems.length > 0) {
        const lastJob = jobItems[jobItems.length - 1];
        const lastSlug = lastJob.getAttribute("data-slug");

        if (lastSlug) {
            lastJob.classList.add("active");
            loadJobDetails(lastSlug);
        }
    } else if (jobDetails) {
        jobDetails.innerHTML = "<p class='text-muted'>No job items available.</p>";
    }


    /* ======================================================
       LENGTH > WIDTH VALIDATION (BOOTSTRAP STYLE)
    ====================================================== */

    document.addEventListener('input', function (e) {

        if (
            e.target.classList.contains('length-input') ||
            e.target.classList.contains('width-input')
        ) {

            const row = e.target.closest('.project-row');
            if (!row) return;

            const lengthInput = row.querySelector('.length-input');
            const widthInput  = row.querySelector('.width-input');

            if (!lengthInput || !widthInput) return;

            let feedback = row.querySelector('.dimension-error');

            if (!feedback) {
                feedback = document.createElement('div');
                feedback.className = 'invalid-feedback dimension-error';
                widthInput.parentNode.appendChild(feedback);
            }

            const length = parseFloat(lengthInput.value);
            const width  = parseFloat(widthInput.value);

            if (!isNaN(length) && !isNaN(width) && width > length) {

                widthInput.classList.add('is-invalid');
                widthInput.setCustomValidity("Width cannot be greater than Length");
                feedback.textContent = "Width cannot be greater than Length";

            } else {

                widthInput.classList.remove('is-invalid');
                widthInput.setCustomValidity("");
                feedback.textContent = "";
            }
        }
    });

});
</script>


<script src="<?= asset('assets/js/password-eye.js'); ?>"></script>
</body>
</html>
