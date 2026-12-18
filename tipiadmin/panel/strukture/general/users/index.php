<section class="content-header">
  <h1>Użytkownicy</h1>
</section>
<section class="content">
 <div class="box">
            <div class="box-header">
              <h2 class="box-title">Użytkownicy</h2>
            </div>
    
            <!-- /.box-header -->
            <div class="box-body table-responsive">
              <table id="tabeladanych" class="table table-bordered table-striped dataTable">
                <?php echo Xform::tabCaption('Lista użytkowników'); ?>
                <thead>
                 <?php
                $naglowki = array('Id', 'Nazwa', 'E-mail', 'Dostęp', 'Edytuj', 'Usuń');
				echo Xform::tabHead($naglowki, 'Id', 'asc');
				?>
                </thead>
                <tbody>
                <?php echo $users->getRoot(); ?>
                </tbody>
                <tfoot>
                <?php echo Xform::tabHead($naglowki, 'Id', 'asc'); ?>
                </tfoot>
              </table>
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->
</section>
