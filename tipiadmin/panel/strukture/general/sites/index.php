<section class="content-header">
  <h1>Strony</h1>
</section>
<section class="content">
 <div class="box">
            <div class="box-header">
              <h2 class="box-title">Strony</h2>
            </div>
    
            <!-- /.box-header -->
            <div class="box-body table-responsive">
              <table id="tree" class="table table-bordered table-striped dataTable">
                <?php echo Xform::tabCaption('Lista stron'); ?>
                <thead>
                 <?php
				$naglowki = array('Id', 'Nazwa', 'Typ', 'Sortowanie', 'Edytuj', 'Usuń');
				echo Xform::tabHead($naglowki, 'Sortowanie', 'asc');
				?>
                </thead>
                <tbody>
                <?php echo $sites->getRoot(); ?>
                </tbody>
                <tfoot>
                <?php echo Xform::tabHead($naglowki, 'Sortowanie', 'asc'); ?>
                </tfoot>
              </table>
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->
</section>
