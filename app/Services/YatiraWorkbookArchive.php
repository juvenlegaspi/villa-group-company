<?php

namespace App\Services;

/** Standard, uncompressed ZIP container for Office Open XML, without ext-zip. */
class YatiraWorkbookArchive
{
    private array $entries = [];

    public function addFromString(string $name, string $contents): void
    {
        $this->entries[$name] = $contents;
    }

    public function save(string $path): void
    {
        $body = '';
        $directory = '';
        foreach ($this->entries as $name => $contents) {
            $size = strlen($contents);
            $crc = crc32($contents);
            $offset = strlen($body);
            $body .= pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 0, 0, 33, $crc, $size, $size, strlen($name), 0).$name.$contents;
            $directory .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0, 0, 0, 33, $crc, $size, $size, strlen($name), 0, 0, 0, 0, 0, $offset).$name;
        }
        $count = count($this->entries);
        $end = pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, strlen($directory), strlen($body), 0);
        if (file_put_contents($path, $body.$directory.$end) === false) {
            throw new \RuntimeException('Unable to write Excel workbook.');
        }
    }
}
