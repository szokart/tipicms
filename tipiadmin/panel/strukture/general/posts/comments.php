 <div class="box">
            <div class="box-header">
              <h1 class="box-title">Komentarze</h1>
            </div>

            <!-- /.box-header -->
            <div class="box-body">
              <table id="tabeladanych" class="table table-bordered table-striped dataTable">
                <thead>
                 <?php
				$naglowki = array('Id', 'Autor', 'IP', 'Treść', 'Link', 'Edytuj', 'Usuń');
				echo Xform::tabHead($naglowki, 'Id', 'desc');
				?>
                </thead>
                <tbody>
                <?php echo $posts->getComments(); ?>
                </tbody>
                <tfoot>
                <?php echo Xform::tabHead($naglowki, 'Id', 'desc'); ?>
                </tfoot>
              </table>
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->
