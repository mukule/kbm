<!DOCTYPE html>
<html lang="en" class="kbm-admin">

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title><?= esc(company()->name); ?> | <?= esc($title); ?></title>
     <link rel="shortcut icon" href="<?= esc(company()->faviconUrl(), 'attr'); ?>" type="image/png">
<link rel="stylesheet" href="<?= asset('assets/css/vendor/fontawesome-free/css/all.min.css'); ?>">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

        <link rel="stylesheet" href="<?= asset('assets/css/dashboard.css'); ?>">
<link rel="stylesheet" href="<?= asset('assets/vendor/datatables-2.2.1/dataTables.dataTables.css'); ?>">
    <!-- Brand colours: keep last so it wins -->
    <link rel="stylesheet" href="<?= asset('assets/css/brand.css'); ?>">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-icons-1.11.3/bootstrap-icons.min.css'); ?>">
</head>

<body id="page-top">
    <div id="wrapper">

     <?= $this->include('includes/sidebar'); ?>
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">

                <?= $this->include('includes/admin_header'); ?>

                 <div class="container-fluid">
                <?= $this->renderSection('content'); ?>
                 </div>

            </div>
           
           
            <?= $this->include('includes/admin_footer'); ?>

        </div>
       

    </div>
   

  

   
    <script src="<?= asset('assets/css/vendor/jquery/jquery.min.js'); ?>"></script>
    
    <script src="<?= asset('assets/css/vendor/bootstrap/js/bootstrap.bundle.min.js'); ?>"></script>

    <script src="<?= asset('assets/css/vendor/jquery-easing/jquery.easing.min.js'); ?>"></script>

     <script src="<?= asset('assets/js/admin.js'); ?>"></script>
    <script>
        // Phones: start with the sidebar closed so the page and top bar get the full width (the menu button opens it).
        if (window.innerWidth < 768) {
            document.body.classList.add('sidebar-toggled');
            document.getElementById('accordionSidebar').classList.add('toggled');
        }
    </script>
    

 <script src="<?= asset('assets/vendor/datatables-2.2.1/dataTables.js'); ?>"></script>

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


   

<script src="<?= asset('assets/js/password-eye.js'); ?>"></script>
</body>

</html>