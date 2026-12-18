<?php

declare(strict_types=1);

// Zaślepka modelu wpisów dla testu kontrolera. Ładowana tylko w osobnym procesie.

class Posts
{
    public static int $postId = 0;

    public function saveComment(): void
    {
    }

    /** @return array<string, int|string> */
    public function getPosts(): array
    {
        return self::$postId === 0
            ? ['id' => 0]
            : ['id' => self::$postId, 'nazwa' => 'Wpis', 'tytul_meta' => 'Wpis', 'slowa_meta' => 'w', 'opis_meta' => 'o'];
    }
}
