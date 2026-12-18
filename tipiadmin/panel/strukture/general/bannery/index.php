 <div class="box">
         <?php echo Xform::newHeader('bannery/new', 'Dodaj', 'Manager Banerów') ?> 
    
            <!-- /.box-header -->
            <div class="box-body">
              <table id="tabeladanych" class="table table-bordered table-striped dataTable">
                <thead>
                 <?php
				$naglowki = array('Id', 'Nazwa', 'Położenie', 'Status', 'Edytuj', 'Usuń');
				echo Xform::tabHead($naglowki, 'Id', 'desc');
				?>
                </thead>
                <tbody>
                <?php echo $bannery->getRoot(); ?>
                </tbody>
                <tfoot>
                <?php echo Xform::tabHead($naglowki, 'Id', 'desc'); ?>
                </tfoot>
              </table>
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->