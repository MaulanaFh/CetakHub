<?php

namespace Tests\Concurrency;

use RuntimeException;

final class RunDirectory
{
    public function __construct(private string $base) {}

    public function root(): string
    {
        $root = str_replace('\\', '/', realpath($this->base)).'/storage/framework/testing';

        return $this->verifyPath($root);
    }

    public function create(): string
    {
        $this->root();
        $id = 'innodb-'.bin2hex(random_bytes(12));
        $path = $this->root().'/'.$id;
        foreach ([$path, $path.'/environment', $path.'/app', $path.'/app/designs'] as $directory) {
            if (! mkdir($directory, 0700)) {
                throw new RuntimeException('Direktori privat pengujian gagal dibuat.');
            }
            $this->verifyPath($directory);
        }

        return $id;
    }

    public function path(string $id): string
    {
        if (! preg_match('/\Ainnodb-[0-9a-f]{24}\z/', $id)) {
            throw new RuntimeException('ID direktori pengujian tidak valid.');
        }

        $path = $this->verifyPath($this->root().'/'.$id);
        foreach (['environment', 'app', 'app/designs'] as $subdirectory) {
            $this->verifyPath($path.'/'.$subdirectory);
        }
        if (scandir($path.'/environment') !== ['.', '..']) {
            throw new RuntimeException('Direktori environment pengujian harus kosong.');
        }

        return $path;
    }

    private function verifyPath(string $path): string
    {
        $resolved = realpath($path);
        if ($resolved === false || ! is_dir($path) || ! is_writable($path) || is_link($path) || str_replace('\\', '/', $resolved) !== $path) {
            throw new RuntimeException('Penyimpanan pengujian harus berupa direktori lokal di storage/framework/testing.');
        }

        return $path;
    }
}
