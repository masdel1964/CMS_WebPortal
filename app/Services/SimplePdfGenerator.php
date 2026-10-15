<?php

namespace App\Services;

class SimplePdfGenerator
{
    // Costruisce il documento PDF a partire da titolo e righe di testo.
    public function make(string $title, array $lines): string
    {
        $textLines = array_values(array_filter([
            $title,
            str_repeat("=", min(strlen($title), 72)),
            "",
            ...$lines,
        ], fn ($line) => $line !== null));

        $content = "BT\n/F1 11 Tf\n50 790 Td\n14 TL\n";

        foreach ($textLines as $line) {
            foreach ($this->wrapLine((string) $line, 92) as $wrappedLine) {
                $content .= "(".$this->escape($wrappedLine).") Tj\nT*\n";
            }
        }

        $content .= "ET\n";

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n",
            "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>\nendobj\n",
            "5 0 obj\n<< /Length ".strlen($content)." >>\nstream\n".$content."endstream\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".count($offsets)."\n";
        $pdf .= "0000000000 65535 f \n";

        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size ".count($offsets)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n".$xrefOffset."\n%%EOF\n";

        return $pdf;
    }

    // Spezza le righe lunghe per adattarle alla larghezza della pagina.
    private function wrapLine(string $line, int $length): array
    {
        if ($line === "") {
            return [""];
        }

        return explode("\n", wordwrap($line, $length, "\n", true));
    }

    // Protegge i caratteri speciali nella sintassi del PDF.
    private function escape(string $text): string
    {
        $text = mb_convert_encoding($text, "Windows-1252", "UTF-8");

        return str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $text);
    }
}
