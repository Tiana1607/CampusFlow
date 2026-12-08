<?php
namespace app\models;

class DevMailbox
{
    private string $file;

    public function __construct(?string $file = null)
    {
        $this->file = $file ?? __DIR__ . '/../log/mails.jsonl';
    }

    public function add(string $to, string $subject, string $body): void
    {
        $directory = dirname($this->file);

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $mail = [
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ];

        $line = json_encode($mail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($line !== false) {
            file_put_contents($this->file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }

    public function all(): array
    {
        if (!is_file($this->file)) {
            return [];
        }

        $lines = file($this->file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            return [];
        }

        $mails = [];

        foreach (array_reverse($lines) as $line) {
            $mail = json_decode($line, true);

            if (is_array($mail)) {
                $mails[] = $mail;
            }
        }

        return $mails;
    }

    public function clear(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }
}