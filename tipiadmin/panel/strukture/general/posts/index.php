<section class="content-header">
  <h1>Artykuły</h1>
</section>
<section class="content">
 <div class="box">
            <div class="box-header">
              <h2 class="box-title">Menadżer Artykułów</h2>
            </div>

            <!-- /.box-header -->
            <div class="box-body table-responsive">
              <table id="tabeladanych" class="table table-bordered table-striped dataTable" data-tipi-page-length="20">
                <?php echo Xform::tabCaption('Lista artykułów'); ?>
                <thead>
                 <?php
                $naglowki = array('Id', 'Nazwa', 'Status', 'Główny Dział', 'Dział', 'Data', 'Edytuj', 'Usuń');
                echo Xform::tabHead($naglowki, 'Id', 'desc');
                ?>
                </thead>
                <tbody>
                <?php echo $posts->getRoot(); ?>
                </tbody>
                <tfoot>
                <?php echo Xform::tabHead($naglowki, 'Id', 'desc'); ?>
                </tfoot>
              </table>
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->


          <?php

          $posts->getFixUrl();

           ?>
</section>
