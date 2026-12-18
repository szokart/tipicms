<?php

global $parameters;


$tabela = '
<link rel="stylesheet" href="'.framework::getFi('dataTables.bootstrap.css', 'plugins/datatables').'">
<style>
    #tree .sites-tree-cell {
        min-width: 260px;
    }

    #tree .sites-tree-name {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 26px;
    }

    #tree .sites-tree-name-root {
        font-weight: 600;
    }

    #tree .sites-tree-branch {
        color: #8a8f98;
        font-family: Consolas, "Courier New", monospace;
        font-size: 12px;
    }

    #tree .sites-tree-toggle {
        width: 22px;
        height: 22px;
        padding: 0;
        border: 1px solid #cfd4da;
        border-radius: 3px;
        background: #fff;
        color: #495057;
        line-height: 18px;
        text-align: center;
    }

    #tree .sites-tree-toggle:hover,
    #tree .sites-tree-toggle:focus {
        border-color: #8a8f98;
        color: #111827;
    }
</style>

';  


switch($parameters[1])
		{
		   case NULL:
			 echo $tabela;   
			  break;       
		   default:
			 echo $tabela; 
		}
