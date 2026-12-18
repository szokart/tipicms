<?php

$builderState = class_exists('ContentBuilder', false)
    ? ContentBuilder::getEditorState('page', (int) ($data['id'] ?? 0), (string) ($data['tresc'] ?? ''))
    : ['mode' => 'wysiwyg', 'document' => ['schema_version' => 1, 'rows' => []]];
if (trim((string) ($data['tresc'] ?? '')) === ''
    && !empty($builderState['draft_restored'])
    && ($builderState['mode'] ?? '') === 'wysiwyg') {
    $rows = $builderState['document']['rows'] ?? null;
    $block = is_array($rows) ? ($rows[0]['columns'][0]['blocks'][0] ?? null) : null;
    if (is_array($block) && ($block['type'] ?? '') === 'text' && is_string($block['content'] ?? null)) {
        $data['tresc'] = $block['content'];
    }
}
$builderEntityType = 'page';
$builderEntityId = (int) ($data['id'] ?? 0);
include __DIR__ . '/../contentbuilder/editor.php';

echo '<div data-builder-wysiwyg>';
echo xform::addField(array(
'label'=>'Zawartość Strony',  
'name'=>'tresc',
'value'=>$data['tresc'], 
'typ'=>'editors', 
'plus'=>'rows="10" cols="80" '
));
echo '</div>';
