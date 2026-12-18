 <div class="box">
            <div class="box-header">
              <h1 class="box-title">Bloki</h1>
            </div>
    
            <!-- /.box-header -->
            <div class="box-body">
              <table id="tabeladanych" class="table table-bordered table-striped dataTable">
                <thead>
                 <?php
				 
				$naglowki = array('Id', 'Nazwa', 'Typ', 'Przestrzeń', 'Sortowanie', 'Edytuj', 'Usuń');
				echo Xform::tabHead($naglowki, 'Sortowanie', 'desc');
				?>
                </thead>
                <tbody>
                <?php echo $blocks->getRoot(); ?>
                </tbody>
                <tfoot>
                <?php echo Xform::tabHead($naglowki, 'Sortowanie', 'desc'); ?>
                </tfoot>
              </table>
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->
