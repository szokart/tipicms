<?php

class {{Class}}
{
    /** @return list<array<string, mixed>> */
    public function published(): array
    {
        return Db::fetchAll(Db::select('{{name}}', ['status' => 1], '*', 'id DESC'));
    }
}
