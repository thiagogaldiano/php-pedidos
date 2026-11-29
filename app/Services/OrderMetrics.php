<?php

declare(strict_types=1);

namespace App\Services;

class OrderMetrics
{
    public function count(string $result, bool $increment = false): int
    {
        // O servidor da demo usa um processo. Os contadores duram até o pod reiniciar.
        $file = storage_path('framework/pedidos-'.$result);
        $count = is_file($file) ? (int) file_get_contents($file) : 0;
        if ($increment) {
            file_put_contents($file, (string) ++$count);
        }

        return $count;
    }
}
