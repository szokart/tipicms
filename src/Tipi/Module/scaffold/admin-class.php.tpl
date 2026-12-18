<?php

class {{Class}} extends Core
{
    /** Zapisujemy tylko jawnie wymienione pola - nigdy całe $_POST. */
    public function Save(int $id = 0): void
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            tipi::setMsg('Podaj nazwę', 0);
            framework::Redirect('new');
            return;
        }

        $this->Saving([
            'id' => (int) ($_POST['id'] ?? 0),
            'name' => mb_substr($name, 0, 255),
            'status' => empty($_POST['status']) ? 0 : 1,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return Db::fetchAll(Db::select('{{name}}', null, '*', 'id DESC'));
    }
}
