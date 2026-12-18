 <div class="box">
	<div class="box-header">
		<h1 class="box-title">Galeria</h1>
		<div class="box-tools float-end">
			<a href="<?php echo $framework->getUrla('settings'); ?>" class="btn btn-sm btn-outline-secondary">
				<i class="fa fa-gears"></i> Ustawienia modułu
			</a>
		</div>
	</div>
    
	<!-- /.box-header -->
	<div class="box-body">
              <table id="tabeladanych" class="table table-bordered table-striped dataTable">
                <thead>
                 <?php
        $naglowki = array('Id', 'Nazwa', 'Zdjęcia', 'Edytuj', 'Usuń');
				echo Xform::tabHead($naglowki, 'Id', 'desc');
				?>
                </thead>
                <tbody>
                <?php echo $gallery->getRoot(); ?>
                </tbody>
                <tfoot>
                <?php echo Xform::tabHead($naglowki, 'Id', 'desc'); ?>
                </tfoot>
              </table>
	</div>
	<!-- /.box-body -->
</div>
<!-- /.box -->
