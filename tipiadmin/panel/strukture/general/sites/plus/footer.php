<script>
document.addEventListener('DOMContentLoaded', function () {
    var table = document.querySelector('table#tree');
    if (!table || !table.tBodies.length) { return; }

    var rows = Array.prototype.slice.call(table.tBodies[0].rows);
    var rowsByParent = {};

    function getNodeId(row) {
        var own = Array.prototype.find.call(row.classList, function (name) {
            return name.indexOf('treegrid-') === 0 && name.indexOf('treegrid-parent-') !== 0;
        });

        return own ? own.substring(9) : null;
    }

    function getParentId(row) {
        var parent = Array.prototype.find.call(row.classList, function (name) {
            return name.indexOf('treegrid-parent-') === 0;
        });

        return parent ? parent.substring(16) : null;
    }

    rows.forEach(function (row) {
        var parentId = getParentId(row);
        if (!parentId) { return; }

        rowsByParent[parentId] = rowsByParent[parentId] || [];
        rowsByParent[parentId].push(row);
    });

    function setChildrenVisibility(row, isVisible) {
        var nodeId = getNodeId(row);
        var children = nodeId ? (rowsByParent[nodeId] || []) : [];

        children.forEach(function (child) {
            child.hidden = !isVisible;

            if (!isVisible) {
                setChildrenVisibility(child, false);
                return;
            }

            if (child.dataset.treeExpanded === 'true') {
                setChildrenVisibility(child, true);
            }
        });
    }

    rows.forEach(function (row) {
        var nodeId = getNodeId(row);
        var children = nodeId ? (rowsByParent[nodeId] || []) : [];
        var name = row.cells.length > 1 ? row.cells[1].querySelector('.sites-tree-name') : null;

        if (!children.length || !name) { return; }

        row.dataset.treeExpanded = 'true';

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'sites-tree-toggle';
        button.textContent = '-';
        button.setAttribute('aria-label', 'Zwin podstrony');
        button.addEventListener('click', function () {
            var isExpanded = row.dataset.treeExpanded === 'true';
            row.dataset.treeExpanded = isExpanded ? 'false' : 'true';
            setChildrenVisibility(row, !isExpanded);
            button.textContent = isExpanded ? '+' : '-';
            button.setAttribute('aria-label', isExpanded ? 'Rozwin podstrony' : 'Zwin podstrony');
        });

        name.prepend(button);
    });
});
</script>
